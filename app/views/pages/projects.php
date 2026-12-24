<?php
$l  = $lang;
?>

<!-- ═══════════════ PROJECTS PAGE HERO ═══════════════ -->
<section class="page-hero">
    <div class="container">
        <div class="page-hero-content reveal">
            <h1 class="page-hero-title"><?php echo $t['projects_all_title']; ?></h1>
            <p class="page-hero-desc">
                <?php echo $l === 'vi'
                    ? 'Tổng hợp tất cả các dự án tôi đã thực hiện – từ web app, dashboard đến các công cụ tiện ích.'
                    : 'A complete collection of all projects I\'ve built – from web apps and dashboards to utility tools.'; ?>
            </p>
        </div>
    </div>
</section>

<main>

<!-- ═══════════════ ALL PROJECTS ═══════════════ -->
<section id="all-projects" style="padding-top: 40px;">
    <div class="container">
        <div class="projects-grid" id="projects-grid">
            <?php foreach ($projects as $proj): ?>
            <div class="card project-card project-item reveal">
                <div class="project-thumb">
                    <img src="<?php echo htmlspecialchars($proj['image']); ?>"
                         alt="<?php echo htmlspecialchars($proj['title'][$l] ?? $proj['title']['vi']); ?>"
                         loading="lazy"
                         decoding="async">
                    <div class="project-overlay">
                        <?php if (!empty($proj['demo'])): ?>
                        <a href="<?php echo htmlspecialchars($proj['demo']); ?>" target="_blank" rel="noopener" class="btn btn-yellow btn-sm"><?php echo $t['view_demo']; ?></a>
                        <?php endif; ?>
                        <?php if (!empty($proj['repo'])): ?>
                        <a href="<?php echo htmlspecialchars($proj['repo']); ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm" style="color:#fff;border-color:rgba(255,255,255,0.4)"><?php echo $t['view_repo']; ?></a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="project-body">
                    <span class="project-cat"><?php echo htmlspecialchars($proj['category'][$l] ?? $proj['category']['vi'] ?? ''); ?></span>
                    <h3 class="project-name"><?php echo htmlspecialchars($proj['title'][$l] ?? $proj['title']['vi'] ?? ''); ?></h3>
                    <p class="project-desc"><?php echo htmlspecialchars($proj['desc'][$l] ?? $proj['desc']['vi'] ?? ''); ?></p>
                    <div class="project-tags">
                        <?php foreach ($proj['tags'] as $tag): ?>
                        <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if (empty($projects)): ?>
        <p style="text-align:center; color: var(--text-muted); padding: 60px 0; font-size: 1.1rem;">
            <?php echo $l === 'vi' ? 'Chưa có dự án nào.' : 'No projects yet.'; ?>
        </p>
        <?php endif; ?>
        <p id="no-results" class="no-results" style="display:none">
            <?php echo $l === 'vi' ? 'Không tìm thấy dự án phù hợp.' : 'No matching projects found.'; ?>
        </p>
    </div>
</section>

</main>
