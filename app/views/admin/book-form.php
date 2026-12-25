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
        <span class="admin-topbar-sub" id="book-page-sub">
            <?php echo $isNew ? ($isVI ? 'Nhập thông tin, đính kèm ảnh bìa/file sách rồi bấm Lưu sách' : 'Enter book details, attach files, then click Save Book') : '/ebook/' . htmlspecialchars($book['slug'] ?? ''); ?>
        </span>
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
                    <label for="book-summary"><?php echo $isVI ? 'Tóm tắt ngắn / Cảm nhận 1 câu' : 'Short Summary'; ?></label>
                    <textarea id="book-summary" name="summary" style="min-height: 72px;" placeholder="<?php echo $isVI ? 'Mô tả ngắn hiển thị dưới tiêu đề sách và thẻ SEO...' : 'Short summary...'; ?>"><?php echo htmlspecialchars($book['summary'] ?? ''); ?></textarea>
                </div>

                <div class="field">
                    <label for="book-quote"><?php echo $isVI ? 'Câu trích dẫn đáng nhớ (Tùy chọn)' : 'Memorable Quote (Optional)'; ?></label>
                    <textarea id="book-quote" name="quote" style="min-height: 62px;" placeholder="<?php echo $isVI ? 'Một câu trích dẫn tâm đắc trong sách (không cần gõ dấu ngoặc kép)...' : 'Favorite quote...'; ?>"><?php echo htmlspecialchars($book['quote'] ?? ''); ?></textarea>
                </div>

                <div class="field">
                    <label for="book-highlights"><?php echo $isVI ? 'Ý chính đáng nhớ (Mỗi dòng 1 ý — Tùy chọn)' : 'Key Takeaways (One per line)'; ?></label>
                    <textarea id="book-highlights" name="highlights" style="min-height: 92px;" placeholder="<?php echo $isVI ? "Ý chính 1...\nÝ chính 2..." : "Takeaway 1...\nTakeaway 2..."; ?>"><?php echo htmlspecialchars(implode("\n", $book['highlights'] ?? [])); ?></textarea>
                </div>

                <div class="field" style="margin-bottom: 0;">
                    <label><?php echo $isVI ? 'Bài viết tóm tắt & Cảm nghĩ chi tiết (Markdown)' : 'Detailed Review & Notes (Markdown)'; ?></label>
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
                            <span class="adm-toggle-title"><?php echo $isVI ? 'Hiển thị trên /ebook' : 'Public on /ebook'; ?></span>
                            <span class="adm-toggle-desc"><?php echo $isVI ? 'Tắt để lưu nháp riêng tư' : 'Turn off to keep as draft'; ?></span>
                        </span>
                        <span class="adm-switch">
                            <input type="checkbox" id="published" name="published" value="1" <?php echo ($isNew || ($book['published'] ?? false)) ? 'checked' : ''; ?>>
                            <span class="adm-switch-track"></span>
                        </span>
                    </label>

                    <div class="field">
                        <label for="book-slug">Slug (URL) *</label>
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
                            <span><?php echo $isVI ? 'Đang dùng bìa chữ tối giản (chưa chọn ảnh)' : 'Using minimal typographic cover'; ?></span>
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
                            Đã lưu trên Telegram: <?php echo htmlspecialchars($coverMedia['filename']); ?> (<?php echo htmlspecialchars(DataStore::formatBytes((int)$coverMedia['size'])); ?>)
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="book-cover-tone"><?php echo $isVI ? 'Màu bìa chữ (dùng khi không có ảnh)' : 'Fallback Cover Tone'; ?></label>
                        <select id="book-cover-tone" name="cover_tone">
                            <?php foreach ($tones as $tKey => $tLabel): ?>
                            <option value="<?php echo $tKey; ?>" <?php echo $curTone === $tKey ? 'selected' : ''; ?>><?php echo htmlspecialchars($tLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field" style="margin-bottom: 0;">
                        <label for="book-cover-url"><?php echo $isVI ? 'Hoặc dán URL ảnh ngoài (tùy chọn)' : 'Or external Cover URL'; ?></label>
                        <input type="text" id="book-cover-url" name="cover_url" value="<?php echo htmlspecialchars($book['cover_url'] ?? ''); ?>" placeholder="https://...">
                    </div>
                </div>

                <!-- Book File Attachment (Deferred until clicking Save Book) -->
                <div class="admin-card">
                    <div class="profile-section-title" style="margin-bottom: 10px;"><?php echo $isVI ? 'File sách đính kèm' : 'Attached Ebook File'; ?></div>
                    <p class="admin-help" style="margin-top:0; margin-bottom: 12px;">
                        <?php echo $isVI ? 'Chọn file EPUB, PDF, MOBI, ZIP... Khi bấm "Lưu sách", hệ thống tự cắt mảnh 2 MB và tải lên Telegram (tránh timeout qua Wi-Fi & Cloudflare).' : 'Select file now; uploaded in 2 MB chunks when you click Save Book.'; ?>
                    </p>

                    <div id="attached-file-box" style="padding: 10px 12px; border: 1px solid var(--adm-border); background: var(--adm-surface-2); margin-bottom: 12px; <?php echo empty($bookFile) ? 'display:none;' : ''; ?>">
                        <div style="font-weight:600; font-size:0.86rem; word-break:break-all;" id="attached-file-name">
                            <?php echo htmlspecialchars($bookFile['filename'] ?? ''); ?>
                        </div>
                        <div style="font-size:0.78rem; color:var(--adm-text-3); margin-top:2px;" id="attached-file-meta">
                            <?php if (!empty($bookFile)): ?>
                                <?php echo htmlspecialchars(DataStore::formatBytes((int)$bookFile['size'])); ?> · Đã lưu trên Telegram (<?php echo count($bookFile['chunks'] ?? []); ?> mảnh)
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

<!-- Unified Save Progress Overlay -->
<div id="save-overlay" hidden style="position:fixed; inset:0; z-index:200; background:rgba(0,0,0,0.6); display:flex; align-items:center; justify-content:center; padding:16px;">
    <div class="admin-card" style="width:100%; max-width:440px; border:1px solid var(--adm-border-strong); background:var(--adm-surface); padding:22px 24px;">
        <div style="display:flex; align-items:baseline; justify-content:space-between; gap:12px; margin-bottom:8px;">
            <strong id="save-modal-title" style="font-size:1rem;">Đang lưu sách...</strong>
            <span id="save-modal-pct" style="font-size:0.95rem; font-weight:700; font-variant-numeric:tabular-nums;">0%</span>
        </div>
        <div id="save-modal-step" style="font-size:0.84rem; color:var(--adm-text-2); margin-bottom:14px; word-break:break-word;">
            Đang kiểm tra thông tin...
        </div>
        <div style="height:8px; width:100%; background:var(--adm-surface-2); border:1px solid var(--adm-border); overflow:hidden;">
            <div id="save-modal-bar" style="height:100%; width:0%; background:var(--adm-primary); transition:width 0.12s linear;"></div>
        </div>
        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:16px;">
            <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="save-cancel-btn">Hủy</button>
            <button type="button" class="admin-btn admin-btn-primary admin-btn-sm" id="save-close-btn" hidden>Đóng</button>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/toastui-editor.min.css" />
<link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/theme/toastui-editor-dark.min.css">
<script src="https://uicdn.toast.com/editor/latest/toastui-editor-all.min.js"></script>
<style>
    #save-overlay[hidden] { display: none !important; }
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
            coverPreview.innerHTML = '<span>Đang dùng bìa chữ tối giản (chưa chọn ảnh)</span>';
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
        coverPendingMsg.textContent = `Đã đính kèm: ${file.name} (${formatBytes(file.size)}) — sẽ tải lên khi bấm Lưu sách.`;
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
        attachedMeta.textContent = `${formatBytes(file.size)} — Đã đính kèm (sẽ tải lên khi bấm Lưu sách)`;
        attachedBox.style.display = 'block';
        removeFileBtn.hidden = false;
    });

    removeFileBtn?.addEventListener('click', () => {
        pendingBookFile = null;
        bookFileIdIn.value = '0';
        attachedBox.style.display = 'none';
        removeFileBtn.hidden = true;
    });

    // ── Unified Save Book Pipeline with Real-Time % Progress ──────────────────
    const form           = document.getElementById('book-editor-form');
    const saveBtn        = document.getElementById('save-book-btn');
    const saveBtnBottom  = document.getElementById('save-book-btn-bottom');
    const overlay        = document.getElementById('save-overlay');
    const modalTitle     = document.getElementById('save-modal-title');
    const modalPct       = document.getElementById('save-modal-pct');
    const modalStep      = document.getElementById('save-modal-step');
    const modalBar       = document.getElementById('save-modal-bar');
    const cancelBtn      = document.getElementById('save-cancel-btn');
    const closeBtn       = document.getElementById('save-close-btn');
    const successAlert   = document.getElementById('live-success-alert');
    const successText    = document.getElementById('live-success-text');
    const errorAlert     = document.getElementById('live-error-alert');
    const errorText      = document.getElementById('live-error-text');

    let savingActive   = false;
    let abortRequested = false;
    let activeXhr      = null;
    let activeToken    = '';

    function setProgress(pct, stepText) {
        const clamped = Math.max(0, Math.min(100, Math.round(pct)));
        modalPct.textContent = clamped + '%';
        modalBar.style.width = clamped + '%';
        if (stepText) modalStep.textContent = stepText;
    }

    function fileFingerprint(file) {
        return 'tg_up_' + [file.name, file.size, file.lastModified].join('_');
    }

    async function postJson(path, payload) {
        const res = await fetch(BASE + path, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': CSRF
            },
            body: JSON.stringify(Object.assign({ csrf_token: CSRF }, payload))
        });
        const json = await res.json();
        if (!res.ok || !json.ok) {
            throw new Error(json.error || ('HTTP ' + res.status));
        }
        return json;
    }

    function xhrPostFormData(path, formData, onBytesProgress) {
        return new Promise((resolve, reject) => {
            if (abortRequested) {
                reject(new Error('Đã hủy lưu sách.'));
                return;
            }
            const xhr = new XMLHttpRequest();
            activeXhr = xhr;
            xhr.open('POST', BASE + path, true);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', CSRF);

            if (xhr.upload && typeof onBytesProgress === 'function') {
                xhr.upload.onprogress = evt => {
                    if (evt.lengthComputable) {
                        onBytesProgress(evt.loaded, evt.total);
                    }
                };
            }

            xhr.onload = () => {
                activeXhr = null;
                let json = null;
                try { json = JSON.parse(xhr.responseText); } catch (_) {}
                if (xhr.status >= 200 && xhr.status < 300 && json && json.ok) {
                    resolve(json);
                } else {
                    reject(new Error((json && json.error) || ('Lỗi máy chủ (HTTP ' + xhr.status + ')')));
                }
            };
            xhr.onerror = () => {
                activeXhr = null;
                reject(new Error('Mất kết nối mạng trong lúc tải lên.'));
            };
            xhr.onabort = () => {
                activeXhr = null;
                reject(new Error('Đã hủy lưu sách.'));
            };
            xhr.send(formData);
        });
    }

    async function uploadBookChunkWithRetry(token, idx, blob, onChunkLoaded) {
        let lastErr = null;
        for (let attempt = 1; attempt <= 3; attempt++) {
            if (abortRequested) throw new Error('Đã hủy lưu sách.');
            try {
                const fd = new FormData();
                fd.append('csrf_token', CSRF);
                fd.append('token', token);
                fd.append('chunk_index', String(idx));
                fd.append('chunk', blob, 'chunk_' + idx + '.bin');
                const res = await xhrPostFormData('/admin/telegram/upload-chunk', fd, loaded => {
                    onChunkLoaded(Math.min(blob.size, loaded));
                });
                return res.data;
            } catch (err) {
                lastErr = err;
                if (abortRequested) throw err;
                onChunkLoaded(0);
                await new Promise(r => setTimeout(r, 1200 * attempt));
            }
        }
        throw lastErr;
    }

    form?.addEventListener('submit', async e => {
        e.preventDefault();
        if (savingActive) return;

        document.getElementById('book_content').value = editor.getMarkdown();
        const titleVal = (titleIn?.value || '').trim();
        const slugVal  = (slugIn?.value || '').trim();

        successAlert.style.display = 'none';
        errorAlert.style.display   = 'none';

        savingActive   = true;
        abortRequested = false;
        activeToken    = '';
        if (saveBtn) saveBtn.disabled = true;
        if (saveBtnBottom) saveBtnBottom.disabled = true;

        modalTitle.textContent = 'Đang lưu sách...';
        closeBtn.hidden  = true;
        cancelBtn.hidden = false;
        overlay.hidden   = false;

        const coverBytes = pendingCoverFile ? pendingCoverFile.size : 0;
        const ebookBytes = pendingBookFile ? pendingBookFile.size : 0;
        const totalUploadBytes = coverBytes + ebookBytes;
        const needsTelegram = totalUploadBytes > 0;
        let completedUploadBytes = 0;

        function updateWeightedUploadProgress(inFlightBytes, label) {
            if (totalUploadBytes <= 0) return;
            const ratio = Math.min(1, (completedUploadBytes + inFlightBytes) / totalUploadBytes);
            // Map file upload bytes smoothly across 4% -> 94%
            setProgress(4 + ratio * 90, label);
        }

        try {
            // 1. Fast preflight validation before uploading any bytes
            setProgress(totalUploadBytes > 0 ? 2 : 25, 'Đang kiểm tra thông tin sách...');
            await postJson('/admin/books/preflight', {
                id: currentBookId,
                title: titleVal,
                slug: slugVal,
                needs_telegram: needsTelegram
            });

            // 2. Upload pending cover image (if user selected a new cover)
            if (pendingCoverFile) {
                const fd = new FormData();
                fd.append('csrf_token', CSRF);
                fd.append('cover', pendingCoverFile);

                updateWeightedUploadProgress(0, `Đang tải ảnh bìa (${pendingCoverFile.name})...`);
                const covRes = await xhrPostFormData('/admin/telegram/upload-cover', fd, loaded => {
                    const phaseBytes = Math.min(coverBytes, loaded) * 0.45;
                    const label = loaded >= coverBytes
                        ? `Đang chuyển ảnh bìa sang Telegram...`
                        : `Đang tải ảnh bìa (${pendingCoverFile.name})...`;
                    updateWeightedUploadProgress(phaseBytes, label);
                });

                completedUploadBytes += coverBytes;
                coverMediaIn.value = covRes.data.id;
                coverUrlIn.value = '';
                revokeCoverPreviewUrl();
                renderCoverPreview(covRes.data.url);
                coverPendingMsg.textContent = `Đã lưu trên Telegram: ${covRes.data.filename} (${covRes.data.size_human})`;
                pendingCoverFile = null;
            }

            // 3. Upload pending book file in 8 MB chunks (if user selected a new book file)
            if (pendingBookFile) {
                const file  = pendingBookFile;
                const fpKey = fileFingerprint(file);
                const savedToken = localStorage.getItem(fpKey) || '';

                updateWeightedUploadProgress(0, `Đang khởi tạo tải file sách (${file.name})...`);
                const initRes = await postJson('/admin/telegram/upload-init', {
                    filename: file.name,
                    mime: file.type || 'application/octet-stream',
                    size: file.size,
                    resume_token: savedToken
                });

                const init = initRes.data;
                activeToken = init.token;
                localStorage.setItem(fpKey, activeToken);

                const chunkSize   = init.chunk_size;
                const totalChunks = init.total_chunks;
                const doneSet     = new Set((init.uploaded_chunks || []).map(Number));

                for (let i = 0; i < totalChunks; i++) {
                    if (abortRequested) throw new Error('Đã hủy lưu sách.');
                    const start = i * chunkSize;
                    const end   = Math.min(file.size, start + chunkSize);
                    const sliceSize = end - start;

                    if (doneSet.has(i)) {
                        completedUploadBytes += sliceSize;
                        updateWeightedUploadProgress(0, `Đã có sẵn mảnh ${i + 1}/${totalChunks}...`);
                        continue;
                    }

                    const sendLbl = totalChunks > 1
                        ? `Đang gửi mảnh ${i + 1}/${totalChunks} lên máy chủ...`
                        : `Đang gửi file sách (${file.name}) lên máy chủ...`;
                    const tgLbl = totalChunks > 1
                        ? `Đang chuyển mảnh ${i + 1}/${totalChunks} sang Telegram...`
                        : `Đang chuyển file sách sang Telegram...`;

                    updateWeightedUploadProgress(0, sendLbl);
                    await uploadBookChunkWithRetry(activeToken, i, file.slice(start, end), loaded => {
                        const isSentToServer = loaded >= sliceSize;
                        updateWeightedUploadProgress(loaded * 0.45, isSentToServer ? tgLbl : sendLbl);
                    });

                    completedUploadBytes += sliceSize;
                    updateWeightedUploadProgress(0, tgLbl);
                }

                setProgress(95, 'Đang xác nhận file sách trên Telegram...');
                const doneRes = await postJson('/admin/telegram/upload-complete', { token: activeToken });
                const done = doneRes.data;
                localStorage.removeItem(fpKey);
                activeToken = '';

                bookFileIdIn.value = done.id;
                attachedName.textContent = done.filename;
                attachedMeta.textContent = `${done.size_human} · Đã lưu trên Telegram (${done.chunks} mảnh)`;
                attachedBox.style.display = 'block';
                removeFileBtn.hidden = false;
                pendingBookFile = null;
            }

            // 4. Save book record to SQLite
            setProgress(97, 'Đang lưu thông tin sách vào cơ sở dữ liệu...');
            const saveEndpoint = currentBookId > 0
                ? `/admin/books/${currentBookId}/edit`
                : '/admin/books/new';
            const formFd = new FormData(form);
            const saved = await xhrPostFormData(saveEndpoint, formFd);

            // 5. Done -> 100% + Update page state seamlessly
            currentBookId = saved.id;
            history.replaceState(null, '', saved.edit_url);
            document.getElementById('book-page-heading').textContent = 'Chỉnh sửa sách';
            document.getElementById('book-page-sub').textContent = '/ebook/' + saved.slug;

            const viewBtn = document.getElementById('view-book-btn');
            if (viewBtn) {
                viewBtn.href = saved.view_url;
                viewBtn.hidden = false;
            }

            cancelBtn.hidden = true;
            modalTitle.textContent = '✓ ' + (saved.message || 'Lưu sách thành công!');
            setProgress(100, 'Hoàn tất 100% — tất cả dữ liệu và tệp đính kèm đã được lưu.');

            successText.textContent = saved.message || 'Lưu sách thành công!';
            successAlert.style.display = '';
            window.scrollTo({ top: 0, behavior: 'smooth' });

            setTimeout(() => {
                if (!savingActive) overlay.hidden = true;
            }, 850);
        } catch (err) {
            cancelBtn.hidden = true;
            closeBtn.hidden  = false;
            modalTitle.textContent = '✗ Không thể lưu sách';
            modalStep.textContent  = err.message + (activeToken ? ' (Bấm Lưu sách lại để tiếp tục tải từ mảnh đang dở).' : '');
            errorText.textContent  = err.message;
            errorAlert.style.display = '';
        } finally {
            savingActive = false;
            if (saveBtn) saveBtn.disabled = false;
            if (saveBtnBottom) saveBtnBottom.disabled = false;
        }
    });

    cancelBtn?.addEventListener('click', async () => {
        abortRequested = true;
        if (activeXhr) {
            try { activeXhr.abort(); } catch (_) {}
        }
        if (activeToken) {
            const tok = activeToken;
            activeToken = '';
            try { await postJson('/admin/telegram/upload-abort', { token: tok }); } catch (_) {}
        }
        overlay.hidden = true;
    });

    closeBtn?.addEventListener('click', () => {
        overlay.hidden = true;
    });
})();
</script>
