<?php
/**
 * Nightly CLI maintenance for Telegram Storage & SQLite index backup.
 * Usage: docker exec web-php php /var/www/portfolio/cli/maintenance.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
date_default_timezone_set('Asia/Ho_Chi_Minh');

require_once __DIR__ . '/../app/core/DataStore.php';
require_once __DIR__ . '/../app/core/TelegramStorage.php';

// 1. Clean up abandoned upload sessions older than 18 hours (before Telegram's 48h bot delete limit)
$cleaned = TelegramStorage::cleanupOrphanUploads(64800);
echo "[maintenance] Cleaned orphan upload sessions: {$cleaned}\n";

// 2. Daily SQLite snapshot backup to Telegram (#Backup topic)
$cfg = DataStore::getTelegramConfig();
if (!empty($cfg['auto_backup']) && TelegramStorage::isConfigured($cfg)) {
    try {
        $res = TelegramStorage::backupDatabase('daily-cron');
        echo "[maintenance] SQLite backup sent: {$res['filename']} ({$res['size_human']})\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "[maintenance] Backup failed: " . $e->getMessage() . "\n");
        exit(1);
    }
} else {
    echo "[maintenance] Telegram auto-backup skipped (not configured yet).\n";
}
