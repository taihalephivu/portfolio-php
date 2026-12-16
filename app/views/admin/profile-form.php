<?php
$skills_data = $profile['skills'] ?? [];
$exp_vi      = $profile['experiences']['vi'] ?? [];
$exp_en      = $profile['experiences']['en'] ?? [];
$isVI        = $lang === 'vi';
?>
<div class="admin-topbar">
    <h1><?php echo $t['admin_profile']; ?></h1>
</div>
<div class="admin-content">
    <?php if (!empty($success)): ?>
    <div class="admin-alert success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
    <div class="admin-alert error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="admin-card">
        <form method="POST" action="" class="admin-form">
            <?php echo Auth::csrfField(); ?>

            <!-- ═══════════ THÔNG TIN CƠ BẢN ═══════════ -->
            <p class="profile-section-divider">👤 <?php echo $isVI ? 'Thông tin cơ bản' : 'Basic Info'; ?></p>
            <div class="form-grid">
                <div>
                    <label>Tên (VI)</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($profile['name'] ?? ''); ?>">
                </div>
                <div>
                    <label>Name (EN)</label>
                    <input type="text" name="name_en" value="<?php echo htmlspecialchars($profile['name_en'] ?? ''); ?>">
                </div>
            </div>
            <div class="form-grid">
                <div>
                    <label>Chức danh (VI)</label>
                    <input type="text" name="title_vi" value="<?php echo htmlspecialchars($profile['title']['vi'] ?? ''); ?>">
                </div>
                <div>
                    <label>Job Title (EN)</label>
                    <input type="text" name="title_en" value="<?php echo htmlspecialchars($profile['title']['en'] ?? ''); ?>">
                </div>
            </div>
            <div class="form-grid">
                <div>
                    <label>Tiểu sử ngắn (VI)</label>
                    <textarea name="bio_vi"><?php echo htmlspecialchars($profile['bio']['vi'] ?? ''); ?></textarea>
                </div>
                <div>
                    <label>Short Bio (EN)</label>
                    <textarea name="bio_en"><?php echo htmlspecialchars($profile['bio']['en'] ?? ''); ?></textarea>
                </div>
            </div>
            <label>Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>">

            <!-- ═══════════ MẠNG XÃ HỘI ═══════════ -->
            <p class="profile-section-divider">🔗 <?php echo $isVI ? 'Mạng xã hội' : 'Social Links'; ?></p>
            <div class="form-grid">
                <div>
                    <label>GitHub URL</label>
                    <input type="url" name="github" value="<?php echo htmlspecialchars($profile['social']['github'] ?? ''); ?>" placeholder="https://github.com/...">
                </div>
                <div>
                    <label>LinkedIn URL</label>
                    <input type="url" name="linkedin" value="<?php echo htmlspecialchars($profile['social']['linkedin'] ?? ''); ?>" placeholder="https://linkedin.com/in/...">
                </div>
                <div>
                    <label>Facebook URL</label>
                    <input type="url" name="facebook" value="<?php echo htmlspecialchars($profile['social']['facebook'] ?? ''); ?>" placeholder="https://fb.com/...">
                </div>
                <div>
                    <label>Telegram URL</label>
                    <input type="url" name="telegram" value="<?php echo htmlspecialchars($profile['social']['telegram'] ?? ''); ?>" placeholder="https://t.me/...">
                </div>
            </div>

            <!-- ═══════════ KỸ NĂNG ═══════════ -->
            <p class="profile-section-divider">⚡ <?php echo $isVI ? 'Kỹ năng' : 'Skills'; ?></p>
            <div id="skills-list" class="skills-card-grid">
                <?php foreach ($skills_data as $i => $skill): ?>
                <div class="skill-card-item">
                    <button type="button" class="skill-card-delete admin-btn admin-btn-danger admin-btn-sm"
                            onclick="removeItem(this.closest('.skill-card-item'))">🗑</button>
                    <div class="skill-card-icon-row">
                        <input type="text" name="skills[<?php echo $i; ?>][icon]"
                               value="<?php echo htmlspecialchars($skill['icon'] ?? ''); ?>"
                               placeholder="💻" class="skill-icon-input">
                        <input type="text" name="skills[<?php echo $i; ?>][name]"
                               value="<?php echo htmlspecialchars($skill['name'] ?? ''); ?>"
                               placeholder="<?php echo $isVI ? 'Tên kỹ năng' : 'Skill name'; ?>" class="skill-name-input">
                    </div>
                    <div class="skill-card-level-row">
                        <label><?php echo $isVI ? 'Mức độ' : 'Level'; ?></label>
                        <div class="skill-level-wrap">
                            <input type="number" name="skills[<?php echo $i; ?>][level]"
                                   value="<?php echo intval($skill['level'] ?? 0); ?>"
                                   min="0" max="100" class="skill-level-input"
                                   oninput="updateLevelBar(this)">
                            <span class="skill-level-pct"><?php echo intval($skill['level'] ?? 0); ?>%</span>
                        </div>
                        <div class="skill-level-bar">
                            <div class="skill-level-fill" style="width:<?php echo intval($skill['level'] ?? 0); ?>%"></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="profile-add-row">
                <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" onclick="addSkill()">
                    ＋ <?php echo $isVI ? 'Thêm kỹ năng' : 'Add Skill'; ?>
                </button>
            </div>

            <!-- ═══════════ KINH NGHIỆM / HỌC VẤN (VI) ═══════════ -->
            <p class="profile-section-divider">🎓 <?php echo $isVI ? 'Học vấn & Kinh nghiệm (VI)' : 'Education & Experience (VI)'; ?></p>
            <div id="exp-vi-list">
                <?php foreach ($exp_vi as $i => $exp): ?>
                <div class="profile-exp-item">
                    <div class="profile-exp-item-header">
                        <span class="exp-type-badge <?php echo $exp['type'] === 'education' ? 'edu' : 'work'; ?>">
                            <?php echo $exp['type'] === 'education' ? '🎓 Học tập' : '💼 Làm việc'; ?>
                        </span>
                        <button type="button" class="admin-btn admin-btn-danger admin-btn-sm"
                                onclick="removeItem(this.closest('.profile-exp-item'))">
                            🗑 <?php echo $isVI ? 'Xóa' : 'Remove'; ?>
                        </button>
                    </div>
                    <div class="profile-exp-item-grid">
                        <div>
                            <label><?php echo $isVI ? 'Loại' : 'Type'; ?></label>
                            <select name="experiences_vi[<?php echo $i; ?>][type]" onchange="updateBadge(this)">
                                <option value="education" <?php echo $exp['type']==='education'?'selected':''; ?>>🎓 Học tập</option>
                                <option value="work"      <?php echo $exp['type']==='work'?'selected':''; ?>>💼 Làm việc</option>
                            </select>
                        </div>
                        <div>
                            <label>Chức danh / Bằng cấp</label>
                            <input type="text" name="experiences_vi[<?php echo $i; ?>][title]"
                                   value="<?php echo htmlspecialchars($exp['title'] ?? ''); ?>">
                        </div>
                        <div>
                            <label>Nơi làm việc / Trường</label>
                            <input type="text" name="experiences_vi[<?php echo $i; ?>][company]"
                                   value="<?php echo htmlspecialchars($exp['company'] ?? ''); ?>">
                        </div>
                        <div>
                            <label>Thời gian</label>
                            <input type="text" name="experiences_vi[<?php echo $i; ?>][period]"
                                   value="<?php echo htmlspecialchars($exp['period'] ?? ''); ?>"
                                   placeholder="2020 – 2024">
                        </div>
                        <div class="full-width">
                            <label>Mô tả</label>
                            <textarea name="experiences_vi[<?php echo $i; ?>][desc]" style="min-height:72px;"><?php echo htmlspecialchars($exp['desc'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="profile-add-row">
                <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" onclick="addExpVI()">
                    ＋ <?php echo $isVI ? 'Thêm mục (VI)' : 'Add Entry (VI)'; ?>
                </button>
            </div>

            <!-- ═══════════ KINH NGHIỆM / HỌC VẤN (EN) ═══════════ -->
            <p class="profile-section-divider">🎓 <?php echo $isVI ? 'Học vấn & Kinh nghiệm (EN)' : 'Education & Experience (EN)'; ?></p>
            <div id="exp-en-list">
                <?php foreach ($exp_en as $i => $exp): ?>
                <div class="profile-exp-item">
                    <div class="profile-exp-item-header">
                        <span class="exp-type-badge <?php echo $exp['type'] === 'education' ? 'edu' : 'work'; ?>">
                            <?php echo $exp['type'] === 'education' ? '🎓 Education' : '💼 Work'; ?>
                        </span>
                        <button type="button" class="admin-btn admin-btn-danger admin-btn-sm"
                                onclick="removeItem(this.closest('.profile-exp-item'))">
                            🗑 Remove
                        </button>
                    </div>
                    <div class="profile-exp-item-grid">
                        <div>
                            <label>Type</label>
                            <select name="experiences_en[<?php echo $i; ?>][type]" onchange="updateBadge(this)">
                                <option value="education" <?php echo $exp['type']==='education'?'selected':''; ?>>🎓 Education</option>
                                <option value="work"      <?php echo $exp['type']==='work'?'selected':''; ?>>💼 Work</option>
                            </select>
                        </div>
                        <div>
                            <label>Title / Degree</label>
                            <input type="text" name="experiences_en[<?php echo $i; ?>][title]"
                                   value="<?php echo htmlspecialchars($exp['title'] ?? ''); ?>">
                        </div>
                        <div>
                            <label>Company / School</label>
                            <input type="text" name="experiences_en[<?php echo $i; ?>][company]"
                                   value="<?php echo htmlspecialchars($exp['company'] ?? ''); ?>">
                        </div>
                        <div>
                            <label>Period</label>
                            <input type="text" name="experiences_en[<?php echo $i; ?>][period]"
                                   value="<?php echo htmlspecialchars($exp['period'] ?? ''); ?>"
                                   placeholder="2020 – 2024">
                        </div>
                        <div class="full-width">
                            <label>Description</label>
                            <textarea name="experiences_en[<?php echo $i; ?>][desc]" style="min-height:72px;"><?php echo htmlspecialchars($exp['desc'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="profile-add-row">
                <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" onclick="addExpEN()">
                    ＋ <?php echo $isVI ? 'Thêm mục (EN)' : 'Add Entry (EN)'; ?>
                </button>
            </div>

            <!-- ═══════════ LƯU ═══════════ -->
            <div class="profile-form-footer">
                <button type="submit" class="admin-btn admin-btn-primary">
                    💾 <?php echo $isVI ? 'Cập nhật hồ sơ' : 'Update Profile'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let skillCount  = <?php echo count($skills_data); ?>;
let expVICount  = <?php echo count($exp_vi); ?>;
let expENCount  = <?php echo count($exp_en); ?>;

function removeItem(el) {
    if (confirm('<?php echo $isVI ? 'Xóa mục này?' : 'Remove this item?'; ?>')) el.remove();
}

function updateLevelBar(input) {
    const v    = Math.max(0, Math.min(100, parseInt(input.value) || 0));
    const wrap = input.closest('.skill-card-level-row');
    wrap.querySelector('.skill-level-pct').textContent  = v + '%';
    wrap.querySelector('.skill-level-fill').style.width = v + '%';
}

function updateBadge(select) {
    const item  = select.closest('.profile-exp-item');
    const badge = item.querySelector('.exp-type-badge');
    const isEdu = select.value === 'education';
    const isVI  = select.name.includes('experiences_vi');
    badge.className = 'exp-type-badge ' + (isEdu ? 'edu' : 'work');
    badge.textContent = isEdu
        ? (isVI ? '🎓 Học tập' : '🎓 Education')
        : (isVI ? '💼 Làm việc' : '💼 Work');
}

function addSkill() {
    const idx  = skillCount++;
    const card = document.createElement('div');
    card.className = 'skill-card-item';
    card.innerHTML = `
        <button type="button" class="skill-card-delete admin-btn admin-btn-danger admin-btn-sm"
                onclick="removeItem(this.closest('.skill-card-item'))">🗑</button>
        <div class="skill-card-icon-row">
            <input type="text" name="skills[${idx}][icon]" placeholder="💻" class="skill-icon-input">
            <input type="text" name="skills[${idx}][name]" placeholder="<?php echo $isVI ? 'Tên kỹ năng' : 'Skill name'; ?>" class="skill-name-input">
        </div>
        <div class="skill-card-level-row">
            <label><?php echo $isVI ? 'Mức độ' : 'Level'; ?></label>
            <div class="skill-level-wrap">
                <input type="number" name="skills[${idx}][level]" value="80" min="0" max="100"
                       class="skill-level-input" oninput="updateLevelBar(this)">
                <span class="skill-level-pct">80%</span>
            </div>
            <div class="skill-level-bar"><div class="skill-level-fill" style="width:80%"></div></div>
        </div>`;
    document.getElementById('skills-list').appendChild(card);
}

function buildExpHTML(prefix, idx, isVI) {
    const labelType    = isVI ? 'Loại'                  : 'Type';
    const labelTitle   = isVI ? 'Chức danh / Bằng cấp'  : 'Title / Degree';
    const labelCompany = isVI ? 'Nơi làm việc / Trường'  : 'Company / School';
    const labelPeriod  = isVI ? 'Thời gian'              : 'Period';
    const labelDesc    = isVI ? 'Mô tả'                  : 'Description';
    const opt1Label    = isVI ? '🎓 Học tập'              : '🎓 Education';
    const opt2Label    = isVI ? '💼 Làm việc'             : '💼 Work';
    const removeLabel  = isVI ? '🗑 Xóa'                  : '🗑 Remove';
    return `
        <div class="profile-exp-item">
            <div class="profile-exp-item-header">
                <span class="exp-type-badge edu">${opt1Label}</span>
                <button type="button" class="admin-btn admin-btn-danger admin-btn-sm"
                        onclick="removeItem(this.closest('.profile-exp-item'))">${removeLabel}</button>
            </div>
            <div class="profile-exp-item-grid">
                <div>
                    <label>${labelType}</label>
                    <select name="${prefix}[${idx}][type]" onchange="updateBadge(this)">
                        <option value="education">${opt1Label}</option>
                        <option value="work">${opt2Label}</option>
                    </select>
                </div>
                <div>
                    <label>${labelTitle}</label>
                    <input type="text" name="${prefix}[${idx}][title]">
                </div>
                <div>
                    <label>${labelCompany}</label>
                    <input type="text" name="${prefix}[${idx}][company]">
                </div>
                <div>
                    <label>${labelPeriod}</label>
                    <input type="text" name="${prefix}[${idx}][period]" placeholder="2020 – 2024">
                </div>
                <div class="full-width">
                    <label>${labelDesc}</label>
                    <textarea name="${prefix}[${idx}][desc]" style="min-height:72px;"></textarea>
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
