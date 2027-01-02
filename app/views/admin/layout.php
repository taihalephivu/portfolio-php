<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($lang); ?>">
<head>
    <script>
        (function() {
            var theme = localStorage.getItem('theme') || 'dark';
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin – hungtech</title>
    <link rel="icon" type="image/svg+xml" href="<?php echo $this->asset('public/favicon.svg'); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/toastui-editor.min.css">
    <link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/theme/toastui-editor-dark.min.css">
    <link rel="stylesheet" href="<?php echo $this->asset('public/css/admin.css'); ?>">
</head>
<body class="admin-body">

<div class="admin-backdrop" id="adm-backdrop" onclick="toggleAdminSidebar(false)"></div>

<div class="admin-layout">
    <!-- ── SIDEBAR ── -->
    <aside class="admin-sidebar" id="adm-sidebar">
        <div class="admin-sidebar-header">
            <a href="<?php echo $base; ?>/admin" class="admin-sidebar-brand">
                <span class="admin-sidebar-logo">hungtech.</span>
                <span class="admin-sidebar-badge">Admin</span>
            </a>
            <button type="button" class="admin-sidebar-close" onclick="toggleAdminSidebar(false)" aria-label="Close menu">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div class="admin-nav-label"><?php echo $lang === 'vi' ? 'Quản lý' : 'Workspace'; ?></div>
        <nav class="admin-nav">
            <a href="<?php echo $base; ?>/admin" class="<?php echo $content === 'admin/dashboard' ? 'active' : ''; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
                <span><?php echo $t['admin_dashboard']; ?></span>
            </a>
            <a href="<?php echo $base; ?>/admin/posts" class="<?php echo str_contains($content, 'post') ? 'active' : ''; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/></svg>
                <span><?php echo $t['admin_posts']; ?></span>
            </a>
            <a href="<?php echo $base; ?>/admin/projects" class="<?php echo str_contains($content, 'project') ? 'active' : ''; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                <span><?php echo $t['admin_projects']; ?></span>
            </a>
            <a href="<?php echo $base; ?>/admin/books" class="<?php echo str_contains($content, 'book') ? 'active' : ''; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                <span><?php echo $t['admin_books'] ?? ($lang === 'vi' ? 'Tủ sách' : 'Bookshelf'); ?></span>
            </a>
            <a href="<?php echo $base; ?>/admin/telegram" class="<?php echo str_contains($content, 'telegram') ? 'active' : ''; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <span>Telegram Cloud</span>
            </a>
            <a href="<?php echo $base; ?>/admin/profile" class="<?php echo str_contains($content, 'profile') ? 'active' : ''; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span><?php echo $t['admin_profile']; ?></span>
            </a>
            <a href="<?php echo $base; ?>/admin/chat" class="<?php echo str_contains($content, 'chat') ? 'active' : ''; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span><?php echo $t['admin_chat']; ?></span>
            </a>
            <a href="<?php echo $base; ?>/admin/logs" class="<?php echo str_contains($content, 'logs') ? 'active' : ''; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 8v4l3 3"/><circle cx="12" cy="12" r="9"/></svg>
                <span><?php echo $t['admin_logs'] ?? ($lang === 'vi' ? 'Nhật ký' : 'Logs'); ?></span>
            </a>
        </nav>

        <div class="admin-sidebar-footer">
            <div class="admin-sidebar-controls">
                <div class="adm-lang-pills" aria-label="Language">
                    <a href="?lang=vi" class="<?php echo $lang === 'vi' ? 'active' : ''; ?>">VI</a>
                    <a href="?lang=en" class="<?php echo $lang === 'en' ? 'active' : ''; ?>">EN</a>
                </div>
                <button type="button" class="adm-icon-btn" id="adm-theme-toggle" title="<?php echo $lang === 'vi' ? 'Đổi giao diện Sáng/Tối' : 'Toggle Light/Dark theme'; ?>" aria-label="Toggle theme">
                    <svg id="adm-icon-sun" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                    <svg id="adm-icon-moon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                </button>
            </div>
            <a href="<?php echo $base; ?>/" target="_blank" class="admin-footer-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                <span><?php echo $lang === 'vi' ? 'Xem trang web' : 'View Website'; ?></span>
            </a>
            <a href="<?php echo $base; ?>/admin/logout" class="admin-footer-link danger">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                <span><?php echo $t['admin_logout']; ?></span>
            </a>
        </div>
    </aside>

    <!-- ── MAIN CONTENT ── -->
    <div class="admin-main">
        <div class="admin-mobile-bar">
            <button type="button" class="adm-icon-btn" onclick="toggleAdminSidebar(true)" aria-label="Open menu">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <span class="admin-sidebar-logo" style="font-size: 1.05rem;">hungtech.</span>
            <a href="<?php echo $base; ?>/" target="_blank" class="adm-icon-btn" aria-label="View site">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            </a>
        </div>
        <?php require __DIR__ . '/../' . $content . '.php'; ?>
    </div>
</div>

<script>
window.ADMIN_BASE = <?php echo json_encode($base); ?>;
window.ADMIN_CSRF = <?php echo json_encode(Auth::csrfToken()); ?>;

function toggleAdminSidebar(open) {
    const sb = document.getElementById('adm-sidebar');
    const bd = document.getElementById('adm-backdrop');
    if (sb) sb.classList.toggle('open', open);
    if (bd) bd.classList.toggle('open', open);
}

(function() {
    const btn  = document.getElementById('adm-theme-toggle');
    const sun  = document.getElementById('adm-icon-sun');
    const moon = document.getElementById('adm-icon-moon');
    const html = document.documentElement;

    function syncIcons(theme) {
        if (!sun || !moon) return;
        sun.style.display  = theme === 'light' ? 'block' : 'none';
        moon.style.display = theme === 'dark'  ? 'block' : 'none';
    }

    syncIcons(html.getAttribute('data-theme') || 'dark');

    btn?.addEventListener('click', () => {
        const next = (html.getAttribute('data-theme') || 'dark') === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
        syncIcons(next);
        document.querySelectorAll('.toastui-editor-defaultUI').forEach(el => {
            el.classList.toggle('toastui-editor-dark', next === 'dark');
        });
    });
})();
</script>
<script src="<?php echo $this->asset('public/js/admin-core.js'); ?>"></script>
</body>
</html>
