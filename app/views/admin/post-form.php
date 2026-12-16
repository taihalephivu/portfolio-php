<?php
$isVI  = $lang === 'vi';
$isNew = empty($post);
?>
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <h1><?php echo $isNew ? ($isVI ? 'Viết bài mới' : 'New Post') : ($isVI ? 'Sửa bài viết' : 'Edit Post'); ?></h1>
        <span class="admin-topbar-sub">
            <?php echo $isNew ? ($isVI ? 'Tạo bài viết Markdown song ngữ VI / EN' : 'Create a bilingual Markdown post') : '/blog/' . htmlspecialchars($post['slug'] ?? ''); ?>
        </span>
    </div>
    <div class="admin-topbar-actions">
        <a href="<?php echo $base; ?>/admin/posts" class="admin-btn admin-btn-secondary">
            ← <?php echo $isVI ? 'Danh sách' : 'Back'; ?>
        </a>
        <?php if (!$isNew && !empty($post['slug'])): ?>
        <a href="<?php echo $base; ?>/blog/<?php echo urlencode($post['slug']); ?>" target="_blank" class="admin-btn admin-btn-secondary">
            <?php echo $isVI ? 'Xem bài ↗' : 'View ↗'; ?>
        </a>
        <?php endif; ?>
        <button type="submit" form="post-editor-form" class="admin-btn admin-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            <?php echo $isVI ? 'Lưu bài viết' : 'Save Post'; ?>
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

    <form method="POST" action="" id="post-editor-form" class="admin-form">
        <?php echo Auth::csrfField(); ?>
        <div class="admin-form-layout">
            <!-- Left: Main Content -->
            <div class="admin-card">
                <div class="admin-tabs" id="post-lang-tabs">
                    <button type="button" class="admin-tab-btn active" data-tab="vi">Tiếng Việt (VI)</button>
                    <button type="button" class="admin-tab-btn" data-tab="en">English (EN)</button>
                </div>

                <!-- VI Panel -->
                <div class="admin-tab-panel active" id="tab-vi">
                    <div class="field">
                        <label for="post-title-vi"><?php echo $isVI ? 'Tiêu đề (VI) *' : 'Title (VI) *'; ?></label>
                        <input type="text" id="post-title-vi" name="title_vi" value="<?php echo htmlspecialchars($post['title']['vi'] ?? ''); ?>" required placeholder="<?php echo $isVI ? 'Nhập tiêu đề bài viết...' : 'Enter Vietnamese title...'; ?>">
                    </div>
                    <div class="field">
                        <label for="post-summary-vi"><?php echo $isVI ? 'Tóm tắt ngắn (VI)' : 'Summary (VI)'; ?></label>
                        <textarea id="post-summary-vi" name="summary_vi" style="min-height: 84px;" placeholder="<?php echo $isVI ? 'Mô tả ngắn hiển thị ngoài danh sách blog...' : 'Short summary shown on blog list...'; ?>"><?php echo htmlspecialchars($post['summary']['vi'] ?? ''); ?></textarea>
                    </div>
                    <div class="field" style="margin-bottom: 0;">
                        <label><?php echo $isVI ? 'Nội dung (VI) – Markdown' : 'Content (VI) – Markdown'; ?></label>
                        <div id="editor_vi"></div>
                        <input type="hidden" name="content_vi" id="content_vi">
                    </div>
                </div>

                <!-- EN Panel -->
                <div class="admin-tab-panel" id="tab-en">
                    <div class="field">
                        <label for="post-title-en">Title (EN)</label>
                        <input type="text" id="post-title-en" name="title_en" value="<?php echo htmlspecialchars($post['title']['en'] ?? ''); ?>" placeholder="Enter English title (optional)...">
                    </div>
                    <div class="field">
                        <label for="post-summary-en">Summary (EN)</label>
                        <textarea id="post-summary-en" name="summary_en" style="min-height: 84px;" placeholder="Short English summary..."><?php echo htmlspecialchars($post['summary']['en'] ?? ''); ?></textarea>
                    </div>
                    <div class="field" style="margin-bottom: 0;">
                        <label>Content (EN) – Markdown</label>
                        <div id="editor_en"></div>
                        <input type="hidden" name="content_en" id="content_en">
                    </div>
                </div>
            </div>

            <!-- Right: Settings & Media -->
            <div style="display:flex; flex-direction:column; gap:18px;">
                <div class="admin-card">
                    <div class="profile-section-title" style="margin-bottom: 14px;"><?php echo $isVI ? 'Cài đặt xuất bản' : 'Publishing'; ?></div>

                    <label class="adm-toggle-row" for="published">
                        <span class="adm-toggle-info">
                            <span class="adm-toggle-title"><?php echo $isVI ? 'Xuất bản công khai' : 'Publish publicly'; ?></span>
                            <span class="adm-toggle-desc"><?php echo $isVI ? 'Tắt để lưu dưới dạng bản nháp' : 'Turn off to save as draft'; ?></span>
                        </span>
                        <span class="adm-switch">
                            <input type="checkbox" id="published" name="published" value="1" <?php echo ($post['published'] ?? false) ? 'checked' : ''; ?>>
                            <span class="adm-switch-track"></span>
                        </span>
                    </label>

                    <div class="field">
                        <label for="post-slug">Slug (URL) *</label>
                        <div class="admin-field-row">
                            <input type="text" id="post-slug" name="slug" value="<?php echo htmlspecialchars($post['slug'] ?? ''); ?>" required placeholder="bai-viet-cua-toi">
                            <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="gen-slug-btn" title="<?php echo $isVI ? 'Tạo từ tiêu đề' : 'Generate from title'; ?>">Auto</button>
                        </div>
                    </div>

                    <div class="field">
                        <label for="post-date"><?php echo $isVI ? 'Ngày đăng' : 'Publish Date'; ?></label>
                        <input type="date" id="post-date" name="date" value="<?php echo htmlspecialchars($post['date'] ?? date('Y-m-d')); ?>">
                    </div>

                    <div class="field" style="margin-bottom: 0;">
                        <label for="post-tags"><?php echo $isVI ? 'Thẻ (Tags)' : 'Tags'; ?></label>
                        <input type="text" id="post-tags" name="tags" value="<?php echo htmlspecialchars(implode(', ', $post['tags'] ?? [])); ?>" placeholder="PHP, Docker, Homelab">
                        <div class="admin-help"><?php echo $isVI ? 'Ngăn cách bằng dấu phẩy (,)' : 'Comma separated'; ?></div>
                    </div>
                </div>

                <div class="admin-card">
                    <div class="profile-section-title" style="margin-bottom: 14px;"><?php echo $isVI ? 'Ảnh bìa' : 'Cover Image'; ?></div>
                    <div class="field" style="margin-bottom: 0;">
                        <label for="post-image">URL <?php echo $isVI ? 'Ảnh bìa' : 'Image'; ?></label>
                        <input type="text" id="post-image" name="image" value="<?php echo htmlspecialchars($post['image'] ?? ''); ?>" placeholder="https://...">
                        <div class="admin-img-preview" id="post-image-preview">
                            <?php if (!empty($post['image'])): ?>
                                <img src="<?php echo htmlspecialchars($post['image']); ?>" alt="Preview">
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

<link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/toastui-editor.min.css" />
<link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/theme/toastui-editor-dark.min.css">
<script src="https://uicdn.toast.com/editor/latest/toastui-editor-all.min.js"></script>
<style>
    .toastui-editor-defaultUI { border: 1px solid var(--adm-border) !important; border-radius: 0 !important; overflow: hidden; font-family: inherit; }
    .toastui-editor-defaultUI .toastui-editor-ww-container,
    .toastui-editor-defaultUI .toastui-editor-md-container { background-color: var(--adm-input-bg) !important; }
    .toastui-editor-defaultUI .ProseMirror,
    .toastui-editor-defaultUI .toastui-editor-contents,
    .toastui-editor-defaultUI .toastui-editor-contents p { color: var(--adm-text) !important; font-family: inherit; }
    [data-theme="dark"] .toastui-editor-defaultUI .toastui-editor-toolbar { background-color: var(--adm-surface-2) !important; border-bottom-color: var(--adm-border) !important; }
    [data-theme="dark"] .toastui-editor-defaultUI .toastui-editor-mode-switch { background-color: var(--adm-surface-2) !important; border-top-color: var(--adm-border) !important; }
    [data-theme="dark"] .toastui-editor-md-preview { background-color: var(--adm-bg) !important; color: var(--adm-text) !important; }
</style>
<script>
(function() {
    const isDark = (document.documentElement.getAttribute('data-theme') || 'dark') === 'dark';
    const valVi  = <?php echo json_encode($post['content']['vi'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const valEn  = <?php echo json_encode($post['content']['en'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    const editorVi = new toastui.Editor({
        el: document.querySelector('#editor_vi'),
        height: '440px',
        initialEditType: 'wysiwyg',
        previewStyle: 'vertical',
        theme: isDark ? 'dark' : 'default',
        initialValue: valVi
    });

    let editorEn = null;
    function ensureEnEditor() {
        if (!editorEn) {
            editorEn = new toastui.Editor({
                el: document.querySelector('#editor_en'),
                height: '440px',
                initialEditType: 'wysiwyg',
                previewStyle: 'vertical',
                theme: isDark ? 'dark' : 'default',
                initialValue: valEn
            });
        }
    }

    // Language tabs
    const tabBtns = document.querySelectorAll('#post-lang-tabs .admin-tab-btn');
    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.tab;
            tabBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById('tab-vi').classList.toggle('active', target === 'vi');
            document.getElementById('tab-en').classList.toggle('active', target === 'en');
            if (target === 'en') ensureEnEditor();
        });
    });

    // Submit handler
    document.getElementById('post-editor-form').addEventListener('submit', function() {
        document.getElementById('content_vi').value = editorVi.getMarkdown();
        document.getElementById('content_en').value = editorEn ? editorEn.getMarkdown() : valEn;
    });

    // Vietnamese-friendly slugify
    function toSlug(str) {
        return str
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd').replace(/Đ/g, 'D')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    const titleInput = document.getElementById('post-title-vi');
    const slugInput  = document.getElementById('post-slug');
    let slugTouched  = <?php echo $isNew ? 'false' : 'true'; ?>;

    slugInput?.addEventListener('input', () => { slugTouched = true; });
    titleInput?.addEventListener('input', () => {
        if (!slugTouched) slugInput.value = toSlug(titleInput.value);
    });
    document.getElementById('gen-slug-btn')?.addEventListener('click', () => {
        slugInput.value = toSlug(titleInput.value);
        slugTouched = true;
    });

    // Live image preview
    const imgInput = document.getElementById('post-image');
    const preview  = document.getElementById('post-image-preview');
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
