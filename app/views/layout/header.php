<?php
$seoData     = $seo ?? [];
$metaTitle   = !empty($seoData['fullTitle'])
    ? $seoData['fullTitle']
    : (isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' | hungtech' : 'Hưng – Software Engineer & Portfolio');
$metaDesc    = $seoData['description'] ?? 'Portfolio cá nhân của Hưng – Software Engineer & UI/UX Designer. Dự án, bài viết và thông tin liên hệ.';
$metaRobots  = $seoData['robots'] ?? 'index, follow';
$canonical   = $seoData['canonical'] ?? $this->canonicalUrl('');
$ogType      = $seoData['ogType'] ?? 'website';
$ogImage     = $seoData['ogImage'] ?? $this->absoluteMediaUrl('public/avatar.jpg');
$twitterCard = $seoData['twitterCard'] ?? 'summary';
$ogLocale    = $lang === 'vi' ? 'vi_VN' : 'en_US';
?>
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
    <meta property="og:locale" content="<?php echo $ogLocale; ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($metaTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($metaDesc); ?>">
    <?php if ($canonical !== ''): ?>
    <meta property="og:url" content="<?php echo htmlspecialchars($canonical); ?>">
    <?php endif; ?>
    <meta property="og:image" content="<?php echo htmlspecialchars($ogImage); ?>">
    <?php if ($ogType === 'article'): ?>
        <?php if (!empty($seoData['articlePublishedTime'])): ?>
    <meta property="article:published_time" content="<?php echo htmlspecialchars($seoData['articlePublishedTime']); ?>">
        <?php endif; ?>
        <?php if (!empty($seoData['articleAuthor'])): ?>
    <meta property="article:author" content="<?php echo htmlspecialchars($seoData['articleAuthor']); ?>">
        <?php endif; ?>
        <?php foreach (($seoData['articleTags'] ?? []) as $aTag): ?>
    <meta property="article:tag" content="<?php echo htmlspecialchars($aTag); ?>">
        <?php endforeach; ?>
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
    <link rel="stylesheet" href="<?php echo $this->asset('public/css/style.css'); ?>">
    <?php if (!empty($seoData['jsonLd'])): ?>
    <script type="application/ld+json"><?php echo json_encode($seoData['jsonLd'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
    <?php endif; ?>
</head>
<body>
    <!-- Background Glows -->
    <div class="bg-glow bg-glow-1"></div>
    <div class="bg-glow bg-glow-2"></div>

    <!-- ═══════════════ NAVBAR ═══════════════ -->
    <nav class="navbar" id="navbar">
        <div class="container nav-container">
            <!-- Logo -->
            <a href="<?php echo $base; ?>/" class="logo">hungtech.</a>

            <!-- Nav Links -->
            <ul class="nav-links" id="nav-links">
                <li class="mobile-nav-search">
                    <div class="search-box mobile-search-box">
                        <span class="search-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        </span>
                        <input type="search" id="mobile-search-input" placeholder="<?php echo htmlspecialchars($t['search_ph'] ?? 'Search...'); ?>" autocomplete="off">
                    </div>
                    <div id="mobile-search-results" class="mobile-search-results"></div>
                </li>
                <li><a href="<?php echo $base; ?>/#hero"       id="nav-home"><?php echo $t['nav_home']; ?></a></li>
                <li><a href="<?php echo $base; ?>/projects"    id="nav-projects"><?php echo $t['nav_projects']; ?></a></li>
                <li><a href="<?php echo $base; ?>/blog"        id="nav-blog"><?php echo $t['nav_blog']; ?></a></li>
                <li><a href="<?php echo $base; ?>/ebook"       id="nav-ebook"><?php echo $t['nav_ebook']; ?></a></li>
                <li><a href="<?php echo $base; ?>/#about"      id="nav-about"><?php echo $t['nav_about']; ?></a></li>
                <li><a href="<?php echo $base; ?>/cv"          id="nav-cv"><?php echo $t['nav_cv']; ?></a></li>
                <li><a href="#contact"                     id="nav-contact"><?php echo $t['nav_contact']; ?></a></li>
            </ul>

            <!-- Controls -->
            <div class="nav-controls">
                <div class="nav-search-wrapper">
                    <div class="search-box nav-search-box">
                        <span class="search-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        </span>
                        <input type="text" id="nav-search-input" placeholder="<?php echo htmlspecialchars($t['search_ph'] ?? 'Search...'); ?>" autocomplete="off">
                    </div>
                    <div id="nav-search-results" class="nav-search-results"></div>
                </div>

                <!-- Theme toggle -->
                <button id="theme-toggle" class="control-btn" aria-label="Toggle theme" title="Toggle theme">
                    <svg id="icon-moon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <svg id="icon-sun"  xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                </button>

                <!-- Language switch -->
                <div class="lang-switch">
                    <a href="?lang=vi" rel="nofollow" class="<?php echo $lang === 'vi' ? 'active' : ''; ?>" id="lang-vi">VI</a>
                    <span>|</span>
                    <a href="?lang=en" rel="nofollow" class="<?php echo $lang === 'en' ? 'active' : ''; ?>" id="lang-en">EN</a>
                </div>

                <!-- Mobile hamburger -->
                <button class="hamburger" id="hamburger" aria-label="Menu" aria-expanded="false" aria-controls="nav-links">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </nav>
    <div class="nav-backdrop" id="nav-backdrop"></div>
