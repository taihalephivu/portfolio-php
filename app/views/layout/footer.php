<?php
$footerProfile = !empty($profile) ? $profile : DataStore::getProfile();
$footerEmail   = $footerProfile['email'] ?? '';
$footerSocial  = $footerProfile['social'] ?? [];
$isVI          = $lang === 'vi';

$footerChannels = [];
if (!empty($footerSocial['github']))   $footerChannels[] = ['id' => 'github',   'label' => 'GitHub',   'url' => $footerSocial['github']];
if (!empty($footerSocial['linkedin'])) $footerChannels[] = ['id' => 'linkedin', 'label' => 'LinkedIn', 'url' => $footerSocial['linkedin']];
if (!empty($footerSocial['facebook'])) $footerChannels[] = ['id' => 'facebook', 'label' => 'Facebook', 'url' => $footerSocial['facebook']];
if (!empty($footerSocial['telegram'])) $footerChannels[] = ['id' => 'telegram', 'label' => 'Telegram', 'url' => $footerSocial['telegram']];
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
        <button class="chat-toggle" id="chat-toggle" aria-label="Open chat" title="<?php echo htmlspecialchars($t['chat_title']); ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
            </svg>
        </button>
    </div>

    <!-- ═══════════════ BACK TO TOP ═══════════════ -->
    <button class="back-to-top" id="back-to-top" aria-label="Back to top" title="Back to top">
        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="18 15 12 9 6 15"/>
        </svg>
    </button>

    <!-- ═══════════════ COMPACT CONTACT & FOOTER ═══════════════ -->
    <footer id="contact" class="site-footer">
        <div class="container">
            <div class="footer-main">
                <!-- Left: Brand + Direct Contact -->
                <div class="footer-brand">
                    <div class="footer-brand-row">
                        <a href="<?php echo $base; ?>/" class="footer-logo">hungtech.</a>
                        <span class="footer-status">
                            <span class="footer-status-dot"></span>
                            <?php echo $isVI ? 'Sẵn sàng hợp tác' : 'Available for work'; ?>
                        </span>
                    </div>
                    <?php if ($footerEmail !== ''): ?>
                    <div class="footer-contact-row">
                        <a href="mailto:<?php echo htmlspecialchars($footerEmail); ?>" class="footer-email-link" id="contact-email-link">
                            <?php echo htmlspecialchars($footerEmail); ?>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Right: Inline Nav & Social -->
                <div class="footer-links">
                    <nav class="footer-nav" aria-label="Footer navigation">
                        <a href="<?php echo $base; ?>/"><?php echo $t['nav_home']; ?></a>
                        <a href="<?php echo $base; ?>/projects"><?php echo $t['nav_projects']; ?></a>
                        <a href="<?php echo $base; ?>/blog"><?php echo $t['nav_blog']; ?></a>
                        <a href="<?php echo $base; ?>/ebook"><?php echo $t['nav_ebook']; ?></a>
                        <a href="<?php echo $base; ?>/#about"><?php echo $t['nav_about']; ?></a>
                        <a href="<?php echo $base; ?>/cv"><?php echo $t['nav_cv']; ?></a>
                    </nav>
                    <?php if (!empty($footerChannels)): ?>
                    <div class="footer-socials">
                        <?php foreach ($footerChannels as $item): ?>
                        <a href="<?php echo htmlspecialchars($item['url']); ?>" target="_blank" rel="noopener" class="footer-social-item" id="contact-<?php echo $item['id']; ?>">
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
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="footer-bottom">
                <p class="footer-copy"><?php echo $t['footer_copy']; ?></p>
                <div class="footer-bottom-right">
                    <a href="?lang=vi" rel="nofollow" class="<?php echo $lang === 'vi' ? 'active' : ''; ?>">VI</a>
                    <span>/</span>
                    <a href="?lang=en" rel="nofollow" class="<?php echo $lang === 'en' ? 'active' : ''; ?>">EN</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="<?php echo $this->asset('public/js/script.js'); ?>" defer></script>
</body>
</html>
