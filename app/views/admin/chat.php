<div class="admin-topbar">
    <h1>💬 <?php echo $t['admin_chat'] ?? 'Chat'; ?></h1>
</div>
<div class="admin-content" style="height: calc(100vh - 73px); display: flex; flex-direction: row; padding: 0;">
    <!-- Sidebar -->
    <div style="width: 300px; border-right: 1px solid rgba(255,255,255,0.06); display: flex; flex-direction: column; background: rgba(0,0,0,0.2);">
        <div style="padding: 15px; font-weight: bold; border-bottom: 1px solid rgba(255,255,255,0.06);">
            <?php echo $lang === 'vi' ? 'Danh sách chat' : 'Chat sessions'; ?>
        </div>
        <div style="flex: 1; overflow-y: auto;">
            <?php foreach ($sessions as $cid => $s): ?>
                <a href="?client_id=<?php echo urlencode($cid); ?>" style="display: block; padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.03); text-decoration: none; background: <?php echo $activeClient === $cid ? 'rgba(255,255,255,0.05)' : 'transparent'; ?>">
                    <div style="color: #fff; font-weight: 500; margin-bottom: 5px;"><?php echo htmlspecialchars($s['name']); ?></div>
                    <div style="color: #94A3B8; font-size: 0.8rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($s['last_msg']); ?></div>
                    <div style="color: #64748B; font-size: 0.7rem; margin-top: 5px;"><?php echo $s['last_time']; ?></div>
                </a>
            <?php endforeach; ?>
            <?php if (empty($sessions)): ?>
                <div style="padding: 20px; text-align: center; color: #64748B;"><?php echo $lang === 'vi' ? 'Chưa có phiên nào.' : 'No sessions.'; ?></div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Chat Area -->
    <div style="flex: 1; display: flex; flex-direction: column;">
        <?php if ($activeClient && isset($sessions[$activeClient])): ?>
            <!-- Messages -->
            <div class="admin-chat-messages" id="admin-chat-msgs" style="flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 15px;">
                <?php foreach ($messages as $msg): ?>
                <div style="display:flex; flex-direction:column; max-width: 75%; align-self: <?php echo ($msg['is_admin'] ?? false) ? 'flex-end; align-items:flex-end' : 'flex-start'; ?>; gap: 4px;">
                    <span style="font-size: 0.72rem; color: #64748B;"><?php echo htmlspecialchars($msg['name']); ?> · <?php echo $msg['time']; ?></span>
                    <div style="padding: 12px 16px; border-radius: 16px; font-size: 0.9rem; line-height: 1.5;
                        <?php echo ($msg['is_admin'] ?? false)
                            ? 'background: linear-gradient(135deg, #1D4ED8, #6D28D9); color: #fff; border-bottom-right-radius: 4px;'
                            : 'background: rgba(255,255,255,0.06); color: #E2E8F0; border: 1px solid rgba(255,255,255,0.08); border-bottom-left-radius: 4px;'; ?>">
                        <?php echo htmlspecialchars($msg['message']); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Reply form -->
            <form method="POST" action="" style="border-top: 1px solid rgba(255,255,255,0.06); padding: 15px; display: flex; gap: 10px; background: rgba(0,0,0,0.2);">
                <?php echo Auth::csrfField(); ?>
                <input type="hidden" name="client_id" value="<?php echo htmlspecialchars($activeClient); ?>">
                <input type="text" name="message" class="admin-chat-input" style="flex: 1; padding: 10px 15px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.05); color: #fff;"
                       placeholder="<?php echo $lang === 'vi' ? 'Nhập phản hồi...' : 'Type your reply...'; ?>"
                       required autocomplete="off">
                <button type="submit" class="admin-btn admin-btn-primary" style="border-radius: 20px;">
                    <?php echo $lang === 'vi' ? 'Gửi' : 'Send'; ?>
                </button>
            </form>
        <?php else: ?>
            <div style="flex: 1; display: flex; align-items: center; justify-content: center; color: #64748B;">
                <?php echo $lang === 'vi' ? 'Chọn một cuộc trò chuyện' : 'Select a conversation'; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
    const msgs = document.getElementById('admin-chat-msgs');
    if (msgs) msgs.scrollTop = msgs.scrollHeight;
</script>
