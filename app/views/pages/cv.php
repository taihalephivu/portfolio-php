<?php
$l           = $lang;
$experiences = $profile['experiences'][$l] ?? ($profile['experiences']['vi'] ?? []);
$skills      = $profile['skills'] ?? [];
$displayName = $l === 'vi' ? ($profile['name'] ?? '') : ($profile['name_en'] ?? $profile['name'] ?? '');
$displayRole = $profile['title'][$l] ?? ($profile['title']['vi'] ?? '');
$emailAddr   = $profile['email'] ?? '';

$cvFile    = trim((string)($profile['cv_file'] ?? ''));
$hasCvFile = false;
$cvHref    = '';
if ($cvFile !== '' && $cvFile !== '#') {
    if (preg_match('#^https?://#i', $cvFile)) {
        $hasCvFile = true;
        $cvHref    = $cvFile;
    } elseif (is_file(dirname(__DIR__, 3) . '/' . ltrim($cvFile, '/'))) {
        $hasCvFile = true;
        $cvHref    = $base . '/' . ltrim($cvFile, '/');
    }
}
?>

<section class="page-hero">
    <div class="container-narrow">
        <h1 class="page-hero-title"><?php echo htmlspecialchars($displayName); ?></h1>
        <?php if ($displayRole !== ''): ?>
        <p class="page-hero-desc"><?php echo htmlspecialchars($displayRole); ?></p>
        <?php endif; ?>

        <?php if ($emailAddr !== ''): ?>
        <div class="cv-hero-meta">
            <a href="mailto:<?php echo htmlspecialchars($emailAddr); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                <span><?php echo htmlspecialchars($emailAddr); ?></span>
            </a>
        </div>
        <?php endif; ?>

        <div class="cv-hero-actions">
            <?php if ($hasCvFile): ?>
            <a href="<?php echo htmlspecialchars($cvHref); ?>" download class="btn btn-primary btn-sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <?php echo $t['cv_download']; ?>
            </a>
            <?php else: ?>
            <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                <?php echo $l === 'vi' ? 'In / Lưu PDF' : 'Print / Save PDF'; ?>
            </button>
            <?php endif; ?>
            <a href="#contact" class="btn btn-outline btn-sm">
                <?php echo $t['hero_cta']; ?>
            </a>
        </div>
    </div>
</section>

<main class="subpage-body">
    <div class="container-narrow">
        <div class="cv-block">
            <h2 class="cv-block-title"><?php echo $t['exp_title']; ?></h2>
            <?php if (!empty($experiences)): ?>
            <div class="timeline-wrapper">
                <?php foreach ($experiences as $exp): ?>
                <div class="card timeline-item">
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
            <?php else: ?>
            <div class="empty-state">
                <?php echo $l === 'vi' ? 'Chưa có thông tin học vấn hoặc kinh nghiệm.' : 'No education or experience entries yet.'; ?>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($skills)): ?>
        <div class="cv-block">
            <h2 class="cv-block-title"><?php echo $t['skills_title']; ?></h2>
            <div class="skills-grid">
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
        <?php endif; ?>
    </div>
</main>
