<?php
/**
 * Entry Point (Front Controller)
 * Routes: /, /blog, /blog/{slug}, /cv, /admin, /admin/*, /api/*
 */
date_default_timezone_set('Asia/Ho_Chi_Minh');

// ─── Subfolder-safe Base Path ────────────────────────────────────────────────
// Detect the subfolder path dynamically (works for any folder name)
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
define('BASE_PATH', $scriptDir);

// ─── Parse request URI ────────────────────────────────────────────────────────
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($requestUri, PHP_URL_PATH);
if (BASE_PATH !== '' && str_starts_with($path, BASE_PATH)) {
    $path = substr($path, strlen(BASE_PATH));
}
$path = '/' . ltrim($path, '/');
$path = rtrim($path, '/') ?: '/';

$isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
    || strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0])) === 'https';

// ─── Session only where needed (/admin, /api/chat, or admin draft preview) ──
// Avoids sending Cache-Control: no-store + Set-Cookie on public pages
if (
    str_starts_with($path, '/admin') ||
    str_starts_with($path, '/api/chat') ||
    (str_starts_with($path, '/ebook') && !empty($_GET['preview']))
) {
    session_set_cookie_params([
        'path'     => BASE_PATH . '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ─── Autoload ────────────────────────────────────────────────────────────────
require_once __DIR__ . '/app/core/DataStore.php';
require_once __DIR__ . '/app/core/Auth.php';
require_once __DIR__ . '/app/core/Markdown.php';
require_once __DIR__ . '/app/core/TelegramStorage.php';
require_once __DIR__ . '/app/core/BaseController.php';
require_once __DIR__ . '/app/controllers/PortfolioController.php';
require_once __DIR__ . '/app/controllers/BlogController.php';
require_once __DIR__ . '/app/controllers/EbookController.php';
require_once __DIR__ . '/app/controllers/AdminController.php';
require_once __DIR__ . '/app/controllers/ApiController.php';

// ─── Canonical redirect for /index.php ───────────────────────────────────────
if ($path === '/index.php') {
    $qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    header('Location: ' . (BASE_PATH ?: '') . '/' . $qs, true, 301);
    exit;
}

// ─── Language resolution (Cookie-based for fast public caching) ───────────────
$langCookie = $_COOKIE['lang'] ?? 'vi';
$lang = in_array($langCookie, ['vi', 'en'], true) ? $langCookie : 'vi';
$switchingLang = isset($_GET['lang']) && in_array($_GET['lang'], ['vi', 'en'], true);
if ($switchingLang) {
    $lang = $_GET['lang'];
    setcookie('lang', $lang, [
        'expires'  => time() + 86400 * 30,
        'path'     => BASE_PATH . '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    // Redirect GET requests to clean URL without ?lang= to prevent duplicate URLs
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $params = $_GET;
        unset($params['lang']);
        $cleanPath = (BASE_PATH ?: '') . ($path === '/' ? '/' : $path);
        $cleanUrl  = $cleanPath . (!empty($params) ? '?' . http_build_query($params) : '');
        header('Cache-Control: no-store');
        header('Location: ' . $cleanUrl, true, 302);
        exit;
    }
}

if (str_starts_with($path, '/admin') || str_starts_with($path, '/api')) {
    header('X-Robots-Tag: noindex, nofollow');
} elseif (
    $path !== '/robots.txt' &&
    $path !== '/sitemap.xml' &&
    !str_starts_with($path, '/media/') &&
    !str_starts_with($path, '/ebook/media/') &&
    !str_starts_with($path, '/ebook/download/')
) {
    header($switchingLang
        ? 'Cache-Control: no-store'
        : 'Cache-Control: private, max-age=60');
}

// ─── Router ──────────────────────────────────────────────────────────────────
if ($path === '/') {
    (new PortfolioController($lang))->index();
}
elseif ($path === '/robots.txt') {
    (new PortfolioController($lang))->robotsTxt();
}
elseif ($path === '/sitemap.xml') {
    (new PortfolioController($lang))->sitemapXml();
}
elseif ($path === '/blog') {
    (new BlogController($lang))->index();
}
elseif (preg_match('#^/blog/(.+)$#', $path, $m)) {
    (new BlogController($lang))->show($m[1]);
}
elseif ($path === '/projects') {
    (new PortfolioController($lang))->projects();
}
elseif ($path === '/cv') {
    (new PortfolioController($lang))->cv();
}
elseif ($path === '/ebook') {
    (new EbookController($lang))->index();
}
elseif (preg_match('#^/media/cover/(\d+)$#', $path, $m)) {
    (new EbookController($lang))->cover((int)$m[1]);
}
elseif (preg_match('#^/ebook/media/cover/(\d+)$#', $path, $m)) {
    (new EbookController($lang))->cover((int)$m[1]);
}
elseif (preg_match('#^/ebook/download/([^/]+)$#', $path, $m)) {
    (new EbookController($lang))->download($m[1]);
}
elseif (preg_match('#^/ebook/([^/]+)$#', $path, $m)) {
    (new EbookController($lang))->show($m[1]);
}

elseif ($path === '/admin/login') {
    (new AdminController($lang))->login();
}
elseif ($path === '/admin/logout') {
    (new AdminController($lang))->logout();
}
elseif (str_starts_with($path, '/admin')) {
    Auth::requireLogin();
    $subPath = substr($path, 6) ?: '/';
    (new AdminController($lang))->dispatch($subPath);
}
elseif (str_starts_with($path, '/api')) {
    (new ApiController($lang))->dispatch(substr($path, 4) ?: '/');
}
else {
    http_response_code(404);
    (new PortfolioController($lang))->notFound();
}
