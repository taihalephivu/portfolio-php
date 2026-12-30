<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once dirname(__DIR__) . '/app/core/TelegramQueue.php';
TelegramQueue::run((int)($argv[1] ?? -1));
