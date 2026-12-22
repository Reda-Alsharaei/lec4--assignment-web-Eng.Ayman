<?php
/**
 * LITTLE STARS – الإعدادات العامة
 */
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

const APP_NAME    = 'LITTLE STARS';
const APP_TAGLINE = 'منصة إدارة المواهب والشخصيات الصغيرة';

// قاعدة البيانات (إعدادات XAMPP الافتراضية)
define('DB_HOST', getenv('LS_DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('LS_DB_PORT') ?: '3306');
define('DB_NAME', getenv('LS_DB_NAME') ?: 'little_stars_db');
define('DB_USER', getenv('LS_DB_USER') ?: 'root');
define('DB_PASS', getenv('LS_DB_PASS') ?: '');

// الحدود والإعدادات
const MIN_AGE        = 1;
const MAX_AGE        = 18;
const PER_PAGE       = 12;   // بطاقات المعرض في الصفحة
const ADMIN_PER_PAGE = 10;   // صفوف جدول الإدارة

// رفع الصور
const UPLOAD_DIR     = ROOT_PATH . '/uploads/';
const MAX_UPLOAD     = 3 * 1024 * 1024;   // 3 ميجابايت
const ALLOWED_IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

// المسار الأساسي: يُكتشف تلقائياً داخل htdocs
$docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
$appRoot = realpath(ROOT_PATH) ?: ROOT_PATH;
$base    = '';
if ($docRoot !== '' && strncasecmp($appRoot, $docRoot, strlen($docRoot)) === 0) {
    $base = str_replace('\\', '/', substr($appRoot, strlen($docRoot)));
}
define('BASE_URL', rtrim($base, '/'));
unset($docRoot, $appRoot, $base);

date_default_timezone_set('Asia/Riyadh');
