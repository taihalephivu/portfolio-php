<?php
$l  = $lang;
?>

<main class="page-main">
    <div class="container page-container">

        <div class="section-header reveal" style="margin-bottom: 50px; text-align: center;">
            <h1 class="section-title"><?php echo $t['projects_all_title']; ?></h1>
        </div>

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
        <div style="text-align:center; padding: 80px 0; color: var(--text-2);">
            <p><?php echo $l === 'vi' ? 'Chưa có dự án nào.' : 'No projects yet.'; ?></p>
        </div>
        <?php endif; ?>
        <p id="no-results" class="no-results" style="display:none">
            <?php echo $l === 'vi' ? 'Không tìm thấy dự án phù hợp.' : 'No matching projects found.'; ?>
        </p>
    </div>
</main>
