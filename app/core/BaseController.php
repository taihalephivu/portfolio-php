<?php
/**
 * Base Controller – shared render helper and URL helper.
 */
class BaseController
{
    protected string $lang;
    protected array  $t;
    protected string $base;

    public function __construct(string $lang)
    {
        $this->lang = $lang;
        $this->t    = require __DIR__ . '/../../lang/' . $lang . '.php';
        // Base URL for assets/links – uses centralized BASE_PATH constant
        $this->base = defined('BASE_PATH') ? BASE_PATH : rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    }

    protected function url(string $path = ''): string
    {
        return $this->base . '/' . ltrim($path, '/');
    }

    /**
     * Generate asset URL with cache-busting query string.
     * Usage: $this->asset('public/css/style.css')
     */
    protected function asset(string $path): string
    {
        $fullPath = __DIR__ . '/../../' . ltrim($path, '/');
        $version  = file_exists($fullPath) ? filemtime($fullPath) : time();
        return $this->base . '/' . ltrim($path, '/') . '?v=' . $version;
    }

    protected function render(string $view, array $data = []): void
    {
        $data['lang'] = $this->lang;
        $data['t']    = $this->t;
        $data['base'] = $this->base;
        extract($data);
        $path = __DIR__ . '/../views/' . $view . '.php';
        if (!file_exists($path)) {
            die("View not found: {$path}");
        }
        require $path;
    }


    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . $this->url($path));
        exit;
    }

    /**
     * Detect external scheme + host safely (Cloudflare Tunnel / reverse-proxy aware).
     */
    protected function siteOrigin(): string
    {
        $forwardedProto = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
        if ($forwardedProto === 'https' || $forwardedProto === 'http') {
            $scheme = $forwardedProto;
        } else {
            $https  = $_SERVER['HTTPS'] ?? '';
            $scheme = (!empty($https) && strtolower($https) !== 'off') ? 'https' : 'http';
        }

        $rawHost = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'hungtech.id.vn';
        $host    = trim(explode(',', $rawHost)[0]);
        if (!preg_match('/^[a-zA-Z0-9.\-:]+$/', $host)) {
            $host = 'hungtech.id.vn';
        }
        if (str_ends_with(strtolower($host), 'hungtech.id.vn')) {
            $scheme = 'https';
        }

        return $scheme . '://' . $host;
    }

    protected function canonicalUrl(string $path = ''): string
    {
        $trimmed = ltrim($path, '/');
        $rel = $trimmed === '' ? ($this->base . '/') : ($this->base . '/' . $trimmed);
        return $this->siteOrigin() . $rel;
    }

    protected function absoluteMediaUrl(string $urlOrPath): string
    {
        $val = trim($urlOrPath);
        if ($val === '') {
            return $this->canonicalUrl('public/avatar.jpg');
        }
        if (preg_match('#^https?://#i', $val) === 1) {
            return $val;
        }
        return $this->canonicalUrl($val);
    }

    protected function trimMetaDescription(string $text, int $maxChars = 160): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', strip_tags($text)));
        if (mb_strlen($clean, 'UTF-8') <= $maxChars) {
            return $clean;
        }
        return rtrim(mb_substr($clean, 0, $maxChars - 1, 'UTF-8')) . '…';
    }
}
