<?php
$seoData     = $seo ?? [];
$metaTitle   = $seoData['title'] ?? 'Tủ Sách — hungtech';
$metaDesc    = $seoData['description'] ?? 'Thư viện cá nhân lưu trữ tóm tắt, trích dẫn và cảm nghĩ sau khi đọc sách.';
$metaRobots  = $seoData['robots'] ?? 'index, follow';
$canonical   = $seoData['canonical'] ?? '';
$ogType      = $seoData['ogType'] ?? 'website';
$ogImage     = $seoData['ogImage'] ?? $this->absoluteMediaUrl('public/avatar.jpg');
$twitterCard = $seoData['twitterCard'] ?? 'summary';
$readerMode  = !empty($isReader);
?>
<!DOCTYPE html>
<html lang="vi" data-theme="dark" data-font="sans">
<head>
    <script>
        (function() {
            var t = localStorage.getItem('theme') || localStorage.getItem('ebook_theme') || 'dark';
            var f = localStorage.getItem('ebook_font') || 'sans';
            localStorage.setItem('theme', t);
            document.documentElement.setAttribute('data-theme', t);
            document.documentElement.setAttribute('data-font', f);
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($metaTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($metaDesc); ?>">
    <meta name="robots" content="<?php echo htmlspecialchars($metaRobots); ?>">
    <?php if ($canonical !== ''): ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical); ?>">
    <?php endif; ?>
    <link rel="icon" type="image/svg+xml" href="<?php echo $this->asset('public/favicon.svg'); ?>">
    <link rel="apple-touch-icon" href="<?php echo $this->asset('public/avatar.jpg'); ?>">

    <!-- Open Graph -->
    <meta property="og:type" content="<?php echo htmlspecialchars($ogType); ?>">
    <meta property="og:site_name" content="hungtech">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:title" content="<?php echo htmlspecialchars($metaTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($metaDesc); ?>">
    <?php if ($canonical !== ''): ?>
    <meta property="og:url" content="<?php echo htmlspecialchars($canonical); ?>">
    <?php endif; ?>
    <meta property="og:image" content="<?php echo htmlspecialchars($ogImage); ?>">
    <?php if ($ogType === 'article' && !empty($seoData['articlePublishedTime'])): ?>
    <meta property="article:published_time" content="<?php echo htmlspecialchars($seoData['articlePublishedTime']); ?>">
    <?php endif; ?>
    <?php if ($ogType === 'article' && !empty($seoData['articleAuthor'])): ?>
    <meta property="article:author" content="<?php echo htmlspecialchars($seoData['articleAuthor']); ?>">
    <?php endif; ?>

    <!-- Twitter Card -->
    <meta name="twitter:card" content="<?php echo htmlspecialchars($twitterCard); ?>">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($metaTitle); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($metaDesc); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($ogImage); ?>">

    <meta name="theme-color" content="#191919">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&display=swap">
    <link rel="stylesheet" href="<?php echo $this->asset('public/css/ebook.css'); ?>">
    <?php if (!empty($seoData['jsonLd'])): ?>
    <script type="application/ld+json"><?php echo json_encode($seoData['jsonLd'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
    <?php endif; ?>
</head>
<body<?php echo $readerMode ? ' class="is-reader"' : ''; ?>>
    <div class="reading-progress" id="reading-progress" aria-hidden="true"></div>

    <header class="topbar">
        <div class="topbar-inner">
            <div class="topbar-left">
                <a href="<?php echo $base; ?>/" class="back-site" title="Về trang chủ hungtech">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>hungtech.</span>
                </a>
                <span class="crumb-sep">/</span>
                <a href="<?php echo $base; ?>/ebook" class="crumb-current" id="crumb-home">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    <span>Tủ sách</span>
                </a>
                <?php if ($readerMode && !empty($crumbTitle)): ?>
                <span class="crumb-sep crumb-book">/</span>
                <span class="crumb-book-title"><?php echo htmlspecialchars($crumbTitle); ?></span>
                <?php endif; ?>
            </div>

            <div class="topbar-right">
                <button type="button" class="icon-btn font-toggle" id="font-toggle" title="Đổi kiểu chữ đọc (Sans / Serif)" aria-label="Đổi kiểu chữ">
                    <span id="font-label">Aa</span>
                </button>
                <button type="button" class="icon-btn" id="theme-toggle" title="Đổi giao diện Sáng / Tối" aria-label="Đổi giao diện">
                    <svg id="icon-moon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <svg id="icon-sun" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" hidden><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                </button>
            </div>
        </div>
    </header>
