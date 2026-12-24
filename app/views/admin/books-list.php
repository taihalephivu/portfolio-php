<?php
$isVI       = $lang === 'vi';
$pubCount   = count(array_filter($books, fn($b) => $b['published'] ?? false));
$draftCount = count($books) - $pubCount;
$statusMap  = [
    'finished' => $isVI ? 'Đã đọc'   : 'Finished',
    'reading'  => $isVI ? 'Đang đọc' : 'Reading',
    'want'     => $isVI ? 'Muốn đọc' : 'Want to read',
];
?>
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <h1><?php echo $isVI ? 'Tủ sách (/ebook)' : 'Bookshelf (/ebook)'; ?></h1>
        <span class="admin-topbar-sub">
            <?php echo count($books) . ' ' . ($isVI ? 'cuốn' : 'books') . ' · ' . $pubCount . ' ' . ($isVI ? 'công khai' : 'public') . ' · ' . $draftCount . ' ' . ($isVI ? 'nháp' : 'drafts'); ?>
        </span>
    </div>
    <div class="admin-topbar-actions">
        <a href="<?php echo $base; ?>/ebook" target="_blank" class="admin-btn admin-btn-secondary">
            <?php echo $isVI ? 'Mở /ebook ↗' : 'View /ebook ↗'; ?>
        </a>
        <a href="<?php echo $base; ?>/admin/telegram" class="admin-btn admin-btn-secondary">
            Telegram Cloud
        </a>
        <a href="<?php echo $base; ?>/admin/books/new" class="admin-btn admin-btn-primary">
            + <?php echo $isVI ? 'Thêm sách mới' : 'Add Book'; ?>
        </a>
    </div>
</div>

<div class="admin-content">
    <?php if (empty($tgConfigured)): ?>
    <div class="admin-alert" style="margin-bottom: 18px; border: 1px solid var(--adm-warn-bd); background: var(--adm-warn-bg); color: var(--adm-warn-fg);">
        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span>
            <?php echo $isVI ? 'Bạn chưa cấu hình Bot Token & Group ID trong ' : 'Telegram Bot & Group are not configured yet in '; ?>
            <a href="<?php echo $base; ?>/admin/telegram" style="text-decoration:underline; font-weight:600;">Telegram Cloud</a>
            <?php echo $isVI ? ' (vẫn có thể viết bài sách dùng bìa chữ, khi cần up ảnh bìa/file sách hãy cấu hình Telegram).' : '.'; ?>
        </span>
    </div>
    <?php endif; ?>

    <div class="admin-card">
        <div class="admin-toolbar">
            <div class="admin-search-wrap">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="books-search" class="admin-search-input" placeholder="<?php echo $isVI ? 'Tìm tên sách, tác giả, thể loại...' : 'Search book, author, category...'; ?>">
            </div>
            <div class="admin-filter-pills" id="books-filter">
                <button type="button" class="admin-filter-pill active" data-filter="all"><?php echo $isVI ? 'Tất cả' : 'All'; ?> (<?php echo count($books); ?>)</button>
                <button type="button" class="admin-filter-pill" data-filter="reading"><?php echo $isVI ? 'Đang đọc' : 'Reading'; ?></button>
                <button type="button" class="admin-filter-pill" data-filter="finished"><?php echo $isVI ? 'Đã đọc' : 'Finished'; ?></button>
                <button type="button" class="admin-filter-pill" data-filter="want"><?php echo $isVI ? 'Muốn đọc' : 'Wishlist'; ?></button>
                <button type="button" class="admin-filter-pill" data-filter="draft"><?php echo $isVI ? 'Nháp' : 'Draft'; ?> (<?php echo $draftCount; ?>)</button>
            </div>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table" id="books-table">
                <thead>
                    <tr>
                        <th><?php echo $isVI ? 'Sách' : 'Book'; ?></th>
                        <th><?php echo $isVI ? 'Thể loại' : 'Category'; ?></th>
                        <th><?php echo $isVI ? 'Tình trạng' : 'Reading'; ?></th>
                        <th><?php echo $isVI ? 'File sách' : 'Ebook File'; ?></th>
                        <th><?php echo $isVI ? 'Hiển thị' : 'Visibility'; ?></th>
                        <th style="text-align:right;"><?php echo $isVI ? 'Thao tác' : 'Actions'; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $b):
                        $isPub      = (bool)($b['published'] ?? false);
                        $st         = $b['status'] ?? 'finished';
                        $coverUrl   = !empty($b['cover_media_id'])
                            ? ($base . '/ebook/media/cover/' . (int)$b['cover_media_id'])
                            : trim((string)($b['cover_url'] ?? ''));
                        $tgFile     = !empty($b['book_file_id']) ? DataStore::getTgFile((int)$b['book_file_id']) : null;
                        $searchBlob = mb_strtolower(($b['title'] ?? '') . ' ' . ($b['author'] ?? '') . ' ' . ($b['category'] ?? '') . ' ' . ($b['slug'] ?? ''), 'UTF-8');
                        $viewUrl    = $base . '/ebook/' . rawurlencode($b['slug'] ?? '') . ($isPub ? '' : '?preview=1');
                    ?>
                    <tr data-status="<?php echo htmlspecialchars($st); ?>"
                        data-pub="<?php echo $isPub ? 'pub' : 'draft'; ?>"
                        data-search="<?php echo htmlspecialchars($searchBlob); ?>">
                        <td class="bk-col-book">
                            <div class="admin-item-cell">
                                <?php if ($coverUrl !== ''): ?>
                                    <img src="<?php echo htmlspecialchars($coverUrl); ?>" alt="" class="admin-thumb" loading="lazy">
                                <?php else: ?>
                                    <div class="admin-thumb-placeholder">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div class="admin-cell-title"><?php echo htmlspecialchars($b['title'] ?? ''); ?></div>
                                    <div class="admin-cell-sub">
                                        <?php echo htmlspecialchars($b['author'] ?? '—'); ?>
                                        <?php if ((int)($b['rating'] ?? 0) > 0): ?>
                                            · <?php echo str_repeat('★', (int)$b['rating']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="bk-col-cat">
                            <?php if (!empty($b['category'])): ?>
                                <span class="admin-badge tag"><?php echo htmlspecialchars($b['category']); ?></span>
                            <?php else: ?>
                                <span style="color:var(--adm-text-3);">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="bk-col-status" style="white-space:nowrap;">
                            <?php echo htmlspecialchars($statusMap[$st] ?? $st); ?>
                        </td>
                        <td class="bk-col-file" style="white-space:nowrap; font-size:0.82rem;">
                            <?php if ($tgFile): ?>
                                <span class="admin-badge tag" title="<?php echo htmlspecialchars($tgFile['filename']); ?>">
                                    <?php echo htmlspecialchars(strtoupper(pathinfo($tgFile['filename'], PATHINFO_EXTENSION) ?: 'FILE')); ?>
                                    · <?php echo htmlspecialchars(DataStore::formatBytes((int)$tgFile['size'])); ?>
                                </span>
                            <?php else: ?>
                                <span style="color:var(--adm-text-3);">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="bk-col-pub">
                            <span class="admin-badge <?php echo $isPub ? 'pub' : 'draft'; ?>">
                                <?php echo $isPub ? ($isVI ? 'Công khai' : 'Public') : ($isVI ? 'Nháp' : 'Draft'); ?>
                            </span>
                        </td>
                        <td class="bk-col-actions" style="text-align:right; white-space:nowrap;">
                            <div class="admin-actions">
                                <a href="<?php echo $base; ?>/admin/books/<?php echo (int)$b['id']; ?>/edit" class="admin-action-btn edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    <?php echo $isVI ? 'Sửa' : 'Edit'; ?>
                                </a>
                                <a href="<?php echo htmlspecialchars($viewUrl); ?>" target="_blank" class="admin-action-btn view" title="<?php echo $isVI ? 'Xem trang sách' : 'View'; ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                </a>
                                <form method="POST" action="<?php echo $base; ?>/admin/books/<?php echo (int)$b['id']; ?>/delete"
                                      onsubmit="return confirm('<?php echo $isVI ? 'Xác nhận xóa cuốn sách này (bao gồm gỡ file trên Telegram nếu trong 48h)?' : 'Delete this book?'; ?>')"
                                      style="display:inline; margin:0;">
                                    <?php echo Auth::csrfField(); ?>
                                    <button type="submit" class="admin-action-btn delete" title="<?php echo $isVI ? 'Xóa' : 'Delete'; ?>">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($books)): ?>
                    <tr><td colspan="6" class="admin-empty"><?php echo $isVI ? 'Tủ sách đang trống. Bấm "+ Thêm sách mới" để tạo cuốn đầu tiên.' : 'No books yet.'; ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function() {
    const search = document.getElementById('books-search');
    const pills  = document.querySelectorAll('#books-filter .admin-filter-pill');
    const rows   = document.querySelectorAll('#books-table tbody tr[data-status]');
    let currentFilter = 'all';

    function applyFilter() {
        const q = (search?.value || '').trim().toLowerCase();
        rows.forEach(row => {
            const st  = row.dataset.status;
            const pub = row.dataset.pub;
            const txt = row.dataset.search || '';
            const okFilter = currentFilter === 'all'
                || (currentFilter === 'draft' ? pub === 'draft' : st === currentFilter);
            const okQuery  = !q || txt.includes(q);
            row.style.display = (okFilter && okQuery) ? '' : 'none';
        });
    }

    search?.addEventListener('input', applyFilter);
    pills.forEach(p => p.addEventListener('click', () => {
        pills.forEach(x => x.classList.remove('active'));
        p.classList.add('active');
        currentFilter = p.dataset.filter;
        applyFilter();
    }));
})();
</script>
