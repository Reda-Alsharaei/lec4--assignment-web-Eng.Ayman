<?php
/**
 * اتصال PDO واحد مشترك (Prepared Statements حقيقية).
 */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('<div dir="rtl" style="font-family:Tahoma;padding:40px;text-align:center"><h2>تعذّر الاتصال بقاعدة البيانات</h2>'
           . '<p>شغّل MySQL واستورد الملف <code>database/little_stars.sql</code> ثم راجع <code>config/config.php</code>.</p></div>');
    }
    return $pdo;
}
