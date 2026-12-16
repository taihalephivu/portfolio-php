<?php
$isVI        = $lang === 'vi';
$pinnedCount = count(array_filter($projects, fn($p) => $p['pinned'] ?? false));
$otherCount  = count($projects) - $pinnedCount;
?>
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <h1><?php echo htmlspecialchars($t['admin_projects']); ?></h1>
        <span class="admin-topbar-sub">
            <?php echo count($projects) . ' ' . ($isVI ? 'dự án' : 'projects') . ' · ' . $pinnedCount . ' ' . ($isVI ? 'đang ghim trang chủ' : 'pinned'); ?>
        </span>
    </div>
    <div class="admin-topbar-actions">
        <a href="<?php echo $base; ?>/admin/projects/new" class="admin-btn admin-btn-primary">
            + <?php echo $isVI ? 'Thêm dự án' : 'New Project'; ?>
        </a>
    </div>
</div>

<div class="admin-content">
    <div class="admin-card">
        <div class="admin-toolbar">
            <div class="admin-search-wrap">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="projects-search" class="admin-search-input" placeholder="<?php echo $isVI ? 'Tìm tên dự án, danh mục, tag...' : 'Search project, category, tag...'; ?>">
            </div>
            <div class="admin-filter-pills" id="projects-filter">
                <button type="button" class="admin-filter-pill active" data-filter="all"><?php echo $isVI ? 'Tất cả' : 'All'; ?> (<?php echo count($projects); ?>)</button>
                <button type="button" class="admin-filter-pill" data-filter="pinned"><?php echo $isVI ? 'Đã ghim' : 'Pinned'; ?> (<?php echo $pinnedCount; ?>)</button>
                <button type="button" class="admin-filter-pill" data-filter="normal"><?php echo $isVI ? 'Chưa ghim' : 'Unpinned'; ?> (<?php echo $otherCount; ?>)</button>
            </div>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table" id="projects-table">
                <thead>
                    <tr>
                        <th><?php echo $isVI ? 'Dự án' : 'Project'; ?></th>
                        <th>Tags</th>
                        <th><?php echo $isVI ? 'Trang chủ' : 'Homepage'; ?></th>
                        <th style="text-align:right;"><?php echo $isVI ? 'Thao tác' : 'Actions'; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $proj):
                        $isPinned = (bool)($proj['pinned'] ?? false);
                        $searchBlob = mb_strtolower(($proj['title']['vi'] ?? '') . ' ' . ($proj['title']['en'] ?? '') . ' ' . ($proj['category']['vi'] ?? '') . ' ' . ($proj['category']['en'] ?? '') . ' ' . implode(' ', $proj['tags'] ?? []), 'UTF-8');
                    ?>
                    <tr data-status="<?php echo $isPinned ? 'pinned' : 'normal'; ?>" data-search="<?php echo htmlspecialchars($searchBlob); ?>">
                        <td>
                            <div class="admin-item-cell">
                                <?php if (!empty($proj['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($proj['image']); ?>" alt="" class="admin-thumb" loading="lazy">
                                <?php else: ?>
                                    <div class="admin-thumb-placeholder">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div class="admin-cell-title"><?php echo htmlspecialchars($proj['title'][$lang] ?? $proj['title']['vi'] ?? ''); ?></div>
                                    <div class="admin-cell-sub">#<?php echo (int)$proj['id']; ?> · <?php echo htmlspecialchars($proj['category'][$lang] ?? $proj['category']['vi'] ?? ''); ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                <?php foreach (array_slice($proj['tags'] ?? [], 0, 4) as $tag): ?>
                                    <span class="admin-badge tag"><?php echo htmlspecialchars($tag); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td>
                            <span class="admin-badge <?php echo $isPinned ? 'pub' : 'neutral'; ?>">
                                <?php echo $isPinned ? ($isVI ? 'Đã ghim' : 'Pinned') : ($isVI ? 'Thường' : 'Normal'); ?>
                            </span>
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            <div class="admin-actions">
                                <a href="<?php echo $base; ?>/admin/projects/<?php echo (int)$proj['id']; ?>/edit" class="admin-action-btn edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    <?php echo $isVI ? 'Sửa' : 'Edit'; ?>
                                </a>
                                <?php if (!empty($proj['demo'])): ?>
                                <a href="<?php echo htmlspecialchars($proj['demo']); ?>" target="_blank" class="admin-action-btn view" title="Demo">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                </a>
                                <?php endif; ?>
                                <form method="POST" action="<?php echo $base; ?>/admin/projects/<?php echo (int)$proj['id']; ?>/delete"
                                      onsubmit="return confirm('<?php echo $isVI ? 'Xác nhận xóa dự án này?' : 'Delete this project?'; ?>')"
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
                    <?php if (empty($projects)): ?>
                    <tr><td colspan="4" class="admin-empty"><?php echo $isVI ? 'Chưa có dự án nào.' : 'No projects yet.'; ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function() {
    const search = document.getElementById('projects-search');
    const pills  = document.querySelectorAll('#projects-filter .admin-filter-pill');
    const rows   = document.querySelectorAll('#projects-table tbody tr[data-status]');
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
