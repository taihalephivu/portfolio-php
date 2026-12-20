<?php
// Note: BaseController, DataStore, and Auth are already required by index.php

class AdminController extends BaseController
{
    // ─── Login / Logout ───────────────────────────────────────────────────────
    public function login(): void
    {
        if (Auth::isLoggedIn()) { $this->redirect('admin'); }
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Auth::verifyCsrf()) {
                $error = $this->lang === 'vi'
                    ? 'Phiên làm việc không hợp lệ, vui lòng thử lại.'
                    : 'Invalid session token, please try again.';
            } else {
                $u = trim($_POST['username'] ?? '');
                $p = $_POST['password'] ?? '';
                if (DataStore::verifyAdmin($u, $p)) {
                    Auth::login($u);
                    $this->redirect('admin');
                } else {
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
            default                             => $this->dashboard(),
        };
    }

    // ─── Dashboard ───────────────────────────────────────────────────────────
    private function dashboard(): void
    {
        $posts    = DataStore::getPosts(false);
        $projects = DataStore::getProjects();
        $profile  = DataStore::getProfile();
        $chat     = DataStore::getChat();
        $this->render('admin/layout', ['content' => 'admin/dashboard', 'posts' => $posts, 'projects' => $projects, 'profile' => $profile, 'chat' => $chat]);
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
                $published  = isset($_POST['published']);
                $date       = trim($_POST['date']   ?? date('Y-m-d'));

                if ($title_vi && $slug) {
                    $tags = array_values(array_filter(array_map('trim', explode(',', $tags_raw))));
                    $newPost = [
                        'id'        => $id ?? DataStore::nextPostId(),
                        'slug'      => $slug,
                        'title'     => ['vi' => $title_vi, 'en' => $title_en],
                        'summary'   => ['vi' => $summary_vi, 'en' => $summary_en],
                        'content'   => ['vi' => $content_vi, 'en' => $content_en],
                        'date'      => $date,
                        'tags'      => $tags,
                        'image'     => $image,
                        'published' => $published,
                        'author'    => 'Hưng',
                    ];
                    if (DataStore::savePost($newPost)) {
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
        $this->render('admin/layout', ['content' => 'admin/post-form', 'post' => $post, 'success' => $success, 'error' => $error]);
    }

    private function deletePost(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::verifyCsrf()) {
            http_response_code(403);
            $this->redirect('admin/posts');
        }
        DataStore::deletePost($id);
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

                // ── Skills ──
                $rawSkills = $_POST['skills'] ?? [];
                $skills = [];
                foreach ($rawSkills as $s) {
                    $name = trim($s['name'] ?? '');
                    if ($name !== '') {
                        $skills[] = [
                            'icon'  => trim($s['icon']  ?? ''),
                            'name'  => $name,
                            'level' => max(0, min(100, intval($s['level'] ?? 0))),
                        ];
                    }
                }
                $profile['skills'] = $skills;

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
                $demo         = trim($_POST['demo']         ?? '');
                $repo         = trim($_POST['repo']         ?? '');
                $pinned       = isset($_POST['pinned']);

                if ($title_vi && $slug) {
                    $tags = array_filter(array_map('trim', explode(',', $tags_raw)));
                    $newProject = [
                        'id'       => $id ?? DataStore::nextProjectId(),
                        'slug'     => $slug,
                        'title'    => ['vi' => $title_vi, 'en' => $title_en],
                        'category' => ['vi' => $category_vi, 'en' => $category_en],
                        'desc'     => ['vi' => $desc_vi, 'en' => $desc_en],
                        'tags'     => array_values($tags),
                        'image'    => $image,
                        'demo'     => $demo,
                        'repo'     => $repo,
                        'pinned'   => $pinned,
                    ];
                    if (DataStore::saveProject($newProject)) {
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
        $this->render('admin/layout', ['content' => 'admin/project-form', 'project' => $project, 'success' => $success, 'error' => $error]);
    }

    private function deleteProject(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::verifyCsrf()) {
            http_response_code(403);
            $this->redirect('admin/projects');
        }
        DataStore::deleteProject($id);
        $this->redirect('admin/projects');
    }
}
