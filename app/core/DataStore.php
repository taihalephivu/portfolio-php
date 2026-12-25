<?php
/**
 * DataStore – SQLite-backed JSON data access layer.
 * All reads/writes to data/database.sqlite go through here.
 */
class DataStore
{
    private static ?PDO $pdo = null;

    /** Allowed row-based table names – prevents SQL injection via $table */
    private static array $rowTables = ['posts', 'projects', 'chat', 'books'];

    /** Allowed settings keys stored in settings(key, value) */
    private static array $settingKeys = ['profile', 'admin', 'telegram'];

    private static function validateRowTable(string $table): void
    {
        if (!in_array($table, self::$rowTables, true)) {
            throw new \InvalidArgumentException("Invalid table name: $table");
        }
    }

    public static function init(): void
    {
        if (self::$pdo === null) {
            $dataDir = dirname(__DIR__, 2) . '/data';
            if (!is_dir($dataDir)) {
                @mkdir($dataDir, 0775, true);
            }
            $dbPath = $dataDir . '/database.sqlite';
            self::$pdo = new PDO('sqlite:' . $dbPath);
            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$pdo->exec('PRAGMA busy_timeout = 5000');
            self::$pdo->exec('PRAGMA journal_mode = WAL');

            // Ensure core & ebook/telegram tables exist automatically
            self::$pdo->exec('CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL)');
            self::$pdo->exec('CREATE TABLE IF NOT EXISTS posts (id INTEGER PRIMARY KEY, data TEXT NOT NULL)');
            self::$pdo->exec('CREATE TABLE IF NOT EXISTS projects (id INTEGER PRIMARY KEY, data TEXT NOT NULL)');
            self::$pdo->exec('CREATE TABLE IF NOT EXISTS chat (id INTEGER PRIMARY KEY, data TEXT NOT NULL)');
            self::$pdo->exec('CREATE TABLE IF NOT EXISTS books (id INTEGER PRIMARY KEY, data TEXT NOT NULL)');
            self::$pdo->exec('CREATE TABLE IF NOT EXISTS tg_files (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                kind TEXT NOT NULL,
                filename TEXT NOT NULL,
                mime TEXT NOT NULL,
                size INTEGER NOT NULL,
                chunk_size INTEGER NOT NULL,
                chunks_json TEXT NOT NULL,
                created_at INTEGER NOT NULL
            )');
            self::$pdo->exec('CREATE TABLE IF NOT EXISTS tg_upload_sessions (
                token TEXT PRIMARY KEY,
                kind TEXT NOT NULL,
                filename TEXT NOT NULL,
                mime TEXT NOT NULL,
                total_size INTEGER NOT NULL,
                chunk_size INTEGER NOT NULL,
                total_chunks INTEGER NOT NULL,
                chunks_json TEXT NOT NULL,
                created_at INTEGER NOT NULL,
                updated_at INTEGER NOT NULL
            )');
            self::$pdo->exec('CREATE TABLE IF NOT EXISTS tg_path_cache (
                file_id TEXT PRIMARY KEY,
                file_path TEXT NOT NULL,
                expires_at INTEGER NOT NULL
            )');
            self::$pdo->exec('CREATE TABLE IF NOT EXISTS admin_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                created_at TEXT NOT NULL,
                username TEXT NOT NULL,
                category TEXT NOT NULL,
                action TEXT NOT NULL,
                detail TEXT NOT NULL,
                ip TEXT NOT NULL
            )');
        }
    }

    public static function pdo(): PDO
    {
        self::init();
        return self::$pdo;
    }

    private static function logError(string $context, Exception $e): void
    {
        error_log("DataStore::$context Error: " . $e->getMessage() . "\n", 3, dirname(__DIR__, 2) . '/data/error.log');
    }

    public static function read(string $table): array
    {
        self::init();
        try {
            if (in_array($table, self::$settingKeys, true)) {
                $stmt = self::$pdo->prepare("SELECT value FROM settings WHERE key = ?");
                $stmt->execute([$table]);
                $json = $stmt->fetchColumn();
                return $json ? (json_decode($json, true) ?? []) : [];
            }
            self::validateRowTable($table);
            $stmt = self::$pdo->query("SELECT data FROM $table ORDER BY id ASC");
            $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $result = [];
            foreach ($rows as $json) {
                $item = json_decode($json, true);
                if ($item) $result[] = $item;
            }
            return $result;
        } catch (Exception $e) {
            return [];
        }
    }

    public static function write(string $table, array $data): bool
    {
        self::init();
        try {
            self::$pdo->beginTransaction();
            if (in_array($table, self::$settingKeys, true)) {
                $json = json_encode($data, JSON_UNESCAPED_UNICODE);
                $stmt = self::$pdo->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)");
                $stmt->execute([$table, $json]);
            } else {
                self::validateRowTable($table);
                self::$pdo->exec("DELETE FROM $table");
                $stmt = self::$pdo->prepare("INSERT INTO $table (id, data) VALUES (?, ?)");
                foreach ($data as $item) {
                    $json = json_encode($item, JSON_UNESCAPED_UNICODE);
                    $id = $item['id'] ?? null;
                    if ($id !== null) {
                        $stmt->execute([$id, $json]);
                    }
                }
            }
            self::$pdo->commit();
            return true;
        } catch (Exception $e) {
            if (self::$pdo->inTransaction()) {
                self::$pdo->rollBack();
            }
            self::logError('write', $e);
            return false;
        }
    }

    private static function getRowById(string $table, int $id): ?array
    {
        self::init();
        self::validateRowTable($table);
        try {
            $stmt = self::$pdo->prepare("SELECT data FROM $table WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $json = $stmt->fetchColumn();
            if (!$json) return null;
            $item = json_decode($json, true);
            return is_array($item) ? $item : null;
        } catch (Exception $e) {
            return null;
        }
    }

    private static function upsertRow(string $table, int $id, array $item): bool
    {
        self::init();
        self::validateRowTable($table);
        try {
            $json = json_encode($item, JSON_UNESCAPED_UNICODE);
            $stmt = self::$pdo->prepare("INSERT OR REPLACE INTO $table (id, data) VALUES (?, ?)");
            return $stmt->execute([$id, $json]);
        } catch (Exception $e) {
            self::logError('upsertRow', $e);
            return false;
        }
    }

    private static function deleteRow(string $table, int $id): bool
    {
        self::init();
        self::validateRowTable($table);
        try {
            $stmt = self::$pdo->prepare("DELETE FROM $table WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (Exception $e) {
            self::logError('deleteRow', $e);
            return false;
        }
    }

    private static function nextId(string $table): int
    {
        self::init();
        self::validateRowTable($table);
        try {
            $stmt = self::$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM $table");
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            return 1;
        }
    }

    // ── Profile ──────────────────────────────────────────────────────────────
    public static function getProfile(): array
    {
        return self::read('profile');
    }

    public static function saveProfile(array $profile): bool
    {
        return self::write('profile', $profile);
    }

    // ── Projects ─────────────────────────────────────────────────────────────
    public static function getProjects(): array
    {
        return self::read('projects');
    }

    public static function getPinnedProjects(): array
    {
        return array_values(array_filter(self::getProjects(), fn($p) => $p['pinned'] ?? false));
    }

    public static function saveProjects(array $projects): bool
    {
        return self::write('projects', $projects);
    }

    public static function getProjectById(int $id): ?array
    {
        return self::getRowById('projects', $id);
    }

    public static function getProjectBySlug(string $slug): ?array
    {
        foreach (self::getProjects() as $p) {
            if (($p['slug'] ?? '') === $slug) return $p;
        }
        return null;
    }

    public static function saveProject(array $project): bool
    {
        $id = (int)($project['id'] ?? self::nextProjectId());
        $project['id'] = $id;
        return self::upsertRow('projects', $id, $project);
    }

    public static function deleteProject(int $id): bool
    {
        return self::deleteRow('projects', $id);
    }

    public static function nextProjectId(): int
    {
        return self::nextId('projects');
    }

    // ── Posts ─────────────────────────────────────────────────────────────────
    public static function getPosts(bool $onlyPublished = true): array
    {
        $all = self::read('posts');
        if ($onlyPublished) {
            $all = array_values(array_filter($all, fn($p) => $p['published'] ?? false));
        }
        usort($all, fn($a, $b) => strcmp($b['date'], $a['date']));
        return $all;
    }

    public static function getPostById(int $id): ?array
    {
        return self::getRowById('posts', $id);
    }

    public static function getPostBySlug(string $slug): ?array
    {
        foreach (self::read('posts') as $p) {
            if (($p['slug'] ?? '') === $slug) return $p;
        }
        return null;
    }

    public static function savePost(array $post): bool
    {
        $id = (int)($post['id'] ?? self::nextPostId());
        $post['id'] = $id;
        return self::upsertRow('posts', $id, $post);
    }

    public static function deletePost(int $id): bool
    {
        return self::deleteRow('posts', $id);
    }

    public static function nextPostId(): int
    {
        return self::nextId('posts');
    }

    // ── Chat ─────────────────────────────────────────────────────────────────
    public static function getChat(): array
    {
        return self::read('chat');
    }

    public static function addChatMessage(array $msg): bool
    {
        self::init();
        try {
            self::$pdo->exec('BEGIN IMMEDIATE');
            $nextId = (int)self::$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM chat")->fetchColumn();
            $msg['id']   = $nextId;
            $msg['time'] = date('Y-m-d H:i');
            $json = json_encode($msg, JSON_UNESCAPED_UNICODE);
            $stmt = self::$pdo->prepare("INSERT INTO chat (id, data) VALUES (?, ?)");
            $stmt->execute([$nextId, $json]);
            self::$pdo->exec('COMMIT');
            return true;
        } catch (Exception $e) {
            try { self::$pdo->exec('ROLLBACK'); } catch (Exception) {}
            self::logError('addChatMessage', $e);
            return false;
        }
    }

    public static function deleteChatMessage(int $id): bool
    {
        return self::deleteRow('chat', $id);
    }

    public static function deleteChatSession(string $clientId): bool
    {
        self::init();
        try {
            $stmt = self::$pdo->query("SELECT id, data FROM chat");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $idsToDelete = [];
            foreach ($rows as $row) {
                $item = json_decode($row['data'], true);
                $cid  = is_array($item) ? ($item['client_id'] ?? 'unknown') : 'unknown';
                if ($cid === $clientId) {
                    $idsToDelete[] = (int)$row['id'];
                }
            }
            if (empty($idsToDelete)) {
                return true;
            }
            self::$pdo->beginTransaction();
            $del = self::$pdo->prepare("DELETE FROM chat WHERE id = ?");
            foreach ($idsToDelete as $id) {
                $del->execute([$id]);
            }
            self::$pdo->commit();
            return true;
        } catch (Exception $e) {
            if (self::$pdo->inTransaction()) {
                self::$pdo->rollBack();
            }
            self::logError('deleteChatSession', $e);
            return false;
        }
    }

    // ── Admin auth ────────────────────────────────────────────────────────────
    public static function getAdmin(): array
    {
        return self::read('admin');
    }

    public static function verifyAdmin(string $username, string $password): bool
    {
        $admin = self::getAdmin();
        if (($admin['username'] ?? '') !== $username) return false;
        return password_verify($password, $admin['password_hash'] ?? '');
    }

    // ── Books (/ebook) ───────────────────────────────────────────────────────
    public static function getBooks(bool $onlyPublished = true): array
    {
        $all = self::read('books');
        if ($onlyPublished) {
            $all = array_values(array_filter($all, fn($b) => $b['published'] ?? false));
        }
        usort($all, function (array $a, array $b): int {
            $da = ($a['finished_date'] ?? '') ?: ($a['updated_at'] ?? '');
            $db = ($b['finished_date'] ?? '') ?: ($b['updated_at'] ?? '');
            if ($da !== $db) {
                return strcmp($db, $da);
            }
            return ((int)($b['id'] ?? 0)) <=> ((int)($a['id'] ?? 0));
        });
        return $all;
    }

    public static function getBookById(int $id): ?array
    {
        return self::getRowById('books', $id);
    }

    public static function getBookBySlug(string $slug): ?array
    {
        foreach (self::read('books') as $b) {
            if (($b['slug'] ?? '') === $slug) return $b;
        }
        return null;
    }

    public static function saveBook(array $book): bool
    {
        $id = (int)($book['id'] ?? self::nextBookId());
        $book['id'] = $id;
        $book['updated_at'] = date('Y-m-d H:i:s');
        return self::upsertRow('books', $id, $book);
    }

    public static function deleteBook(int $id): bool
    {
        return self::deleteRow('books', $id);
    }

    public static function nextBookId(): int
    {
        return self::nextId('books');
    }

    // ── Telegram Settings & Stored Files ─────────────────────────────────────
    public static function getTelegramConfig(): array
    {
        $cfg = self::read('telegram');
        return array_merge([
            'bot_token'        => '',
            'api_base_url'     => '',
            'chat_id'          => '',
            'cover_thread_id'  => 0,
            'file_thread_id'   => 0,
            'backup_thread_id' => 0,
            'auto_backup'      => true,
            'last_backup_at'   => '',
        ], is_array($cfg) ? $cfg : []);
    }

    public static function saveTelegramConfig(array $cfg): bool
    {
        $current = self::getTelegramConfig();
        $merged  = array_merge($current, $cfg);
        return self::write('telegram', $merged);
    }

    public static function getTgFile(int $id): ?array
    {
        if ($id <= 0) return null;
        self::init();
        try {
            $stmt = self::$pdo->prepare('SELECT * FROM tg_files WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) return null;
            $row['id']         = (int)$row['id'];
            $row['size']       = (int)$row['size'];
            $row['chunk_size'] = (int)$row['chunk_size'];
            $row['created_at'] = (int)$row['created_at'];
            $row['chunks']     = json_decode($row['chunks_json'], true) ?: [];
            return $row;
        } catch (Exception $e) {
            return null;
        }
    }

    public static function getTgFilesStats(): array
    {
        self::init();
        try {
            $row = self::$pdo->query('SELECT COUNT(*) AS cnt, COALESCE(SUM(size), 0) AS total_bytes FROM tg_files')->fetch(PDO::FETCH_ASSOC);
            return [
                'count'       => (int)($row['cnt'] ?? 0),
                'total_bytes' => (int)($row['total_bytes'] ?? 0),
            ];
        } catch (Exception $e) {
            return ['count' => 0, 'total_bytes' => 0];
        }
    }

    // ── Admin Audit Logs (capped at 500 rows to keep SQLite/eMMC tiny) ───────
    public const MAX_ADMIN_LOGS = 500;

    private static function clientIp(): string
    {
        $candidates = [
            $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
            explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0],
            $_SERVER['REMOTE_ADDR'] ?? '',
        ];
        foreach ($candidates as $raw) {
            $ip = trim((string)$raw);
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
        return 'unknown';
    }

    public static function logAdminAction(string $category, string $action, string $detail = '', ?string $username = null): void
    {
        self::init();
        try {
            $user = trim((string)($username ?? (class_exists('Auth') ? Auth::user() : '')));
            if ($user === '') $user = 'admin';
            $cleanDetail = mb_substr(trim(preg_replace('/\s+/', ' ', $detail) ?? ''), 0, 200, 'UTF-8');

            $stmt = self::$pdo->prepare(
                'INSERT INTO admin_logs (created_at, username, category, action, detail, ip) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                date('Y-m-d H:i:s'),
                mb_substr($user, 0, 50, 'UTF-8'),
                mb_substr(trim($category), 0, 30, 'UTF-8'),
                mb_substr(trim($action), 0, 60, 'UTF-8'),
                $cleanDetail,
                self::clientIp(),
            ]);

            // Keep only the newest MAX_ADMIN_LOGS entries
            self::$pdo->exec(
                'DELETE FROM admin_logs WHERE id NOT IN (SELECT id FROM admin_logs ORDER BY id DESC LIMIT ' . (int)self::MAX_ADMIN_LOGS . ')'
            );
        } catch (Exception $e) {
            // Never block admin actions if logging fails
        }
    }

    public static function getAdminLogs(int $limit = 300): array
    {
        self::init();
        $limit = max(1, min(self::MAX_ADMIN_LOGS, $limit));
        try {
            $stmt = self::$pdo->prepare('SELECT * FROM admin_logs ORDER BY id DESC LIMIT ?');
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }

    public static function clearAdminLogs(): bool
    {
        self::init();
        try {
            self::$pdo->exec('DELETE FROM admin_logs');
            return true;
        } catch (Exception $e) {
            self::logError('clearAdminLogs', $e);
            return false;
        }
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $val = (float)$bytes;
        while ($val >= 1024 && $i < count($units) - 1) {
            $val /= 1024;
            $i++;
        }
        return ($i === 0 ? (string)(int)$val : number_format($val, $val >= 100 ? 0 : 1)) . ' ' . $units[$i];
    }
}
