<?php
$isVI           = $lang === 'vi';
$publishedCount = count(array_filter($posts, fn($p) => $p['published'] ?? false));
$draftCount     = count($posts) - $publishedCount;
$pinnedCount    = count(array_filter($projects, fn($p) => $p['pinned'] ?? false));
$booksList      = $books ?? [];
$pubBooksCount  = count(array_filter($booksList, fn($b) => $b['published'] ?? false));
$skillsCount    = count($profile['skills'] ?? []);
$expCount       = count($profile['experiences'][$lang] ?? $profile['experiences']['vi'] ?? []);

// Build recent chat sessions summary
$recentSessions = [];
foreach ($chat as $m) {
    $cid = $m['client_id'] ?? 'unknown';
    if (!isset($recentSessions[$cid])) {
        $recentSessions[$cid] = [
            'client_id' => $cid,
            'name'      => $m['name'] ?? 'Visitor',
            'last_msg'  => $m['message'] ?? '',
            'last_time' => $m['time'] ?? '',
            'count'     => 1,
        ];
    } else {
        if (!($m['is_admin'] ?? false)) {
            $recentSessions[$cid]['name'] = $m['name'] ?? $recentSessions[$cid]['name'];
        }
        $recentSessions[$cid]['last_msg']  = $m['message'] ?? '';
        $recentSessions[$cid]['last_time'] = $m['time'] ?? '';
        $recentSessions[$cid]['count']++;
    }
}
uasort($recentSessions, fn($a, $b) => strcmp($b['last_time'], $a['last_time']));
?>
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <h1><?php echo htmlspecialchars($t['admin_dashboard']); ?></h1>
        <span class="admin-topbar-sub">
            <?php echo $isVI ? 'Tổng quan nội dung và hoạt động website' : 'Overview of your website content and activity'; ?> · <?php echo date('d/m/Y H:i'); ?>
        </span>
    </div>
    <div class="admin-topbar-actions">
        <a href="<?php echo $base; ?>/admin/books/new" class="admin-btn admin-btn-secondary">
            + <?php echo $isVI ? 'Thêm sách' : 'New Book'; ?>
        </a>
        <a href="<?php echo $base; ?>/admin/posts/new" class="admin-btn admin-btn-primary">
            + <?php echo $isVI ? 'Viết bài mới' : 'New Post'; ?>
        </a>
    </div>
</div>

<div class="admin-content">
    <!-- ── STATS GRID ── -->
    <div class="admin-stats">
        <a href="<?php echo $base; ?>/admin/posts" class="admin-stat-card">
            <div>
                <div class="admin-stat-label"><?php echo htmlspecialchars($t['admin_posts']); ?></div>
                <div class="admin-stat-num"><?php echo count($posts); ?></div>
                <div class="admin-stat-sub">
                    <?php echo $publishedCount . ' ' . ($isVI ? 'xuất bản' : 'published') . ' · ' . $draftCount . ' ' . ($isVI ? 'nháp' : 'draft'); ?>
                </div>
            </div>
            <div class="admin-stat-icon blue">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </div>
        </a>

        <a href="<?php echo $base; ?>/admin/projects" class="admin-stat-card">
            <div>
                <div class="admin-stat-label"><?php echo htmlspecialchars($t['admin_projects']); ?></div>
                <div class="admin-stat-num"><?php echo count($projects); ?></div>
                <div class="admin-stat-sub">
                    <?php echo $pinnedCount . ' ' . ($isVI ? 'đang ghim trang chủ' : 'pinned to home'); ?>
                </div>
            </div>
            <div class="admin-stat-icon purple">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
            </div>
        </a>

        <a href="<?php echo $base; ?>/admin/books" class="admin-stat-card">
            <div>
                <div class="admin-stat-label"><?php echo $isVI ? 'Tủ sách' : 'Bookshelf'; ?></div>
                <div class="admin-stat-num"><?php echo count($booksList); ?></div>
                <div class="admin-stat-sub">
                    <?php echo $pubBooksCount . ' ' . ($isVI ? 'công khai trên /ebook' : 'public on /ebook'); ?>
                </div>
            </div>
            <div class="admin-stat-icon green">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            </div>
        </a>

        <a href="<?php echo $base; ?>/admin/chat" class="admin-stat-card">
            <div>
                <div class="admin-stat-label"><?php echo htmlspecialchars($t['admin_chat']); ?></div>
                <div class="admin-stat-num"><?php echo count($chat); ?></div>
                <div class="admin-stat-sub">
                    <?php echo count($recentSessions) . ' ' . ($isVI ? 'cuộc trò chuyện' : 'conversations'); ?>
                </div>
            </div>
            <div class="admin-stat-icon amber">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </div>
        </a>
    </div>

    <!-- ── MAIN 2-COL GRID ── -->
    <div class="admin-dash-grid">
        <!-- Recent Posts -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="admin-card-title"><?php echo $isVI ? 'Bài viết gần đây' : 'Recent Posts'; ?></h2>
                <a href="<?php echo $base; ?>/admin/posts" class="admin-btn admin-btn-secondary admin-btn-sm">
                    <?php echo $isVI ? 'Xem tất cả →' : 'View all →'; ?>
                </a>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th><?php echo $isVI ? 'Tiêu đề' : 'Title'; ?></th>
                            <th><?php echo $isVI ? 'Ngày' : 'Date'; ?></th>
                            <th><?php echo $isVI ? 'Trạng thái' : 'Status'; ?></th>
                            <th style="text-align:right;"><?php echo $isVI ? 'Sửa' : 'Action'; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($posts, 0, 6) as $p): ?>
                        <tr>
                            <td>
                                <div class="admin-cell-title"><?php echo htmlspecialchars($p['title'][$lang] ?? $p['title']['vi'] ?? ''); ?></div>
                                <div class="admin-cell-sub">/blog/<?php echo htmlspecialchars($p['slug'] ?? ''); ?></div>
                            </td>
                            <td style="color: var(--adm-text-3); white-space:nowrap;"><?php echo htmlspecialchars($p['date'] ?? ''); ?></td>
                            <td>
                                <span class="admin-badge <?php echo ($p['published'] ?? false) ? 'pub' : 'draft'; ?>">
                                    <?php echo ($p['published'] ?? false) ? ($isVI ? 'Xuất bản' : 'Published') : ($isVI ? 'Nháp' : 'Draft'); ?>
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <a href="<?php echo $base; ?>/admin/posts/<?php echo $p['id']; ?>/edit" class="admin-action-btn edit">
                                    <?php echo $isVI ? 'Sửa' : 'Edit'; ?>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($posts)): ?>
                        <tr><td colspan="4" class="admin-empty"><?php echo $isVI ? 'Chưa có bài viết nào.' : 'No posts yet.'; ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right column: Quick Actions + Recent Chats -->
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div class="admin-card">
                <div class="admin-card-header" style="margin-bottom: 14px;">
                    <h2 class="admin-card-title"><?php echo $isVI ? 'Lối tắt nhanh' : 'Quick Actions'; ?></h2>
                </div>
                <div class="admin-quick-grid" style="margin-bottom: 0;">
                    <a href="<?php echo $base; ?>/admin/posts/new" class="admin-quick-item">
                        <div class="admin-quick-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        </div>
                        <div>
                            <div class="admin-quick-title"><?php echo $isVI ? 'Viết bài mới' : 'Write Post'; ?></div>
                            <div class="admin-quick-desc">Markdown</div>
                        </div>
                    </a>
                    <a href="<?php echo $base; ?>/admin/projects/new" class="admin-quick-item">
                        <div class="admin-quick-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        </div>
                        <div>
                            <div class="admin-quick-title"><?php echo $isVI ? 'Thêm dự án' : 'Add Project'; ?></div>
                            <div class="admin-quick-desc">Portfolio</div>
                        </div>
                    </a>
                    <a href="<?php echo $base; ?>/admin/profile" class="admin-quick-item">
                        <div class="admin-quick-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </div>
                        <div>
                            <div class="admin-quick-title"><?php echo $isVI ? 'Cập nhật hồ sơ' : 'Edit Profile'; ?></div>
                            <div class="admin-quick-desc">CV & Skills</div>
                        </div>
                    </a>
                    <a href="<?php echo $base; ?>/admin/chat" class="admin-quick-item">
                        <div class="admin-quick-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        </div>
                        <div>
                            <div class="admin-quick-title"><?php echo $isVI ? 'Trả lời Chat' : 'Reply Chat'; ?></div>
                            <div class="admin-quick-desc"><?php echo count($recentSessions) . ' ' . ($isVI ? 'phiên' : 'chats'); ?></div>
                        </div>
                    </a>
                </div>
            </div>

            <div class="admin-card">
                <div class="admin-card-header" style="margin-bottom: 12px;">
                    <h2 class="admin-card-title"><?php echo $isVI ? 'Tin nhắn gần đây' : 'Recent Messages'; ?></h2>
                    <a href="<?php echo $base; ?>/admin/chat" class="admin-btn admin-btn-secondary admin-btn-sm">
                        <?php echo $isVI ? 'Mở Chat →' : 'Open →'; ?>
                    </a>
                </div>
                <?php if (empty($recentSessions)): ?>
                    <div class="admin-empty" style="padding: 24px 10px;"><?php echo $isVI ? 'Chưa có tin nhắn nào.' : 'No messages yet.'; ?></div>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column;">
                    <?php foreach (array_slice($recentSessions, 0, 4) as $s): ?>
                        <a href="<?php echo $base; ?>/admin/chat?client_id=<?php echo urlencode($s['client_id']); ?>" class="admin-chat-session" style="padding: 10px 8px;">
                            <div class="admin-avatar" style="width:34px; height:34px; font-size:0.82rem;">
                                <?php echo htmlspecialchars(strtoupper(mb_substr($s['name'], 0, 1, 'UTF-8'))); ?>
                            </div>
                            <div class="admin-chat-session-meta">
                                <div class="admin-chat-session-top">
                                    <span class="admin-chat-session-name"><?php echo htmlspecialchars($s['name']); ?></span>
                                    <span class="admin-chat-session-time"><?php echo htmlspecialchars($s['last_time']); ?></span>
                                </div>
                                <div class="admin-chat-session-preview"><?php echo htmlspecialchars($s['last_msg']); ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
