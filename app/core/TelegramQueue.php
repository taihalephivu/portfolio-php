<?php
require_once __DIR__ . '/DataStore.php';
require_once __DIR__ . '/TelegramStorage.php';

/** Shared by FPM and short-lived CLI workers in the same PHP container. */
final class TelegramQueue
{
    private const HIGH = 48 * 1048576;
    private const LOW = 24 * 1048576;

    private static function dir(): string
    {
        $dir = sys_get_temp_dir() . '/tg-books-' . substr(sha1(__DIR__), 0, 12);
        if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) {
            throw new RuntimeException('Không tạo được hàng đợi tải sách.');
        }
        return $dir;
    }

    private static function locked(callable $fn): mixed
    {
        $dir = self::dir();
        $lock = fopen("$dir/queue.lock", 'ce');
        if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Không khóa được hàng đợi.');
        try {
            clearstatcache();
            return $fn($dir);
        } finally { fclose($lock); }
    }

    private static function session(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $token)) throw new RuntimeException('Mã phiên không hợp lệ.');
        $q = DataStore::pdo()->prepare('SELECT * FROM tg_upload_sessions WHERE token = ?');
        $q->execute([$token]);
        $s = $q->fetch(PDO::FETCH_ASSOC);
        if (!$s) throw new RuntimeException('Phiên tải đã hết hạn. Hãy chọn lại tệp.');
        $s['done'] = array_column(json_decode($s['chunks_json'], true, 512, JSON_THROW_ON_ERROR), 'size', 'idx');
        return $s;
    }

    // Count both queued and actively sending files. Only reopen after draining to LOW.
    private static function capacity(string $dir, int $extra = 0): bool
    {
        $used = array_sum(array_map('filesize', glob("$dir/*.part")));
        if ($used <= self::LOW && is_file("$dir/full")) unlink("$dir/full");
        if ($used + $extra > self::HIGH || $used >= self::HIGH) touch("$dir/full");
        return !is_file("$dir/full");
    }

    // Called under the queue lock. A per-slot flock is the actual concurrency limit.
    private static function wake(string $dir): void
    {
        $limited = (int)@file_get_contents("$dir/cooldown") + 60 > time();
        $n = min($limited ? 1 : 2, count(glob("$dir/*.part")));
        for ($i = 0; $i < $n; $i++) {
            $path = "$dir/slot$i";
            $fp = fopen($path, 'c+');
            if (flock($fp, LOCK_EX | LOCK_NB)) {
                $started = (int)stream_get_contents($fp);
                if (time() - $started >= 3) {
                    rewind($fp);
                    fwrite($fp, (string)time());
                    fclose($fp);
                    $cmd = escapeshellarg(PHP_BINDIR . '/php') . ' ' . escapeshellarg(dirname(__DIR__, 2) . '/cli/telegram-worker.php');
                    exec("$cmd $i </dev/null >/dev/null 2>&1 &", $out, $code);
                    if ($code !== 0) throw new RuntimeException('Không khởi động được tiến trình gửi sách.');
                    continue;
                }
            }
            fclose($fp);
        }
    }

    public static function enqueue(string $token, int $index, string $tmp): array
    {
        return self::locked(function ($dir) use ($token, $index, $tmp) {
            $s = self::session($token);
            $size = (int)$s['chunk_size'];
            if ($index < 0 || $index >= $s['total_chunks'] || $size > TelegramStorage::CHUNK_SIZE ||
                filesize($tmp) !== min($size, (int)$s['total_size'] - $index * $size)) {
                throw new RuntimeException('Mảnh tải lên không hợp lệ.');
            }
            $path = sprintf('%s/%s-%010d.part', $dir, $token, $index);
            if (!isset($s['done'][$index]) && !is_file($path)) {
                if (!self::capacity($dir, filesize($tmp))) {
                    self::wake($dir);
                    return ['accepted' => false, 'paused' => true];
                }
                if (PHP_SAPI !== 'cli' && !is_uploaded_file($tmp)) throw new RuntimeException('Tệp không hợp lệ.');
                if (!rename($tmp, $path)) throw new RuntimeException('Không lưu được mảnh vào RAM.');
            }
            self::wake($dir);
            return ['accepted' => true, 'paused' => !self::capacity($dir)];
        });
    }

    public static function status(string $token): array
    {
        return self::locked(function ($dir) use ($token) {
            $s = self::session($token);
            $pending = [];
            foreach (glob("$dir/$token-*.part") as $path) {
                $index = (int)substr(basename($path), 33, 10);
                if (!isset($s['done'][$index])) $pending[] = $index;
            }
            self::wake($dir);
            return ['count' => count($s['done']), 'bytes' => array_sum($s['done']),
                'pending' => $pending, 'paused' => !self::capacity($dir)];
        });
    }

    public static function cancel(string $token): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $token)) return;
        self::locked(function ($dir) use ($token) {
            foreach (glob("$dir/$token-*.part") as $path) {
                $fp = fopen($path, 'r');
                if (flock($fp, LOCK_EX | LOCK_NB)) unlink($path);
                fclose($fp);
            }
        });
    }

    public static function throttle(int $seconds): void
    {
        self::locked(function ($dir) use ($seconds) {
            $until = max(time() + $seconds, (int)@file_get_contents("$dir/cooldown"));
            file_put_contents("$dir/cooldown", (string)$until);
        });
    }

    public static function run(int $slot): void
    {
        if (PHP_SAPI !== 'cli' || !in_array($slot, [0, 1], true)) return;
        $handle = fopen(self::dir() . "/slot$slot", 'c+');
        if (!flock($handle, LOCK_EX | LOCK_NB)) return;
        $idle = 0;
        while ($idle < 20) {
            $job = self::locked(function ($dir) use ($slot, $handle, $idle) {
                $until = (int)@file_get_contents("$dir/cooldown");
                if ($until > time() && glob("$dir/*.part")) return $until - time();
                if ($slot === 1 && $until + 60 > time()) return false;
                foreach (glob("$dir/*.part") as $file) {
                    $fp = fopen($file, 'r');
                    if ($fp && flock($fp, LOCK_EX | LOCK_NB)) return [$file, $fp];
                    if ($fp) fclose($fp);
                }
                if ($idle >= 19) {
                    // Release before unlocking so an enqueue cannot miss the last worker.
                    ftruncate($handle, 0);
                    flock($handle, LOCK_UN);
                    return false;
                }
                return null;
            });
            if ($job === false) break;
            if (is_int($job)) { sleep(max(1, $job)); continue; }
            if (!$job) { $idle++; usleep(250000); continue; }
            $idle = 0;
            [$file, $fp] = $job;
            [$token, $idx] = explode('-', basename($file, '.part'));
            try {
                TelegramStorage::uploadSessionChunk($token, (int)$idx, $file, false);
            } catch (Throwable $e) {
                // Failed parts disappear from pending but not into done; client retries them.
                error_log('Telegram worker: chunk ' . (int)$idx . ' failed: ' . get_class($e));
            } finally {
                self::locked(static fn() => unlink($file));
                fclose($fp);
            }
        }
        fclose($handle);
    }
}
