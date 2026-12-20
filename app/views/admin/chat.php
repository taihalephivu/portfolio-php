<?php
$isVI          = $lang === 'vi';
$activeSession = ($activeClient && isset($sessions[$activeClient])) ? $sessions[$activeClient] : null;
?>
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <h1><?php echo htmlspecialchars($t['admin_chat'] ?? 'Chat'); ?></h1>
        <span class="admin-topbar-sub">
            <?php echo count($sessions) . ' ' . ($isVI ? 'cuộc trò chuyện với khách truy cập' : 'visitor conversations'); ?>
        </span>
    </div>
</div>

<div class="admin-chat-shell">
    <!-- Conversation Sidebar -->
    <div class="admin-chat-sidebar">
        <div class="admin-chat-sidebar-head">
            <div class="admin-search-wrap" style="max-width:none; min-width:0;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="chat-session-search" class="admin-search-input" placeholder="<?php echo $isVI ? 'Tìm cuộc trò chuyện...' : 'Search conversations...'; ?>">
            </div>
        </div>
        <div class="admin-chat-list" id="chat-session-list">
            <?php foreach ($sessions as $cid => $s):
                $initial = strtoupper(mb_substr($s['name'] ?: 'V', 0, 1, 'UTF-8'));
                $searchData = mb_strtolower(($s['name'] ?? '') . ' ' . ($s['last_msg'] ?? '') . ' ' . $cid, 'UTF-8');
            ?>
            <a href="?client_id=<?php echo urlencode($cid); ?>"
               class="admin-chat-session <?php echo $activeClient === $cid ? 'active' : ''; ?>"
               data-search="<?php echo htmlspecialchars($searchData); ?>">
                <div class="admin-avatar"><?php echo htmlspecialchars($initial); ?></div>
                <div class="admin-chat-session-meta">
                    <div class="admin-chat-session-top">
                        <span class="admin-chat-session-name"><?php echo htmlspecialchars($s['name']); ?></span>
                        <span class="admin-chat-session-time"><?php echo htmlspecialchars($s['last_time']); ?></span>
                    </div>
                    <div class="admin-chat-session-preview"><?php echo htmlspecialchars($s['last_msg']); ?></div>
                </div>
            </a>
            <?php endforeach; ?>
            <?php if (empty($sessions)): ?>
                <div class="admin-empty"><?php echo $isVI ? 'Chưa có cuộc trò chuyện nào.' : 'No conversations yet.'; ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Active Chat Panel -->
    <div class="admin-chat-panel">
        <?php if ($activeSession): ?>
            <div class="admin-chat-panel-head">
                <div style="display:flex; align-items:center; gap:12px; min-width:0;">
                    <div class="admin-avatar"><?php echo htmlspecialchars(strtoupper(mb_substr($activeSession['name'] ?: 'V', 0, 1, 'UTF-8'))); ?></div>
                    <div style="min-width:0;">
                        <div style="font-weight:700; font-size:0.95rem; color:var(--adm-text);"><?php echo htmlspecialchars($activeSession['name']); ?></div>
                        <div style="font-size:0.75rem; color:var(--adm-text-3);">ID: <?php echo htmlspecialchars($activeClient); ?> · <?php echo count($messages) . ' ' . ($isVI ? 'tin nhắn' : 'messages'); ?></div>
                    </div>
                </div>
                <form method="POST" action="<?php echo $base; ?>/admin/chat/delete-session"
                      onsubmit="return confirm('<?php echo $isVI ? 'Xác nhận xóa toàn bộ đoạn chat này?' : 'Delete this entire conversation?'; ?>')"
                      style="margin:0;">
                    <?php echo Auth::csrfField(); ?>
                    <input type="hidden" name="client_id" value="<?php echo htmlspecialchars($activeClient); ?>">
                    <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                        <span><?php echo $isVI ? 'Xóa đoạn chat' : 'Delete chat'; ?></span>
                    </button>
                </form>
            </div>

            <div class="admin-chat-messages" id="admin-chat-msgs">
                <?php foreach ($messages as $msg):
                    $isAdmin = (bool)($msg['is_admin'] ?? false);
                    $msgId   = (int)($msg['id'] ?? 0);
                ?>
                <div class="admin-chat-msg <?php echo $isAdmin ? 'admin' : 'visitor'; ?>">
                    <div class="admin-chat-msg-top">
                        <span class="admin-chat-msg-meta"><?php echo htmlspecialchars($msg['name'] ?? ''); ?> · <?php echo htmlspecialchars($msg['time'] ?? ''); ?></span>
                        <?php if ($msgId > 0): ?>
                        <form method="POST" action="<?php echo $base; ?>/admin/chat/message/<?php echo $msgId; ?>/delete"
                              onsubmit="return confirm('<?php echo $isVI ? 'Xóa tin nhắn này?' : 'Delete this message?'; ?>')"
                              style="display:inline; margin:0;">
                            <?php echo Auth::csrfField(); ?>
                            <input type="hidden" name="client_id" value="<?php echo htmlspecialchars($activeClient); ?>">
                            <button type="submit" class="admin-chat-msg-del" title="<?php echo $isVI ? 'Xóa tin nhắn' : 'Delete message'; ?>" aria-label="<?php echo $isVI ? 'Xóa tin nhắn' : 'Delete message'; ?>">×</button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <div class="admin-chat-bubble"><?php echo nl2br(htmlspecialchars($msg['message'] ?? '')); ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <form method="POST" action="" class="admin-chat-composer">
                <?php echo Auth::csrfField(); ?>
                <input type="hidden" name="client_id" value="<?php echo htmlspecialchars($activeClient); ?>">
                <input type="text" name="message" class="admin-chat-input"
                       placeholder="<?php echo $isVI ? 'Nhập phản hồi...' : 'Type your reply...'; ?>"
                       required autocomplete="off" autofocus>
                <button type="submit" class="admin-btn admin-btn-primary" style="padding: 10px 20px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    <?php echo $isVI ? 'Gửi' : 'Send'; ?>
                </button>
            </form>
        <?php else: ?>
            <div class="admin-empty" style="margin:auto;">
                <?php echo $isVI ? 'Chọn một cuộc trò chuyện ở danh sách bên trái để trả lời.' : 'Select a conversation on the left to reply.'; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function() {
    const msgs = document.getElementById('admin-chat-msgs');
    if (msgs) msgs.scrollTop = msgs.scrollHeight;

    const search = document.getElementById('chat-session-search');
    const items  = document.querySelectorAll('#chat-session-list .admin-chat-session');
    search?.addEventListener('input', () => {
        const q = search.value.trim().toLowerCase();
        items.forEach(item => {
            item.style.display = (!q || (item.dataset.search || '').includes(q)) ? '' : 'none';
        });
    });
})();
</script>
