<?php
$isVI  = $lang === 'vi';
$isNew = empty($project);
?>
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <h1><?php echo $isNew ? ($isVI ? 'Thêm dự án mới' : 'New Project') : ($isVI ? 'Sửa dự án' : 'Edit Project'); ?></h1>
        <span class="admin-topbar-sub">
            <?php echo $isNew ? ($isVI ? 'Thêm sản phẩm mới vào danh mục Portfolio' : 'Add a new project to your portfolio') : htmlspecialchars($project['title'][$lang] ?? $project['title']['vi'] ?? ''); ?>
        </span>
    </div>
    <div class="admin-topbar-actions">
        <a href="<?php echo $base; ?>/admin/projects" class="admin-btn admin-btn-secondary">
            ← <?php echo $isVI ? 'Danh sách' : 'Back'; ?>
        </a>
        <button type="submit" form="project-editor-form" class="admin-btn admin-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            <?php echo $isVI ? 'Lưu dự án' : 'Save Project'; ?>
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

    <form method="POST" action="" id="project-editor-form" class="admin-form">
        <?php echo Auth::csrfField(); ?>
        <div class="admin-form-layout">
            <!-- Left: Main Info -->
            <div style="display:flex; flex-direction:column; gap:12px;">
                <div class="admin-card">
                    <div class="admin-tabs" id="proj-lang-tabs">
                        <button type="button" class="admin-tab-btn active" data-tab="vi">Tiếng Việt (VI)</button>
                        <button type="button" class="admin-tab-btn" data-tab="en">English (EN)</button>
                    </div>

                    <div class="admin-tab-panel active" id="proj-tab-vi">
                        <div class="form-grid">
                            <div class="field">
                                <label for="proj-title-vi"><?php echo $isVI ? 'Tên dự án (VI) *' : 'Project Name (VI) *'; ?></label>
                                <input type="text" id="proj-title-vi" name="title_vi" value="<?php echo htmlspecialchars($project['title']['vi'] ?? ''); ?>" required placeholder="VD: Hệ thống quản lý Homelab">
                            </div>
                            <div class="field">
                                <label for="proj-cat-vi"><?php echo $isVI ? 'Danh mục (VI)' : 'Category (VI)'; ?></label>
                                <input type="text" id="proj-cat-vi" name="category_vi" value="<?php echo htmlspecialchars($project['category']['vi'] ?? ''); ?>" placeholder="Web App, DevOps, API...">
                            </div>
                        </div>
                        <div class="field" style="margin-bottom:0;">
                            <label for="proj-desc-vi"><?php echo $isVI ? 'Mô tả dự án (VI)' : 'Description (VI)'; ?></label>
                            <textarea id="proj-desc-vi" name="desc_vi" rows="4"><?php echo htmlspecialchars($project['desc']['vi'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="admin-tab-panel" id="proj-tab-en">
                        <div class="form-grid">
                            <div class="field">
                                <label for="proj-title-en">Project Name (EN)</label>
                                <input type="text" id="proj-title-en" name="title_en" value="<?php echo htmlspecialchars($project['title']['en'] ?? ''); ?>" placeholder="e.g. Homelab Dashboard">
                            </div>
                            <div class="field">
                                <label for="proj-cat-en">Category (EN)</label>
                                <input type="text" id="proj-cat-en" name="category_en" value="<?php echo htmlspecialchars($project['category']['en'] ?? ''); ?>" placeholder="Web App, DevOps, API...">
                            </div>
                        </div>
                        <div class="field" style="margin-bottom:0;">
                            <label for="proj-desc-en">Description (EN)</label>
                            <textarea id="proj-desc-en" name="desc_en" rows="4"><?php echo htmlspecialchars($project['desc']['en'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="admin-card">
                    <div class="profile-section-title" style="margin-bottom: 14px;"><?php echo $isVI ? 'Liên kết & Công nghệ' : 'Links & Tech Stack'; ?></div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="proj-demo"><?php echo $isVI ? 'Link Demo trực tuyến' : 'Live Demo URL'; ?></label>
                            <input type="text" id="proj-demo" name="demo" value="<?php echo htmlspecialchars($project['demo'] ?? ''); ?>" placeholder="https://demo.example.com">
                        </div>
                        <div class="field">
                            <label for="proj-repo"><?php echo $isVI ? 'Link Mã nguồn (GitHub)' : 'Repository URL'; ?></label>
                            <input type="text" id="proj-repo" name="repo" value="<?php echo htmlspecialchars($project['repo'] ?? ''); ?>" placeholder="https://github.com/...">
                        </div>
                    </div>
                    <div class="field" style="margin-bottom: 0;">
                        <label for="proj-tags"><?php echo $isVI ? 'Công nghệ / Tags' : 'Tech Tags'; ?></label>
                        <input type="text" id="proj-tags" name="tags" value="<?php echo htmlspecialchars(implode(', ', $project['tags'] ?? [])); ?>" placeholder="PHP, Docker, SQLite, Nginx">
                        <div class="admin-help"><?php echo $isVI ? 'Ngăn cách bằng dấu phẩy (,)' : 'Comma separated'; ?></div>
                    </div>
                </div>
            </div>

            <!-- Right: Display Settings & Cover -->
            <div style="display:flex; flex-direction:column; gap:12px;">
                <div class="admin-card">
                    <div class="profile-section-title" style="margin-bottom: 14px;"><?php echo $isVI ? 'Hiển thị' : 'Visibility'; ?></div>

                    <label class="adm-toggle-row" for="pinned">
                        <span class="adm-toggle-info">
                            <span class="adm-toggle-title"><?php echo $isVI ? 'Ghim lên trang chủ' : 'Pin to homepage'; ?></span>
                            <span class="adm-toggle-desc"><?php echo $isVI ? 'Hiển thị trong mục Dự án nổi bật' : 'Show in Featured Projects section'; ?></span>
                        </span>
                        <span class="adm-switch">
                            <input type="checkbox" id="pinned" name="pinned" value="1" <?php echo ($project['pinned'] ?? false) ? 'checked' : ''; ?>>
                            <span class="adm-switch-track"></span>
                        </span>
                    </label>

                    <div class="field" style="margin-bottom: 0;">
                        <label for="proj-slug">Slug (URL) *</label>
                        <div class="admin-field-row">
                            <input type="text" id="proj-slug" name="slug" value="<?php echo htmlspecialchars($project['slug'] ?? ''); ?>" required placeholder="ten-du-an">
                            <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="proj-gen-slug">Auto</button>
                        </div>
                    </div>
                </div>

                <div class="admin-card">
                    <div class="profile-section-title" style="margin-bottom: 14px;"><?php echo $isVI ? 'Ảnh bìa dự án' : 'Cover Image'; ?></div>
                    <div class="field" style="margin-bottom: 0;">
                        <label for="proj-image">URL <?php echo $isVI ? 'Ảnh bìa' : 'Image'; ?></label>
                        <input type="text" id="proj-image" name="image" value="<?php echo htmlspecialchars($project['image'] ?? ''); ?>" placeholder="https://...">
                        <div class="admin-img-preview" id="proj-image-preview">
                            <?php if (!empty($project['image'])): ?>
                                <img src="<?php echo htmlspecialchars($project['image']); ?>" alt="Preview">
                            <?php else: ?>
                                <span><?php echo $isVI ? 'Xem trước ảnh bìa' : 'Cover preview'; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
(function() {
    const tabBtns = document.querySelectorAll('#proj-lang-tabs .admin-tab-btn');
    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.tab;
            tabBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById('proj-tab-vi').classList.toggle('active', target === 'vi');
            document.getElementById('proj-tab-en').classList.toggle('active', target === 'en');
        });
    });

    function toSlug(str) {
        return str
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd').replace(/Đ/g, 'D')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    const titleInput = document.getElementById('proj-title-vi');
    const slugInput  = document.getElementById('proj-slug');
    let slugTouched  = <?php echo $isNew ? 'false' : 'true'; ?>;

    slugInput?.addEventListener('input', () => { slugTouched = true; });
    titleInput?.addEventListener('input', () => {
        if (!slugTouched) slugInput.value = toSlug(titleInput.value);
    });
    document.getElementById('proj-gen-slug')?.addEventListener('click', () => {
        slugInput.value = toSlug(titleInput.value);
        slugTouched = true;
    });

    const imgInput = document.getElementById('proj-image');
    const preview  = document.getElementById('proj-image-preview');
    imgInput?.addEventListener('input', () => {
        const url = imgInput.value.trim();
        if (url && /^https?:\/\/|^\//i.test(url)) {
            preview.innerHTML = '';
            const img = document.createElement('img');
            img.src = url;
            img.alt = 'Preview';
            preview.appendChild(img);
        } else {
            preview.innerHTML = '<span><?php echo $isVI ? 'Xem trước ảnh bìa' : 'Cover preview'; ?></span>';
        }
    });
})();
</script>
