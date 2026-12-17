<?php
$footerProfile = !empty($profile) ? $profile : DataStore::getProfile();
$footerEmail   = $footerProfile['email'] ?? '';
$footerSocial  = $footerProfile['social'] ?? [];
$isVI          = $lang === 'vi';

$footerChannels = [];
$cleanHandle = static function (string $url): string {
    $clean = preg_replace('#^https?://(www\.)?#i', '', rtrim($url, '/'));
    return $clean ?: $url;
};
if (!empty($footerSocial['github']))   $footerChannels[] = ['id' => 'github',   'label' => 'GitHub',   'url' => $footerSocial['github'],   'handle' => $cleanHandle($footerSocial['github'])];
if (!empty($footerSocial['linkedin'])) $footerChannels[] = ['id' => 'linkedin', 'label' => 'LinkedIn', 'url' => $footerSocial['linkedin'], 'handle' => $cleanHandle($footerSocial['linkedin'])];
if (!empty($footerSocial['facebook'])) $footerChannels[] = ['id' => 'facebook', 'label' => 'Facebook', 'url' => $footerSocial['facebook'], 'handle' => $cleanHandle($footerSocial['facebook'])];
if (!empty($footerSocial['telegram'])) $footerChannels[] = ['id' => 'telegram', 'label' => 'Telegram', 'url' => $footerSocial['telegram'], 'handle' => $cleanHandle($footerSocial['telegram'])];
?>
    <!-- ═══════════════ CHAT WIDGET ═══════════════ -->
    <div id="chat-widget">
        <div class="chat-box" id="chat-box">
            <div class="chat-header">
                <span><?php echo $t['chat_title']; ?></span>
                <button class="chat-close" id="chat-close" aria-label="Close chat">×</button>
            </div>
            <div class="chat-messages" id="chat-messages">
                <!-- Messages loaded by JS -->
            </div>
            <div class="chat-footer">
                <input id="chat-name" class="chat-input" type="text" placeholder="<?php echo $t['chat_ph']; ?>" maxlength="40">
                <div class="chat-send-row">
                    <input id="chat-msg" class="chat-input" type="text" placeholder="<?php echo $t['chat_msg_ph']; ?>" maxlength="300">
                    <button class="chat-send-btn" id="chat-send"><?php echo $t['chat_send']; ?></button>
                </div>
            </div>
        </div>
        <button class="chat-toggle" id="chat-toggle" aria-label="Open chat">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
            </svg>
        </button>
    </div>

    <!-- ═══════════════ BACK TO TOP ═══════════════ -->
    <button class="back-to-top" id="back-to-top" aria-label="Back to top" title="Back to top">
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="18 15 12 9 6 15"/>
        </svg>
    </button>

    <!-- ═══════════════ UNIFIED CONTACT & FOOTER ═══════════════ -->
    <footer id="contact" class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <!-- Col 1: Brand, Contact Pitch & Email -->
                <div class="footer-brand-col">
                    <div class="footer-top-row">
                        <a href="<?php echo $base; ?>/" class="footer-logo">hungtech.</a>
                        <span class="footer-status">
                            <span class="footer-status-dot"></span>
                            <?php echo $isVI ? 'Sẵn sàng hợp tác' : 'Available for work'; ?>
                        </span>
                    </div>
                    <p class="footer-desc"><?php echo htmlspecialchars($t['contact_desc']); ?></p>

                    <?php if ($footerEmail !== ''): ?>
                    <div class="footer-email-box">
                        <a href="mailto:<?php echo htmlspecialchars($footerEmail); ?>" class="footer-email-link" id="contact-email-link">
                            <?php echo htmlspecialchars($footerEmail); ?>
                        </a>
                        <div class="footer-email-actions">
                            <button type="button" class="footer-email-btn" id="contact-copy-btn" data-email="<?php echo htmlspecialchars($footerEmail); ?>" data-copied="<?php echo $isVI ? 'Đã chép' : 'Copied'; ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                <span><?php echo $isVI ? 'Sao chép' : 'Copy'; ?></span>
                            </button>
                            <a href="mailto:<?php echo htmlspecialchars($footerEmail); ?>" class="footer-email-btn">
                                <?php echo $isVI ? 'Gửi mail ↗' : 'Mail ↗'; ?>
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="footer-cta-row">
                        <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('chat-toggle')?.click();">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            <?php echo $isVI ? 'Nhắn tin trực tiếp' : 'Live chat'; ?>
                        </button>
                        <a href="<?php echo $base; ?>/cv" class="btn btn-outline btn-sm">
                            <?php echo $t['hero_cv']; ?>
                        </a>
                    </div>
                </div>

                <!-- Col 2: Navigation -->
                <div class="footer-nav-col">
                    <div class="footer-col-title"><?php echo $isVI ? 'Điều hướng' : 'Navigation'; ?></div>
                    <ul class="footer-nav-list">
                        <li><a href="<?php echo $base; ?>/"><?php echo $t['nav_home']; ?></a></li>
                        <li><a href="<?php echo $base; ?>/projects"><?php echo $t['nav_projects']; ?></a></li>
                        <li><a href="<?php echo $base; ?>/blog"><?php echo $t['nav_blog']; ?></a></li>
                        <li><a href="<?php echo $base; ?>/#about"><?php echo $t['nav_about']; ?></a></li>
                        <li><a href="<?php echo $base; ?>/cv"><?php echo $t['nav_cv']; ?></a></li>
                    </ul>
                </div>

                <!-- Col 3: Social Channels -->
                <div class="footer-social-col">
                    <div class="footer-col-title"><?php echo $isVI ? 'Kết nối' : 'Connect'; ?></div>
                    <div class="footer-social-list">
                        <?php foreach ($footerChannels as $item): ?>
                        <a href="<?php echo htmlspecialchars($item['url']); ?>" target="_blank" rel="noopener" class="footer-social-link" id="contact-<?php echo $item['id']; ?>">
                            <span class="footer-social-left">
                                <?php if ($item['id'] === 'github'): ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 .3a12 12 0 0 0-3.79 23.4c.6.1.83-.26.83-.57v-2.2c-3.34.72-4.04-1.61-4.04-1.61-.55-1.38-1.34-1.75-1.34-1.75-1.09-.75.08-.73.08-.73 1.2.08 1.83 1.24 1.83 1.24 1.07 1.83 2.8 1.3 3.49 1 .11-.78.42-1.3.76-1.6-2.66-.3-5.46-1.33-5.46-5.93 0-1.31.47-2.38 1.24-3.22-.13-.3-.54-1.52.11-3.17 0 0 1.01-.32 3.3 1.23a11.5 11.5 0 0 1 6.01 0c2.29-1.55 3.3-1.23 3.3-1.23.65 1.65.24 2.87.12 3.17.77.84 1.23 1.91 1.23 3.22 0 4.61-2.81 5.63-5.48 5.92.43.37.81 1.1.81 2.22v3.29c0 .32.22.68.83.57A12 12 0 0 0 12 .3z"/></svg>
                                <?php elseif ($item['id'] === 'linkedin'): ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg>
                                <?php elseif ($item['id'] === 'facebook'): ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                                <?php elseif ($item['id'] === 'telegram'): ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M21.95 5.005l-3.306 15.617c-.25 1.118-.9 1.397-1.825.87l-5-3.688-2.415 2.32c-.267.267-.49.49-.1.49l.356-5.053 9.176-8.29c.4-.356-.088-.554-.619-.198L7.11 14.408l-4.907-1.533c-1.065-.334-1.085-1.065.223-1.577l19.175-7.397c.886-.334 1.661.199 1.35 1.104z"/></svg>
                                <?php endif; ?>
                                <span><?php echo $item['label']; ?></span>
                            </span>
                            <span class="footer-social-arrow" aria-hidden="true">↗</span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <p class="footer-copy"><?php echo $t['footer_copy']; ?></p>
                <div class="footer-bottom-right">
                    <a href="?lang=vi" class="<?php echo $lang === 'vi' ? 'active' : ''; ?>">VI</a>
                    <span>/</span>
                    <a href="?lang=en" class="<?php echo $lang === 'en' ? 'active' : ''; ?>">EN</a>
                    <span class="footer-sep">·</span>
                    <button type="button" class="footer-top-btn" onclick="window.scrollTo({top: 0, behavior: 'smooth'});">
                        <?php echo $isVI ? 'Lên đầu trang ↑' : 'Back to top ↑'; ?>
                    </button>
                </div>
            </div>
        </div>
    </footer>

    <script>
    (function() {
        const copyBtn = document.getElementById('contact-copy-btn');
        if (!copyBtn) return;
        copyBtn.addEventListener('click', () => {
            const email = copyBtn.dataset.email || '';
            if (!email) return;
            const label = copyBtn.querySelector('span');
            const orig  = label ? label.textContent : '';
            const done  = () => {
                if (label) label.textContent = copyBtn.dataset.copied || 'Copied';
                copyBtn.classList.add('copied');
                setTimeout(() => {
                    if (label) label.textContent = orig;
                    copyBtn.classList.remove('copied');
                }, 1800);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(email).then(done).catch(() => {});
            } else {
                const ta = document.createElement('textarea');
                ta.value = email;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
                done();
            }
        });
    })();
    </script>
    <script src="<?php echo $this->asset('public/js/script.js'); ?>" defer></script>
</body>
</html>
