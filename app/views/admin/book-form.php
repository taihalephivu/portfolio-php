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
        <h1><?php echo $isNew ? ($isVI ? 'Thêm sách mới' : 'Add Book') : ($isVI ? 'Chỉnh sửa sách' : 'Edit Book'); ?></h1>
        <span class="admin-topbar-sub">
            <?php echo $isNew ? ($isVI ? 'Viết tóm tắt, cảm nghĩ và đính kèm file sách qua Telegram' : 'Write book summary, notes, and attach files via Telegram') : '/ebook/' . htmlspecialchars($book['slug'] ?? ''); ?>
        </span>
    </div>
    <div class="admin-topbar-actions">
        <a href="<?php echo $base; ?>/admin/books" class="admin-btn admin-btn-secondary">
            ← <?php echo $isVI ? 'Tủ sách' : 'Back'; ?>
        </a>
        <?php if (!$isNew && !empty($book['slug'])): ?>
        <a href="<?php echo htmlspecialchars($base . '/ebook/' . rawurlencode($book['slug']) . (($book['published'] ?? false) ? '' : '?preview=1')); ?>" target="_blank" class="admin-btn admin-btn-secondary">
            <?php echo $isVI ? 'Xem trang ↗' : 'View ↗'; ?>
        </a>
        <?php endif; ?>
        <button type="submit" form="book-editor-form" class="admin-btn admin-btn-primary" id="save-book-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            <?php echo $isVI ? 'Lưu sách' : 'Save Book'; ?>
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

    <form method="POST" action="" id="book-editor-form" class="admin-form">
        <?php echo Auth::csrfField(); ?>
        <input type="hidden" name="cover_media_id" id="cover_media_id" value="<?php echo $curCoverId; ?>">
        <input type="hidden" name="book_file_id" id="book_file_id" value="<?php echo $curFileId; ?>">

        <div class="admin-form-layout">
            <!-- Left: Main Content & Notes -->
            <div class="admin-card">
                <div style="display:grid; grid-template-columns: 1.4fr 1fr; gap: 14px;">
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
                    <div id="book_editor"></div>
                    <input type="hidden" name="content" id="book_content">
                </div>
            </div>

            <!-- Right: Metadata, Cover & Chunked Book File -->
            <div style="display:flex; flex-direction:column; gap:18px;">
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

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 10px;">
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

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 10px;">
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

                <!-- Cover Image (Telegram Upload OR Typographic Fallback) -->
                <div class="admin-card">
                    <div class="profile-section-title" style="margin-bottom: 12px;"><?php echo $isVI ? 'Ảnh bìa sách' : 'Book Cover'; ?></div>

                    <div class="admin-img-preview" id="cover-preview-box" style="margin-top:0; margin-bottom: 12px; min-height: 140px;">
                        <?php if ($curCoverPreview !== ''): ?>
                            <img src="<?php echo htmlspecialchars($curCoverPreview); ?>" alt="Cover" style="max-height:200px; object-fit:contain;">
                        <?php else: ?>
                            <span><?php echo $isVI ? 'Đang dùng bìa chữ tối giản (chưa có ảnh bìa)' : 'Using minimal typographic cover'; ?></span>
                        <?php endif; ?>
                    </div>

                    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom: 12px;">
                        <label class="admin-btn admin-btn-secondary admin-btn-sm" style="cursor:pointer; margin:0;">
                            <input type="file" id="cover-file-input" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                            <span id="cover-upload-label"><?php echo $isVI ? '↑ Tải ảnh bìa lên Telegram' : '↑ Upload Cover'; ?></span>
                        </label>
                        <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="remove-cover-btn" <?php echo $curCoverPreview === '' ? 'hidden' : ''; ?>>
                            <?php echo $isVI ? 'Gỡ ảnh' : 'Remove'; ?>
                        </button>
                    </div>
                    <div id="cover-upload-msg" class="admin-help" style="margin-bottom: 10px;"></div>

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

                <!-- Book File (18 MB Chunked Upload to Telegram) -->
                <div class="admin-card">
                    <div class="profile-section-title" style="margin-bottom: 10px;"><?php echo $isVI ? 'File sách đính kèm (Telegram)' : 'Attached Ebook File'; ?></div>
                    <p class="admin-help" style="margin-top:0; margin-bottom: 12px;">
                        <?php echo $isVI ? 'Hỗ trợ EPUB, PDF, MOBI, AZW3, ZIP... File lớn tự động cắt mảnh 18 MB ngay trên trình duyệt, không tốn ổ đĩa homelab và hỗ trợ tải tiếp nếu rớt mạng.' : 'Auto-chunked 18 MB upload to Telegram.'; ?>
                    </p>

                    <div id="attached-file-box" style="padding: 10px 12px; border: 1px solid var(--adm-border); background: var(--adm-surface-2); margin-bottom: 12px; <?php echo empty($bookFile) ? 'display:none;' : ''; ?>">
                        <div style="font-weight:600; font-size:0.86rem; word-break:break-all;" id="attached-file-name">
                            <?php echo htmlspecialchars($bookFile['filename'] ?? ''); ?>
                        </div>
                        <div style="font-size:0.78rem; color:var(--adm-text-3); margin-top:2px;" id="attached-file-meta">
                            <?php if (!empty($bookFile)): ?>
                                <?php echo htmlspecialchars(DataStore::formatBytes((int)$bookFile['size'])); ?> · <?php echo count($bookFile['chunks'] ?? []); ?> mảnh trên Telegram
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div id="chunk-progress-wrap" style="display:none; margin-bottom: 12px;">
                        <div style="display:flex; justify-content:space-between; font-size:0.78rem; margin-bottom: 5px;">
                            <span id="chunk-progress-text">Đang chuẩn bị...</span>
                            <span id="chunk-progress-pct">0%</span>
                        </div>
                        <div style="height: 6px; width: 100%; background: var(--adm-surface-2); border: 1px solid var(--adm-border);">
                            <div id="chunk-progress-bar" style="height: 100%; width: 0%; background: var(--adm-primary); transition: width 0.15s;"></div>
                        </div>
                    </div>

                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <label class="admin-btn admin-btn-secondary admin-btn-sm" style="cursor:pointer; margin:0;" id="pick-ebook-label">
                            <input type="file" id="ebook-file-input" hidden>
                            <span><?php echo $isVI ? '↑ Chọn file sách đẩy lên Telegram' : '↑ Upload Ebook File'; ?></span>
                        </label>
                        <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="cancel-upload-btn" hidden>
                            <?php echo $isVI ? 'Hủy tải lên' : 'Cancel'; ?>
                        </button>
                        <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="remove-ebook-btn" <?php echo empty($bookFile) ? 'hidden' : ''; ?>>
                            <?php echo $isVI ? 'Gỡ file' : 'Remove file'; ?>
                        </button>
                    </div>
                    <div id="ebook-upload-msg" class="admin-help" style="margin-top: 8px;"></div>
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
    const BASE = <?php echo json_encode($base); ?>;
    const CSRF = <?php echo json_encode($csrf); ?>;
    const isDark = (document.documentElement.getAttribute('data-theme') || 'dark') === 'dark';
    const initialContent = <?php echo json_encode($book['content'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    const editor = new toastui.Editor({
        el: document.querySelector('#book_editor'),
        height: '420px',
        initialEditType: 'wysiwyg',
        previewStyle: 'vertical',
        theme: isDark ? 'dark' : 'default',
        initialValue: initialContent
    });

    document.getElementById('book-editor-form')?.addEventListener('submit', e => {
        if (uploadingActive) {
            e.preventDefault();
            alert('Vui lòng đợi quá trình đẩy file sách lên Telegram hoàn tất (hoặc bấm Hủy) trước khi lưu.');
            return;
        }
        document.getElementById('book_content').value = editor.getMarkdown();
    });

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

    // ── Cover Upload to Telegram ──────────────────────────────────────────────
    const coverFileIn   = document.getElementById('cover-file-input');
    const coverMediaIn  = document.getElementById('cover_media_id');
    const coverUrlIn    = document.getElementById('book-cover-url');
    const coverPreview  = document.getElementById('cover-preview-box');
    const coverMsg      = document.getElementById('cover-upload-msg');
    const removeCoverBtn= document.getElementById('remove-cover-btn');
    const coverUpLabel  = document.getElementById('cover-upload-label');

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
            coverPreview.innerHTML = '<span>Đang dùng bìa chữ tối giản (chưa có ảnh bìa)</span>';
            removeCoverBtn.hidden = true;
        }
    }

    coverFileIn?.addEventListener('change', async () => {
        const file = coverFileIn.files?.[0];
        if (!file) return;
        coverMsg.textContent = 'Đang tải ảnh bìa lên Telegram...';
        coverUpLabel.textContent = 'Đang tải...';

        const fd = new FormData();
        fd.append('csrf_token', CSRF);
        fd.append('cover', file);

        try {
            const res = await fetch(BASE + '/admin/telegram/upload-cover', {
                method: 'POST',
                headers: { 'X-CSRF-Token': CSRF },
                body: fd
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                throw new Error(json.error || 'Tải ảnh thất bại.');
            }
            coverMediaIn.value = json.data.id;
            coverUrlIn.value = '';
            renderCoverPreview(json.data.url);
            coverMsg.textContent = '✓ Đã lưu ảnh bìa lên Telegram (' + json.data.size_human + '). Bấm "Lưu sách" để áp dụng.';
        } catch (err) {
            coverMsg.textContent = '✗ ' + err.message;
        } finally {
            coverUpLabel.textContent = '↑ Tải ảnh bìa lên Telegram';
            coverFileIn.value = '';
        }
    });

    removeCoverBtn?.addEventListener('click', () => {
        coverMediaIn.value = '0';
        coverUrlIn.value = '';
        renderCoverPreview('');
        coverMsg.textContent = 'Đã gỡ ảnh bìa (nhớ bấm Lưu sách).';
    });

    coverUrlIn?.addEventListener('input', () => {
        const v = coverUrlIn.value.trim();
        if (v) {
            coverMediaIn.value = '0';
            renderCoverPreview(v);
        } else if (Number(coverMediaIn.value) === 0) {
            renderCoverPreview('');
        }
    });

    // ── 18 MB Sequential Chunked Book File Upload with Resume ─────────────────
    const ebookInput    = document.getElementById('ebook-file-input');
    const bookFileIdIn  = document.getElementById('book_file_id');
    const attachedBox   = document.getElementById('attached-file-box');
    const attachedName  = document.getElementById('attached-file-name');
    const attachedMeta  = document.getElementById('attached-file-meta');
    const progWrap      = document.getElementById('chunk-progress-wrap');
    const progText      = document.getElementById('chunk-progress-text');
    const progPct       = document.getElementById('chunk-progress-pct');
    const progBar       = document.getElementById('chunk-progress-bar');
    const cancelBtn     = document.getElementById('cancel-upload-btn');
    const removeFileBtn = document.getElementById('remove-ebook-btn');
    const pickLabel     = document.getElementById('pick-ebook-label');
    const ebookMsg      = document.getElementById('ebook-upload-msg');

    let uploadingActive = false;
    let abortRequested  = false;
    let activeToken     = '';

    function fileFingerprint(file) {
        return 'tg_up_' + [file.name, file.size, file.lastModified].join('_');
    }

    async function postJson(path, payload) {
        const res = await fetch(BASE + path, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': CSRF
            },
            body: JSON.stringify(Object.assign({ csrf_token: CSRF }, payload))
        });
        const json = await res.json();
        if (!res.ok || !json.ok) {
            throw new Error(json.error || ('HTTP ' + res.status));
        }
        return json.data;
    }

    async function uploadChunkWithRetry(token, idx, blob) {
        let lastErr = null;
        for (let attempt = 1; attempt <= 3; attempt++) {
            if (abortRequested) throw new Error('Đã hủy tải lên.');
            try {
                const fd = new FormData();
                fd.append('csrf_token', CSRF);
                fd.append('token', token);
                fd.append('chunk_index', String(idx));
                fd.append('chunk', blob, 'chunk_' + idx + '.bin');

                const res = await fetch(BASE + '/admin/telegram/upload-chunk', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': CSRF },
                    body: fd
                });
                const json = await res.json();
                if (!res.ok || !json.ok) {
                    throw new Error(json.error || ('Lỗi mảnh #' + (idx + 1)));
                }
                return json.data;
            } catch (err) {
                lastErr = err;
                if (abortRequested) throw err;
                await new Promise(r => setTimeout(r, 1500 * attempt));
            }
        }
        throw lastErr;
    }

    ebookInput?.addEventListener('change', async () => {
        const file = ebookInput.files?.[0];
        if (!file || uploadingActive) return;

        uploadingActive = true;
        abortRequested  = false;
        pickLabel.style.pointerEvents = 'none';
        pickLabel.style.opacity = '0.5';
        cancelBtn.hidden = false;
        progWrap.style.display = 'block';
        progBar.style.width = '0%';
        progPct.textContent = '0%';
        ebookMsg.textContent = '';

        const fpKey = fileFingerprint(file);
        const savedToken = localStorage.getItem(fpKey) || '';

        try {
            progText.textContent = 'Đang khởi tạo phiên tải lên...';
            const init = await postJson('/admin/telegram/upload-init', {
                filename: file.name,
                mime: file.type || 'application/octet-stream',
                size: file.size,
                resume_token: savedToken
            });

            activeToken = init.token;
            localStorage.setItem(fpKey, activeToken);

            const chunkSize   = init.chunk_size;
            const totalChunks = init.total_chunks;
            const doneSet     = new Set((init.uploaded_chunks || []).map(Number));

            for (let i = 0; i < totalChunks; i++) {
                if (abortRequested) throw new Error('Đã hủy tải lên.');
                if (doneSet.has(i)) {
                    const pctSkip = Math.round(((i + 1) / totalChunks) * 100);
                    progBar.style.width = pctSkip + '%';
                    progPct.textContent = pctSkip + '%';
                    continue;
                }

                progText.textContent = totalChunks > 1
                    ? `Đang đẩy lên Telegram: Mảnh ${i + 1}/${totalChunks}...`
                    : 'Đang đẩy file lên Telegram...';

                const start = i * chunkSize;
                const end   = Math.min(file.size, start + chunkSize);
                const slice = file.slice(start, end);

                await uploadChunkWithRetry(activeToken, i, slice);

                const pct = Math.round(((i + 1) / totalChunks) * 100);
                progBar.style.width = pct + '%';
                progPct.textContent = pct + '%';
            }

            progText.textContent = 'Đang xác nhận hoàn tất...';
            const done = await postJson('/admin/telegram/upload-complete', { token: activeToken });
            localStorage.removeItem(fpKey);
            activeToken = '';

            bookFileIdIn.value = done.id;
            attachedName.textContent = done.filename;
            attachedMeta.textContent = `${done.size_human} · ${done.chunks} mảnh trên Telegram`;
            attachedBox.style.display = 'block';
            removeFileBtn.hidden = false;
            ebookMsg.textContent = '✓ Đã tải xong lên Telegram. Nhớ bấm "Lưu sách" để gắn vào bài viết.';
        } catch (err) {
            ebookMsg.textContent = '✗ ' + err.message + (activeToken ? ' (Chọn lại đúng file này để tải tiếp từ mảnh đang dở).' : '');
        } finally {
            uploadingActive = false;
            pickLabel.style.pointerEvents = '';
            pickLabel.style.opacity = '';
            cancelBtn.hidden = true;
            progWrap.style.display = 'none';
            ebookInput.value = '';
        }
    });

    cancelBtn?.addEventListener('click', async () => {
        abortRequested = true;
        if (activeToken) {
            const tok = activeToken;
            activeToken = '';
            try {
                await postJson('/admin/telegram/upload-abort', { token: tok });
            } catch (_) {}
        }
    });

    removeFileBtn?.addEventListener('click', () => {
        bookFileIdIn.value = '0';
        attachedBox.style.display = 'none';
        removeFileBtn.hidden = true;
        ebookMsg.textContent = 'Đã gỡ file đính kèm (nhớ bấm Lưu sách).';
    });
})();
</script>
