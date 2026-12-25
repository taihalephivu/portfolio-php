<?php
$skills_data = $profile['skills'] ?? [];
$exp_vi      = $profile['experiences']['vi'] ?? [];
$exp_en      = $profile['experiences']['en'] ?? [];
$isVI        = $lang === 'vi';
?>
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <h1><?php echo htmlspecialchars($t['admin_profile']); ?></h1>
        <span class="admin-topbar-sub">
            <?php echo $isVI ? 'Quản lý thông tin cá nhân, mạng xã hội, kỹ năng và kinh nghiệm CV' : 'Manage personal bio, social links, skills, and CV timeline'; ?>
        </span>
    </div>
    <div class="admin-topbar-actions">
        <a href="<?php echo $base; ?>/cv" target="_blank" class="admin-btn admin-btn-secondary">
            <?php echo $isVI ? 'Xem CV ↗' : 'View CV ↗'; ?>
        </a>
        <button type="submit" form="profile-editor-form" class="admin-btn admin-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            <?php echo $isVI ? 'Lưu thay đổi' : 'Save Changes'; ?>
        </button>
    </div>
</div>

<div class="admin-content">
    <?php if (!empty($success)): ?>
    <div class="admin-alert success">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <span><?php echo htmlspecialchars($success); ?></span>
    </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
    <div class="admin-alert error">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span><?php echo htmlspecialchars($error); ?></span>
    </div>
    <?php endif; ?>

    <!-- Section Switcher Tabs -->
    <div class="admin-tabs" id="profile-tabs" style="flex-wrap:wrap;">
        <button type="button" class="admin-tab-btn active" data-ptab="basic"><?php echo $isVI ? 'Thông tin & MXH' : 'Basic & Social'; ?></button>
        <button type="button" class="admin-tab-btn" data-ptab="skills"><?php echo $isVI ? 'Kỹ năng' : 'Skills'; ?> (<?php echo count($skills_data); ?>)</button>
        <button type="button" class="admin-tab-btn" data-ptab="exp-vi"><?php echo $isVI ? 'Kinh nghiệm (VI)' : 'Experience (VI)'; ?> (<?php echo count($exp_vi); ?>)</button>
        <button type="button" class="admin-tab-btn" data-ptab="exp-en"><?php echo $isVI ? 'Kinh nghiệm (EN)' : 'Experience (EN)'; ?> (<?php echo count($exp_en); ?>)</button>
    </div>

    <form method="POST" action="" id="profile-editor-form" class="admin-form">
        <?php echo Auth::csrfField(); ?>

        <!-- ═══════════ TAB 1: BASIC & SOCIAL ═══════════ -->
        <div class="admin-tab-panel active" id="ptab-basic">
            <div style="display:flex; flex-direction:column; gap:12px;">
                <div class="admin-card">
                    <div class="profile-section-title"><?php echo $isVI ? 'Thông tin cơ bản' : 'Basic Information'; ?></div>
                    <div class="form-grid">
                        <div class="field">
                            <label>Tên (VI)</label>
                            <input type="text" name="name" value="<?php echo htmlspecialchars($profile['name'] ?? ''); ?>">
                        </div>
                        <div class="field">
                            <label>Name (EN)</label>
                            <input type="text" name="name_en" value="<?php echo htmlspecialchars($profile['name_en'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label>Chức danh (VI)</label>
                            <input type="text" name="title_vi" value="<?php echo htmlspecialchars($profile['title']['vi'] ?? ''); ?>">
                        </div>
                        <div class="field">
                            <label>Job Title (EN)</label>
                            <input type="text" name="title_en" value="<?php echo htmlspecialchars($profile['title']['en'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label>Tiểu sử ngắn (VI)</label>
                            <textarea name="bio_vi" rows="4"><?php echo htmlspecialchars($profile['bio']['vi'] ?? ''); ?></textarea>
                        </div>
                        <div class="field">
                            <label>Short Bio (EN)</label>
                            <textarea name="bio_en" rows="4"><?php echo htmlspecialchars($profile['bio']['en'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="field" style="margin-bottom:0;">
                        <label>Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>">
                    </div>
                </div>

                <div class="admin-card">
                    <div class="profile-section-title"><?php echo $isVI ? 'Liên kết mạng xã hội' : 'Social Links'; ?></div>
                    <div class="form-grid">
                        <div class="field">
                            <label>GitHub URL</label>
                            <input type="url" name="github" value="<?php echo htmlspecialchars($profile['social']['github'] ?? ''); ?>" placeholder="https://github.com/...">
                        </div>
                        <div class="field">
                            <label>LinkedIn URL</label>
                            <input type="url" name="linkedin" value="<?php echo htmlspecialchars($profile['social']['linkedin'] ?? ''); ?>" placeholder="https://linkedin.com/in/...">
                        </div>
                        <div class="field" style="margin-bottom:0;">
                            <label>Facebook URL</label>
                            <input type="url" name="facebook" value="<?php echo htmlspecialchars($profile['social']['facebook'] ?? ''); ?>" placeholder="https://fb.com/...">
                        </div>
                        <div class="field" style="margin-bottom:0;">
                            <label>Telegram URL</label>
                            <input type="url" name="telegram" value="<?php echo htmlspecialchars($profile['social']['telegram'] ?? ''); ?>" placeholder="https://t.me/...">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════ TAB 2: SKILLS ═══════════ -->
        <div class="admin-tab-panel" id="ptab-skills">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-card-title"><?php echo $isVI ? 'Danh sách kỹ năng' : 'Skills List'; ?></h2>
                    <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" onclick="addSkill()">
                        + <?php echo $isVI ? 'Thêm kỹ năng' : 'Add Skill'; ?>
                    </button>
                </div>
                <div id="skills-list" class="skills-card-grid">
                    <?php foreach ($skills_data as $i => $skill):
                        $lvl = max(0, min(100, intval($skill['level'] ?? 0)));
                    ?>
                    <div class="skill-card-item">
                        <div class="skill-card-top">
                            <input type="text" name="skills[<?php echo $i; ?>][icon]"
                                   value="<?php echo htmlspecialchars($skill['icon'] ?? ''); ?>"
                                   placeholder="💻" class="skill-icon-input">
                            <input type="text" name="skills[<?php echo $i; ?>][name]"
                                   value="<?php echo htmlspecialchars($skill['name'] ?? ''); ?>"
                                   placeholder="<?php echo $isVI ? 'Tên kỹ năng' : 'Skill name'; ?>" class="skill-name-input">
                            <button type="button" class="skill-delete-btn" onclick="removeItem(this.closest('.skill-card-item'))" title="<?php echo $isVI ? 'Xóa' : 'Remove'; ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                            </button>
                        </div>
                        <div>
                            <div class="skill-level-header">
                                <span><?php echo $isVI ? 'Mức độ thành thạo' : 'Proficiency'; ?></span>
                                <span class="skill-level-pct"><?php echo $lvl; ?>%</span>
                            </div>
                            <div class="skill-range-row">
                                <input type="range" min="0" max="100" value="<?php echo $lvl; ?>" class="skill-range-input" oninput="syncSkillLevel(this, 'range')">
                                <input type="number" name="skills[<?php echo $i; ?>][level]" value="<?php echo $lvl; ?>" min="0" max="100" class="skill-level-num" oninput="syncSkillLevel(this, 'number')">
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ═══════════ TAB 3: EXPERIENCES VI ═══════════ -->
        <div class="admin-tab-panel" id="ptab-exp-vi">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-card-title"><?php echo $isVI ? 'Học vấn & Kinh nghiệm (Tiếng Việt)' : 'Education & Experience (VI)'; ?></h2>
                    <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" onclick="addExpVI()">
                        + <?php echo $isVI ? 'Thêm mục (VI)' : 'Add Entry (VI)'; ?>
                    </button>
                </div>
                <div id="exp-vi-list">
                    <?php foreach ($exp_vi as $i => $exp): ?>
                    <div class="profile-exp-item">
                        <div class="profile-exp-item-header">
                            <span class="exp-type-badge <?php echo ($exp['type'] ?? '') === 'education' ? 'edu' : 'work'; ?>">
                                <?php echo ($exp['type'] ?? '') === 'education' ? 'Học tập' : 'Làm việc'; ?>
                            </span>
                            <button type="button" class="admin-action-btn delete" onclick="removeItem(this.closest('.profile-exp-item'))">
                                <?php echo $isVI ? 'Xóa' : 'Remove'; ?>
                            </button>
                        </div>
                        <div class="profile-exp-item-grid">
                            <div class="field" style="margin-bottom:0;">
                                <label><?php echo $isVI ? 'Loại' : 'Type'; ?></label>
                                <select name="experiences_vi[<?php echo $i; ?>][type]" onchange="updateBadge(this)">
                                    <option value="education" <?php echo ($exp['type'] ?? '') === 'education' ? 'selected' : ''; ?>>Học tập</option>
                                    <option value="work" <?php echo ($exp['type'] ?? '') === 'work' ? 'selected' : ''; ?>>Làm việc</option>
                                </select>
                            </div>
                            <div class="field" style="margin-bottom:0;">
                                <label>Chức danh / Bằng cấp</label>
                                <input type="text" name="experiences_vi[<?php echo $i; ?>][title]" value="<?php echo htmlspecialchars($exp['title'] ?? ''); ?>">
                            </div>
                            <div class="field" style="margin-bottom:0;">
                                <label>Nơi làm việc / Trường</label>
                                <input type="text" name="experiences_vi[<?php echo $i; ?>][company]" value="<?php echo htmlspecialchars($exp['company'] ?? ''); ?>">
                            </div>
                            <div class="field" style="margin-bottom:0;">
                                <label>Thời gian</label>
                                <input type="text" name="experiences_vi[<?php echo $i; ?>][period]" value="<?php echo htmlspecialchars($exp['period'] ?? ''); ?>" placeholder="2020 – 2024">
                            </div>
                            <div class="field full-width" style="margin-bottom:0;">
                                <label>Mô tả</label>
                                <textarea name="experiences_vi[<?php echo $i; ?>][desc]" style="min-height:76px;"><?php echo htmlspecialchars($exp['desc'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ═══════════ TAB 4: EXPERIENCES EN ═══════════ -->
        <div class="admin-tab-panel" id="ptab-exp-en">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-card-title"><?php echo $isVI ? 'Học vấn & Kinh nghiệm (English)' : 'Education & Experience (EN)'; ?></h2>
                    <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" onclick="addExpEN()">
                        + <?php echo $isVI ? 'Thêm mục (EN)' : 'Add Entry (EN)'; ?>
                    </button>
                </div>
                <div id="exp-en-list">
                    <?php foreach ($exp_en as $i => $exp): ?>
                    <div class="profile-exp-item">
                        <div class="profile-exp-item-header">
                            <span class="exp-type-badge <?php echo ($exp['type'] ?? '') === 'education' ? 'edu' : 'work'; ?>">
                                <?php echo ($exp['type'] ?? '') === 'education' ? 'Education' : 'Work'; ?>
                            </span>
                            <button type="button" class="admin-action-btn delete" onclick="removeItem(this.closest('.profile-exp-item'))">
                                Remove
                            </button>
                        </div>
                        <div class="profile-exp-item-grid">
                            <div class="field" style="margin-bottom:0;">
                                <label>Type</label>
                                <select name="experiences_en[<?php echo $i; ?>][type]" onchange="updateBadge(this)">
                                    <option value="education" <?php echo ($exp['type'] ?? '') === 'education' ? 'selected' : ''; ?>>Education</option>
                                    <option value="work" <?php echo ($exp['type'] ?? '') === 'work' ? 'selected' : ''; ?>>Work</option>
                                </select>
                            </div>
                            <div class="field" style="margin-bottom:0;">
                                <label>Title / Degree</label>
                                <input type="text" name="experiences_en[<?php echo $i; ?>][title]" value="<?php echo htmlspecialchars($exp['title'] ?? ''); ?>">
                            </div>
                            <div class="field" style="margin-bottom:0;">
                                <label>Company / School</label>
                                <input type="text" name="experiences_en[<?php echo $i; ?>][company]" value="<?php echo htmlspecialchars($exp['company'] ?? ''); ?>">
                            </div>
                            <div class="field" style="margin-bottom:0;">
                                <label>Period</label>
                                <input type="text" name="experiences_en[<?php echo $i; ?>][period]" value="<?php echo htmlspecialchars($exp['period'] ?? ''); ?>" placeholder="2020 – 2024">
                            </div>
                            <div class="field full-width" style="margin-bottom:0;">
                                <label>Description</label>
                                <textarea name="experiences_en[<?php echo $i; ?>][desc]" style="min-height:76px;"><?php echo htmlspecialchars($exp['desc'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Sticky Save Bar -->
        <div class="admin-sticky-save">
            <span style="font-size: 0.84rem; color: var(--adm-text-2);">
                <?php echo $isVI ? 'Mọi thay đổi ở cả 4 tab sẽ được lưu cùng lúc.' : 'Changes across all tabs are saved together.'; ?>
            </span>
            <button type="submit" class="admin-btn admin-btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                <?php echo $isVI ? 'Cập nhật hồ sơ' : 'Update Profile'; ?>
            </button>
        </div>
    </form>
</div>

<script>
let skillCount = <?php echo count($skills_data); ?>;
let expVICount = <?php echo count($exp_vi); ?>;
let expENCount = <?php echo count($exp_en); ?>;

// Section Tabs
document.querySelectorAll('#profile-tabs .admin-tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const target = btn.dataset.ptab;
        document.querySelectorAll('#profile-tabs .admin-tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        ['basic', 'skills', 'exp-vi', 'exp-en'].forEach(k => {
            document.getElementById('ptab-' + k)?.classList.toggle('active', k === target);
        });
    });
});

function removeItem(el) {
    if (confirm('<?php echo $isVI ? 'Xóa mục này?' : 'Remove this item?'; ?>')) el.remove();
}

function syncSkillLevel(input, source) {
    const v    = Math.max(0, Math.min(100, parseInt(input.value) || 0));
    const card = input.closest('.skill-card-item');
    card.querySelector('.skill-level-pct').textContent = v + '%';
    if (source === 'range') {
        card.querySelector('.skill-level-num').value = v;
    } else {
        card.querySelector('.skill-range-input').value = v;
    }
}

function updateBadge(select) {
    const item  = select.closest('.profile-exp-item');
    const badge = item.querySelector('.exp-type-badge');
    const isEdu = select.value === 'education';
    const isVI  = select.name.includes('experiences_vi');
    badge.className = 'exp-type-badge ' + (isEdu ? 'edu' : 'work');
    badge.textContent = isEdu
        ? (isVI ? 'Học tập' : 'Education')
        : (isVI ? 'Làm việc' : 'Work');
}

function addSkill() {
    const idx  = skillCount++;
    const card = document.createElement('div');
    card.className = 'skill-card-item';
    card.innerHTML = `
        <div class="skill-card-top">
            <input type="text" name="skills[${idx}][icon]" placeholder="💻" class="skill-icon-input">
            <input type="text" name="skills[${idx}][name]" placeholder="<?php echo $isVI ? 'Tên kỹ năng' : 'Skill name'; ?>" class="skill-name-input">
            <button type="button" class="skill-delete-btn" onclick="removeItem(this.closest('.skill-card-item'))" title="<?php echo $isVI ? 'Xóa' : 'Remove'; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
            </button>
        </div>
        <div>
            <div class="skill-level-header">
                <span><?php echo $isVI ? 'Mức độ thành thạo' : 'Proficiency'; ?></span>
                <span class="skill-level-pct">80%</span>
            </div>
            <div class="skill-range-row">
                <input type="range" min="0" max="100" value="80" class="skill-range-input" oninput="syncSkillLevel(this, 'range')">
                <input type="number" name="skills[${idx}][level]" value="80" min="0" max="100" class="skill-level-num" oninput="syncSkillLevel(this, 'number')">
            </div>
        </div>`;
    document.getElementById('skills-list').appendChild(card);
}

function buildExpHTML(prefix, idx, isVI) {
    const labelType    = isVI ? 'Loại'                  : 'Type';
    const labelTitle   = isVI ? 'Chức danh / Bằng cấp'  : 'Title / Degree';
    const labelCompany = isVI ? 'Nơi làm việc / Trường'  : 'Company / School';
    const labelPeriod  = isVI ? 'Thời gian'              : 'Period';
    const labelDesc    = isVI ? 'Mô tả'                  : 'Description';
    const opt1Label    = isVI ? 'Học tập'                : 'Education';
    const opt2Label    = isVI ? 'Làm việc'               : 'Work';
    const removeLabel  = isVI ? 'Xóa'                    : 'Remove';
    return `
        <div class="profile-exp-item">
            <div class="profile-exp-item-header">
                <span class="exp-type-badge edu">${opt1Label}</span>
                <button type="button" class="admin-action-btn delete" onclick="removeItem(this.closest('.profile-exp-item'))">${removeLabel}</button>
            </div>
            <div class="profile-exp-item-grid">
                <div class="field" style="margin-bottom:0;">
                    <label>${labelType}</label>
                    <select name="${prefix}[${idx}][type]" onchange="updateBadge(this)">
                        <option value="education">${opt1Label}</option>
                        <option value="work">${opt2Label}</option>
                    </select>
                </div>
                <div class="field" style="margin-bottom:0;">
                    <label>${labelTitle}</label>
                    <input type="text" name="${prefix}[${idx}][title]">
                </div>
                <div class="field" style="margin-bottom:0;">
                    <label>${labelCompany}</label>
                    <input type="text" name="${prefix}[${idx}][company]">
                </div>
                <div class="field" style="margin-bottom:0;">
                    <label>${labelPeriod}</label>
                    <input type="text" name="${prefix}[${idx}][period]" placeholder="2020 – 2024">
                </div>
                <div class="field full-width" style="margin-bottom:0;">
                    <label>${labelDesc}</label>
                    <textarea name="${prefix}[${idx}][desc]" style="min-height:76px;"></textarea>
                </div>
            </div>
        </div>`;
}

function addExpVI() {
    const div = document.createElement('div');
    div.innerHTML = buildExpHTML('experiences_vi', expVICount++, true);
    document.getElementById('exp-vi-list').appendChild(div.firstElementChild);
}

function addExpEN() {
    const div = document.createElement('div');
    div.innerHTML = buildExpHTML('experiences_en', expENCount++, false);
    document.getElementById('exp-en-list').appendChild(div.firstElementChild);
}
</script>
