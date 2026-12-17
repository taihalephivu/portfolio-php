<?php $l = $lang; ?>

<section class="page-hero">
    <div class="container">
        <h1 class="page-hero-title"><?php echo $t['projects_all_title']; ?></h1>
        <p class="page-hero-desc">
            <?php echo $l === 'vi'
                ? 'Tổng hợp các dự án đã thực hiện – từ web app, hệ thống quản trị đến các công cụ tiện ích.'
                : 'A collection of projects I have built – from web apps and dashboards to utility tools.'; ?>
        </p>
    </div>
</section>

<main class="subpage-body">
    <div class="container">
        <?php if (!empty($projects)): ?>
        <div class="projects-grid">
            <?php foreach ($projects as $proj):
                $pTitle = $proj['title'][$l] ?? $proj['title']['vi'] ?? '';
                $pCat   = $proj['category'][$l] ?? $proj['category']['vi'] ?? '';
                $pDesc  = $proj['desc'][$l] ?? $proj['desc']['vi'] ?? '';
            ?>
            <div class="card project-card">
                <div class="project-thumb">
                    <?php if (!empty($proj['pinned'])): ?>
                    <span class="project-pin-badge"><?php echo $l === 'vi' ? 'Nổi bật' : 'Featured'; ?></span>
                    <?php endif; ?>
                    <?php if (!empty($proj['image'])): ?>
                    <img src="<?php echo htmlspecialchars($proj['image']); ?>" alt="<?php echo htmlspecialchars($pTitle); ?>" loading="lazy">
                    <?php else: ?>
                    <div class="thumb-placeholder"><?php echo htmlspecialchars($pCat ?: 'Project'); ?></div>
                    <?php endif; ?>
                </div>
                <div class="project-body">
                    <?php if ($pCat !== ''): ?>
                    <span class="project-cat"><?php echo htmlspecialchars($pCat); ?></span>
                    <?php endif; ?>
                    <h2 class="project-name"><?php echo htmlspecialchars($pTitle); ?></h2>
                    <p class="project-desc"><?php echo htmlspecialchars($pDesc); ?></p>
                    <?php if (!empty($proj['tags'])): ?>
                    <div class="project-tags">
                        <?php foreach ($proj['tags'] as $tag): ?>
                        <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($proj['demo']) || !empty($proj['repo'])): ?>
                    <div class="project-links">
                        <?php if (!empty($proj['demo'])): ?>
                        <a href="<?php echo htmlspecialchars($proj['demo']); ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm"><?php echo $t['view_demo']; ?> ↗</a>
                        <?php endif; ?>
                        <?php if (!empty($proj['repo'])): ?>
                        <a href="<?php echo htmlspecialchars($proj['repo']); ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm"><?php echo $t['view_repo']; ?></a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <?php echo $l === 'vi' ? 'Chưa có dự án nào.' : 'No projects yet.'; ?>
        </div>
        <?php endif; ?>
    </div>
</main>
