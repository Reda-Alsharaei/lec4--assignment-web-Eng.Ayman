<?php
/** تسجيل دخول المسؤول وحماية صفحات الإدارة */
declare(strict_types=1);

function current_admin(): ?array
{
    static $admin = false;
    if ($admin !== false) {
        return $admin;
    }
    $id = $_SESSION['admin_id'] ?? null;
    if (!$id) {
        return $admin = null;
    }
    $stmt = db()->prepare('SELECT id, full_name, username FROM admins WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['admin_id']);
        return $admin = null;
    }
    return $admin = $row;
}

function require_admin(): void
{
    if (!current_admin()) {
        flash('warning', 'سجّل الدخول كمسؤول للوصول إلى لوحة الإدارة.');
        redirect('admin/login.php');
    }
}

/** يعيد رسالة خطأ أو null عند النجاح */
function attempt_login(string $username, string $password): ?string
{
    $lock = $_SESSION['login_lock'] ?? ['count' => 0, 'until' => 0];
    if ($lock['until'] > time()) {
        return 'محاولات كثيرة خاطئة. حاول بعد ' . ($lock['until'] - time()) . ' ثانية.';
    }
    $stmt = db()->prepare('SELECT * FROM admins WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        $lock['count']++;
        if ($lock['count'] >= 5) {
            $lock = ['count' => 0, 'until' => time() + 60];
        }
        $_SESSION['login_lock'] = $lock;
        return 'اسم المستخدم أو كلمة المرور غير صحيحة.';
    }
    session_regenerate_id(true);
    unset($_SESSION['login_lock']);
    $_SESSION['admin_id'] = (int) $admin['id'];
    return null;
}

function logout_admin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
