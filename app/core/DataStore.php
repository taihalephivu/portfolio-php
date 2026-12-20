<?php
/**
 * DataStore – SQLite-backed JSON data access layer.
 * All reads/writes to data/database.sqlite go through here.
 */
class DataStore
{
    private static ?PDO $pdo = null;

    /** Allowed row-based table names – prevents SQL injection via $table */
    private static array $rowTables = ['posts', 'projects', 'chat'];

    private static function validateRowTable(string $table): void
    {
        if (!in_array($table, self::$rowTables, true)) {
            throw new \InvalidArgumentException("Invalid table name: $table");
        }
    }

    public static function init(): void
    {
        if (self::$pdo === null) {
            $dbPath = dirname(__DIR__, 2) . '/data/database.sqlite';
            self::$pdo = new PDO('sqlite:' . $dbPath);
            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$pdo->exec('PRAGMA busy_timeout = 5000');
            self::$pdo->exec('PRAGMA journal_mode = WAL');
        }
    }

    private static function logError(string $context, Exception $e): void
    {
        error_log("DataStore::$context Error: " . $e->getMessage() . "\n", 3, dirname(__DIR__, 2) . '/data/error.log');
    }

    public static function read(string $table): array
    {
        self::init();
        try {
            if ($table === 'profile' || $table === 'admin') {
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
            if ($table === 'profile' || $table === 'admin') {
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
}
