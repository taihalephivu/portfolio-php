<?php
$isVI  = $lang === 'vi';
$isNew = empty($book);
$csrf  = Auth::csrfToken();

$curTone    = $book['cover_tone'] ?? 'sand';
$curStatus  = $book['status'] ?? 'finished';
$curRating  = (int)($book['rating'] ?? 5);
$curCoverId = (int)($book['cover_media_id'] ?? 0);
$curFileId  = (int)($book['book_file_id'] ?? 0);
$curCoverPreview = $curCoverId > 0
    ? ($base . '/ebook/media/cover/' . $curCoverId)
    : trim((string)($book['cover_url'] ?? ''));

$tones = [
    'sand'  => 'Giấy cát ấm (Sand)',
    'sage'  => 'Xanh lá dịu (Sage)',
    'slate' => 'Xám xanh (Slate)',
    'clay'  => 'Đất nung (Clay)',
    'ink'   => 'Đen mực (Ink)',
    'plum'  => 'Tím trầm (Plum)',
];
?>
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <h1 id="book-page-heading"><?php echo $isNew ? ($isVI ? 'Thêm sách mới' : 'Add Book') : ($isVI ? 'Chỉnh sửa sách' : 'Edit Book'); ?></h1>
        <span class="admin-topbar-sub" id="book-page-sub"><?php echo $isNew ? '' : '/ebook/' . htmlspecialchars($book['slug'] ?? ''); ?></span>
    </div>
    <div class="admin-topbar-actions">
        <a href="<?php echo $base; ?>/admin/books" class="admin-btn admin-btn-secondary">
            ← <?php echo $isVI ? 'Tủ sách' : 'Back'; ?>
        </a>
        <a href="<?php echo (!$isNew && !empty($book['slug'])) ? htmlspecialchars($base . '/ebook/' . rawurlencode($book['slug']) . (($book['published'] ?? false) ? '' : '?preview=1')) : '#'; ?>"
           target="_blank"
           class="admin-btn admin-btn-secondary"
           id="view-book-btn"
           <?php echo ($isNew || empty($book['slug'])) ? 'hidden' : ''; ?>>
            <?php echo $isVI ? 'Xem trang ↗' : 'View ↗'; ?>
        </a>
        <button type="submit" form="book-editor-form" class="admin-btn admin-btn-primary" id="save-book-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            <span id="save-book-btn-text"><?php echo $isVI ? 'Lưu sách' : 'Save Book'; ?></span>
        </button>
    </div>
</div>

<div class="admin-content">
    <div class="admin-alert success" id="live-success-alert" style="<?php echo empty($success) ? 'display:none;' : ''; ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <span id="live-success-text"><?php echo htmlspecialchars($success); ?></span>
    </div>

    <div class="admin-alert error" id="live-error-alert" style="<?php echo empty($error) ? 'display:none;' : ''; ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span id="live-error-text"><?php echo htmlspecialchars($error); ?></span>
    </div>

    <form method="POST" action="" id="book-editor-form" class="admin-form">
        <?php echo Auth::csrfField(); ?>
        <input type="hidden" name="cover_media_id" id="cover_media_id" value="<?php echo $curCoverId; ?>">
        <input type="hidden" name="book_file_id" id="book_file_id" value="<?php echo $curFileId; ?>">

        <div class="admin-form-layout">
            <!-- Left: Main Content & Notes -->
            <div class="admin-card">
                <div class="adm-grid-book-head">
                    <div class="field">
                        <label for="book-title"><?php echo $isVI ? 'Tên sách *' : 'Book Title *'; ?></label>
                        <input type="text" id="book-title" name="title" value="<?php echo htmlspecialchars($book['title'] ?? ''); ?>" required placeholder="Tư duy nhanh và chậm">
                    </div>
                    <div class="field">
                        <label for="book-author"><?php echo $isVI ? 'Tác giả' : 'Author'; ?></label>
                        <input type="text" id="book-author" name="author" value="<?php echo htmlspecialchars($book['author'] ?? ''); ?>" placeholder="Daniel Kahneman">
                    </div>
                </div>

                <div class="field">
                    <label for="book-summary"><?php echo $isVI ? 'Tóm tắt ngắn' : 'Short Summary'; ?></label>
                    <textarea id="book-summary" name="summary" style="min-height: 72px;" placeholder="<?php echo $isVI ? 'Mô tả ngắn về cuốn sách...' : 'Short summary...'; ?>"><?php echo htmlspecialchars($book['summary'] ?? ''); ?></textarea>
                </div>

                <div class="field">
                    <label for="book-quote"><?php echo $isVI ? 'Trích dẫn' : 'Quote'; ?></label>
                    <textarea id="book-quote" name="quote" style="min-height: 62px;" placeholder="<?php echo $isVI ? 'Trích dẫn tâm đắc...' : 'Favorite quote...'; ?>"><?php echo htmlspecialchars($book['quote'] ?? ''); ?></textarea>
                </div>

                <div class="field">
                    <label for="book-highlights"><?php echo $isVI ? 'Ý chính (mỗi dòng 1 ý)' : 'Key Takeaways (one per line)'; ?></label>
                    <textarea id="book-highlights" name="highlights" style="min-height: 92px;" placeholder="<?php echo $isVI ? "Ý chính 1...\nÝ chính 2..." : "Takeaway 1...\nTakeaway 2..."; ?>"><?php echo htmlspecialchars(implode("\n", $book['highlights'] ?? [])); ?></textarea>
                </div>

                <div class="field" style="margin-bottom: 0;">
                    <label><?php echo $isVI ? 'Tóm tắt & Cảm nghĩ' : 'Review & Notes'; ?></label>
                    <div class="adm-editor-wrap">
                        <div id="book_editor"></div>
                    </div>
                    <input type="hidden" name="content" id="book_content">
                </div>
            </div>

            <!-- Right: Metadata, Cover Attachment & Book File Attachment -->
            <div class="adm-form-side">
                <div class="admin-card">
                    <div class="profile-section-title" style="margin-bottom: 14px;"><?php echo $isVI ? 'Thông tin & Xuất bản' : 'Publishing & Properties'; ?></div>

                    <label class="adm-toggle-row" for="published">
                        <span class="adm-toggle-info">
                            <span class="adm-toggle-title"><?php echo $isVI ? 'Hiển thị công khai' : 'Public'; ?></span>
                        </span>
                        <span class="adm-switch">
                            <input type="checkbox" id="published" name="published" value="1" <?php echo ($isNew || ($book['published'] ?? false)) ? 'checked' : ''; ?>>
                            <span class="adm-switch-track"></span>
                        </span>
                    </label>

                    <div class="field">
                        <label for="book-slug">Slug *</label>
                        <div class="admin-field-row">
                            <input type="text" id="book-slug" name="slug" value="<?php echo htmlspecialchars($book['slug'] ?? ''); ?>" required placeholder="tu-duy-nhanh-va-cham">
                            <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="gen-slug-btn">Auto</button>
                        </div>
                    </div>

                    <div class="adm-grid-2">
                        <div class="field">
                            <label for="book-status"><?php echo $isVI ? 'Trạng thái đọc' : 'Status'; ?></label>
                            <select id="book-status" name="status">
                                <option value="finished" <?php echo $curStatus === 'finished' ? 'selected' : ''; ?>>Đã đọc xong</option>
                                <option value="reading"  <?php echo $curStatus === 'reading'  ? 'selected' : ''; ?>>Đang đọc</option>
                                <option value="want"     <?php echo $curStatus === 'want'     ? 'selected' : ''; ?>>Muốn đọc</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="book-rating"><?php echo $isVI ? 'Đánh giá' : 'Rating'; ?></label>
                            <select id="book-rating" name="rating">
                                <option value="0" <?php echo $curRating === 0 ? 'selected' : ''; ?>>Chưa đánh giá</option>
                                <option value="5" <?php echo $curRating === 5 ? 'selected' : ''; ?>>★★★★★ (5/5)</option>
                                <option value="4" <?php echo $curRating === 4 ? 'selected' : ''; ?>>★★★★☆ (4/5)</option>
                                <option value="3" <?php echo $curRating === 3 ? 'selected' : ''; ?>>★★★☆☆ (3/5)</option>
                                <option value="2" <?php echo $curRating === 2 ? 'selected' : ''; ?>>★★☆☆☆ (2/5)</option>
                                <option value="1" <?php echo $curRating === 1 ? 'selected' : ''; ?>>★☆☆☆☆ (1/5)</option>
                            </select>
                        </div>
                    </div>

                    <div class="field">
                        <label for="book-category"><?php echo $isVI ? 'Thể loại' : 'Category'; ?></label>
                        <input type="text" id="book-category" name="category" list="book-cat-list" value="<?php echo htmlspecialchars($book['category'] ?? ''); ?>" placeholder="Tâm lý học, Kỹ thuật & IT...">
                        <datalist id="book-cat-list">
                            <?php foreach (($categories ?? []) as $catOpt): ?>
                            <option value="<?php echo htmlspecialchars($catOpt); ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="adm-grid-2">
                        <div class="field" style="margin-bottom: 0;">
                            <label for="book-date"><?php echo $isVI ? 'Ngày đọc xong' : 'Finished Date'; ?></label>
                            <input type="date" id="book-date" name="finished_date" value="<?php echo htmlspecialchars($book['finished_date'] ?? date('Y-m-d')); ?>">
                        </div>
                        <div class="field" style="margin-bottom: 0;">
                            <label for="book-pages"><?php echo $isVI ? 'Số trang' : 'Pages'; ?></label>
                            <input type="number" id="book-pages" name="pages" min="0" value="<?php echo (int)($book['pages'] ?? 0) ?: ''; ?>" placeholder="320">
                        </div>
                    </div>
                </div>

                <!-- Cover Image Attachment (Deferred until clicking Save Book) -->
                <div class="admin-card">
                    <div class="profile-section-title" style="margin-bottom: 12px;"><?php echo $isVI ? 'Ảnh bìa sách' : 'Book Cover'; ?></div>

                    <div class="admin-img-preview adm-book-cover-preview" id="cover-preview-box">
                        <?php if ($curCoverPreview !== ''): ?>
                            <img src="<?php echo htmlspecialchars($curCoverPreview); ?>" alt="Cover">
                        <?php else: ?>
                            <span><?php echo $isVI ? 'Chưa có ảnh bìa' : 'No cover image'; ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="adm-upload-actions" style="margin-bottom: 8px;">
                        <label class="admin-btn admin-btn-secondary admin-btn-sm" style="cursor:pointer; margin:0;">
                            <input type="file" id="cover-file-input" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                            <span><?php echo $isVI ? 'Đính kèm ảnh bìa' : 'Choose Cover Image'; ?></span>
                        </label>
                        <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="remove-cover-btn" <?php echo $curCoverPreview === '' ? 'hidden' : ''; ?>>
                            <?php echo $isVI ? 'Gỡ ảnh' : 'Remove'; ?>
                        </button>
                    </div>
                    <div id="cover-pending-msg" class="admin-help" style="margin-bottom: 10px;">
                        <?php if (!empty($coverMedia)): ?>
                            <?php echo htmlspecialchars($coverMedia['filename']); ?> (<?php echo htmlspecialchars(DataStore::formatBytes((int)$coverMedia['size'])); ?>)
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="book-cover-tone"><?php echo $isVI ? 'Màu bìa' : 'Cover Tone'; ?></label>
                        <select id="book-cover-tone" name="cover_tone">
                            <?php foreach ($tones as $tKey => $tLabel): ?>
                            <option value="<?php echo $tKey; ?>" <?php echo $curTone === $tKey ? 'selected' : ''; ?>><?php echo htmlspecialchars($tLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field" style="margin-bottom: 0;">
                        <label for="book-cover-url"><?php echo $isVI ? 'URL ảnh bìa' : 'Cover URL'; ?></label>
                        <input type="text" id="book-cover-url" name="cover_url" value="<?php echo htmlspecialchars($book['cover_url'] ?? ''); ?>" placeholder="https://...">
                    </div>
                </div>

                <!-- Book File Attachment (Deferred until clicking Save Book) -->
                <div class="admin-card">
                    <div class="profile-section-title" style="margin-bottom: 12px;"><?php echo $isVI ? 'File sách' : 'Ebook File'; ?></div>

                    <div id="attached-file-box" style="padding: 10px 12px; border: 1px solid var(--adm-border); background: var(--adm-surface-2); margin-bottom: 12px; <?php echo empty($bookFile) ? 'display:none;' : ''; ?>">
                        <div style="font-weight:600; font-size:0.86rem; word-break:break-all;" id="attached-file-name">
                            <?php echo htmlspecialchars($bookFile['filename'] ?? ''); ?>
                        </div>
                        <div style="font-size:0.78rem; color:var(--adm-text-3); margin-top:2px;" id="attached-file-meta">
                            <?php if (!empty($bookFile)): ?>
                                <?php echo htmlspecialchars(DataStore::formatBytes((int)$bookFile['size'])); ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="adm-upload-actions">
                        <label class="admin-btn admin-btn-secondary admin-btn-sm" style="cursor:pointer; margin:0;">
                            <input type="file" id="ebook-file-input" hidden>
                            <span><?php echo $isVI ? 'Đính kèm file sách' : 'Choose Ebook File'; ?></span>
                        </label>
                        <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="remove-ebook-btn" <?php echo empty($bookFile) ? 'hidden' : ''; ?>>
                            <?php echo $isVI ? 'Gỡ file' : 'Remove file'; ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="adm-mobile-bottom-save">
            <button type="submit" class="admin-btn admin-btn-primary" id="save-book-btn-bottom">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                <span><?php echo $isVI ? 'Lưu sách' : 'Save Book'; ?></span>
            </button>
        </div>
    </form>
</div>

<link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/toastui-editor.min.css" />
<link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/theme/toastui-editor-dark.min.css">
<script src="https://uicdn.toast.com/editor/latest/toastui-editor-all.min.js"></script>
<style>
    .toastui-editor-defaultUI { border: 1px solid var(--adm-border) !important; border-radius: 0 !important; font-family: inherit; max-width: 100%; }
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
    const BASE = <?php echo json_encode($base); ?>;
    const CSRF = <?php echo json_encode($csrf); ?>;
    let currentBookId = <?php echo (int)($book['id'] ?? 0); ?>;

    const isDark = (document.documentElement.getAttribute('data-theme') || 'dark') === 'dark';
    const initialContent = <?php echo json_encode($book['content'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    const isMobile = window.innerWidth <= 768;
    const editorConfig = {
        el: document.querySelector('#book_editor'),
        height: isMobile ? '280px' : '420px',
        initialEditType: 'wysiwyg',
        previewStyle: isMobile ? 'tab' : 'vertical',
        theme: isDark ? 'dark' : 'default',
        initialValue: initialContent
    };
    if (isMobile) {
        editorConfig.toolbarItems = [
            ['heading', 'bold', 'italic', 'strike'],
            ['ul', 'ol', 'quote'],
            ['link', 'hr', 'code']
        ];
    }
    const editor = new toastui.Editor(editorConfig);

    function formatBytes(bytes) {
        if (!bytes || bytes <= 0) return '0 B';
        const units = ['B', 'KB', 'MB', 'GB'];
        let i = 0, val = bytes;
        while (val >= 1024 && i < units.length - 1) { val /= 1024; i++; }
        return (i === 0 ? val : val.toFixed(val >= 100 ? 0 : 1)) + ' ' + units[i];
    }

    // Slug generator
    function slugify(text) {
        return text.toString().toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd').replace(/Đ/g, 'd')
            .replace(/[^a-z0-9\s-]/g, '')
            .trim().replace(/\s+/g, '-').replace(/-+/g, '-');
    }
    const titleIn = document.getElementById('book-title');
    const slugIn  = document.getElementById('book-slug');
    let slugTouched = Boolean(slugIn?.value);
    slugIn?.addEventListener('input', () => { slugTouched = slugIn.value.trim() !== ''; });
    titleIn?.addEventListener('input', () => {
        if (!slugTouched && slugIn) slugIn.value = slugify(titleIn.value);
    });
    document.getElementById('gen-slug-btn')?.addEventListener('click', () => {
        if (titleIn && slugIn) {
            slugIn.value = slugify(titleIn.value);
            slugTouched = true;
        }
    });

    // ── Local File Attachments (Deferred until Save Book) ─────────────────────
    let pendingCoverFile = null;
    let pendingCoverObjectUrl = '';
    let pendingBookFile = null;

    const coverFileIn    = document.getElementById('cover-file-input');
    const coverMediaIn   = document.getElementById('cover_media_id');
    const coverUrlIn     = document.getElementById('book-cover-url');
    const coverPreview   = document.getElementById('cover-preview-box');
    const coverPendingMsg= document.getElementById('cover-pending-msg');
    const removeCoverBtn = document.getElementById('remove-cover-btn');

    const ebookInput     = document.getElementById('ebook-file-input');
    const bookFileIdIn   = document.getElementById('book_file_id');
    const attachedBox    = document.getElementById('attached-file-box');
    const attachedName   = document.getElementById('attached-file-name');
    const attachedMeta   = document.getElementById('attached-file-meta');
    const removeFileBtn  = document.getElementById('remove-ebook-btn');

    function revokeCoverPreviewUrl() {
        if (pendingCoverObjectUrl) {
            URL.revokeObjectURL(pendingCoverObjectUrl);
            pendingCoverObjectUrl = '';
        }
    }

    function renderCoverPreview(src) {
        if (src) {
            coverPreview.innerHTML = '';
            const img = document.createElement('img');
            img.src = src;
            img.alt = 'Cover';
            img.style.maxHeight = '200px';
            img.style.objectFit = 'contain';
            coverPreview.appendChild(img);
            removeCoverBtn.hidden = false;
        } else {
            coverPreview.innerHTML = '<span>Chưa có ảnh bìa</span>';
            removeCoverBtn.hidden = true;
        }
    }

    coverFileIn?.addEventListener('change', () => {
        const file = coverFileIn.files?.[0];
        coverFileIn.value = '';
        if (!file) return;

        const okTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!okTypes.includes(file.type)) {
            alert('Chỉ hỗ trợ ảnh bìa định dạng JPG, PNG, WebP hoặc GIF.');
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            alert('Ảnh bìa tối đa 10 MB.');
            return;
        }

        revokeCoverPreviewUrl();
        pendingCoverFile = file;
        pendingCoverObjectUrl = URL.createObjectURL(file);
        coverUrlIn.value = '';
        renderCoverPreview(pendingCoverObjectUrl);
        coverPendingMsg.textContent = `${file.name} (${formatBytes(file.size)})`;
    });

    removeCoverBtn?.addEventListener('click', () => {
        revokeCoverPreviewUrl();
        pendingCoverFile = null;
        coverMediaIn.value = '0';
        coverUrlIn.value = '';
        renderCoverPreview('');
        coverPendingMsg.textContent = '';
    });

    coverUrlIn?.addEventListener('input', () => {
        const v = coverUrlIn.value.trim();
        if (v) {
            revokeCoverPreviewUrl();
            pendingCoverFile = null;
            coverMediaIn.value = '0';
            renderCoverPreview(v);
            coverPendingMsg.textContent = '';
        } else if (!pendingCoverFile && Number(coverMediaIn.value) === 0) {
            renderCoverPreview('');
        }
    });

    ebookInput?.addEventListener('change', () => {
        const file = ebookInput.files?.[0];
        ebookInput.value = '';
        if (!file) return;

        pendingBookFile = file;
        attachedName.textContent = file.name;
        attachedMeta.textContent = `${formatBytes(file.size)}`;
        attachedBox.style.display = 'block';
        removeFileBtn.hidden = false;
    });

    removeFileBtn?.addEventListener('click', () => {
        pendingBookFile = null;
        bookFileIdIn.value = '0';
        attachedBox.style.display = 'none';
        removeFileBtn.hidden = true;
    });

    // ── Save Book -> Redirect to /admin/books & upload files in background ───
    const form          = document.getElementById('book-editor-form');
    const saveBtn       = document.getElementById('save-book-btn');
    const saveBtnText   = document.getElementById('save-book-btn-text');
    const saveBtnBottom = document.getElementById('save-book-btn-bottom');
    const errorAlert    = document.getElementById('live-error-alert');
    const errorText     = document.getElementById('live-error-text');
    const successAlert  = document.getElementById('live-success-alert');

    let submitting = false;

    function setSavingState(busy) {
        submitting = busy;
        if (saveBtn) saveBtn.disabled = busy;
        if (saveBtnBottom) saveBtnBottom.disabled = busy;
        if (saveBtnText) saveBtnText.textContent = busy ? 'Đang lưu...' : 'Lưu sách';
    }

    async function postJson(path, payload) {
        const res = await fetch(BASE + path, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': CSRF
            },
            body: JSON.stringify(Object.assign({ csrf_token: CSRF }, payload))
        });
        let json = null;
        try { json = await res.json(); } catch (_) {}
        if (!res.ok || !json || !json.ok) {
            throw new Error((json && json.error) || ('HTTP ' + res.status));
        }
        return json;
    }

    form?.addEventListener('submit', async e => {
        e.preventDefault();
        if (submitting) return;

        document.getElementById('book_content').value = editor.getMarkdown();
        const titleVal = (titleIn?.value || '').trim();
        const slugVal  = (slugIn?.value || '').trim();
        const hasPendingFiles = Boolean(pendingCoverFile || pendingBookFile);

        successAlert.style.display = 'none';
        errorAlert.style.display   = 'none';
        setSavingState(true);

        try {
            // 1. Validate title, unique slug & Telegram config before creating record
            await postJson('/admin/books/preflight', {
                id: currentBookId,
                title: titleVal,
                slug: slugVal,
                needs_telegram: hasPendingFiles
            });

            // 2. Save book record immediately (defer backup until background uploads attach)
            const saveEndpoint = currentBookId > 0
                ? `/admin/books/${currentBookId}/edit`
                : '/admin/books/new';
            const formFd = new FormData(form);
            if (hasPendingFiles) {
                formFd.append('defer_backup', '1');
            }

            const res = await fetch(BASE + saveEndpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': CSRF
                },
                body: formFd
            });
            let saved = null;
            try { saved = await res.json(); } catch (_) {}
            if (!res.ok || !saved || !saved.ok) {
                throw new Error((saved && saved.error) || ('HTTP ' + res.status));
            }

            const coverToUpload = pendingCoverFile;
            const fileToUpload  = pendingBookFile;
            pendingCoverFile = null;
            pendingBookFile  = null;
            revokeCoverPreviewUrl();

            // 3. Hand off files to persistent background queue & return to /admin/books immediately
            if (coverToUpload || fileToUpload) {
                if (window.AdminCore) {
                    window.AdminCore.enqueueBookUpload({
                        bookId: saved.id,
                        title: saved.title || titleVal,
                        slug: saved.slug || slugVal,
                        coverFile: coverToUpload,
                        bookFile: fileToUpload,
                        csrfToken: CSRF
                    });
                }
            } else if (window.AdminCore) {
                window.AdminCore.toast(saved.message || 'Lưu sách thành công!', 'ok');
            }

            const targetUrl = saved.books_url || (BASE + '/admin/books');
            if (window.AdminCore) {
                await window.AdminCore.navigate(targetUrl);
            } else {
                location.href = targetUrl;
            }
        } catch (err) {
            setSavingState(false);
            errorText.textContent = err.message || 'Không thể lưu sách.';
            errorAlert.style.display = '';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });
})();
</script>
