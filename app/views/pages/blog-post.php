<?php
$l = $lang;
$isoPostDate = !empty($post['date']) ? date('Y-m-d', strtotime($post['date'])) : date('Y-m-d');
$displayPostDate = !empty($post['date']) ? date('d/m/Y', strtotime($post['date'])) : date('d/m/Y');
$tocItems = $toc ?? [];
$hasToc = count($tocItems) >= 2;
$minTocLevel = $hasToc ? min(array_column($tocItems, 'level')) : 2;
$tocTitle = $t['toc_title'] ?? ($l === 'vi' ? 'Mục lục' : 'Contents');
?>

<main class="page-main">
    <div class="container <?php echo $hasToc ? 'post-layout-wrap' : 'page-container-narrow'; ?>">
        <article class="<?php echo $hasToc ? 'post-article' : ''; ?>">

            <!-- Header -->
            <header class="post-single-header">
                <a href="<?php echo $base; ?>/blog" class="btn btn-outline btn-sm" style="margin-bottom: 24px; display:inline-flex; align-items:center;">
                    <?php echo $t['back_to_blog']; ?>
                </a>

                <div class="post-date" style="margin-bottom: 14px; font-size: 0.9rem; display:flex; gap: 16px; flex-wrap: wrap; color: var(--text-3);">
                    <span style="display:flex; align-items:center; gap:5px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <?php echo $t['published_on']; ?>: <time datetime="<?php echo htmlspecialchars($isoPostDate); ?>"><?php echo $displayPostDate; ?></time>
                    </span>
                    <span style="display:flex; align-items:center; gap:5px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <?php echo htmlspecialchars($post['author'] ?? 'Hưng'); ?>
                    </span>
                </div>

                <h1 class="post-single-title">
                    <?php echo htmlspecialchars($post['title'][$l] ?? $post['title']['vi'] ?? ''); ?>
                </h1>

                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top: 16px;">
                    <?php foreach (($post['tags'] ?? []) as $tag): ?>
                    <span class="post-tag"><?php echo htmlspecialchars($tag); ?></span>
                    <?php endforeach; ?>
                </div>
            </header>

            <!-- Thumbnail -->
            <?php if (!empty($post['image'])): ?>
            <img src="<?php echo htmlspecialchars($post['image']); ?>"
                 alt="<?php echo htmlspecialchars($post['title'][$l] ?? $post['title']['vi'] ?? ''); ?>"
                 class="post-single-thumb"
                 fetchpriority="high"
                 decoding="async">
            <?php endif; ?>

            <!-- Mobile / Tablet Collapsible TOC -->
            <?php if ($hasToc): ?>
            <details class="post-toc-mobile" id="post-toc-mobile">
                <summary class="post-toc-summary">
                    <span class="post-toc-summary-left">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                        <span><?php echo htmlspecialchars($tocTitle); ?></span>
                        <span class="post-toc-count"><?php echo count($tocItems); ?></span>
                    </span>
                    <span class="post-toc-toggle-sign" aria-hidden="true"></span>
                </summary>
                <nav class="post-toc-list" aria-label="<?php echo htmlspecialchars($tocTitle); ?>">
                    <?php foreach ($tocItems as $item):
                        $depth = max(0, min(2, (int)$item['level'] - $minTocLevel));
                    ?>
                    <a href="#<?php echo htmlspecialchars($item['id']); ?>"
                       class="post-toc-link toc-depth-<?php echo $depth; ?>"
                       data-toc-id="<?php echo htmlspecialchars($item['id']); ?>">
                        <?php echo htmlspecialchars($item['text']); ?>
                    </a>
                    <?php endforeach; ?>
                </nav>
            </details>
            <?php endif; ?>

            <!-- Server-side rendered Markdown Content -->
            <div class="card post-content-card">
                <div class="post-content" id="blog-content">
                    <?php echo $renderedContent ?? ''; ?>
                </div>
            </div>

            <!-- Back -->
            <div style="margin-top: 40px; text-align: center;">
                <a href="<?php echo $base; ?>/blog" class="btn btn-outline">
                    <?php echo $t['back_to_blog']; ?>
                </a>
            </div>
        </article>

        <!-- Desktop Sticky TOC Sidebar -->
        <?php if ($hasToc): ?>
        <aside class="post-toc-aside" aria-label="<?php echo htmlspecialchars($tocTitle); ?>">
            <div class="post-toc-label"><?php echo htmlspecialchars($tocTitle); ?></div>
            <nav class="post-toc-nav" id="post-toc-nav">
                <?php foreach ($tocItems as $item):
                    $depth = max(0, min(2, (int)$item['level'] - $minTocLevel));
                ?>
                <a href="#<?php echo htmlspecialchars($item['id']); ?>"
                   class="post-toc-link toc-depth-<?php echo $depth; ?>"
                   data-toc-id="<?php echo htmlspecialchars($item['id']); ?>">
                    <?php echo htmlspecialchars($item['text']); ?>
                </a>
                <?php endforeach; ?>
            </nav>
        </aside>
        <?php endif; ?>
    </div>
</main>
