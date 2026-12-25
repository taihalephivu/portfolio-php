<?php
$isVI     = $lang === 'vi';
$csrf     = Auth::csrfToken();
$hasToken = trim((string)($tg['bot_token'] ?? '')) !== '';
$maskedTokenHint = $hasToken
    ? ('Đã lưu (' . substr($tg['bot_token'], 0, 8) . '••••••••' . substr($tg['bot_token'], -4) . ')')
    : '123456789:AAH...';
?>
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <h1>Telegram</h1>
    </div>
    <div class="admin-topbar-actions">
        <a href="<?php echo $base; ?>/admin/books" class="admin-btn admin-btn-secondary">
            ← <?php echo $isVI ? 'Tủ sách' : 'Bookshelf'; ?>
        </a>
        <button type="submit" form="tg-config-form" class="admin-btn admin-btn-primary">
            <?php echo $isVI ? 'Lưu cấu hình' : 'Save Settings'; ?>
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

    <div class="admin-form-layout">
        <!-- Left: Configuration Form -->
        <div class="admin-card">
            <div class="profile-section-title" style="margin-bottom: 14px;"><?php echo $isVI ? 'Kết nối' : 'Connection'; ?></div>

            <form method="POST" action="" id="tg-config-form" class="admin-form">
                <?php echo Auth::csrfField(); ?>
                <?php if ($hasToken): ?>
                <input type="hidden" name="keep_existing_token" value="1">
                <?php endif; ?>

                <div class="field">
                    <label for="tg-bot-token">Bot Token *</label>
                    <div class="admin-field-row adm-stack-mobile">
                        <input type="password" id="tg-bot-token" name="bot_token" value="" autocomplete="off" placeholder="<?php echo htmlspecialchars($maskedTokenHint); ?>">
                        <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="discover-btn">
                            <?php echo $isVI ? 'Tự dò' : 'Discover'; ?>
                        </button>
                    </div>
                </div>

                <!-- Auto-discovery results box -->
                <div id="discover-box" style="display:none; padding: 12px 14px; border: 1px solid var(--adm-border-strong); background: var(--adm-surface-2); margin-bottom: 16px; font-size: 0.84rem;"></div>

                <div class="field">
                    <label for="tg-api-base">API Base URL</label>
                    <input type="text" id="tg-api-base" name="api_base_url" value="<?php echo htmlspecialchars($tg['api_base_url'] ?? ''); ?>" placeholder="https://api.telegram.org">
                </div>

                <div class="field">
                    <label for="tg-chat-id">Chat ID *</label>
                    <input type="text" id="tg-chat-id" name="chat_id" value="<?php echo htmlspecialchars($tg['chat_id'] ?? ''); ?>" required placeholder="-1001234567890">
                </div>

                <div class="adm-grid-3" style="margin-bottom: 16px;">
                    <div class="field" style="margin-bottom: 0;">
                        <label for="tg-cover-thread">Topic Ảnh bìa</label>
                        <input type="number" id="tg-cover-thread" name="cover_thread_id" min="0" value="<?php echo (int)($tg['cover_thread_id'] ?? 0) ?: ''; ?>" placeholder="0">
                    </div>
                    <div class="field" style="margin-bottom: 0;">
                        <label for="tg-file-thread">Topic File sách</label>
                        <input type="number" id="tg-file-thread" name="file_thread_id" min="0" value="<?php echo (int)($tg['file_thread_id'] ?? 0) ?: ''; ?>" placeholder="0">
                    </div>
                    <div class="field" style="margin-bottom: 0;">
                        <label for="tg-backup-thread">Topic Sao lưu</label>
                        <input type="number" id="tg-backup-thread" name="backup_thread_id" min="0" value="<?php echo (int)($tg['backup_thread_id'] ?? 0) ?: ''; ?>" placeholder="0">
                    </div>
                </div>

                <label class="adm-toggle-row" for="auto_backup" style="margin-bottom: 0;">
                    <span class="adm-toggle-info">
                        <span class="adm-toggle-title"><?php echo $isVI ? 'Tự động sao lưu' : 'Auto-backup'; ?></span>
                    </span>
                    <span class="adm-switch">
                        <input type="checkbox" id="auto_backup" name="auto_backup" value="1" <?php echo !empty($tg['auto_backup']) ? 'checked' : ''; ?>>
                        <span class="adm-switch-track"></span>
                    </span>
                </label>
            </form>
        </div>

        <!-- Right: Status, Backup & Maintenance Tools -->
        <div class="adm-form-side">
            <div class="admin-card">
                <div class="profile-section-title" style="margin-bottom: 12px;"><?php echo $isVI ? 'Trạng thái' : 'Status'; ?></div>

                <div style="display:flex; flex-direction:column; gap:8px; font-size:0.86rem; margin-bottom: 16px;">
                    <div style="display:flex; justify-content:space-between; padding-bottom:6px; border-bottom:1px solid var(--adm-border);">
                        <span style="color:var(--adm-text-3);">Kết nối</span>
                        <strong><?php echo ($hasToken && !empty($tg['chat_id'])) ? 'Đã cấu hình' : 'Chưa cấu hình'; ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; padding-bottom:6px; border-bottom:1px solid var(--adm-border);">
                        <span style="color:var(--adm-text-3);">Tệp đã lưu</span>
                        <strong><?php echo (int)($stats['count'] ?? 0); ?> tệp (<?php echo htmlspecialchars(DataStore::formatBytes((int)($stats['total_bytes'] ?? 0))); ?>)</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--adm-text-3);">Sao lưu gần nhất</span>
                        <strong id="last-backup-label"><?php echo !empty($tg['last_backup_at']) ? htmlspecialchars($tg['last_backup_at']) : 'Chưa có'; ?></strong>
                    </div>
                </div>

                <div style="display:flex; flex-direction:column; gap:8px;">
                    <button type="button" class="admin-btn admin-btn-secondary" id="test-tg-btn" style="justify-content:center;">
                        Kiểm tra kết nối
                    </button>
                    <button type="button" class="admin-btn admin-btn-primary" id="backup-now-btn" style="justify-content:center;">
                        Sao lưu ngay
                    </button>
                    <button type="button" class="admin-btn admin-btn-secondary" id="cleanup-orphans-btn" style="justify-content:center;">
                        Dọn tệp tạm
                    </button>
                </div>

                <div id="tg-action-msg" class="admin-help" style="margin-top: 10px;"></div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const BASE = <?php echo json_encode($base); ?>;
    const CSRF = <?php echo json_encode($csrf); ?>;
    const discoverBtn = document.getElementById('discover-btn');
    const discoverBox = document.getElementById('discover-box');
    const tokenInput  = document.getElementById('tg-bot-token');
    const apiBaseIn   = document.getElementById('tg-api-base');
    const chatInput   = document.getElementById('tg-chat-id');
    const actionMsg   = document.getElementById('tg-action-msg');
    const lastBkpLbl  = document.getElementById('last-backup-label');

    async function callTgApi(path, body = {}) {
        const res = await fetch(BASE + path, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': CSRF
            },
            body: JSON.stringify(Object.assign({ csrf_token: CSRF }, body))
        });
        const json = await res.json();
        if (!res.ok || !json.ok) {
            throw new Error(json.error || ('HTTP ' + res.status));
        }
        return json;
    }

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    discoverBtn?.addEventListener('click', async () => {
        discoverBox.style.display = 'block';
        discoverBox.textContent = 'Đang dò...';
        try {
            const res = await callTgApi('/admin/telegram/discover', {
                bot_token: tokenInput.value.trim(),
                api_base_url: apiBaseIn ? apiBaseIn.value.trim() : ''
            });
            const bot   = res.data.bot;
            const chats = res.data.chats || [];

            let html = `<div style="margin-bottom:8px;">✓ <strong>@${esc(bot.username)}</strong> (${esc(bot.name)})</div>`;
            if (chats.length === 0) {
                html += `<div style="color:var(--adm-text-2);">Chưa tìm thấy nhóm hoặc tin nhắn mới.</div>`;
            } else {
                chats.forEach(c => {
                    html += `<div style="padding-top:8px; margin-top:8px; border-top:1px solid var(--adm-border);">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                            <span><strong>${esc(c.title)}</strong> (<code>${esc(c.chat_id)}</code>)</span>
                            <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" data-pick-chat="${esc(c.chat_id)}">Chọn</button>
                        </div>`;
                    if (c.topics && c.topics.length) {
                        html += `<div style="margin-top:6px; padding-left:10px; display:flex; flex-direction:column; gap:6px;">`;
                        c.topics.forEach(t => {
                            html += `<div style="display:flex; justify-content:space-between; align-items:center; gap:6px; flex-wrap:wrap;">
                                <span>↳ <strong>${esc(t.name)}</strong> (<code>${t.thread_id}</code>)</span>
                                <span style="display:inline-flex; gap:4px; flex-wrap:wrap;">
                                    <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" data-set-topic="tg-cover-thread" data-tid="${t.thread_id}" data-cid="${esc(c.chat_id)}">Ảnh bìa</button>
                                    <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" data-set-topic="tg-file-thread" data-tid="${t.thread_id}" data-cid="${esc(c.chat_id)}">File sách</button>
                                    <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" data-set-topic="tg-backup-thread" data-tid="${t.thread_id}" data-cid="${esc(c.chat_id)}">Sao lưu</button>
                                </span>
                            </div>`;
                        });
                        html += `</div>`;
                    }
                    html += `</div>`;
                });
            }
            discoverBox.innerHTML = html;

            discoverBox.querySelectorAll('[data-pick-chat]').forEach(btn => {
                btn.addEventListener('click', () => {
                    chatInput.value = btn.dataset.pickChat;
                });
            });
            discoverBox.querySelectorAll('[data-set-topic]').forEach(btn => {
                btn.addEventListener('click', () => {
                    chatInput.value = btn.dataset.cid;
                    const target = document.getElementById(btn.dataset.setTopic);
                    if (target) target.value = btn.dataset.tid;
                });
            });
        } catch (err) {
            discoverBox.textContent = '✗ ' + err.message;
        }
    });

    document.getElementById('test-tg-btn')?.addEventListener('click', async () => {
        actionMsg.textContent = 'Đang kiểm tra...';
        try {
            await callTgApi('/admin/telegram/test');
            actionMsg.textContent = '✓ Kết nối thành công.';
        } catch (err) {
            actionMsg.textContent = '✗ ' + err.message;
        }
    });

    document.getElementById('backup-now-btn')?.addEventListener('click', async () => {
        actionMsg.textContent = 'Đang sao lưu...';
        try {
            const res = await callTgApi('/admin/telegram/backup');
            lastBkpLbl.textContent = res.data.time;
            actionMsg.textContent = `✓ Đã sao lưu (${res.data.size_human}).`;
        } catch (err) {
            actionMsg.textContent = '✗ ' + err.message;
        }
    });

    document.getElementById('cleanup-orphans-btn')?.addEventListener('click', async () => {
        actionMsg.textContent = 'Đang dọn...';
        try {
            const res = await callTgApi('/admin/telegram/cleanup');
            actionMsg.textContent = `✓ Đã dọn (${res.cleaned}).`;
        } catch (err) {
            actionMsg.textContent = '✗ ' + err.message;
        }
    });
})();
</script>
