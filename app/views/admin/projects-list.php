<div class="admin-topbar">
    <h1><?php echo $t['admin_projects']; ?></h1>
    <a href="<?php echo $base; ?>/admin/projects/new" class="admin-btn admin-btn-primary">
        + <?php echo $lang === 'vi' ? 'Thêm dự án' : 'New Project'; ?>
    </a>
</div>
<div class="admin-content">
    <div class="admin-card">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th><?php echo $lang === 'vi' ? 'Tên dự án' : 'Project Name'; ?></th>
                    <th><?php echo $lang === 'vi' ? 'Danh mục' : 'Category'; ?></th>
                    <th>Tags</th>
                    <th><?php echo $lang === 'vi' ? 'Ghim' : 'Pinned'; ?></th>
                    <th><?php echo $lang === 'vi' ? 'Thao tác' : 'Actions'; ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($projects as $proj): ?>
                <tr>
                    <td style="color: #64748B;"><?php echo $proj['id']; ?></td>
                    <td><?php echo htmlspecialchars($proj['title']['vi'] ?? ''); ?></td>
                    <td style="color: #94A3B8; font-size: 0.85rem;"><?php echo htmlspecialchars($proj['category']['vi'] ?? ''); ?></td>
                    <td>
                        <?php foreach (array_slice($proj['tags'], 0, 3) as $tag): ?>
                        <span style="background: rgba(139,92,246,0.15); color: #A78BFA; padding: 2px 8px; border-radius: 12px; font-size: 0.72rem; margin-right: 4px;"><?php echo htmlspecialchars($tag); ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td>
                        <span class="badge <?php echo ($proj['pinned'] ?? false) ? 'pub' : 'draft'; ?>">
                            <?php echo ($proj['pinned'] ?? false) ? '' . ($lang === 'vi' ? 'Đã ghim' : 'Pinned') : ($lang === 'vi' ? 'Không' : 'No'); ?>
                        </span>
                    </td>
                    <td style="display:flex; gap:12px; align-items:center;">
                        <a href="<?php echo $base; ?>/admin/projects/<?php echo $proj['id']; ?>/edit" style="color: #60A5FA;">
                            <?php echo $lang === 'vi' ? 'Sửa' : 'Edit'; ?>
                        </a>
                        <form method="POST" action="<?php echo $base; ?>/admin/projects/<?php echo $proj['id']; ?>/delete"
                              onsubmit="return confirm('<?php echo $lang === 'vi' ? 'Xác nhận xóa dự án này?' : 'Delete this project?'; ?>')"
                              style="display:inline; margin:0;">
                            <?php echo Auth::csrfField(); ?>
                            <button type="submit" style="background:none; border:none; padding:0; cursor:pointer; color: #F87171; font: inherit;">
                                <?php echo $lang === 'vi' ? 'Xóa' : 'Delete'; ?>
                            </button>
                        </form>
                        <?php if (!empty($proj['demo'])): ?>
                        <a href="<?php echo htmlspecialchars($proj['demo']); ?>" target="_blank" style="color: #94A3B8; font-size: 0.8rem;">
                            Demo ↗
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($projects)): ?>
                <tr><td colspan="6" style="text-align:center; padding: 40px; color: #64748B;"><?php echo $lang === 'vi' ? 'Chưa có dự án nào.' : 'No projects yet.'; ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
