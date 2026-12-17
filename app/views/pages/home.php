<?php
$l           = $lang;
$so          = $profile['social'] ?? [];
$skills      = $profile['skills'] ?? [];
$experiences = $profile['experiences'][$l] ?? ($profile['experiences']['vi'] ?? []);
$bioText     = trim($profile['bio'][$l] ?? ($profile['bio']['vi'] ?? ''));
$displayName = $l === 'vi' ? ($profile['name'] ?? '') : ($profile['name_en'] ?? $profile['name'] ?? '');
$displayRole = $profile['title'][$l] ?? ($profile['title']['vi'] ?? '');
$projTotal   = isset($totalProjects) ? (int)$totalProjects : count($projects);
$fmtNum      = static fn(int $n): string => str_pad((string)$n, 2, '0', STR_PAD_LEFT);
?>

<main class="home-main">

<!-- ═══════════════ HERO ═══════════════ -->
<section id="hero">
    <div class="container hero-content">
        <div class="hero-text">
            <div class="hero-eyebrow">
                <span class="status-dot"></span>
                <span><?php echo $l === 'vi' ? 'Sẵn sàng hợp tác' : 'Available for work'; ?></span>
            </div>
            <h1 class="hero-name"><?php echo htmlspecialchars($displayName); ?></h1>
            <?php if ($displayRole !== ''): ?>
            <p class="hero-title"><?php echo htmlspecialchars($displayRole); ?></p>
            <?php endif; ?>
            <?php if ($bioText !== ''): ?>
            <p class="hero-bio"><?php echo htmlspecialchars($bioText); ?></p>
            <?php endif; ?>

            <div class="hero-actions">
                <a href="#contact" class="btn btn-primary">
                    <?php echo $t['hero_cta']; ?>
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
                <a href="<?php echo $base; ?>/cv" class="btn btn-outline">
                    <?php echo $t['hero_cv']; ?>
                </a>
            </div>

            <div class="hero-social">
                <?php if (!empty($so['github'])): ?>
                <a href="<?php echo htmlspecialchars($so['github']); ?>" target="_blank" rel="noopener" class="social-icon-btn" title="GitHub" aria-label="GitHub" id="hero-github">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 .3a12 12 0 0 0-3.79 23.4c.6.1.83-.26.83-.57v-2.2c-3.34.72-4.04-1.61-4.04-1.61-.55-1.38-1.34-1.75-1.34-1.75-1.09-.75.08-.73.08-.73 1.2.08 1.83 1.24 1.83 1.24 1.07 1.83 2.8 1.3 3.49 1 .11-.78.42-1.3.76-1.6-2.66-.3-5.46-1.33-5.46-5.93 0-1.31.47-2.38 1.24-3.22-.13-.3-.54-1.52.11-3.17 0 0 1.01-.32 3.3 1.23a11.5 11.5 0 0 1 6.01 0c2.29-1.55 3.3-1.23 3.3-1.23.65 1.65.24 2.87.12 3.17.77.84 1.23 1.91 1.23 3.22 0 4.61-2.81 5.63-5.48 5.92.43.37.81 1.1.81 2.22v3.29c0 .32.22.68.83.57A12 12 0 0 0 12 .3z"/></svg>
                </a>
                <?php endif; ?>
                <?php if (!empty($so['linkedin'])): ?>
                <a href="<?php echo htmlspecialchars($so['linkedin']); ?>" target="_blank" rel="noopener" class="social-icon-btn" title="LinkedIn" aria-label="LinkedIn" id="hero-linkedin">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg>
                </a>
                <?php endif; ?>
                <?php if (!empty($so['facebook'])): ?>
                <a href="<?php echo htmlspecialchars($so['facebook']); ?>" target="_blank" rel="noopener" class="social-icon-btn" title="Facebook" aria-label="Facebook" id="hero-facebook">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                </a>
                <?php endif; ?>
                <?php if (!empty($so['telegram'])): ?>
                <a href="<?php echo htmlspecialchars($so['telegram']); ?>" target="_blank" rel="noopener" class="social-icon-btn" title="Telegram" aria-label="Telegram" id="hero-telegram">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M21.95 5.005l-3.306 15.617c-.25 1.118-.9 1.397-1.825.87l-5-3.688-2.415 2.32c-.267.267-.49.49-.1.49l.356-5.053 9.176-8.29c.4-.356-.088-.554-.619-.198L7.11 14.408l-4.907-1.533c-1.065-.334-1.085-1.065.223-1.577l19.175-7.397c.886-.334 1.661.199 1.35 1.104z"/></svg>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="hero-visual">
            <div class="avatar-frame">
                <img src="<?php echo $this->asset($profile['avatar'] ?? 'public/avatar.jpg'); ?>"
                     alt="<?php echo htmlspecialchars($displayName); ?>"
                     class="avatar-img"
                     id="hero-avatar">
                <div class="avatar-caption">
                    <span class="avatar-caption-left">
                        <span class="status-dot"></span>
                        <span>Always on, always ready.</span>
                    </span>
                    <span>VN</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════ ABOUT ═══════════════ -->
<section id="about">
    <div class="container">
        <div class="about-grid reveal">
            <div class="about-text">
                <div class="section-header">
                    <h2 class="section-title"><?php echo $t['about_title']; ?></h2>
                </div>
                <?php if ($bioText !== ''): ?>
                <p><?php echo htmlspecialchars($bioText); ?></p>
                <?php endif; ?>
                <p><?php echo $l === 'vi'
                    ? 'Tập trung xây dựng hệ thống web gọn nhẹ, rõ ràng và dễ bảo trì. Luôn học hỏi công nghệ mới, chú trọng hiệu năng thực tế và trải nghiệm người dùng.'
                    : 'Focused on building clean, lightweight, and maintainable web systems. Always learning and prioritizing real-world performance and user experience.'; ?>
                </p>
                <a href="<?php echo $base; ?>/cv" class="btn btn-primary">
                    <?php echo $t['hero_cv']; ?>
                </a>
            </div>
            <div class="about-stats">
                <div class="stat-card">
                    <div class="stat-num"><?php echo $fmtNum($projTotal); ?></div>
                    <div class="stat-label"><?php echo $l === 'vi' ? 'Dự án' : 'Projects'; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-num"><?php echo $fmtNum(count($posts)); ?></div>
                    <div class="stat-label"><?php echo $l === 'vi' ? 'Bài viết' : 'Articles'; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-num"><?php echo $fmtNum(count($skills)); ?></div>
                    <div class="stat-label"><?php echo $l === 'vi' ? 'Kỹ năng' : 'Skills'; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-num"><?php echo $fmtNum(count($experiences)); ?></div>
                    <div class="stat-label"><?php echo $l === 'vi' ? 'Cột mốc' : 'Milestones'; ?></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════ SKILLS (only shown when populated) ═══════════════ -->
<?php if (!empty($skills)): ?>
<section id="skills">
    <div class="container">
        <div class="section-header reveal">
            <h2 class="section-title"><?php echo $t['skills_title']; ?></h2>
        </div>
        <div class="skills-grid reveal">
            <?php foreach ($skills as $skill): ?>
            <div class="skill-card">
                <div class="skill-header">
                    <div class="skill-name">
                        <?php if (!empty($skill['icon'])): ?>
                        <span class="skill-icon"><?php echo htmlspecialchars($skill['icon']); ?></span>
                        <?php endif; ?>
                        <span><?php echo htmlspecialchars($skill['name'] ?? ''); ?></span>
                    </div>
                    <span class="skill-pct"><?php echo intval($skill['level'] ?? 0); ?>%</span>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" data-level="<?php echo max(0, min(100, intval($skill['level'] ?? 0))); ?>"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════════ EXPERIENCE / TIMELINE ═══════════════ -->
<?php if (!empty($experiences)): ?>
<section id="experience">
    <div class="container">
        <div class="section-header-row reveal">
            <h2 class="section-title"><?php echo $t['exp_title']; ?></h2>
            <a href="<?php echo $base; ?>/cv" class="btn btn-outline btn-sm">
                <?php echo $l === 'vi' ? 'Xem CV đầy đủ →' : 'View full CV →'; ?>
            </a>
        </div>
        <div class="timeline-wrapper">
            <?php foreach ($experiences as $exp): ?>
            <div class="card timeline-item reveal">
                <span class="exp-type <?php echo ($exp['type'] ?? '') === 'education' ? 'edu' : 'work'; ?>">
                    <?php echo ($exp['type'] ?? '') === 'education'
                        ? ($l === 'vi' ? 'Học tập' : 'Education')
                        : ($l === 'vi' ? 'Làm việc' : 'Work'); ?>
                </span>
                <h3 class="exp-title"><?php echo htmlspecialchars($exp['title'] ?? ''); ?></h3>
                <p class="exp-meta">
                    <?php echo htmlspecialchars($exp['company'] ?? ''); ?>
                    &nbsp;|&nbsp;
                    <span><?php echo htmlspecialchars($exp['period'] ?? ''); ?></span>
                </p>
                <?php if (!empty($exp['desc'])): ?>
                <p class="exp-desc"><?php echo htmlspecialchars($exp['desc']); ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════════ PROJECTS (PINNED) ═══════════════ -->
<section id="projects">
    <div class="container">
        <div class="section-header-row reveal">
            <h2 class="section-title"><?php echo $t['projects_title']; ?></h2>
            <a href="<?php echo $base; ?>/projects" class="btn btn-outline btn-sm"><?php echo $t['view_all']; ?></a>
        </div>
        <?php if (!empty($projects)): ?>
        <div class="projects-grid">
            <?php foreach ($projects as $proj):
                $pTitle = $proj['title'][$l] ?? $proj['title']['vi'] ?? '';
                $pCat   = $proj['category'][$l] ?? $proj['category']['vi'] ?? '';
                $pDesc  = $proj['desc'][$l] ?? $proj['desc']['vi'] ?? '';
            ?>
            <div class="card project-card reveal">
                <div class="project-thumb">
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
                    <h3 class="project-name"><?php echo htmlspecialchars($pTitle); ?></h3>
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
            <?php echo $l === 'vi' ? 'Chưa có dự án nào được ghim.' : 'No pinned projects yet.'; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ═══════════════ BLOG ═══════════════ -->
<section id="blog">
    <div class="container">
        <div class="section-header-row reveal">
            <h2 class="section-title"><?php echo $t['blog_title']; ?></h2>
            <a href="<?php echo $base; ?>/blog" class="btn btn-outline btn-sm"><?php echo $t['view_all']; ?></a>
        </div>
        <?php if (!empty($posts)): ?>
        <div class="blog-grid">
            <?php foreach (array_slice($posts, 0, 3) as $post):
                $bTitle   = $post['title'][$l] ?? $post['title']['vi'] ?? '';
                $bSummary = $post['summary'][$l] ?? $post['summary']['vi'] ?? '';
            ?>
            <a href="<?php echo $base; ?>/blog/<?php echo urlencode($post['slug'] ?? ''); ?>" class="card post-card reveal">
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
                    <h3 class="post-title"><?php echo htmlspecialchars($bTitle); ?></h3>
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
            <?php echo $l === 'vi' ? 'Chưa có bài viết nào được xuất bản.' : 'No articles published yet.'; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

</main>
