<?php
/**
 * DataStore – Flat-file JSON data access layer.
 * All reads/writes to the /data directory go through here.
 */
class DataStore
{
    private static ?PDO $pdo = null;

    /** Allowed table / settings-key names – prevents SQL injection via $table */
    private static array $allowedTables = ['posts', 'projects', 'chat', 'profile', 'admin'];

    private static function validateTable(string $table): void
    {
        if (!in_array($table, self::$allowedTables, true)) {
            throw new \InvalidArgumentException("Invalid table name: $table");
        }
    }

    public static function init(): void
    {
        if (self::$pdo === null) {
            $dbPath = dirname(__DIR__, 2) . '/data/database.sqlite';
            self::$pdo = new PDO('sqlite:' . $dbPath);
            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }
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
            self::validateTable($table);
            $stmt = self::$pdo->query("SELECT data FROM $table");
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
                self::validateTable($table);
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
            self::$pdo->rollBack();
            error_log("DataStore::write Error: " . $e->getMessage() . "\n", 3, dirname(__DIR__, 2) . '/data/error.log');
            return false;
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
        foreach (self::getProjects() as $p) {
            if (($p['id'] ?? 0) === $id) return $p;
        }
        return null;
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
        $projects = self::read('projects');
        $found = false;
        foreach ($projects as &$p) {
            if ($p['id'] === $project['id']) { $p = $project; $found = true; break; }
        }
        if (!$found) $projects[] = $project;
        return self::write('projects', array_values($projects));
    }

    public static function deleteProject(int $id): bool
    {
        $projects = array_values(array_filter(self::read('projects'), fn($p) => $p['id'] !== $id));
        return self::write('projects', $projects);
    }

    public static function nextProjectId(): int
    {
        $projects = self::read('projects');
        if (empty($projects)) return 1;
        return max(array_column($projects, 'id')) + 1;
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
        foreach (self::read('posts') as $p) {
            if (($p['id'] ?? 0) === $id) return $p;
        }
        return null;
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
        $posts = self::read('posts');
        $found = false;
        foreach ($posts as &$p) {
            if ($p['id'] === $post['id']) { $p = $post; $found = true; break; }
        }
        if (!$found) $posts[] = $post;
        return self::write('posts', array_values($posts));
    }

    public static function deletePost(int $id): bool
    {
        $posts = array_values(array_filter(self::read('posts'), fn($p) => $p['id'] !== $id));
        return self::write('posts', $posts);
    }

    public static function nextPostId(): int
    {
        $posts = self::read('posts');
        if (empty($posts)) return 1;
        return max(array_column($posts, 'id')) + 1;
    }

    // ── Chat ─────────────────────────────────────────────────────────────────
    public static function getChat(): array
    {
        return self::read('chat');
    }

    public static function addChatMessage(array $msg): bool
    {
        $chat = self::read('chat');
        $msg['id'] = empty($chat) ? 1 : (max(array_column($chat, 'id')) + 1);
        $msg['time'] = date('Y-m-d H:i');
        $chat[] = $msg;
        return self::write('chat', $chat);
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
