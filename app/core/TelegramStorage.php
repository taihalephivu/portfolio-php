<?php
require_once __DIR__ . '/DataStore.php';

/**
 * TelegramStorage – Telegram Bot API blob storage with 2 MiB chunking,
 * FloodWait retry, local cover LRU cache, sequential streaming download,
 * < 24h orphan chunk cleanup, and atomic SQLite backup to Telegram.
 */
class TelegramStorage
{
    /** 2 MB per chunk – stays safely under Cloudflare's 100s 524 timeout even when ISP throttles Telegram to ~30 KB/s */
    public const CHUNK_SIZE = 2097152;

    /** Max local disk cache for book cover images (120 MB LRU) */
    public const COVER_CACHE_MAX_BYTES = 125829120;

    /** Cache Telegram file_path for 45 minutes (Telegram guarantees >= 60 min) */
    public const PATH_CACHE_TTL = 2700;

    public static function isConfigured(?array $cfg = null): bool
    {
        $cfg = $cfg ?? DataStore::getTelegramConfig();
        return trim((string)($cfg['bot_token'] ?? '')) !== ''
            && trim((string)($cfg['chat_id'] ?? '')) !== '';
    }

    public static function releaseSessionLock(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    private static function coverCacheDir(): string
    {
        $dir = dirname(__DIR__, 2) . '/data/cover-cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /** Fallback Telegram Bot API DC IPs in case primary DNS/route drops SYN packets */
    private const TELEGRAM_FALLBACK_IPS = [
        null,              // Attempt 1: normal system DNS
        '149.154.166.110', // Attempt 2: Telegram API Amsterdam/Europe edge
        '149.154.167.220', // Attempt 3: Telegram API primary DC
    ];

    public static function apiBaseUrl(?array $cfg = null): string
    {
        $cfg  = $cfg ?? DataStore::getTelegramConfig();
        $base = rtrim(trim((string)($cfg['api_base_url'] ?? '')), '/');
        if ($base !== '' && preg_match('#^https://[a-zA-Z0-9.\-:]+(?:/[a-zA-Z0-9._\-/]*)?$#', $base)) {
            return $base;
        }
        return 'https://api.telegram.org';
    }

    private static function applyResolveFallback(array &$curlOpts, string $baseUrl, int $attempt): void
    {
        if (!str_starts_with($baseUrl, 'https://api.telegram.org')) {
            return;
        }
        $ip = self::TELEGRAM_FALLBACK_IPS[($attempt - 1) % count(self::TELEGRAM_FALLBACK_IPS)] ?? null;
        if ($ip !== null) {
            $curlOpts[CURLOPT_RESOLVE] = ["api.telegram.org:443:{$ip}"];
        }
    }

    /**
     * Low-level Telegram Bot API request with fast connect retry (Wi-Fi/ISP SYN drop resilient)
     * and automatic 429 FloodWait handling.
     */
    public static function apiRequest(string $botToken, string $method, array $params = [], int $timeout = 120, ?string $customBaseUrl = null): array
    {
        self::releaseSessionLock();
        $botToken = trim($botToken);
        if ($botToken === '') {
            throw new RuntimeException('Chưa cấu hình Telegram Bot Token.');
        }

        $baseUrl  = $customBaseUrl !== null && trim($customBaseUrl) !== ''
            ? rtrim(trim($customBaseUrl), '/')
            : self::apiBaseUrl();
        $url      = "{$baseUrl}/bot{$botToken}/{$method}";
        $attempts = 0;

        while (true) {
            $attempts++;
            $ch = curl_init($url);
            $opts = [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => empty($params) ? '' : $params,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                CURLOPT_HTTPHEADER     => ['Expect:'],
            ];
            self::applyResolveFallback($opts, $baseUrl, $attempts);
            curl_setopt_array($ch, $opts);

            $raw   = curl_exec($ch);
            $errno = curl_errno($ch);
            $err   = curl_error($ch);
            $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($raw === false) {
                // Retry up to 3 times on transient DNS / TCP connect / SSL handshake timeout
                if (in_array($errno, [6, 7, 28, 35, 52, 56], true) && $attempts < 3) {
                    usleep(350000);
                    continue;
                }
                $safeErr = str_replace($botToken, '[REDACTED]', $err);
                throw new RuntimeException('Lỗi kết nối Telegram API: ' . $safeErr);
            }

            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                throw new RuntimeException("Phản hồi không hợp lệ từ Telegram (HTTP {$code}).");
            }

            if (!empty($decoded['ok'])) {
                return $decoded['result'] ?? [];
            }

            // Handle 429 FloodWait automatically (up to 3 retries, max 45s wait each)
            $retryAfter = (int)($decoded['parameters']['retry_after'] ?? 0);
            $worker = PHP_SAPI === 'cli' && class_exists('TelegramQueue', false) && $method === 'sendDocument';
            if ($worker && $code === 429 && $retryAfter > 0) TelegramQueue::throttle($retryAfter + 1);
            if ($code === 429 && $retryAfter > 0 && $retryAfter <= ($worker ? 300 : 45) && $attempts <= 3) {
                sleep($retryAfter + 1);
                continue;
            }

            $desc = (string)($decoded['description'] ?? 'Unknown Telegram API error');
            $desc = str_replace($botToken, '[REDACTED]', $desc);
            throw new RuntimeException("Telegram API lỗi ({$code}): {$desc}");
        }
    }

    /**
     * Verify bot token and inspect recent updates to discover Group chat_id and Forum Topics.
     */
    public static function discoverChatsAndTopics(string $botToken, ?string $customBaseUrl = null): array
    {
        $me = self::apiRequest($botToken, 'getMe', [], 20, $customBaseUrl);
        $updates = self::apiRequest($botToken, 'getUpdates', [
            'limit'           => 100,
            'allowed_updates' => json_encode(['message', 'channel_post']),
        ], 20, $customBaseUrl);

        $chats = [];
        foreach ($updates as $upd) {
            $msg = $upd['message'] ?? $upd['channel_post'] ?? null;
            if (!is_array($msg) || empty($msg['chat']['id'])) {
                continue;
            }
            $chat   = $msg['chat'];
            $chatId = (string)$chat['id'];
            if (!isset($chats[$chatId])) {
                $chats[$chatId] = [
                    'chat_id'  => $chatId,
                    'title'    => $chat['title'] ?? trim(($chat['first_name'] ?? '') . ' ' . ($chat['last_name'] ?? '')) ?: $chatId,
                    'type'     => $chat['type'] ?? 'unknown',
                    'is_forum' => !empty($chat['is_forum']),
                    'topics'   => [],
                ];
            }

            $threadId = (int)($msg['message_thread_id'] ?? 0);
            if ($threadId > 0) {
                $topicName = $msg['forum_topic_created']['name']
                    ?? $msg['forum_topic_edited']['name']
                    ?? $msg['reply_to_message']['forum_topic_created']['name']
                    ?? ($chats[$chatId]['topics'][$threadId]['name'] ?? "Topic #{$threadId}");

                $sampleText = trim((string)($msg['text'] ?? $msg['caption'] ?? ''));
                $chats[$chatId]['topics'][$threadId] = [
                    'thread_id' => $threadId,
                    'name'      => $topicName,
                    'sample'    => mb_substr($sampleText, 0, 40, 'UTF-8'),
                ];
            }
        }

        foreach ($chats as &$c) {
            $c['topics'] = array_values($c['topics']);
        }

        return [
            'bot'   => [
                'id'       => $me['id'] ?? 0,
                'username' => $me['username'] ?? '',
                'name'     => $me['first_name'] ?? '',
            ],
            'chats' => array_values($chats),
        ];
    }

    public static function sendTestMessage(): array
    {
        $cfg = DataStore::getTelegramConfig();
        if (!self::isConfigured($cfg)) {
            throw new RuntimeException('Vui lòng nhập và lưu Bot Token cùng Chat ID trước.');
        }

        $params = [
            'chat_id' => $cfg['chat_id'],
            'text'    => '✅ Kết nối Telegram Storage từ hungtech.id.vn thành công (' . date('d/m/Y H:i:s') . ').',
        ];
        if ((int)$cfg['backup_thread_id'] > 0) {
            $params['message_thread_id'] = (int)$cfg['backup_thread_id'];
        } elseif ((int)$cfg['file_thread_id'] > 0) {
            $params['message_thread_id'] = (int)$cfg['file_thread_id'];
        }

        $res = self::apiRequest($cfg['bot_token'], 'sendMessage', $params, 25);
        return ['message_id' => $res['message_id'] ?? 0];
    }

    /**
     * Upload a single book cover image (<= 10 MB) to Telegram + prime local cover cache.
     */
    public static function uploadCoverImage(array $file): array
    {
        $cfg = DataStore::getTelegramConfig();
        if (!self::isConfigured($cfg)) {
            throw new RuntimeException('Chưa cấu hình Telegram Bot Token và Chat ID trong mục Telegram Cloud.');
        }

        $tmpPath = $file['tmp_name'] ?? '';
        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new RuntimeException('Không nhận được tệp ảnh tải lên.');
        }

        try {
            $size = (int)filesize($tmpPath);
            if ($size <= 0 || $size > 10 * 1024 * 1024) {
                throw new RuntimeException('Ảnh bìa phải lớn hơn 0 B và tối đa 10 MB.');
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = (string)$finfo->file($tmpPath);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
                'image/gif'  => 'gif',
            ];
            if (!isset($allowed[$mime])) {
                throw new RuntimeException('Chỉ hỗ trợ ảnh bìa định dạng JPG, PNG, WebP hoặc GIF.');
            }

            $origName = self::sanitizeFilename($file['name'] ?? ('cover.' . $allowed[$mime]));
            $threadId = (int)($cfg['cover_thread_id'] ?? 0);

            $params = [
                'chat_id'             => $cfg['chat_id'],
                'document'            => new CURLFile($tmpPath, $mime, $origName),
                'caption'             => "🖼 Cover: {$origName}",
                'disable_notification'=> 'true',
            ];
            if ($threadId > 0) {
                $params['message_thread_id'] = $threadId;
            }

            $msg = self::apiRequest($cfg['bot_token'], 'sendDocument', $params, 90);
            $doc = $msg['document'] ?? null;
            if (!$doc || empty($doc['file_id'])) {
                throw new RuntimeException('Telegram không trả về file_id cho ảnh bìa.');
            }

            $chunks = [[
                'idx'        => 0,
                'chat_id'    => (string)$cfg['chat_id'],
                'thread_id'  => $threadId,
                'message_id' => (int)($msg['message_id'] ?? 0),
                'file_id'    => (string)$doc['file_id'],
                'size'       => $size,
            ]];

            $pdo  = DataStore::pdo();
            $stmt = $pdo->prepare('INSERT INTO tg_files (kind, filename, mime, size, chunk_size, chunks_json, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                'cover',
                $origName,
                $mime,
                $size,
                $size,
                json_encode($chunks, JSON_UNESCAPED_UNICODE),
                time(),
            ]);
            $tgFileId = (int)$pdo->lastInsertId();

            // Prime local disk cache immediately while bytes are already in RAM /tmp
            $cacheDir = self::coverCacheDir();
            @copy($tmpPath, "{$cacheDir}/{$tgFileId}.bin");
            @file_put_contents("{$cacheDir}/{$tgFileId}.mime", $mime);
            self::enforceCoverCacheLimit();

            return [
                'id'       => $tgFileId,
                'filename' => $origName,
                'size'     => $size,
                'mime'     => $mime,
            ];
        } finally {
            if ($tmpPath !== '' && is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }

    /**
     * Initialize or resume a 2 MiB chunked book file upload session.
     */
    public static function initUploadSession(string $filename, string $mime, int $totalSize, string $resumeToken = ''): array
    {
        $cfg = DataStore::getTelegramConfig();
        if (!self::isConfigured($cfg)) {
            throw new RuntimeException('Chưa cấu hình Telegram Bot Token và Chat ID trong mục Telegram Cloud.');
        }

        $cleanName = self::sanitizeFilename($filename);
        $cleanMime = trim($mime) !== '' ? trim($mime) : 'application/octet-stream';
        if ($totalSize <= 0) {
            throw new RuntimeException('Kích thước tệp không hợp lệ.');
        }

        $pdo = DataStore::pdo();
        $chunkSize   = self::CHUNK_SIZE;
        $totalChunks = (int)ceil($totalSize / $chunkSize);

        if ($resumeToken !== '' && preg_match('/^[a-f0-9]{32}$/', $resumeToken)) {
            $stmt = $pdo->prepare('SELECT * FROM tg_upload_sessions WHERE token = ? LIMIT 1');
            $stmt->execute([$resumeToken]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (
                $existing &&
                $existing['filename'] === $cleanName &&
                (int)$existing['total_size'] === $totalSize &&
                (int)$existing['chunk_size'] === $chunkSize
            ) {
                $chunks = json_decode($existing['chunks_json'], true) ?: [];
                $uploadedIndices = array_values(array_map(fn($c) => (int)$c['idx'], $chunks));
                return [
                    'token'           => $resumeToken,
                    'chunk_size'      => $chunkSize,
                    'total_chunks'    => $totalChunks,
                    'uploaded_chunks' => $uploadedIndices,
                    'resumed'         => true,
                ];
            }
        }

        $token = bin2hex(random_bytes(16));
        $now   = time();
        $stmt  = $pdo->prepare('INSERT INTO tg_upload_sessions (token, kind, filename, mime, total_size, chunk_size, total_chunks, chunks_json, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $token,
            'book_file',
            $cleanName,
            $cleanMime,
            $totalSize,
            $chunkSize,
            $totalChunks,
            '[]',
            $now,
            $now,
        ]);

        return [
            'token'           => $token,
            'chunk_size'      => $chunkSize,
            'total_chunks'    => $totalChunks,
            'uploaded_chunks' => [],
            'resumed'         => false,
        ];
    }

    /**
     * Upload a single 2 MiB chunk to Telegram and record its file_id + message_id.
     */
    public static function uploadSessionChunk(string $token, int $chunkIndex, string $tmpPath, bool $removeTmp = true): array
    {
        try {
            $cfg = DataStore::getTelegramConfig();
            if (!self::isConfigured($cfg)) {
                throw new RuntimeException('Chưa cấu hình Telegram Bot Token và Chat ID.');
            }
            if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
                throw new RuntimeException('Mã phiên tải lên không hợp lệ.');
            }
            if ($tmpPath === '' || !is_file($tmpPath)) {
                throw new RuntimeException('Không tìm thấy dữ liệu mảnh tải lên.');
            }

            $pdo  = DataStore::pdo();
            $stmt = $pdo->prepare('SELECT * FROM tg_upload_sessions WHERE token = ? LIMIT 1');
            $stmt->execute([$token]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$session) {
                throw new RuntimeException('Phiên tải lên không tồn tại hoặc đã hết hạn.');
            }

            $stmt->closeCursor(); // Release SQLite snapshot before sending.
            $totalChunks = (int)$session['total_chunks'];
            $chunkSize   = (int)$session['chunk_size'];
            $totalSize   = (int)$session['total_size'];
            if ($chunkIndex < 0 || $chunkIndex >= $totalChunks) {
                throw new RuntimeException('Chỉ số mảnh không hợp lệ.');
            }

            $chunks = json_decode($session['chunks_json'], true) ?: [];
            foreach ($chunks as $c) {
                if ((int)$c['idx'] === $chunkIndex) {
                    return ['idx' => $chunkIndex, 'already_uploaded' => true];
                }
            }

            $expectedSize = ($chunkIndex < $totalChunks - 1)
                ? $chunkSize
                : ($totalSize - ($chunkSize * ($totalChunks - 1)));
            $actualSize = (int)filesize($tmpPath);
            if ($actualSize !== $expectedSize) {
                throw new RuntimeException("Kích thước mảnh #{$chunkIndex} không khớp ({$actualSize} vs {$expectedSize}).");
            }

            $partLabel = $totalChunks === 1
                ? $session['filename']
                : sprintf('%s.part%04dof%04d', $session['filename'], $chunkIndex + 1, $totalChunks);

            $threadId = (int)($cfg['file_thread_id'] ?? 0);
            $caption  = $totalChunks === 1
                ? "📚 {$session['filename']} (" . DataStore::formatBytes($totalSize) . ')'
                : sprintf('📦 %s [%d/%d]', $session['filename'], $chunkIndex + 1, $totalChunks);

            $params = [
                'chat_id'              => $cfg['chat_id'],
                'document'             => new CURLFile($tmpPath, 'application/octet-stream', $partLabel),
                'caption'              => $caption,
                'disable_notification' => 'true',
            ];
            if ($threadId > 0) {
                $params['message_thread_id'] = $threadId;
            }

            $msg = self::apiRequest($cfg['bot_token'], 'sendDocument', $params, 120);
            $doc = $msg['document'] ?? null;
            if (!$doc || empty($doc['file_id'])) {
                throw new RuntimeException('Telegram không trả về file_id cho mảnh #' . ($chunkIndex + 1));
            }

            // Re-read inside IMMEDIATE transaction to append safely
            $pdo->exec('BEGIN IMMEDIATE');
            try {
                $st2 = $pdo->prepare('SELECT chunks_json FROM tg_upload_sessions WHERE token = ? LIMIT 1');
                $st2->execute([$token]);
                $latestJson = $st2->fetchColumn();
                if ($latestJson === false) {
                    $pdo->exec('ROLLBACK');
                    self::bestEffortDeleteTelegramChunks([['chat_id' => $cfg['chat_id'], 'message_id' => $msg['message_id'] ?? 0]]);
                    throw new RuntimeException('Phiên tải lên đã bị hủy.');
                }
                $latestChunks = json_decode((string)$latestJson, true) ?: [];
                $latestChunks[] = [
                    'idx'        => $chunkIndex,
                    'chat_id'    => (string)$cfg['chat_id'],
                    'thread_id'  => $threadId,
                    'message_id' => (int)($msg['message_id'] ?? 0),
                    'file_id'    => (string)$doc['file_id'],
                    'size'       => $actualSize,
                ];
                $upd = $pdo->prepare('UPDATE tg_upload_sessions SET chunks_json = ?, updated_at = ? WHERE token = ?');
                $upd->execute([json_encode($latestChunks, JSON_UNESCAPED_UNICODE), time(), $token]);
                $pdo->exec('COMMIT');
            } catch (Throwable $e) {
                try { $pdo->exec('ROLLBACK'); } catch (Throwable) {}
                throw $e;
            }

            return [
                'idx'            => $chunkIndex,
                'uploaded_count' => count($latestChunks),
                'total_chunks'   => $totalChunks,
            ];
        } finally {
            if ($removeTmp && $tmpPath !== '' && is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }

    /**
     * Finalize a completed chunked upload session into tg_files.
     */
    public static function completeUploadSession(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            throw new RuntimeException('Mã phiên tải lên không hợp lệ.');
        }

        $pdo  = DataStore::pdo();
        $stmt = $pdo->prepare('SELECT * FROM tg_upload_sessions WHERE token = ? LIMIT 1');
        $stmt->execute([$token]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$session) {
            throw new RuntimeException('Không tìm thấy phiên tải lên.');
        }

        $totalChunks = (int)$session['total_chunks'];
        $totalSize   = (int)$session['total_size'];
        $chunks      = json_decode($session['chunks_json'], true) ?: [];

        $stmt->closeCursor();
        $byIdx = [];
        $sumBytes = 0;
        foreach ($chunks as $c) {
            $idx = (int)$c['idx'];
            if (!isset($byIdx[$idx])) {
                $byIdx[$idx] = $c;
                $sumBytes += (int)$c['size'];
            }
        }

        if (count($byIdx) !== $totalChunks) {
            throw new RuntimeException(sprintf('Chưa nhận đủ các mảnh (%d/%d).', count($byIdx), $totalChunks));
        }
        ksort($byIdx);
        $orderedChunks = array_values($byIdx);

        if ($sumBytes !== $totalSize) {
            throw new RuntimeException("Tổng dung lượng các mảnh ({$sumBytes}) không khớp ({$totalSize}).");
        }

        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare('INSERT INTO tg_files (kind, filename, mime, size, chunk_size, chunks_json, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $ins->execute([
                $session['kind'],
                $session['filename'],
                $session['mime'],
                $totalSize,
                (int)$session['chunk_size'],
                json_encode($orderedChunks, JSON_UNESCAPED_UNICODE),
                time(),
            ]);
            $fileId = (int)$pdo->lastInsertId();

            $del = $pdo->prepare('DELETE FROM tg_upload_sessions WHERE token = ?');
            $del->execute([$token]);
            if ($del->rowCount() !== 1) throw new RuntimeException('Phiên đã kết thúc.');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        return [
            'id'         => $fileId,
            'filename'   => $session['filename'],
            'size'       => $totalSize,
            'size_human' => DataStore::formatBytes($totalSize),
            'chunks'     => $totalChunks,
        ];
    }

    public static function abortUploadSession(string $token): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) return;
        $pdo  = DataStore::pdo();
        $stmt = $pdo->prepare('DELETE FROM tg_upload_sessions WHERE token = ? RETURNING chunks_json');
        $stmt->execute([$token]);
        $json = $stmt->fetchColumn();
        $stmt->closeCursor();
        if ($json !== false) self::bestEffortDeleteTelegramChunks(json_decode($json, true) ?: []);
    }

    /**
     * Serve cached book cover image (fetches from Telegram on cache miss).
     */
    public static function serveCover(int $tgFileId): void
    {
        self::releaseSessionLock();
        $file = DataStore::getTgFile($tgFileId);
        if (!$file || $file['kind'] !== 'cover' || empty($file['chunks'][0]['file_id'])) {
            http_response_code(404);
            exit;
        }

        $etag = '"tgcover-' . $tgFileId . '-' . $file['created_at'] . '"';
        header('Cache-Control: public, max-age=2592000, immutable');
        header('ETag: ' . $etag);
        if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            exit;
        }

        $cacheDir = self::coverCacheDir();
        $binFile  = "{$cacheDir}/{$tgFileId}.bin";
        $mimeFile = "{$cacheDir}/{$tgFileId}.mime";

        if (is_file($binFile)) {
            $mime = is_file($mimeFile) ? trim((string)file_get_contents($mimeFile)) : $file['mime'];
            if (time() - (int)@filemtime($binFile) > 86400) {
                @touch($binFile);
            }
            header('Content-Type: ' . ($mime ?: 'image/jpeg'));
            header('Content-Length: ' . filesize($binFile));
            readfile($binFile);
            exit;
        }

        // Cache miss -> pull once from Telegram
        $cfg = DataStore::getTelegramConfig();
        if (!self::isConfigured($cfg)) {
            http_response_code(503);
            exit;
        }

        $dlUrl = self::resolveTelegramFileUrl($cfg['bot_token'], $file['chunks'][0]['file_id']);
        $baseUrl = self::apiBaseUrl($cfg);
        $tmp   = tempnam(sys_get_temp_dir(), 'cov_');
        try {
            $ok   = false;
            $code = 0;
            for ($attempt = 1; $attempt <= 3; $attempt++) {
                $fp = fopen($tmp, 'wb');
                $ch = curl_init($dlUrl);
                $opts = [
                    CURLOPT_FILE           => $fp,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT        => 60,
                    CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                ];
                self::applyResolveFallback($opts, $baseUrl, $attempt);
                curl_setopt_array($ch, $opts);
                $ok   = curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                fclose($fp);
                if ($ok && $code === 200 && filesize($tmp) > 0) {
                    break;
                }
                usleep(300000);
            }

            if (!$ok || $code !== 200 || filesize($tmp) <= 0) {
                http_response_code(502);
                exit;
            }

            @copy($tmp, $binFile);
            @file_put_contents($mimeFile, $file['mime']);
            self::enforceCoverCacheLimit();

            header('Content-Type: ' . ($file['mime'] ?: 'image/jpeg'));
            header('Content-Length: ' . filesize($tmp));
            readfile($tmp);
        } finally {
            if ($tmp && is_file($tmp)) {
                @unlink($tmp);
            }
        }
        exit;
    }

    /**
     * Stream a multi-chunk book file sequentially from Telegram directly to the browser.
     * Zero disk writes, < 2 MB memory usage, Nginx buffering disabled via X-Accel-Buffering.
     */
    public static function streamBookFile(int $tgFileId, ?string $customName = null): void
    {
        self::releaseSessionLock();
        $file = DataStore::getTgFile($tgFileId);
        if (!$file || empty($file['chunks'])) {
            http_response_code(404);
            echo 'File not found.';
            exit;
        }

        $cfg = DataStore::getTelegramConfig();
        if (!self::isConfigured($cfg)) {
            http_response_code(503);
            echo 'Storage is not configured.';
            exit;
        }

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        @set_time_limit(0);
        ignore_user_abort(false);

        $filename  = self::sanitizeFilename($customName ?: $file['filename']);
        $asciiName  = preg_replace('/[^\x20-\x7E]/', '_', $filename) ?: 'ebook.bin';
        $asciiClean = str_replace(['"', '\\'], '_', $asciiName);

        header('X-Robots-Tag: noindex, nofollow');
        header('X-Accel-Buffering: no');
        header('Cache-Control: private, no-store');
        header('Content-Type: application/octet-stream');
        header('Content-Length: ' . $file['size']);
        header("Content-Disposition: attachment; filename=\"{$asciiClean}\"; filename*=UTF-8''" . rawurlencode($filename));
        flush();

        foreach ($file['chunks'] as $chunk) {
            if (connection_aborted()) {
                break;
            }
            $url = self::resolveTelegramFileUrl($cfg['bot_token'], (string)$chunk['file_id']);
            $ok  = self::streamSingleUrl($url);
            if (!$ok) {
                // Invalidate cached file_path once in case Telegram rotated it early
                self::invalidateCachedPath((string)$chunk['file_id']);
                $url = self::resolveTelegramFileUrl($cfg['bot_token'], (string)$chunk['file_id']);
                if (!self::streamSingleUrl($url)) {
                    break;
                }
            }
        }
        exit;
    }

    private static function streamSingleUrl(string $url): bool
    {
        $baseUrl = self::apiBaseUrl();
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $statusCode   = 0;
            $bytesWritten = 0;
            $ch = curl_init($url);
            $opts = [
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT        => 300,
                CURLOPT_BUFFERSIZE     => 65536,
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                CURLOPT_HEADERFUNCTION => function ($ch, string $headerLine) use (&$statusCode): int {
                    if (preg_match('#^HTTP/\S+\s+(\d{3})#', $headerLine, $m)) {
                        $statusCode = (int)$m[1];
                    }
                    return strlen($headerLine);
                },
                CURLOPT_WRITEFUNCTION  => function ($ch, string $data) use (&$statusCode, &$bytesWritten): int {
                    if ($statusCode >= 400 || connection_aborted()) {
                        return 0;
                    }
                    echo $data;
                    flush();
                    $bytesWritten += strlen($data);
                    return strlen($data);
                },
            ];
            self::applyResolveFallback($opts, $baseUrl, $attempt);
            curl_setopt_array($ch, $opts);
            $ok = curl_exec($ch);
            curl_close($ch);

            if ($ok !== false && $statusCode === 200) {
                return true;
            }
            // Only safe to retry this chunk if 0 payload bytes were flushed to client so far
            if ($bytesWritten > 0 || connection_aborted()) {
                return false;
            }
            usleep(300000);
        }
        return false;
    }

    private static function resolveTelegramFileUrl(string $botToken, string $telegramFileId): string
    {
        $pdo     = DataStore::pdo();
        $now     = time();
        $baseUrl = self::apiBaseUrl();

        $stmt = $pdo->prepare('SELECT file_path, expires_at FROM tg_path_cache WHERE file_id = ? LIMIT 1');
        $stmt->execute([$telegramFileId]);
        $cached = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($cached && (int)$cached['expires_at'] > $now && $cached['file_path'] !== '') {
            return "{$baseUrl}/file/bot{$botToken}/" . ltrim($cached['file_path'], '/');
        }

        $res = self::apiRequest($botToken, 'getFile', ['file_id' => $telegramFileId], 25);
        $filePath = (string)($res['file_path'] ?? '');
        if ($filePath === '') {
            throw new RuntimeException('Không lấy được đường dẫn tải tệp từ Telegram.');
        }

        $up = $pdo->prepare('INSERT OR REPLACE INTO tg_path_cache (file_id, file_path, expires_at) VALUES (?, ?, ?)');
        $up->execute([$telegramFileId, $filePath, $now + self::PATH_CACHE_TTL]);

        return "{$baseUrl}/file/bot{$botToken}/" . ltrim($filePath, '/');
    }

    private static function invalidateCachedPath(string $telegramFileId): void
    {
        try {
            $stmt = DataStore::pdo()->prepare('DELETE FROM tg_path_cache WHERE file_id = ?');
            $stmt->execute([$telegramFileId]);
        } catch (Throwable) {}
    }

    /**
     * Delete a stored file record (best-effort deleteMessage on Telegram if < 48h + local cache cleanup).
     */
    public static function deleteStoredFile(int $tgFileId): void
    {
        if ($tgFileId <= 0) return;
        $file = DataStore::getTgFile($tgFileId);
        if (!$file) return;

        self::bestEffortDeleteTelegramChunks($file['chunks'] ?? []);

        if ($file['kind'] === 'cover') {
            $cacheDir = self::coverCacheDir();
            @unlink("{$cacheDir}/{$tgFileId}.bin");
            @unlink("{$cacheDir}/{$tgFileId}.mime");
        }

        $pdo = DataStore::pdo();
        foreach (($file['chunks'] ?? []) as $c) {
            if (!empty($c['file_id'])) {
                self::invalidateCachedPath((string)$c['file_id']);
            }
        }
        $del = $pdo->prepare('DELETE FROM tg_files WHERE id = ?');
        $del->execute([$tgFileId]);
    }

    private static function bestEffortDeleteTelegramChunks(array $chunks): void
    {
        $cfg = DataStore::getTelegramConfig();
        if (trim($cfg['bot_token'] ?? '') === '') return;

        foreach ($chunks as $c) {
            $chatId = $c['chat_id'] ?? $cfg['chat_id'];
            $msgId  = (int)($c['message_id'] ?? 0);
            if ($chatId && $msgId > 0) {
                try {
                    self::apiRequest($cfg['bot_token'], 'deleteMessage', [
                        'chat_id'    => $chatId,
                        'message_id' => $msgId,
                    ], 12);
                } catch (Throwable) {
                    // Older than 48h or already deleted manually — safe to ignore
                }
            }
        }
    }

    /**
     * Remove abandoned upload sessions older than $maxAgeSeconds (default 18h < Telegram 48h limit).
     */
    public static function cleanupOrphanUploads(int $maxAgeSeconds = 64800): int
    {
        $pdo = DataStore::pdo();
        $cutoff = time() - $maxAgeSeconds;

        // Also prune expired file_path cache rows
        $pdo->prepare('DELETE FROM tg_path_cache WHERE expires_at < ?')->execute([time()]);

        $stmt = $pdo->prepare('SELECT token, chunks_json FROM tg_upload_sessions WHERE updated_at < ?');
        $stmt->execute([$cutoff]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $cleaned = 0;
        foreach ($rows as $r) {
            $chunks = json_decode($r['chunks_json'], true) ?: [];
            self::bestEffortDeleteTelegramChunks($chunks);
            $pdo->prepare('DELETE FROM tg_upload_sessions WHERE token = ?')->execute([$r['token']]);
            $cleaned++;
        }
        return $cleaned;
    }

    /**
     * Create an atomic online snapshot of database.sqlite in RAM (/tmp), gzip it,
     * and upload it to Telegram (#Backup topic) so the file index is never lost.
     */
    public static function backupDatabase(string $reason = 'manual'): array
    {
        $cfg = DataStore::getTelegramConfig();
        if (!self::isConfigured($cfg)) {
            throw new RuntimeException('Chưa cấu hình Telegram Bot Token và Chat ID.');
        }

        $uniq    = bin2hex(random_bytes(6));
        $tmpSnap = sys_get_temp_dir() . "/hungtech_snap_{$uniq}.sqlite";
        $stamp   = date('Ymd-His');
        $gzName  = "hungtech-sqlite-{$stamp}.sqlite.gz";
        $tmpGz   = sys_get_temp_dir() . "/{$gzName}";

        try {
            $pdo = DataStore::pdo();
            $quoted = $pdo->quote($tmpSnap);
            $pdo->exec("VACUUM INTO {$quoted}");

            $rawBytes = file_get_contents($tmpSnap);
            if ($rawBytes === false) {
                throw new RuntimeException('Không đọc được bản chụp SQLite.');
            }
            $gzBytes = gzencode($rawBytes, 9);
            unset($rawBytes);
            if ($gzBytes === false || file_put_contents($tmpGz, $gzBytes) === false) {
                throw new RuntimeException('Không thể nén bản sao lưu SQLite.');
            }
            $gzSize = (int)filesize($tmpGz);
            unset($gzBytes);

            $booksCount = count(DataStore::getBooks(false));
            $postsCount = count(DataStore::getPosts(false));
            $tgStats    = DataStore::getTgFilesStats();

            $caption = sprintf(
                "🗄 SQLite Backup (%s)\n🕒 %s\n📚 Sách: %d | 📝 Bài blog: %d | 📦 Tệp Telegram: %d (%s)",
                $reason,
                date('d/m/Y H:i:s'),
                $booksCount,
                $postsCount,
                $tgStats['count'],
                DataStore::formatBytes($tgStats['total_bytes'])
            );

            $threadId = (int)($cfg['backup_thread_id'] ?? 0);
            $params = [
                'chat_id'              => $cfg['chat_id'],
                'document'             => new CURLFile($tmpGz, 'application/gzip', $gzName),
                'caption'              => $caption,
                'disable_notification' => 'true',
            ];
            if ($threadId > 0) {
                $params['message_thread_id'] = $threadId;
            }

            $msg = self::apiRequest($cfg['bot_token'], 'sendDocument', $params, 90);
            $nowStr = date('Y-m-d H:i:s');
            DataStore::saveTelegramConfig(['last_backup_at' => $nowStr]);

            return [
                'filename'   => $gzName,
                'size_human' => DataStore::formatBytes($gzSize),
                'time'       => $nowStr,
                'message_id' => $msg['message_id'] ?? 0,
            ];
        } finally {
            @unlink($tmpSnap);
            @unlink($tmpGz);
        }
    }

    private static function enforceCoverCacheLimit(): void
    {
        $dir = self::coverCacheDir();
        $files = glob($dir . '/*.bin') ?: [];
        $total = 0;
        $entries = [];
        foreach ($files as $f) {
            $sz = (int)@filesize($f);
            $mt = (int)@filemtime($f);
            $total += $sz;
            $entries[] = ['path' => $f, 'size' => $sz, 'mtime' => $mt];
        }
        if ($total <= self::COVER_CACHE_MAX_BYTES) {
            return;
        }
        usort($entries, fn($a, $b) => $a['mtime'] <=> $b['mtime']);
        foreach ($entries as $e) {
            @unlink($e['path']);
            @unlink(preg_replace('/\.bin$/', '.mime', $e['path']));
            $total -= $e['size'];
            if ($total <= self::COVER_CACHE_MAX_BYTES * 0.8) {
                break;
            }
        }
    }

    public static function sanitizeFilename(string $name): string
    {
        $base = basename(str_replace('\\', '/', trim($name)));
        $base = preg_replace('/[\x00-\x1F\x7F]+/', '', $base) ?? '';
        return $base !== '' ? $base : 'file.bin';
    }
}
