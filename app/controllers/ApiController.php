<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/DataStore.php';

/**
 * ApiController – JSON API endpoints for chat and data.
 */
class ApiController extends BaseController
{
    public function dispatch(string $path): void
    {
        header('Content-Type: application/json; charset=utf-8');
        match($path) {
            '/chat/messages' => $this->getChatMessages(),
            '/chat/send'     => $this->sendChatMessage(),
            '/posts'         => $this->getPosts(),
            '/search'        => $this->search(),
            default          => $this->json(['error' => 'Not found'], 404),
        };
    }

    private function getChatMessages(): void
    {
        $clientId = trim($_GET['client_id'] ?? '');
        if ($clientId === '') {
            $this->json([]);
            return;
        }
        $allMsgs = DataStore::getChat();
        $msgs = array_values(array_filter($allMsgs, function($m) use ($clientId) {
            return ($m['client_id'] ?? '') === $clientId;
        }));
        $this->json($msgs);
    }

    private function sendChatMessage(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['error' => 'Method not allowed'], 405);
            return;
        }

        // IP + Session rate limiting (RAM /tmp): min 2s between sends & max 10 messages per 60s
        $now      = time();
        $ip       = DataStore::clientIp();
        $rateFile = rtrim(sys_get_temp_dir(), '/\\') . '/hungtech_chat_' . sha1($ip) . '.json';
        $ipRaw    = is_file($rateFile) ? @file_get_contents($rateFile) : false;
        $ipHist   = is_string($ipRaw) ? (json_decode($ipRaw, true) ?: []) : [];
        $ipHist   = array_values(array_filter(array_map('intval', $ipHist), fn($ts) => ($now - $ts) < 60));

        $sessHist = array_values(array_filter(
            $_SESSION['chat_rate_log'] ?? [],
            fn($ts) => ($now - $ts) < 60
        ));
        $history = count($ipHist) >= count($sessHist) ? $ipHist : $sessHist;
        if (!empty($history) && ($now - end($history)) < 2) {
            $this->json(['error' => 'Please wait a moment before sending again'], 429);
            return;
        }
        if (count($history) >= 10) {
            $this->json(['error' => 'Too many messages. Please try again later.'], 429);
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $this->json(['error' => 'Invalid JSON payload'], 400);
            return;
        }

        $name     = trim((string)($body['name'] ?? ''));
        $msg      = trim((string)($body['message'] ?? ''));
        $clientId = trim((string)($body['client_id'] ?? ''));

        if ($name === '') {
            $name = 'Visitor';
        }
        $name = mb_substr($name, 0, 40, 'UTF-8');

        if ($msg === '') {
            $this->json(['error' => 'Message is required'], 400);
            return;
        }
        if (mb_strlen($msg, 'UTF-8') > 300) {
            $this->json(['error' => 'Message must be 300 characters or fewer'], 400);
            return;
        }
        if (!preg_match('/^[a-zA-Z0-9_-]{4,64}$/', $clientId)) {
            $this->json(['error' => 'Invalid client_id'], 400);
            return;
        }

        if (!DataStore::addChatMessage(['name' => $name, 'message' => $msg, 'is_admin' => false, 'client_id' => $clientId])) {
            $this->json(['error' => 'Failed to save message'], 500);
            return;
        }

        $sessHist[] = $now;
        $ipHist[]   = $now;
        $_SESSION['chat_rate_log'] = $sessHist;
        @file_put_contents($rateFile, json_encode($ipHist), LOCK_EX);
        $this->json(['success' => true]);
    }

    private function getPosts(): void
    {
        $this->json(DataStore::getPosts());
    }

    private function search(): void
    {
        $q = trim($_GET['q'] ?? '');
        $qLower = mb_strtolower($q, 'UTF-8');
        
        if ($q === '') {
            $this->json(['projects' => [], 'posts' => []]);
            return;
        }

        $projects = DataStore::getProjects();
        $posts    = DataStore::getPosts();
        
        $matchedProjects = [];
        $matchedPosts = [];
        
        foreach ($projects as $p) {
            $title = mb_strtolower($p['title'][$this->lang] ?? $p['title']['vi'] ?? '', 'UTF-8');
            $desc = mb_strtolower($p['desc'][$this->lang] ?? $p['desc']['vi'] ?? '', 'UTF-8');
            $tags = array_map(fn($t) => mb_strtolower($t, 'UTF-8'), $p['tags'] ?? []);
            
            $match = str_contains($title, $qLower) || str_contains($desc, $qLower);
            if (!$match) {
                foreach ($tags as $tag) {
                    if (str_contains($tag, $qLower)) {
                        $match = true; break;
                    }
                }
            }
            if ($match) {
                $matchedProjects[] = [
                    'title' => $p['title'][$this->lang] ?? $p['title']['vi'] ?? '',
                    'url' => (!empty($p['demo'])) ? $p['demo'] : ((!empty($p['repo'])) ? $p['repo'] : '#'),
                    'type' => 'project'
                ];
            }
        }
        
        foreach ($posts as $p) {
            $title = mb_strtolower($p['title'][$this->lang] ?? '', 'UTF-8');
            $summary = mb_strtolower($p['summary'][$this->lang] ?? '', 'UTF-8');
            $tags = array_map(fn($t) => mb_strtolower($t, 'UTF-8'), $p['tags'] ?? []);
            
            $match = str_contains($title, $qLower) || str_contains($summary, $qLower);
            if (!$match) {
                foreach ($tags as $tag) {
                    if (str_contains($tag, $qLower)) {
                        $match = true; break;
                    }
                }
            }
            if ($match) {
                $matchedPosts[] = [
                    'title' => $p['title'][$this->lang] ?? '',
                    'url' => $this->url('blog/' . ($p['slug'] ?? '')),
                    'type' => 'post'
                ];
            }
        }
        
        
        $profile = DataStore::getProfile();
        $matchedOthers = [];
        
        // Static sections
        $sections = [
            'Tủ sách' => ['keywords' => ['tủ sách', 'ebook', 'book', 'bookshelf', 'sách', 'đọc sách'], 'url' => $this->url('ebook')],
            'Liên hệ' => ['keywords' => ['liên hệ', 'contact', 'email', 'social'], 'url' => $this->url('#contact')],
            'Giới thiệu' => ['keywords' => ['giới thiệu', 'about', 'profile', 'bio', 'tiểu sử'], 'url' => $this->url('#about')],
            'CV & Kinh nghiệm' => ['keywords' => ['cv', 'kinh nghiệm', 'experience', 'làm việc', 'học tập', 'hồ sơ'], 'url' => $this->url('cv')]
        ];

        // Published Books (/ebook)
        foreach (DataStore::getBooks(true) as $book) {
            $bTitle = mb_strtolower($book['title'] ?? '', 'UTF-8');
            $bAuth  = mb_strtolower($book['author'] ?? '', 'UTF-8');
            $bCat   = mb_strtolower($book['category'] ?? '', 'UTF-8');
            $bSum   = mb_strtolower($book['summary'] ?? '', 'UTF-8');
            if (
                str_contains($bTitle, $qLower) ||
                str_contains($bAuth, $qLower)  ||
                str_contains($bCat, $qLower)   ||
                str_contains($bSum, $qLower)
            ) {
                $matchedOthers[] = [
                    'title' => '📚 ' . ($book['title'] ?? ''),
                    'url'   => $this->url('ebook/' . rawurlencode($book['slug'] ?? '')),
                    'type'  => 'book',
                ];
            }
        }
        foreach ($sections as $name => $sec) {
            foreach ($sec['keywords'] as $kw) {
                if (str_contains(mb_strtolower($name, 'UTF-8'), $qLower) || str_contains($kw, $qLower)) {
                    $matchedOthers[] = [
                        'title' => $name,
                        'url' => $sec['url'],
                        'type' => 'section'
                    ];
                    break;
                }
            }
        }
        
        // Experiences (link to /cv)
        $exps = $profile['experiences'][$this->lang] ?? $profile['experiences']['vi'] ?? [];
        foreach ($exps as $exp) {
            $title = mb_strtolower($exp['title'] ?? '', 'UTF-8');
            $company = mb_strtolower($exp['company'] ?? '', 'UTF-8');
            $desc = mb_strtolower($exp['desc'] ?? '', 'UTF-8');
            
            if (str_contains($title, $qLower) || str_contains($company, $qLower) || str_contains($desc, $qLower)) {
                $matchedOthers[] = [
                    'title' => ($exp['title'] ?? '') . ' - ' . ($exp['company'] ?? ''),
                    'url' => $this->url('cv'),
                    'type' => 'experience'
                ];
            }
        }

        $this->json([
            'projects' => $matchedProjects,
            'posts' => $matchedPosts,
            'others' => $matchedOthers
        ]);
    }
}
