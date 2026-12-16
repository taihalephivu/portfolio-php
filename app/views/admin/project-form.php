<div class="admin-topbar">
    <h1><?php echo $project ? ($lang === 'vi' ? 'Sửa dự án' : 'Edit Project') : ($lang === 'vi' ? 'Thêm dự án mới' : 'New Project'); ?></h1>
    <a href="<?php echo $base; ?>/admin/projects" class="admin-btn" style="background: rgba(255,255,255,0.06); color: #94A3B8; padding: 8px 16px; font-size: 0.85rem; border-radius: 10px;">
        ← <?php echo $lang === 'vi' ? 'Về danh sách' : 'Back to list'; ?>
    </a>
</div>
<div class="admin-content">
    <?php if (!empty($success)): ?>
    <div class="admin-alert success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
    <div class="admin-alert error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="admin-card">
        <form method="POST" action="" class="admin-form">
            <?php echo Auth::csrfField(); ?>
            <div class="form-grid">
                <div>
                    <label><?php echo $lang === 'vi' ? 'Tên dự án (VI)' : 'Project Name (VI)'; ?></label>
                    <input type="text" name="title_vi" value="<?php echo htmlspecialchars($project['title']['vi'] ?? ''); ?>" required>
                </div>
                <div>
                    <label><?php echo $lang === 'vi' ? 'Tên dự án (EN)' : 'Project Name (EN)'; ?></label>
                    <input type="text" name="title_en" value="<?php echo htmlspecialchars($project['title']['en'] ?? ''); ?>">
                </div>
            </div>

            <label>Slug (URL)</label>
            <input type="text" name="slug" value="<?php echo htmlspecialchars($project['slug'] ?? ''); ?>" required placeholder="<?php echo $lang === 'vi' ? 'vd: ten-du-an' : 'e.g. project-name'; ?>">

            <div class="form-grid">
                <div>
                    <label><?php echo $lang === 'vi' ? 'Danh mục (VI)' : 'Category (VI)'; ?></label>
                    <input type="text" name="category_vi" value="<?php echo htmlspecialchars($project['category']['vi'] ?? ''); ?>" placeholder="<?php echo $lang === 'vi' ? 'vd: Web App' : 'e.g. Web App'; ?>">
                </div>
                <div>
                    <label><?php echo $lang === 'vi' ? 'Danh mục (EN)' : 'Category (EN)'; ?></label>
                    <input type="text" name="category_en" value="<?php echo htmlspecialchars($project['category']['en'] ?? ''); ?>" placeholder="<?php echo $lang === 'vi' ? 'vd: Web App' : 'e.g. Web App'; ?>">
                </div>
            </div>

            <div class="form-grid">
                <div>
                    <label><?php echo $lang === 'vi' ? 'Mô tả (VI)' : 'Description (VI)'; ?></label>
                    <textarea name="desc_vi" rows="3"><?php echo htmlspecialchars($project['desc']['vi'] ?? ''); ?></textarea>
                </div>
                <div>
                    <label><?php echo $lang === 'vi' ? 'Mô tả (EN)' : 'Description (EN)'; ?></label>
                    <textarea name="desc_en" rows="3"><?php echo htmlspecialchars($project['desc']['en'] ?? ''); ?></textarea>
                </div>
            </div>

            <label><?php echo $lang === 'vi' ? 'Tags (cách nhau bởi dấu phẩy)' : 'Tags (comma separated)'; ?></label>
            <input type="text" name="tags" value="<?php echo htmlspecialchars(implode(', ', $project['tags'] ?? [])); ?>" placeholder="ReactJS, Node.js, MongoDB">

            <label><?php echo $lang === 'vi' ? 'URL Ảnh bìa' : 'Cover Image URL'; ?></label>
            <input type="text" name="image" value="<?php echo htmlspecialchars($project['image'] ?? ''); ?>" placeholder="https://...">

            <?php if (!empty($project['image'])): ?>
            <div style="margin-bottom: 16px;">
                <img src="<?php echo htmlspecialchars($project['image']); ?>" alt="Preview" style="max-width: 300px; max-height: 180px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.08); object-fit: cover;">
            </div>
            <?php endif; ?>

            <div class="form-grid">
                <div>
                    <label><?php echo $lang === 'vi' ? 'Link Demo' : 'Demo Link'; ?></label>
                    <input type="text" name="demo" value="<?php echo htmlspecialchars($project['demo'] ?? ''); ?>" placeholder="https://demo.example.com">
                </div>
                <div>
                    <label><?php echo $lang === 'vi' ? 'Link Repository' : 'Repository Link'; ?></label>
                    <input type="text" name="repo" value="<?php echo htmlspecialchars($project['repo'] ?? ''); ?>" placeholder="https://github.com/...">
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px;">
                <input type="checkbox" id="pinned" name="pinned" value="1" <?php echo ($project['pinned'] ?? false) ? 'checked' : ''; ?> style="width: auto; margin: 0;">
                <label for="pinned" style="margin: 0; color: #E2E8F0; font-size: 0.9rem; cursor: pointer;">
                    📌 <?php echo $lang === 'vi' ? 'Ghim lên trang chủ' : 'Pin to homepage'; ?>
                </label>
            </div>

            <button type="submit" class="admin-btn admin-btn-primary">
                💾 <?php echo $lang === 'vi' ? 'Lưu dự án' : 'Save Project'; ?>
            </button>
        </form>
    </div>
</div>
