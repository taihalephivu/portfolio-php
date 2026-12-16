<?php
$isVI = $lang === 'vi';
$pubCount   = count(array_filter($posts, fn($p) => $p['published'] ?? false));
$draftCount = count($posts) - $pubCount;
?>
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <h1><?php echo htmlspecialchars($t['admin_posts']); ?></h1>
        <span class="admin-topbar-sub">
            <?php echo count($posts) . ' ' . ($isVI ? 'bài viết' : 'posts') . ' · ' . $pubCount . ' ' . ($isVI ? 'xuất bản' : 'published') . ' · ' . $draftCount . ' ' . ($isVI ? 'nháp' : 'drafts'); ?>
        </span>
    </div>
    <div class="admin-topbar-actions">
        <a href="<?php echo $base; ?>/admin/posts/new" class="admin-btn admin-btn-primary">
            + <?php echo $isVI ? 'Viết bài mới' : 'New Post'; ?>
        </a>
    </div>
</div>

<div class="admin-content">
    <div class="admin-card">
        <div class="admin-toolbar">
            <div class="admin-search-wrap">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="posts-search" class="admin-search-input" placeholder="<?php echo $isVI ? 'Tìm tiêu đề, slug, tag...' : 'Search title, slug, tag...'; ?>">
            </div>
            <div class="admin-filter-pills" id="posts-filter">
                <button type="button" class="admin-filter-pill active" data-filter="all"><?php echo $isVI ? 'Tất cả' : 'All'; ?> (<?php echo count($posts); ?>)</button>
                <button type="button" class="admin-filter-pill" data-filter="pub"><?php echo $isVI ? 'Xuất bản' : 'Published'; ?> (<?php echo $pubCount; ?>)</button>
                <button type="button" class="admin-filter-pill" data-filter="draft"><?php echo $isVI ? 'Nháp' : 'Draft'; ?> (<?php echo $draftCount; ?>)</button>
            </div>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table" id="posts-table">
                <thead>
                    <tr>
                        <th><?php echo $isVI ? 'Bài viết' : 'Post'; ?></th>
                        <th>Tags</th>
                        <th><?php echo $isVI ? 'Ngày đăng' : 'Date'; ?></th>
                        <th><?php echo $isVI ? 'Trạng thái' : 'Status'; ?></th>
                        <th style="text-align:right;"><?php echo $isVI ? 'Thao tác' : 'Actions'; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $p):
                        $isPub = (bool)($p['published'] ?? false);
                        $searchBlob = mb_strtolower(($p['title']['vi'] ?? '') . ' ' . ($p['title']['en'] ?? '') . ' ' . ($p['slug'] ?? '') . ' ' . implode(' ', $p['tags'] ?? []), 'UTF-8');
                    ?>
                    <tr data-status="<?php echo $isPub ? 'pub' : 'draft'; ?>" data-search="<?php echo htmlspecialchars($searchBlob); ?>">
                        <td>
                            <div class="admin-item-cell">
                                <?php if (!empty($p['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($p['image']); ?>" alt="" class="admin-thumb" loading="lazy">
                                <?php else: ?>
                                    <div class="admin-thumb-placeholder">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div class="admin-cell-title"><?php echo htmlspecialchars($p['title'][$lang] ?? $p['title']['vi'] ?? ''); ?></div>
                                    <div class="admin-cell-sub">#<?php echo (int)$p['id']; ?> · /blog/<?php echo htmlspecialchars($p['slug'] ?? ''); ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                <?php foreach (array_slice($p['tags'] ?? [], 0, 3) as $tag): ?>
                                    <span class="admin-badge tag"><?php echo htmlspecialchars($tag); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td style="color: var(--adm-text-3); white-space:nowrap;"><?php echo htmlspecialchars($p['date'] ?? ''); ?></td>
                        <td>
                            <span class="admin-badge <?php echo $isPub ? 'pub' : 'draft'; ?>">
                                <?php echo $isPub ? ($isVI ? 'Xuất bản' : 'Published') : ($isVI ? 'Nháp' : 'Draft'); ?>
                            </span>
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            <div class="admin-actions">
                                <a href="<?php echo $base; ?>/admin/posts/<?php echo (int)$p['id']; ?>/edit" class="admin-action-btn edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    <?php echo $isVI ? 'Sửa' : 'Edit'; ?>
                                </a>
                                <a href="<?php echo $base; ?>/blog/<?php echo urlencode($p['slug'] ?? ''); ?>" target="_blank" class="admin-action-btn view" title="<?php echo $isVI ? 'Xem bài' : 'View'; ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                </a>
                                <form method="POST" action="<?php echo $base; ?>/admin/posts/<?php echo (int)$p['id']; ?>/delete"
                                      onsubmit="return confirm('<?php echo $isVI ? 'Xác nhận xóa bài viết này?' : 'Delete this post?'; ?>')"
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
                    <?php if (empty($posts)): ?>
                    <tr><td colspan="5" class="admin-empty"><?php echo $isVI ? 'Chưa có bài viết nào.' : 'No posts yet.'; ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function() {
    const search = document.getElementById('posts-search');
    const pills  = document.querySelectorAll('#posts-filter .admin-filter-pill');
    const rows   = document.querySelectorAll('#posts-table tbody tr[data-status]');
    let currentFilter = 'all';

    function applyFilter() {
        const q = (search?.value || '').trim().toLowerCase();
        rows.forEach(row => {
            const st = row.dataset.status;
            const text = row.dataset.search || '';
            const okStatus = currentFilter === 'all' || st === currentFilter;
            const okQuery  = !q || text.includes(q);
            row.style.display = (okStatus && okQuery) ? '' : 'none';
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
