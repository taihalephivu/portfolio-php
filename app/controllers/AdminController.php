<?php
// Note: BaseController, DataStore, Auth, and TelegramStorage are required by index.php
require_once __DIR__ . '/../core/TelegramQueue.php';

class AdminController extends BaseController
{
    // ─── Login / Logout ───────────────────────────────────────────────────────
    private const LOGIN_MAX_ATTEMPTS = 5;
    private const LOGIN_WINDOW_SEC   = 600; // 10 minutes

    private function loginThrottleFile(string $ip): string
    {
        return rtrim(sys_get_temp_dir(), '/\\') . '/hungtech_login_' . sha1($ip) . '.json';
    }

    private function getLoginFailures(string $ip): array
    {
        $file = $this->loginThrottleFile($ip);
        if (!is_file($file)) return [];
        $raw = @file_get_contents($file);
        $arr = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($arr)) return [];
        $cutoff = time() - self::LOGIN_WINDOW_SEC;
        return array_values(array_filter(array_map('intval', $arr), fn($ts) => $ts > $cutoff));
    }

    private function recordLoginFailure(string $ip): void
    {
        $fails   = $this->getLoginFailures($ip);
        $fails[] = time();
        @file_put_contents($this->loginThrottleFile($ip), json_encode($fails), LOCK_EX);
    }

    private function clearLoginFailures(string $ip): void
    {
        $file = $this->loginThrottleFile($ip);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public function login(): void
    {
        if (Auth::isLoggedIn()) { $this->redirect('admin'); }
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $ip    = DataStore::clientIp();
            $fails = $this->getLoginFailures($ip);

            if (!Auth::verifyCsrf()) {
                $error = $this->lang === 'vi'
                    ? 'Phiên làm việc không hợp lệ, vui lòng thử lại.'
                    : 'Invalid session token, please try again.';
            } elseif (count($fails) >= self::LOGIN_MAX_ATTEMPTS) {
                $waitMin = max(1, (int)ceil((min($fails) + self::LOGIN_WINDOW_SEC - time()) / 60));
                $error = $this->lang === 'vi'
                    ? "Quá nhiều lần đăng nhập sai. Vui lòng thử lại sau {$waitMin} phút."
                    : "Too many failed attempts. Please try again in {$waitMin} minute(s).";
            } else {
                $u = trim($_POST['username'] ?? '');
                $p = $_POST['password'] ?? '';
                if (DataStore::verifyAdmin($u, $p)) {
                    $this->clearLoginFailures($ip);
                    Auth::login($u);
                    DataStore::logAdminAction('auth', 'Đăng nhập', 'Đăng nhập thành công', $u);
                    $this->redirect('admin');
                } else {
                    $this->recordLoginFailure($ip);
                    $safeUser = mb_substr($u !== '' ? $u : '(trống)', 0, 40, 'UTF-8');
                    DataStore::logAdminAction('auth', 'Đăng nhập lỗi', 'Sai thông tin: ' . $safeUser, $safeUser);
                    $error = $this->lang === 'vi'
                        ? 'Tên hoặc mật khẩu không đúng.'
                        : 'Invalid username or password.';
                }
            }
        }
        $this->render('admin/login', compact('error'));
    }

    public function logout(): void
    {
        if (Auth::isLoggedIn()) {
            DataStore::logAdminAction('auth', 'Đăng xuất', 'Đăng xuất khỏi admin', Auth::user());
        }
        Auth::logout();
        $this->redirect('admin/login');
    }

    // ─── Admin dispatcher ─────────────────────────────────────────────────────
    public function dispatch(string $path): void
    {
        $method = $_SERVER['REQUEST_METHOD'];

        match(true) {
            $path === '/' || $path === ''       => $this->dashboard(),
            $path === '/posts'                  => $this->postsList(),
            $path === '/posts/new'              => $this->postForm(null),
            (bool)preg_match('#^/posts/(\d+)/edit$#', $path, $m) => $this->postForm((int)$m[1]),
            (bool)preg_match('#^/posts/(\d+)/delete$#', $path, $m) => $this->deletePost((int)$m[1]),
            $path === '/profile'                => $this->profileForm(),
            $path === '/chat'                   => $this->chat(),
            $path === '/chat/delete-session'    => $this->deleteChatSession(),
            (bool)preg_match('#^/chat/message/(\d+)/delete$#', $path, $m) => $this->deleteChatMessage((int)$m[1]),
            $path === '/projects'               => $this->projectsList(),
            $path === '/projects/new'           => $this->projectForm(null),
            (bool)preg_match('#^/projects/(\d+)/edit$#', $path, $m) => $this->projectForm((int)$m[1]),
            (bool)preg_match('#^/projects/(\d+)/delete$#', $path, $m) => $this->deleteProject((int)$m[1]),
            $path === '/books'                  => $this->booksList(),
            $path === '/books/preflight'        => $this->bookPreflight(),
            $path === '/books/new'              => $this->bookForm(null),
            (bool)preg_match('#^/books/(\d+)/edit$#', $path, $m)         => $this->bookForm((int)$m[1]),
            (bool)preg_match('#^/books/(\d+)/attach-media$#', $path, $m) => $this->bookAttachMedia((int)$m[1]),
            (bool)preg_match('#^/books/(\d+)/delete$#', $path, $m)       => $this->deleteBook((int)$m[1]),
            $path === '/telegram'               => $this->telegramSettings(),
            $path === '/telegram/discover'      => $this->telegramDiscover(),
            $path === '/telegram/test'          => $this->telegramTest(),
            $path === '/telegram/backup'        => $this->telegramBackup(),
            $path === '/telegram/cleanup'       => $this->telegramCleanup(),
            $path === '/telegram/upload-cover'    => $this->telegramUploadCover(),
            $path === '/telegram/upload-init'     => $this->telegramUploadInit(),
            $path === '/telegram/upload-status'   => $this->telegramUploadStatus(),
            $path === '/telegram/upload-chunk'    => $this->telegramUploadChunk(),
            $path === '/telegram/upload-complete' => $this->telegramUploadComplete(),
            $path === '/telegram/upload-abort'    => $this->telegramUploadAbort(),
            $path === '/logs'                     => $this->logsList(),
            $path === '/logs/clear'               => $this->clearLogs(),
            default                               => $this->dashboard(),
        };
    }

    // ─── Dashboard ───────────────────────────────────────────────────────────
    private function dashboard(): void
    {
        $posts    = DataStore::getPosts(false);
        $projects = DataStore::getProjects();
        $books    = DataStore::getBooks(false);
        $profile  = DataStore::getProfile();
        $chat     = DataStore::getChat();
        $this->render('admin/layout', [
            'content'  => 'admin/dashboard',
            'posts'    => $posts,
            'projects' => $projects,
            'books'    => $books,
            'profile'  => $profile,
            'chat'     => $chat,
        ]);
    }

    // ─── Posts ────────────────────────────────────────────────────────────────
    private function postsList(): void
    {
        $posts = DataStore::getPosts(false);
        $this->render('admin/layout', ['content' => 'admin/posts-list', 'posts' => $posts]);
    }

    private function postForm(?int $id): void
    {
        $post = $id ? DataStore::getPostById($id) : null;
        $success = !empty($_GET['success']) ? ($this->lang === 'vi' ? 'Đã lưu bài viết thành công!' : 'Post saved successfully!') : '';
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Auth::verifyCsrf()) {
                $error = $this->lang === 'vi' ? 'Phiên làm việc không hợp lệ (CSRF).' : 'Invalid CSRF token.';
            } else {
                $title_vi   = trim($_POST['title_vi']   ?? '');
                $title_en   = trim($_POST['title_en']   ?? '');
                $summary_vi = trim($_POST['summary_vi'] ?? '');
                $summary_en = trim($_POST['summary_en'] ?? '');
                $content_vi = $_POST['content_vi'] ?? '';
                $content_en = $_POST['content_en'] ?? '';
                $slug       = trim($_POST['slug']   ?? '');
                $tags_raw   = trim($_POST['tags']   ?? '');
                $image      = trim($_POST['image']  ?? '');
                $imageMediaId = $this->syncImageMediaId($image, (int)($_POST['image_media_id'] ?? 0));
                $published  = isset($_POST['published']);
                $date       = trim($_POST['date']   ?? date('Y-m-d'));

                if ($title_vi && $slug) {
                    $oldMediaIds = $post ? $this->collectPostMediaIds($post) : [];
                    $tags = array_values(array_filter(array_map('trim', explode(',', $tags_raw))));
                    $newPost = [
                        'id'             => $id ?? DataStore::nextPostId(),
                        'slug'           => $slug,
                        'title'          => ['vi' => $title_vi, 'en' => $title_en],
                        'summary'        => ['vi' => $summary_vi, 'en' => $summary_en],
                        'content'        => ['vi' => $content_vi, 'en' => $content_en],
                        'date'           => $date,
                        'tags'           => $tags,
                        'image'          => $image,
                        'image_media_id' => $imageMediaId,
                        'published'      => $published,
                        'author'         => 'Hưng',
                    ];
                    if (DataStore::savePost($newPost)) {
                        $newMediaIds = $this->collectPostMediaIds($newPost);
                        foreach (array_diff($oldMediaIds, $newMediaIds) as $removedId) {
                            $this->deleteTgFileIfUnused($removedId);
                        }
                        DataStore::logAdminAction('post', $id ? 'Sửa bài viết' : 'Thêm bài viết', $title_vi . ' (/' . $slug . ')');
                        if (!$id) {
                            $this->redirect('admin/posts/' . $newPost['id'] . '/edit?success=1');
                            return;
                        }
                        $post = $newPost;
                        $success = $this->lang === 'vi' ? 'Đã lưu bài viết thành công!' : 'Post saved successfully!';
                    } else {
                        $error = $this->lang === 'vi' ? 'Lỗi khi lưu vào cơ sở dữ liệu.' : 'Database save error.';
                    }
                } else {
                    $error = $this->lang === 'vi' ? 'Vui lòng điền tiêu đề và slug.' : 'Please fill in title and slug.';
                }
            }
        }
        $coverMedia   = !empty($post['image_media_id']) ? DataStore::getTgFile((int)$post['image_media_id']) : null;
        $tgConfigured = TelegramStorage::isConfigured();
        $this->render('admin/layout', [
            'content'      => 'admin/post-form',
            'post'         => $post,
            'coverMedia'   => $coverMedia,
            'tgConfigured' => $tgConfigured,
            'success'      => $success,
            'error'        => $error,
        ]);
    }

    private function deletePost(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::verifyCsrf()) {
            http_response_code(403);
            $this->redirect('admin/posts');
        }
        $existing = DataStore::getPostById($id);
        $mediaIds = $existing ? $this->collectPostMediaIds($existing) : [];
        DataStore::deletePost($id);
        foreach ($mediaIds as $mid) {
            $this->deleteTgFileIfUnused($mid);
        }
        if ($existing) {
            DataStore::logAdminAction('post', 'Xóa bài viết', ($existing['title']['vi'] ?? ('#' . $id)));
        }
        $this->redirect('admin/posts');
    }

    // ─── Profile ─────────────────────────────────────────────────────────────
    private function profileForm(): void
    {
        $profile = DataStore::getProfile();
        $success = $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Auth::verifyCsrf()) {
                $error = $this->lang === 'vi' ? 'Phiên làm việc không hợp lệ (CSRF).' : 'Invalid CSRF token.';
            } else {
                $profile['name']    = trim($_POST['name']    ?? $profile['name']);
                $profile['name_en'] = trim($_POST['name_en'] ?? $profile['name_en']);
                $profile['title']['vi'] = trim($_POST['title_vi'] ?? '');
                $profile['title']['en'] = trim($_POST['title_en'] ?? '');
                $profile['bio']['vi']   = trim($_POST['bio_vi']   ?? '');
                $profile['bio']['en']   = trim($_POST['bio_en']   ?? '');
                $profile['email']  = trim($_POST['email']  ?? $profile['email']);
                $profile['social']['github']   = trim($_POST['github']   ?? '');
                $profile['social']['linkedin'] = trim($_POST['linkedin'] ?? '');
                $profile['social']['facebook'] = trim($_POST['facebook'] ?? '');
                $profile['social']['telegram'] = trim($_POST['telegram'] ?? '');

                // ── Experiences VI ──
                $rawExpVI = $_POST['experiences_vi'] ?? [];
                $expVI = [];
                foreach ($rawExpVI as $e) {
                    $title = trim($e['title'] ?? '');
                    if ($title !== '') {
                        $expVI[] = [
                            'type'    => in_array($e['type'] ?? '', ['education', 'work']) ? $e['type'] : 'work',
                            'title'   => $title,
                            'company' => trim($e['company'] ?? ''),
                            'period'  => trim($e['period']  ?? ''),
                            'desc'    => trim($e['desc']    ?? ''),
                        ];
                    }
                }
                $profile['experiences']['vi'] = $expVI;

                // ── Experiences EN ──
                $rawExpEN = $_POST['experiences_en'] ?? [];
                $expEN = [];
                foreach ($rawExpEN as $e) {
                    $title = trim($e['title'] ?? '');
                    if ($title !== '') {
                        $expEN[] = [
                            'type'    => in_array($e['type'] ?? '', ['education', 'work']) ? $e['type'] : 'work',
                            'title'   => $title,
                            'company' => trim($e['company'] ?? ''),
                            'period'  => trim($e['period']  ?? ''),
                            'desc'    => trim($e['desc']    ?? ''),
                        ];
                    }
                }
                $profile['experiences']['en'] = $expEN;

                DataStore::saveProfile($profile);
                DataStore::logAdminAction('profile', 'Cập nhật hồ sơ', 'Cập nhật thông tin hồ sơ / CV');
                $success = $this->lang === 'vi' ? 'Đã cập nhật hồ sơ!' : 'Profile updated!';
            }
        }
        $this->render('admin/layout', ['content' => 'admin/profile-form', 'profile' => $profile, 'success' => $success, 'error' => $error]);
    }

    // ─── Chat ─────────────────────────────────────────────────────────────────
    private function chat(): void
    {
        $allMessages = DataStore::getChat();
        
        $sessions = [];
        foreach ($allMessages as $m) {
            $c = $m['client_id'] ?? 'unknown';
            if (!isset($sessions[$c])) {
                $sessions[$c] = [
                    'client_id' => $c,
                    'name' => $m['name'],
                    'last_msg' => $m['message'],
                    'last_time' => $m['time'],
                    'messages' => []
                ];
            } else {
                if (!($m['is_admin'] ?? false)) {
                    $sessions[$c]['name'] = $m['name'];
                }
                $sessions[$c]['last_msg'] = $m['message'];
                $sessions[$c]['last_time'] = $m['time'];
            }
            $sessions[$c]['messages'][] = $m;
        }

        uasort($sessions, function($a, $b) {
            return strcmp($b['last_time'], $a['last_time']);
        });

        $activeClient = $_GET['client_id'] ?? array_key_first($sessions);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Auth::verifyCsrf()) {
                http_response_code(403);
                $this->redirect('admin/chat');
            }
            $msg = trim($_POST['message'] ?? '');
            $replyTo = trim($_POST['client_id'] ?? '');
            if ($msg && $replyTo) {
                DataStore::addChatMessage(['name' => 'Admin', 'message' => $msg, 'is_admin' => true, 'client_id' => $replyTo]);
                DataStore::logAdminAction('chat', 'Trả lời chat', 'Phiên: ' . $replyTo . ' — ' . mb_substr($msg, 0, 80, 'UTF-8'));
                $this->redirect('admin/chat?client_id=' . urlencode($replyTo));
            }
            $this->redirect('admin/chat');
        }

        $activeMessages = $activeClient && isset($sessions[$activeClient]) ? $sessions[$activeClient]['messages'] : [];

        $this->render('admin/layout', ['content' => 'admin/chat', 'sessions' => $sessions, 'activeClient' => $activeClient, 'messages' => $activeMessages]);
    }

    private function deleteChatSession(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::verifyCsrf()) {
            http_response_code(403);
            $this->redirect('admin/chat');
        }
        $clientId = trim($_POST['client_id'] ?? '');
        if ($clientId !== '') {
            DataStore::deleteChatSession($clientId);
            DataStore::logAdminAction('chat', 'Xóa đoạn chat', 'Phiên: ' . $clientId);
        }
        $this->redirect('admin/chat');
    }

    private function deleteChatMessage(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::verifyCsrf()) {
            http_response_code(403);
            $this->redirect('admin/chat');
        }
        $clientId = trim($_POST['client_id'] ?? '');
        DataStore::deleteChatMessage($id);
        DataStore::logAdminAction('chat', 'Xóa tin nhắn', 'ID #' . $id . ($clientId !== '' ? ' (' . $clientId . ')' : ''));
        if ($clientId !== '') {
            $this->redirect('admin/chat?client_id=' . urlencode($clientId));
        }
        $this->redirect('admin/chat');
    }

    // ─── Projects ─────────────────────────────────────────────────────────────
    private function projectsList(): void
    {
        $projects = DataStore::getProjects();
        $this->render('admin/layout', ['content' => 'admin/projects-list', 'projects' => $projects]);
    }

    private function projectForm(?int $id): void
    {
        $project = $id ? DataStore::getProjectById($id) : null;
        $success = !empty($_GET['success']) ? ($this->lang === 'vi' ? 'Đã lưu dự án thành công!' : 'Project saved successfully!') : '';
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Auth::verifyCsrf()) {
                $error = $this->lang === 'vi' ? 'Phiên làm việc không hợp lệ (CSRF).' : 'Invalid CSRF token.';
            } else {
                $title_vi     = trim($_POST['title_vi']     ?? '');
                $title_en     = trim($_POST['title_en']     ?? '');
                $category_vi  = trim($_POST['category_vi']  ?? '');
                $category_en  = trim($_POST['category_en']  ?? '');
                $desc_vi      = trim($_POST['desc_vi']      ?? '');
                $desc_en      = trim($_POST['desc_en']      ?? '');
                $slug         = trim($_POST['slug']         ?? '');
                $tags_raw     = trim($_POST['tags']         ?? '');
                $image        = trim($_POST['image']        ?? '');
                $imageMediaId = $this->syncImageMediaId($image, (int)($_POST['image_media_id'] ?? 0));
                $demo         = trim($_POST['demo']         ?? '');
                $repo         = trim($_POST['repo']         ?? '');
                $pinned       = isset($_POST['pinned']);

                if ($title_vi && $slug) {
                    $oldMediaId = $project ? $this->syncImageMediaId((string)($project['image'] ?? ''), (int)($project['image_media_id'] ?? 0)) : 0;
                    $tags = array_filter(array_map('trim', explode(',', $tags_raw)));
                    $newProject = [
                        'id'             => $id ?? DataStore::nextProjectId(),
                        'slug'           => $slug,
                        'title'          => ['vi' => $title_vi, 'en' => $title_en],
                        'category'       => ['vi' => $category_vi, 'en' => $category_en],
                        'desc'           => ['vi' => $desc_vi, 'en' => $desc_en],
                        'tags'           => array_values($tags),
                        'image'          => $image,
                        'image_media_id' => $imageMediaId,
                        'demo'           => $demo,
                        'repo'           => $repo,
                        'pinned'         => $pinned,
                    ];
                    if (DataStore::saveProject($newProject)) {
                        if ($oldMediaId > 0 && $oldMediaId !== $imageMediaId) {
                            $this->deleteTgFileIfUnused($oldMediaId);
                        }
                        DataStore::logAdminAction('project', $id ? 'Sửa dự án' : 'Thêm dự án', $title_vi . ' (/' . $slug . ')');
                        if (!$id) {
                            $this->redirect('admin/projects/' . $newProject['id'] . '/edit?success=1');
                            return;
                        }
                        $project = $newProject;
                        $success = $this->lang === 'vi' ? 'Đã lưu dự án thành công!' : 'Project saved successfully!';
                    } else {
                        $error = $this->lang === 'vi' ? 'Lỗi khi lưu vào cơ sở dữ liệu.' : 'Database save error.';
                    }
                } else {
                    $error = $this->lang === 'vi' ? 'Vui lòng điền tiêu đề và slug.' : 'Please fill in title and slug.';
                }
            }
        }
        $coverMedia   = !empty($project['image_media_id']) ? DataStore::getTgFile((int)$project['image_media_id']) : null;
        $tgConfigured = TelegramStorage::isConfigured();
        $this->render('admin/layout', [
            'content'      => 'admin/project-form',
            'project'      => $project,
            'coverMedia'   => $coverMedia,
            'tgConfigured' => $tgConfigured,
            'success'      => $success,
            'error'        => $error,
        ]);
    }

    private function deleteProject(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::verifyCsrf()) {
            http_response_code(403);
            $this->redirect('admin/projects');
        }
        $existing = DataStore::getProjectById($id);
        $oldMediaId = $existing ? $this->syncImageMediaId((string)($existing['image'] ?? ''), (int)($existing['image_media_id'] ?? 0)) : 0;
        DataStore::deleteProject($id);
        if ($oldMediaId > 0) {
            $this->deleteTgFileIfUnused($oldMediaId);
        }
        if ($existing) {
            DataStore::logAdminAction('project', 'Xóa dự án', ($existing['title']['vi'] ?? ('#' . $id)));
        }
        $this->redirect('admin/projects');
    }

    // ─── Books (/ebook) ───────────────────────────────────────────────────────
    private function booksList(): void
    {
        $books = DataStore::getBooks(false);
        $tgConfigured = TelegramStorage::isConfigured();
        $this->render('admin/layout', [
            'content'      => 'admin/books-list',
            'books'        => $books,
            'tgConfigured' => $tgConfigured,
        ]);
    }

    private function bookPreflight(): void
    {
        $body          = $this->requireJsonPost();
        $id            = max(0, (int)($body['id'] ?? 0));
        $title         = trim((string)($body['title'] ?? ''));
        $slug          = trim((string)($body['slug'] ?? ''));
        $needsTelegram = !empty($body['needs_telegram']);

        if ($title === '' || $slug === '') {
            $this->json([
                'ok'    => false,
                'error' => $this->lang === 'vi' ? 'Vui lòng điền Tên sách và Slug (URL).' : 'Please enter book title and slug.',
            ], 400);
        }

        $dup = DataStore::getBookBySlug($slug);
        if ($dup && (int)($dup['id'] ?? 0) !== $id) {
            $this->json([
                'ok'    => false,
                'error' => $this->lang === 'vi' ? 'Slug này đã được dùng cho cuốn sách khác.' : 'This slug is already used by another book.',
            ], 400);
        }

        if ($needsTelegram && !TelegramStorage::isConfigured()) {
            $this->json([
                'ok'    => false,
                'error' => $this->lang === 'vi'
                    ? 'Chưa cấu hình Bot Token & Group Chat ID trong mục Telegram Cloud nên chưa thể tải file lên.'
                    : 'Telegram Cloud is not configured yet.',
            ], 400);
        }

        $this->json(['ok' => true]);
    }

    private function bookForm(?int $id): void
    {
        $book    = $id ? DataStore::getBookById($id) : null;
        $success = !empty($_GET['success'])
            ? ($this->lang === 'vi' ? 'Lưu sách thành công!' : 'Book saved successfully!')
            : '';
        $error   = '';
        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
            if (!Auth::verifyCsrf($csrfToken)) {
                $error = $this->lang === 'vi' ? 'Phiên làm việc không hợp lệ (CSRF).' : 'Invalid CSRF token.';
            } else {
                $title        = trim($_POST['title']         ?? '');
                $author       = trim($_POST['author']        ?? '');
                $slug         = trim($_POST['slug']          ?? '');
                $category     = trim($_POST['category']      ?? '');
                $status       = $_POST['status']             ?? 'finished';
                $status       = in_array($status, ['finished', 'reading', 'want'], true) ? $status : 'finished';
                $rating       = max(0, min(5, (int)($_POST['rating'] ?? 0)));
                $pages        = max(0, (int)($_POST['pages'] ?? 0));
                $finishedDate = trim($_POST['finished_date'] ?? '');
                $coverTone    = trim($_POST['cover_tone']    ?? 'sand');
                $coverTone    = in_array($coverTone, ['sand', 'sage', 'slate', 'clay', 'ink', 'plum'], true) ? $coverTone : 'sand';
                $coverMediaId = max(0, (int)($_POST['cover_media_id'] ?? 0));
                $coverUrl     = trim($_POST['cover_url']     ?? '');
                $bookFileId   = max(0, (int)($_POST['book_file_id']   ?? 0));
                $summary      = trim($_POST['summary']       ?? '');
                $quote        = trim($_POST['quote']         ?? '');
                $hlRaw        = (string)($_POST['highlights'] ?? '');
                $content      = (string)($_POST['content']    ?? '');
                $published    = isset($_POST['published']);

                $highlights = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $hlRaw) ?: [])));

                if ($title === '' || $slug === '') {
                    $error = $this->lang === 'vi' ? 'Vui lòng điền Tên sách và Slug (URL).' : 'Please enter book title and slug.';
                } else {
                    $targetId = $id ?? DataStore::nextBookId();
                    $dup = DataStore::getBookBySlug($slug);
                    if ($dup && (int)($dup['id'] ?? 0) !== $targetId) {
                        $error = $this->lang === 'vi' ? 'Slug này đã được dùng cho cuốn sách khác.' : 'This slug is already used by another book.';
                    } else {
                        $oldCoverId = (int)($book['cover_media_id'] ?? 0);
                        $oldFileId  = (int)($book['book_file_id'] ?? 0);

                        $newBook = [
                            'id'             => $targetId,
                            'slug'           => $slug,
                            'title'          => $title,
                            'author'         => $author,
                            'category'       => $category,
                            'status'         => $status,
                            'rating'         => $rating,
                            'pages'          => $pages,
                            'finished_date'  => $finishedDate,
                            'cover_tone'     => $coverTone,
                            'cover_media_id' => $coverMediaId,
                            'cover_url'      => $coverUrl,
                            'book_file_id'   => $bookFileId,
                            'summary'        => $summary,
                            'quote'          => $quote,
                            'highlights'     => $highlights,
                            'content'        => $content,
                            'published'      => $published,
                        ];

                        if (DataStore::saveBook($newBook)) {
                            DataStore::logAdminAction('book', $id ? 'Sửa sách' : 'Thêm sách', $title . ' (/' . $slug . ')');
                            if ($oldCoverId > 0 && $oldCoverId !== $coverMediaId) {
                                TelegramStorage::deleteStoredFile($oldCoverId);
                            }
                            if ($oldFileId > 0 && $oldFileId !== $bookFileId) {
                                TelegramStorage::deleteStoredFile($oldFileId);
                            }

                            if ($wantsJson) {
                                $deferBackup = !empty($_POST['defer_backup']);
                                $msgText = $this->lang === 'vi' ? 'Lưu sách thành công!' : 'Book saved successfully!';
                                http_response_code(200);
                                header('Content-Type: application/json; charset=utf-8');
                                echo json_encode([
                                    'ok'        => true,
                                    'id'        => $newBook['id'],
                                    'title'     => $newBook['title'],
                                    'slug'      => $newBook['slug'],
                                    'edit_url'  => $this->url('admin/books/' . $newBook['id'] . '/edit'),
                                    'books_url' => $this->url('admin/books'),
                                    'view_url'  => $this->url('ebook/' . rawurlencode($newBook['slug'])) . ($published ? '' : '?preview=1'),
                                    'message'   => $msgText,
                                ], JSON_UNESCAPED_UNICODE);
                                TelegramStorage::releaseSessionLock();
                                if (function_exists('fastcgi_finish_request')) {
                                    fastcgi_finish_request();
                                }
                                exit;
                            }

                            if (!$id) {
                                $this->redirect('admin/books/' . $newBook['id'] . '/edit?success=1');
                                return;
                            }
                            $book    = DataStore::getBookById($targetId);
                            $success = $this->lang === 'vi' ? 'Lưu sách thành công!' : 'Book saved successfully!';
                        } else {
                            $error = $this->lang === 'vi' ? 'Lỗi khi lưu vào cơ sở dữ liệu.' : 'Database save error.';
                        }
                    }
                }
            }

            if ($wantsJson && $error !== '') {
                $this->json(['ok' => false, 'error' => $error], 400);
            }
        }

        // Gather existing categories for autocomplete suggestions
        $allBooks   = DataStore::getBooks(false);
        $categories = [];
        foreach ($allBooks as $b) {
            $c = trim((string)($b['category'] ?? ''));
            if ($c !== '' && !in_array($c, $categories, true)) {
                $categories[] = $c;
            }
        }
        $coverMedia   = !empty($book['cover_media_id']) ? DataStore::getTgFile((int)$book['cover_media_id']) : null;
        $bookFile     = !empty($book['book_file_id'])   ? DataStore::getTgFile((int)$book['book_file_id'])   : null;
        $tgConfigured = TelegramStorage::isConfigured();

        $this->render('admin/layout', [
            'content'      => 'admin/book-form',
            'book'         => $book,
            'coverMedia'   => $coverMedia,
            'bookFile'     => $bookFile,
            'categories'   => $categories,
            'tgConfigured' => $tgConfigured,
            'chunkSize'    => TelegramStorage::CHUNK_SIZE,
            'success'      => $success,
            'error'        => $error,
        ]);
    }

    private function bookAttachMedia(int $id): void
    {
        $body = $this->requireJsonPost();
        $book = DataStore::getBookById($id);

        $newCoverId = isset($body['cover_media_id']) ? max(0, (int)$body['cover_media_id']) : null;
        $newFileId  = isset($body['book_file_id'])   ? max(0, (int)$body['book_file_id'])   : null;

        if (!$book) {
            if ($newCoverId) TelegramStorage::deleteStoredFile($newCoverId);
            if ($newFileId)  TelegramStorage::deleteStoredFile($newFileId);
            $this->json(['ok' => false, 'error' => 'Sách không tồn tại hoặc đã bị xóa.'], 404);
        }

        $oldCoverId = (int)($book['cover_media_id'] ?? 0);
        $oldFileId  = (int)($book['book_file_id'] ?? 0);

        if ($newCoverId !== null && $newCoverId > 0) {
            $book['cover_media_id'] = $newCoverId;
            $book['cover_url']      = '';
        }
        if ($newFileId !== null && $newFileId > 0) {
            $book['book_file_id'] = $newFileId;
        }

        if (!DataStore::saveBook($book)) {
            $this->json(['ok' => false, 'error' => 'Không thể cập nhật tệp đính kèm.'], 500);
        }

        if ($newCoverId !== null && $newCoverId > 0 && $oldCoverId > 0 && $oldCoverId !== $newCoverId) {
            TelegramStorage::deleteStoredFile($oldCoverId);
        }
        if ($newFileId !== null && $newFileId > 0 && $oldFileId > 0 && $oldFileId !== $newFileId) {
            TelegramStorage::deleteStoredFile($oldFileId);
        }

        $parts = [];
        if ($newCoverId !== null && $newCoverId > 0) $parts[] = 'ảnh bìa';
        if ($newFileId !== null && $newFileId > 0)   $parts[] = 'file sách';
        if (!empty($parts)) {
            DataStore::logAdminAction('book', 'Tải tệp sách', ($book['title'] ?? ('#' . $id)) . ' — ' . implode(', ', $parts));
        }

        $coverUrl = '';
        if (!empty($book['cover_media_id'])) {
            $coverUrl = $this->url('ebook/media/cover/' . (int)$book['cover_media_id']);
        } elseif (!empty($book['cover_url'])) {
            $coverUrl = trim((string)$book['cover_url']);
        }

        $fileLabel = '';
        $fileName  = '';
        if (!empty($book['book_file_id'])) {
            $tgFile = DataStore::getTgFile((int)$book['book_file_id']);
            if ($tgFile) {
                $fileName  = $tgFile['filename'];
                $ext       = strtoupper(pathinfo($fileName, PATHINFO_EXTENSION) ?: 'FILE');
                $fileLabel = $ext . ' · ' . DataStore::formatBytes((int)$tgFile['size']);
            }
        }

        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'         => true,
            'book_id'    => $id,
            'cover_url'  => $coverUrl,
            'file_name'  => $fileName,
            'file_label' => $fileLabel,
        ], JSON_UNESCAPED_UNICODE);

        TelegramStorage::releaseSessionLock();
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        exit;
    }

    private function deleteBook(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::verifyCsrf()) {
            http_response_code(403);
            $this->redirect('admin/books');
        }
        $book = DataStore::getBookById($id);
        if ($book) {
            if (!empty($book['cover_media_id'])) {
                TelegramStorage::deleteStoredFile((int)$book['cover_media_id']);
            }
            if (!empty($book['book_file_id'])) {
                TelegramStorage::deleteStoredFile((int)$book['book_file_id']);
            }
            DataStore::deleteBook($id);
            DataStore::logAdminAction('book', 'Xóa sách', ($book['title'] ?? ('#' . $id)));
        }
        $this->redirect('admin/books');
    }

    // ─── Telegram Storage Settings & AJAX Endpoints ───────────────────────────
    private function telegramSettings(): void
    {
        $tg      = DataStore::getTelegramConfig();
        $success = $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Auth::verifyCsrf()) {
                $error = $this->lang === 'vi' ? 'Phiên làm việc không hợp lệ (CSRF).' : 'Invalid CSRF token.';
            } else {
                $inputToken = trim($_POST['bot_token'] ?? '');
                // Allow leaving token masked/unchanged if user submits placeholder
                $botToken   = ($inputToken === '' && !empty($_POST['keep_existing_token']))
                    ? $tg['bot_token']
                    : $inputToken;

                $rawApiBase = rtrim(trim($_POST['api_base_url'] ?? ''), '/');
                if ($rawApiBase !== '' && !preg_match('#^https://[a-zA-Z0-9.\-:]+(?:/[a-zA-Z0-9._\-/]*)?$#', $rawApiBase)) {
                    $error = 'API Base URL phải bắt đầu bằng https:// hợp lệ.';
                } else {
                    $updated = [
                        'bot_token'        => $botToken,
                        'api_base_url'     => $rawApiBase,
                        'chat_id'          => trim($_POST['chat_id'] ?? ''),
                        'cover_thread_id'  => max(0, (int)($_POST['cover_thread_id']  ?? 0)),
                        'file_thread_id'   => max(0, (int)($_POST['file_thread_id']   ?? 0)),
                        'backup_thread_id' => max(0, (int)($_POST['backup_thread_id'] ?? 0)),
                        'auto_backup'      => isset($_POST['auto_backup']),
                    ];

                    if (DataStore::saveTelegramConfig($updated)) {
                        $tg      = DataStore::getTelegramConfig();
                        DataStore::logAdminAction('telegram', 'Lưu cấu hình', 'Cập nhật kết nối Telegram (Chat: ' . ($updated['chat_id'] ?: 'trống') . ')');
                        $success = $this->lang === 'vi' ? 'Đã lưu cấu hình Telegram Cloud!' : 'Telegram Cloud settings saved!';
                    } else {
                        $error = $this->lang === 'vi' ? 'Không thể lưu cấu hình.' : 'Failed to save settings.';
                    }
                }
            }
        }

        $stats = DataStore::getTgFilesStats();
        $this->render('admin/layout', [
            'content' => 'admin/telegram',
            'tg'      => $tg,
            'stats'   => $stats,
            'success' => $success,
            'error'   => $error,
        ]);
    }

    private function requireJsonPost(): array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['error' => 'Method not allowed'], 405);
        }
        $raw  = file_get_contents('php://input');
        $body = is_string($raw) && $raw !== '' ? (json_decode($raw, true) ?: []) : [];
        $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ($body['csrf_token'] ?? ''));
        if (!Auth::verifyCsrf((string)$csrf)) {
            $this->json(['error' => 'Invalid CSRF token'], 403);
        }
        return is_array($body) ? $body : [];
    }

    private function telegramDiscover(): void
    {
        $body  = $this->requireJsonPost();
        $token = trim((string)($body['bot_token'] ?? ''));
        if ($token === '') {
            $token = (string)(DataStore::getTelegramConfig()['bot_token'] ?? '');
        }
        $customBase = trim((string)($body['api_base_url'] ?? ''));
        try {
            $res = TelegramStorage::discoverChatsAndTopics($token, $customBase !== '' ? $customBase : null);
            $this->json(['ok' => true, 'data' => $res]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 400);
        }
    }

    private function telegramTest(): void
    {
        $this->requireJsonPost();
        try {
            $res = TelegramStorage::sendTestMessage();
            DataStore::logAdminAction('telegram', 'Kiểm tra kết nối', 'Gửi tin nhắn thử thành công');
            $this->json(['ok' => true, 'data' => $res]);
        } catch (Throwable $e) {
            DataStore::logAdminAction('telegram', 'Kiểm tra lỗi', $e->getMessage());
            $this->json(['ok' => false, 'error' => $e->getMessage()], 400);
        }
    }

    private function telegramBackup(): void
    {
        $this->requireJsonPost();
        try {
            $res = TelegramStorage::backupDatabase('manual');
            DataStore::logAdminAction('telegram', 'Sao lưu thủ công', ($res['filename'] ?? 'backup') . ' (' . ($res['size_human'] ?? '') . ')');
            $this->json(['ok' => true, 'data' => $res]);
        } catch (Throwable $e) {
            DataStore::logAdminAction('telegram', 'Sao lưu lỗi', $e->getMessage());
            $this->json(['ok' => false, 'error' => $e->getMessage()], 400);
        }
    }

    private function telegramCleanup(): void
    {
        $this->requireJsonPost();
        try {
            $count = TelegramStorage::cleanupOrphanUploads(3600);
            DataStore::logAdminAction('telegram', 'Dọn tệp tạm', "Đã dọn {$count} phiên tải lên");
            $this->json(['ok' => true, 'cleaned' => $count]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 400);
        }
    }

    private function telegramUploadCover(): void
    {
        $this->requireJsonPost();
        if (empty($_FILES['cover']) || ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $code = (int)($_FILES['cover']['error'] ?? -1);
            $this->json(['ok' => false, 'error' => "Tải ảnh lên thất bại (mã lỗi {$code})."], 400);
        }
        try {
            $res = TelegramStorage::uploadCoverImage($_FILES['cover']);
            $res['url']        = $this->url('ebook/media/cover/' . $res['id']);
            $res['media_url']  = $this->url('media/cover/' . $res['id']);
            $res['size_human'] = DataStore::formatBytes((int)$res['size']);
            $this->json(['ok' => true, 'data' => $res]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 400);
        }
    }

    private function telegramUploadInit(): void
    {
        $body = $this->requireJsonPost();
        try {
            $res = TelegramStorage::initUploadSession(
                (string)($body['filename'] ?? ''),
                (string)($body['mime'] ?? 'application/octet-stream'),
                (int)($body['size'] ?? 0),
                (string)($body['resume_token'] ?? '')
            );
            $this->json(['ok' => true, 'data' => $res]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 400);
        }
    }

    private function telegramUploadChunk(): void
    {
        $this->requireJsonPost();
        $token = trim((string)($_POST['token'] ?? ''));
        $index = (int)($_POST['chunk_index'] ?? -1);
        if (empty($_FILES['chunk']) || ($_FILES['chunk']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $code = (int)($_FILES['chunk']['error'] ?? -1);
            $this->json(['ok' => false, 'error' => "Không nhận được mảnh dữ liệu (mã {$code})."], 400);
        }
        try {
            TelegramStorage::releaseSessionLock();
            $tmp = (string)$_FILES['chunk']['tmp_name'];
            $res = ($_POST['queue'] ?? '') === '1'
                ? TelegramQueue::enqueue($token, $index, $tmp)
                : TelegramStorage::uploadSessionChunk($token, $index, $tmp);
            $this->json(['ok' => true, 'data' => $res]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 400);
        }
    }

    private function telegramUploadStatus(): void
    {
        $body = $this->requireJsonPost();
        TelegramStorage::releaseSessionLock();
        try {
            $this->json(['ok' => true, 'data' => TelegramQueue::status((string)($body['token'] ?? ''))]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 400);
        }
    }

    private function telegramUploadComplete(): void
    {
        $body = $this->requireJsonPost();
        try {
            $res = TelegramStorage::completeUploadSession((string)($body['token'] ?? ''));
            $this->json(['ok' => true, 'data' => $res]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 400);
        }
    }

    private function telegramUploadAbort(): void
    {
        $body = $this->requireJsonPost();
        TelegramStorage::releaseSessionLock();
        $token = (string)($body['token'] ?? '');
        TelegramQueue::cancel($token);
        TelegramStorage::abortUploadSession($token);
        $this->json(['ok' => true]);
    }

    // ─── Admin Activity Logs ─────────────────────────────────────────────────
    private function logsList(): void
    {
        $logs = DataStore::getAdminLogs(300);
        $this->render('admin/layout', [
            'content' => 'admin/logs',
            'logs'    => $logs,
        ]);
    }

    private function clearLogs(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::verifyCsrf()) {
            http_response_code(403);
            $this->redirect('admin/logs');
        }
        DataStore::clearAdminLogs();
        DataStore::logAdminAction('auth', 'Xóa nhật ký', 'Đã xóa toàn bộ nhật ký trước đó');
        $this->redirect('admin/logs');
    }

    // ─── Shared Telegram media reference tracking ─────────────────────────────
    private function syncImageMediaId(string $imageUrl, int $postedMediaId): int
    {
        if (preg_match('#/(?:ebook/)?media/cover/(\d+)$#', trim($imageUrl), $m)) {
            return (int)$m[1];
        }
        return 0;
    }

    private function extractCoverMediaIds(string ...$texts): array
    {
        $ids = [];
        foreach ($texts as $txt) {
            if ($txt === '') continue;
            if (preg_match_all('#/(?:ebook/)?media/cover/(\d+)\b#', $txt, $m)) {
                foreach ($m[1] as $rawId) {
                    $ids[(int)$rawId] = (int)$rawId;
                }
            }
        }
        return array_values($ids);
    }

    private function collectPostMediaIds(array $post): array
    {
        $ids = $this->extractCoverMediaIds(
            (string)($post['image'] ?? ''),
            (string)($post['content']['vi'] ?? ''),
            (string)($post['content']['en'] ?? '')
        );
        $mid = (int)($post['image_media_id'] ?? 0);
        if ($mid > 0) {
            $ids[] = $mid;
        }
        return array_values(array_unique(array_filter($ids, fn($v) => $v > 0)));
    }

    private function isTgFileReferenced(int $tgFileId): bool
    {
        if ($tgFileId <= 0) return false;
        foreach (DataStore::getBooks(false) as $b) {
            if ((int)($b['cover_media_id'] ?? 0) === $tgFileId || (int)($b['book_file_id'] ?? 0) === $tgFileId) {
                return true;
            }
            if (in_array($tgFileId, $this->extractCoverMediaIds((string)($b['cover_url'] ?? ''), (string)($b['content'] ?? '')), true)) {
                return true;
            }
        }
        foreach (DataStore::getPosts(false) as $p) {
            if (in_array($tgFileId, $this->collectPostMediaIds($p), true)) {
                return true;
            }
        }
        foreach (DataStore::getProjects() as $pr) {
            if ((int)($pr['image_media_id'] ?? 0) === $tgFileId) {
                return true;
            }
            if (in_array($tgFileId, $this->extractCoverMediaIds((string)($pr['image'] ?? '')), true)) {
                return true;
            }
        }
        return false;
    }

    private function deleteTgFileIfUnused(int $tgFileId): void
    {
        if ($tgFileId > 0 && !$this->isTgFileReferenced($tgFileId)) {
            TelegramStorage::deleteStoredFile($tgFileId);
        }
    }

    private function maybeAutoBackupSqlite(string $reason): void
    {
        $cfg = DataStore::getTelegramConfig();
        if (!empty($cfg['auto_backup']) && TelegramStorage::isConfigured($cfg)) {
            try {
                TelegramStorage::backupDatabase($reason);
            } catch (Throwable) {
                // Best-effort auto backup; never block saving content
            }
        }
    }
}
