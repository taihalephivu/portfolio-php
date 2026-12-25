<?php
$isVI  = $lang === 'vi';
$isNew = empty($project);
$csrf  = Auth::csrfToken();
$curImage = trim((string)($project['image'] ?? ''));
$curMediaId = (int)($project['image_media_id'] ?? 0);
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
        <button type="submit" form="project-editor-form" class="admin-btn admin-btn-primary" id="save-proj-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            <span id="save-proj-btn-text"><?php echo $isVI ? 'Lưu dự án' : 'Save Project'; ?></span>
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
            <div class="adm-form-side">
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
                    <div class="profile-section-title" style="margin-bottom: 12px;"><?php echo $isVI ? 'Ảnh bìa dự án' : 'Cover Image'; ?></div>
                    <input type="hidden" name="image_media_id" id="proj-image-media-id" value="<?php echo $curMediaId; ?>">

                    <div class="admin-img-preview" id="proj-image-preview" style="margin-top:0; margin-bottom:12px;">
                        <?php if ($curImage !== ''): ?>
                            <img src="<?php echo htmlspecialchars($curImage); ?>" alt="Preview">
                        <?php else: ?>
                            <span><?php echo $isVI ? 'Chưa có ảnh bìa' : 'No cover image'; ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="adm-upload-actions" style="margin-bottom: 8px;">
                        <label class="admin-btn admin-btn-secondary admin-btn-sm" style="cursor:pointer; margin:0;">
                            <input type="file" id="proj-cover-file" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                            <span><?php echo $isVI ? 'Đính kèm ảnh bìa' : 'Choose Cover Image'; ?></span>
                        </label>
                        <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="proj-remove-cover-btn" <?php echo $curImage === '' ? 'hidden' : ''; ?>>
                            <?php echo $isVI ? 'Gỡ ảnh' : 'Remove'; ?>
                        </button>
                    </div>

                    <div id="proj-cover-msg" class="admin-help" style="margin-bottom: 8px;">
                        <?php if (!empty($coverMedia)): ?>
                            <?php echo htmlspecialchars($coverMedia['filename']); ?> (<?php echo htmlspecialchars(DataStore::formatBytes((int)$coverMedia['size'])); ?>)
                        <?php endif; ?>
                    </div>

                    <div id="proj-cover-progress" class="bk-progress-slot" style="max-width:none; margin-bottom:10px;" hidden>
                        <div class="bk-prog-top">
                            <span class="bk-prog-label" id="proj-cover-prog-label">Đang tải ảnh...</span>
                            <span class="bk-prog-pct" id="proj-cover-prog-pct">0%</span>
                        </div>
                        <div class="bk-prog-track"><div class="bk-prog-fill" id="proj-cover-prog-fill" style="width:0%"></div></div>
                    </div>

                    <div id="proj-cover-error" class="admin-alert error" style="margin-bottom:10px; font-size:0.8rem;" hidden></div>

                    <div class="field" style="margin-bottom: 0;">
                        <label for="proj-image">URL <?php echo $isVI ? 'Ảnh bìa' : 'Image'; ?></label>
                        <input type="text" id="proj-image" name="image" value="<?php echo htmlspecialchars($curImage); ?>" placeholder="https://...">
                    </div>
                </div>
            </div>
        </div>

        <div class="adm-mobile-bottom-save">
            <button type="submit" class="admin-btn admin-btn-primary" id="save-proj-btn-bottom">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                <span id="save-proj-btn-bottom-text"><?php echo $isVI ? 'Lưu dự án' : 'Save Project'; ?></span>
            </button>
        </div>
    </form>
</div>

<script>
(function() {
    const BASE = <?php echo json_encode($base); ?>;
    const CSRF = <?php echo json_encode($csrf); ?>;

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

    const form           = document.getElementById('project-editor-form');
    const saveBtn        = document.getElementById('save-proj-btn');
    const saveBtnText    = document.getElementById('save-proj-btn-text');
    const saveBtnBot     = document.getElementById('save-proj-btn-bottom');
    const saveBtnBotText = document.getElementById('save-proj-btn-bottom-text');
    const imgInput       = document.getElementById('proj-image');
    const mediaIdInput   = document.getElementById('proj-image-media-id');
    const coverFileIn    = document.getElementById('proj-cover-file');
    const removeCoverBtn = document.getElementById('proj-remove-cover-btn');
    const preview        = document.getElementById('proj-image-preview');
    const coverMsg       = document.getElementById('proj-cover-msg');
    const coverErr       = document.getElementById('proj-cover-error');
    const progWrap       = document.getElementById('proj-cover-progress');
    const progLabel      = document.getElementById('proj-cover-prog-label');
    const progPct        = document.getElementById('proj-cover-prog-pct');
    const progFill       = document.getElementById('proj-cover-prog-fill');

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
        const txt = labelText || '<?php echo $isVI ? 'Lưu dự án' : 'Save Project'; ?>';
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

    form?.addEventListener('submit', async function(e) {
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
            progLabel.textContent = 'Đang lưu dự án...';
            setSavingUI(false, 'Đang lưu...');
            form.requestSubmit();
        } catch (err) {
            progWrap.hidden = true;
            setSavingUI(false);
            showCoverError(err.message || 'Không thể tải ảnh lên Telegram.');
        }
    });
})();
</script>
