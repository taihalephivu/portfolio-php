<?php $l = $lang; ?>

<section class="page-hero">
    <div class="container">
        <h1 class="page-hero-title"><?php echo $t['blog_title']; ?></h1>
        <p class="page-hero-desc">
            <?php echo $l === 'vi'
                ? 'Ghi chú kỹ thuật, kinh nghiệm lập trình, hệ thống và homelab.'
                : 'Technical notes, software engineering thoughts, systems, and homelab experiments.'; ?>
        </p>
    </div>
</section>

<main class="subpage-body">
    <div class="container">
        <?php if (!empty($posts)): ?>
        <div class="blog-grid">
            <?php foreach ($posts as $post):
                $bTitle   = $post['title'][$l] ?? $post['title']['vi'] ?? '';
                $bSummary = $post['summary'][$l] ?? $post['summary']['vi'] ?? '';
            ?>
            <a href="<?php echo $base; ?>/blog/<?php echo urlencode($post['slug'] ?? ''); ?>" class="card post-card">
                <div class="post-thumb">
                    <?php if (!empty($post['image'])): ?>
                    <img src="<?php echo htmlspecialchars($post['image']); ?>" alt="<?php echo htmlspecialchars($bTitle); ?>" loading="lazy">
                    <?php else: ?>
                    <div class="thumb-placeholder">Article</div>
                    <?php endif; ?>
                </div>
                <div class="post-body">
                    <div class="post-date">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <?php echo date('d/m/Y', strtotime($post['date'] ?? 'now')); ?>
                    </div>
                    <h2 class="post-title"><?php echo htmlspecialchars($bTitle); ?></h2>
                    <?php if ($bSummary !== ''): ?>
                    <p class="post-summary"><?php echo htmlspecialchars($bSummary); ?></p>
                    <?php endif; ?>
                    <div class="post-footer">
                        <div class="post-tags">
                            <?php foreach (array_slice($post['tags'] ?? [], 0, 2) as $tag): ?>
                            <span class="post-tag"><?php echo htmlspecialchars($tag); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <span class="post-read-link"><?php echo $t['read_more']; ?> →</span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <?php echo $l === 'vi' ? 'Chưa có bài viết nào.' : 'No articles yet.'; ?>
        </div>
        <?php endif; ?>
    </div>
</main>
