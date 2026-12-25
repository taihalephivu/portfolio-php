<?php
$isVI  = $lang === 'vi';
$isNew = empty($post);
$csrf  = Auth::csrfToken();
$curImage = trim((string)($post['image'] ?? ''));
$curMediaId = (int)($post['image_media_id'] ?? 0);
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
        <button type="submit" form="post-editor-form" class="admin-btn admin-btn-primary" id="save-post-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            <span id="save-post-btn-text"><?php echo $isVI ? 'Lưu bài viết' : 'Save Post'; ?></span>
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
                        <div class="adm-editor-wrap">
                            <div id="editor_vi"></div>
                        </div>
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
                        <div class="adm-editor-wrap">
                            <div id="editor_en"></div>
                        </div>
                        <input type="hidden" name="content_en" id="content_en">
                    </div>
                </div>
            </div>

            <!-- Right: Settings & Media -->
            <div class="adm-form-side">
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
                    <div class="profile-section-title" style="margin-bottom: 12px;"><?php echo $isVI ? 'Ảnh bìa' : 'Cover Image'; ?></div>
                    <input type="hidden" name="image_media_id" id="post-image-media-id" value="<?php echo $curMediaId; ?>">

                    <div class="admin-img-preview" id="post-image-preview" style="margin-top:0; margin-bottom:12px;">
                        <?php if ($curImage !== ''): ?>
                            <img src="<?php echo htmlspecialchars($curImage); ?>" alt="Preview">
                        <?php else: ?>
                            <span><?php echo $isVI ? 'Chưa có ảnh bìa' : 'No cover image'; ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="adm-upload-actions" style="margin-bottom: 8px;">
                        <label class="admin-btn admin-btn-secondary admin-btn-sm" style="cursor:pointer; margin:0;">
                            <input type="file" id="post-cover-file" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                            <span><?php echo $isVI ? 'Đính kèm ảnh bìa' : 'Choose Cover Image'; ?></span>
                        </label>
                        <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="post-remove-cover-btn" <?php echo $curImage === '' ? 'hidden' : ''; ?>>
                            <?php echo $isVI ? 'Gỡ ảnh' : 'Remove'; ?>
                        </button>
                    </div>

                    <div id="post-cover-msg" class="admin-help" style="margin-bottom: 8px;">
                        <?php if (!empty($coverMedia)): ?>
                            <?php echo htmlspecialchars($coverMedia['filename']); ?> (<?php echo htmlspecialchars(DataStore::formatBytes((int)$coverMedia['size'])); ?>)
                        <?php endif; ?>
                    </div>

                    <div id="post-cover-progress" class="bk-progress-slot" style="max-width:none; margin-bottom:10px;" hidden>
                        <div class="bk-prog-top">
                            <span class="bk-prog-label" id="post-cover-prog-label">Đang tải ảnh...</span>
                            <span class="bk-prog-pct" id="post-cover-prog-pct">0%</span>
                        </div>
                        <div class="bk-prog-track"><div class="bk-prog-fill" id="post-cover-prog-fill" style="width:0%"></div></div>
                    </div>

                    <div id="post-cover-error" class="admin-alert error" style="margin-bottom:10px; font-size:0.8rem;" hidden></div>

                    <div class="field" style="margin-bottom: 0;">
                        <label for="post-image">URL <?php echo $isVI ? 'Ảnh bìa' : 'Image'; ?></label>
                        <input type="text" id="post-image" name="image" value="<?php echo htmlspecialchars($curImage); ?>" placeholder="https://...">
                    </div>
                </div>
            </div>
        </div>

        <div class="adm-mobile-bottom-save">
            <button type="submit" class="admin-btn admin-btn-primary" id="save-post-btn-bottom">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                <span id="save-post-btn-bottom-text"><?php echo $isVI ? 'Lưu bài viết' : 'Save Post'; ?></span>
            </button>
        </div>
    </form>
</div>

<link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/toastui-editor.min.css" />
<link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/theme/toastui-editor-dark.min.css">
<script src="https://uicdn.toast.com/editor/latest/toastui-editor-all.min.js"></script>
<script>
(function() {
    const BASE = <?php echo json_encode($base); ?>;
    const CSRF = <?php echo json_encode($csrf); ?>;
    const valVi = <?php echo json_encode($post['content']['vi'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const valEn = <?php echo json_encode($post['content']['en'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const isMobile = window.innerWidth <= 768;

    function formatBytes(bytes) {
        if (!bytes || bytes <= 0) return '0 B';
        const units = ['B', 'KB', 'MB', 'GB'];
        let i = 0, val = bytes;
        while (val >= 1024 && i < units.length - 1) { val /= 1024; i++; }
        return (i === 0 ? val : val.toFixed(val >= 100 ? 0 : 1)) + ' ' + units[i];
    }

    function uploadImageToTelegram(file, onProgress) {
        return new Promise((resolve, reject) => {
            const fd = new FormData();
            fd.append('csrf_token', CSRF);
            fd.append('cover', file);

            const xhr = new XMLHttpRequest();
            xhr.open('POST', BASE + '/admin/telegram/upload-cover', true);
            xhr.withCredentials = true;
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-CSRF-Token', CSRF);

            if (xhr.upload && typeof onProgress === 'function') {
                xhr.upload.onprogress = evt => {
                    if (evt.lengthComputable) {
                        onProgress(Math.min(95, Math.round((evt.loaded / evt.total) * 90)));
                    }
                };
            }
            xhr.onload = () => {
                let json = null;
                try { json = JSON.parse(xhr.responseText); } catch (_) {}
                if (xhr.status >= 200 && xhr.status < 300 && json && json.ok) {
                    if (typeof onProgress === 'function') onProgress(100);
                    resolve(json.data);
                } else {
                    reject(new Error((json && json.error) || ('HTTP ' + xhr.status)));
                }
            };
            xhr.onerror = () => reject(new Error('Mất kết nối mạng.'));
            xhr.send(fd);
        });
    }

    function currentIsDark() {
        return (document.documentElement.getAttribute('data-theme') || 'dark') === 'dark';
    }

    function createEditor(selector, initialValue) {
        const el = document.querySelector(selector);
        if (!el || typeof toastui === 'undefined') return null;
        const cfg = {
            el: el,
            height: isMobile ? '300px' : '440px',
            initialEditType: 'wysiwyg',
            previewStyle: isMobile ? 'tab' : 'vertical',
            theme: currentIsDark() ? 'dark' : 'default',
            initialValue: initialValue,
            hooks: {
                addImageBlobHook: async (blob, callback) => {
                    try {
                        window.AdminCore?.toast('Đang tải ảnh lên Telegram...', 'ok', 2000);
                        const file = blob instanceof File
                            ? blob
                            : new File([blob], 'post-image-' + Date.now() + '.png', { type: blob.type || 'image/png' });
                        const data = await uploadImageToTelegram(file);
                        callback(data.media_url || data.url, data.filename || 'image');
                        window.AdminCore?.toast('Đã chèn ảnh từ Telegram!', 'ok');
                    } catch (err) {
                        const msg = err.message || 'Tải ảnh thất bại.';
                        if (window.AdminCore?.toast) {
                            window.AdminCore.toast(msg, 'err', 4000);
                        } else {
                            alert(msg);
                        }
                    }
                }
            }
        };
        if (isMobile) {
            cfg.toolbarItems = [
                ['heading', 'bold', 'italic', 'strike'],
                ['ul', 'ol', 'quote'],
                ['link', 'image', 'code']
            ];
        }
        return new toastui.Editor(cfg);
    }

    const editorVi = createEditor('#editor_vi', valVi);
    let editorEn = null;
    function ensureEnEditor() {
        if (!editorEn) {
            editorEn = createEditor('#editor_en', valEn);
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

    // Cover image attachment (deferred until Save)
    const form           = document.getElementById('post-editor-form');
    const saveBtn        = document.getElementById('save-post-btn');
    const saveBtnText    = document.getElementById('save-post-btn-text');
    const saveBtnBot     = document.getElementById('save-post-btn-bottom');
    const saveBtnBotText = document.getElementById('save-post-btn-bottom-text');
    const imgInput       = document.getElementById('post-image');
    const mediaIdInput   = document.getElementById('post-image-media-id');
    const coverFileIn    = document.getElementById('post-cover-file');
    const removeCoverBtn = document.getElementById('post-remove-cover-btn');
    const preview        = document.getElementById('post-image-preview');
    const coverMsg       = document.getElementById('post-cover-msg');
    const coverErr       = document.getElementById('post-cover-error');
    const progWrap       = document.getElementById('post-cover-progress');
    const progLabel      = document.getElementById('post-cover-prog-label');
    const progPct        = document.getElementById('post-cover-prog-pct');
    const progFill       = document.getElementById('post-cover-prog-fill');

    let pendingCoverFile = null;
    let pendingObjectUrl = '';
    let uploadingCover   = false;

    function revokePreviewUrl() {
        if (pendingObjectUrl) {
            URL.revokeObjectURL(pendingObjectUrl);
            pendingObjectUrl = '';
        }
    }

    function renderPreview(src) {
        if (src) {
            preview.innerHTML = '';
            const img = document.createElement('img');
            img.src = src;
            img.alt = 'Preview';
            preview.appendChild(img);
            removeCoverBtn.hidden = false;
        } else {
            preview.innerHTML = '<span><?php echo $isVI ? 'Chưa có ảnh bìa' : 'No cover image'; ?></span>';
            removeCoverBtn.hidden = true;
        }
    }

    function showCoverError(msg) {
        if (!msg) {
            coverErr.hidden = true;
            coverErr.textContent = '';
            return;
        }
        coverErr.textContent = msg;
        coverErr.hidden = false;
    }

    function setSavingUI(busy, labelText) {
        uploadingCover = busy;
        if (saveBtn) saveBtn.disabled = busy;
        if (saveBtnBot) saveBtnBot.disabled = busy;
        const txt = labelText || '<?php echo $isVI ? 'Lưu bài viết' : 'Save Post'; ?>';
        if (saveBtnText) saveBtnText.textContent = txt;
        if (saveBtnBotText) saveBtnBotText.textContent = txt;
    }

    coverFileIn?.addEventListener('change', () => {
        const file = coverFileIn.files?.[0];
        coverFileIn.value = '';
        if (!file) return;

        showCoverError('');
        const okTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!okTypes.includes(file.type)) {
            showCoverError('Chỉ hỗ trợ ảnh JPG, PNG, WebP hoặc GIF.');
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            showCoverError('Ảnh bìa tối đa 10 MB.');
            return;
        }

        revokePreviewUrl();
        pendingCoverFile = file;
        pendingObjectUrl = URL.createObjectURL(file);
        imgInput.value = '';
        mediaIdInput.value = '0';
        renderPreview(pendingObjectUrl);
        coverMsg.textContent = `${file.name} (${formatBytes(file.size)})`;
    });

    removeCoverBtn?.addEventListener('click', () => {
        revokePreviewUrl();
        pendingCoverFile = null;
        imgInput.value = '';
        mediaIdInput.value = '0';
        coverMsg.textContent = '';
        showCoverError('');
        renderPreview('');
    });

    imgInput?.addEventListener('input', () => {
        const url = imgInput.value.trim();
        showCoverError('');
        if (url && /^https?:\/\/|^\//i.test(url)) {
            revokePreviewUrl();
            pendingCoverFile = null;
            if (!/\/(?:ebook\/)?media\/cover\/\d+$/.test(url)) {
                mediaIdInput.value = '0';
                coverMsg.textContent = '';
            }
            renderPreview(url);
        } else if (!pendingCoverFile) {
            mediaIdInput.value = '0';
            coverMsg.textContent = '';
            renderPreview('');
        }
    });

    // Submit handler: sync editors + upload pending cover to Telegram before submitting
    form?.addEventListener('submit', async function(e) {
        document.getElementById('content_vi').value = editorVi ? editorVi.getMarkdown() : valVi;
        document.getElementById('content_en').value = editorEn ? editorEn.getMarkdown() : valEn;

        if (!pendingCoverFile) return;
        e.preventDefault();
        if (uploadingCover) return;
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        showCoverError('');
        progWrap.hidden = false;
        progLabel.textContent = 'Đang tải ảnh lên Telegram...';
        progPct.textContent = '0%';
        progFill.style.width = '0%';
        setSavingUI(true, 'Đang tải ảnh...');

        try {
            const data = await uploadImageToTelegram(pendingCoverFile, pct => {
                progPct.textContent = pct + '%';
                progFill.style.width = pct + '%';
                setSavingUI(true, `Đang tải ảnh ${pct}%...`);
            });
            revokePreviewUrl();
            pendingCoverFile = null;
            imgInput.value = data.media_url || data.url;
            mediaIdInput.value = String(data.id);
            coverMsg.textContent = `${data.filename} (${data.size_human || formatBytes(data.size)})`;
            progLabel.textContent = 'Đang lưu bài viết...';
            setSavingUI(false, 'Đang lưu...');
            form.requestSubmit();
        } catch (err) {
            progWrap.hidden = true;
            setSavingUI(false);
            showCoverError(err.message || 'Không thể tải ảnh lên Telegram.');
        }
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
})();
</script>
