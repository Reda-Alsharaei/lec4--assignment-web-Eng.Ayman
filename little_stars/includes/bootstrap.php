<?php
/** نقطة البدء المشتركة لكل الصفحات */
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/config/config.php';
require_once ROOT_PATH . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('littlestars_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/icons.php';
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/layout.php';
