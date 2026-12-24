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
    <title><?php echo htmlspecialchars($t['admin_login']); ?> – hungtech</title>
    <link rel="icon" type="image/svg+xml" href="<?php echo $this->asset('public/favicon.svg'); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $this->asset('public/css/admin.css'); ?>">
</head>
<body class="admin-body">
<div class="admin-login-page">
    <div class="admin-login-top">
        <div class="adm-lang-pills">
            <a href="?lang=vi" class="<?php echo $lang === 'vi' ? 'active' : ''; ?>">VI</a>
            <a href="?lang=en" class="<?php echo $lang === 'en' ? 'active' : ''; ?>">EN</a>
        </div>
        <button type="button" class="adm-icon-btn" id="login-theme-toggle" aria-label="Toggle theme">
            <svg id="login-sun" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
            <svg id="login-moon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        </button>
    </div>

    <div class="admin-login-box">
        <div class="admin-login-head">
            <div class="admin-login-logo">hungtech.</div>
            <p class="admin-login-sub"><?php echo htmlspecialchars($t['admin_login']); ?></p>
        </div>

        <?php if (!empty($error)): ?>
        <div class="admin-alert error">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" action="" class="admin-form">
            <?php echo Auth::csrfField(); ?>
            <div class="field">
                <label for="admin-username"><?php echo htmlspecialchars($t['admin_username']); ?></label>
                <input type="text" id="admin-username" name="username" autocomplete="username" required placeholder="admin" autofocus>
            </div>

            <div class="field">
                <label for="admin-password"><?php echo htmlspecialchars($t['admin_password']); ?></label>
                <div class="admin-pw-wrap">
                    <input type="password" id="admin-password" name="password" autocomplete="current-password" required placeholder="••••••••">
                    <button type="button" class="admin-pw-toggle" id="pw-toggle" aria-label="Toggle password visibility">
                        <svg id="pw-eye-open" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg id="pw-eye-off" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="admin-btn admin-btn-primary" style="width:100%; padding: 12px 18px; margin-top: 6px;">
                <?php echo htmlspecialchars($t['admin_submit']); ?>
            </button>
        </form>

        <div style="margin-top: 22px; text-align: center;">
            <a href="<?php echo $base; ?>/" style="color: var(--adm-text-3); font-size: 0.84rem; display:inline-flex; align-items:center; gap:6px;">
                ← <?php echo htmlspecialchars($t['nav_home']); ?>
            </a>
        </div>
    </div>
</div>

<script>
(function() {
    const pwInput = document.getElementById('admin-password');
    const pwBtn   = document.getElementById('pw-toggle');
    const eyeOpen = document.getElementById('pw-eye-open');
    const eyeOff  = document.getElementById('pw-eye-off');
    pwBtn?.addEventListener('click', () => {
        const show = pwInput.type === 'password';
        pwInput.type = show ? 'text' : 'password';
        eyeOpen.style.display = show ? 'none' : 'block';
        eyeOff.style.display  = show ? 'block' : 'none';
    });

    const tBtn = document.getElementById('login-theme-toggle');
    const sun  = document.getElementById('login-sun');
    const moon = document.getElementById('login-moon');
    const html = document.documentElement;
    function sync(theme) {
        sun.style.display  = theme === 'light' ? 'block' : 'none';
        moon.style.display = theme === 'dark'  ? 'block' : 'none';
    }
    sync(html.getAttribute('data-theme') || 'dark');
    tBtn?.addEventListener('click', () => {
        const next = (html.getAttribute('data-theme') || 'dark') === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
        sync(next);
    });
})();
</script>
</body>
</html>
