<?php
$isVI = $lang === 'vi';
$catLabels = [
    'auth'     => $isVI ? 'Xác thực' : 'Auth',
    'post'     => $isVI ? 'Bài viết' : 'Posts',
    'project'  => $isVI ? 'Dự án'    : 'Projects',
    'book'     => $isVI ? 'Tủ sách'  : 'Books',
    'profile'  => $isVI ? 'Hồ sơ'    : 'Profile',
    'chat'     => 'Chat',
    'telegram' => 'Telegram',
];
?>
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <h1><?php echo htmlspecialchars($t['admin_logs'] ?? ($isVI ? 'Nhật ký' : 'Activity Logs')); ?></h1>
        <span class="admin-topbar-sub"><?php echo count($logs); ?> <?php echo $isVI ? 'mục gần nhất' : 'recent entries'; ?></span>
    </div>
    <div class="admin-topbar-actions">
        <?php if (!empty($logs)): ?>
        <form method="POST" action="<?php echo $base; ?>/admin/logs/clear"
              onsubmit="return confirm('<?php echo $isVI ? 'Xóa toàn bộ nhật ký thao tác?' : 'Clear all activity logs?'; ?>')"
              style="margin:0;">
            <?php echo Auth::csrfField(); ?>
            <button type="submit" class="admin-btn admin-btn-danger">
                <?php echo $isVI ? 'Xóa nhật ký' : 'Clear Logs'; ?>
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="admin-content">
    <div class="admin-card">
        <div class="admin-toolbar">
            <div class="admin-search-wrap">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="logs-search" class="admin-search-input" placeholder="<?php echo $isVI ? 'Tìm thao tác, nội dung, IP...' : 'Search action, detail, IP...'; ?>">
            </div>
            <div class="admin-filter-pills" id="logs-filter">
                <button type="button" class="admin-filter-pill active" data-filter="all"><?php echo $isVI ? 'Tất cả' : 'All'; ?></button>
                <?php foreach ($catLabels as $cKey => $cLbl): ?>
                <button type="button" class="admin-filter-pill" data-filter="<?php echo $cKey; ?>"><?php echo htmlspecialchars($cLbl); ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table" id="logs-table">
                <thead>
                    <tr>
                        <th><?php echo $isVI ? 'Thời gian' : 'Time'; ?></th>
                        <th><?php echo $isVI ? 'Mục' : 'Category'; ?></th>
                        <th><?php echo $isVI ? 'Thao tác' : 'Action'; ?></th>
                        <th><?php echo $isVI ? 'Chi tiết' : 'Detail'; ?></th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log):
                        $cat     = $log['category'] ?? 'auth';
                        $catLbl  = $catLabels[$cat] ?? $cat;
                        $action  = $log['action'] ?? '';
                        $isWarn  = str_contains(mb_strtolower($action, 'UTF-8'), 'lỗi') || str_contains(mb_strtolower($action, 'UTF-8'), 'xóa');
                        $search  = mb_strtolower(($log['created_at'] ?? '') . ' ' . $catLbl . ' ' . $action . ' ' . ($log['detail'] ?? '') . ' ' . ($log['ip'] ?? '') . ' ' . ($log['username'] ?? ''), 'UTF-8');
                    ?>
                    <tr data-cat="<?php echo htmlspecialchars($cat); ?>" data-search="<?php echo htmlspecialchars($search); ?>">
                        <td class="lg-col-time" style="white-space:nowrap; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:0.78rem; color:var(--adm-text-3);">
                            <?php echo htmlspecialchars($log['created_at'] ?? ''); ?>
                        </td>
                        <td class="lg-col-cat">
                            <span class="admin-badge tag"><?php echo htmlspecialchars($catLbl); ?></span>
                        </td>
                        <td class="lg-col-action" style="white-space:nowrap;">
                            <span class="admin-badge <?php echo $isWarn ? 'draft' : 'neutral'; ?>" style="text-transform:none; letter-spacing:0;">
                                <?php echo htmlspecialchars($action); ?>
                            </span>
                        </td>
                        <td class="lg-col-detail" style="word-break:break-word;">
                            <?php echo htmlspecialchars($log['detail'] ?: '—'); ?>
                        </td>
                        <td class="lg-col-ip" style="white-space:nowrap; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:0.78rem; color:var(--adm-text-3);">
                            <?php echo htmlspecialchars($log['ip'] ?? ''); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($logs)): ?>
                    <tr><td colspan="5" class="admin-empty"><?php echo $isVI ? 'Chưa có nhật ký nào.' : 'No activity logs yet.'; ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function() {
    const search = document.getElementById('logs-search');
    const pills  = document.querySelectorAll('#logs-filter .admin-filter-pill');
    const rows   = document.querySelectorAll('#logs-table tbody tr[data-cat]');
    let currentCat = 'all';

    function applyFilter() {
        const q = (search?.value || '').trim().toLowerCase();
        rows.forEach(row => {
            const okCat = currentCat === 'all' || row.dataset.cat === currentCat;
            const okQ   = !q || (row.dataset.search || '').includes(q);
            row.style.display = (okCat && okQ) ? '' : 'none';
        });
    }

    search?.addEventListener('input', applyFilter);
    pills.forEach(p => p.addEventListener('click', () => {
        pills.forEach(x => x.classList.remove('active'));
        p.classList.add('active');
        currentCat = p.dataset.filter;
        applyFilter();
    }));
})();
</script>
