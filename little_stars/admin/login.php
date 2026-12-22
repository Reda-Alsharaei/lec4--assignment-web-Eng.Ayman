<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (current_admin()) {
    redirect('admin/index.php');
}

$error    = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $username = input_str('username');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if ($username === '' || $password === '') {
        $error = 'أدخل اسم المستخدم وكلمة المرور.';
    } else {
        $error = attempt_login($username, $password);
        if ($error === null) {
            flash('success', 'أهلاً بك في لوحة الإدارة!');
            redirect('admin/index.php');
        }
    }
}

render_head('دخول المسؤول', 'public');
public_nav('');
?>
<main class="login-wrap">
    <div class="card login-card">
        <div class="badge-star"><?= icon('star', 36) ?></div>
        <h1>دخول المسؤول</h1>
        <p class="sub">سجّل دخولك لإدارة ملفات النجوم الصغار</p>

        <?php if ($error): ?>
            <div class="alert-error" role="alert"><?= icon('alert', 18) ?><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin/login.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label for="username">اسم المستخدم</label>
                <input class="input" id="username" name="username" value="<?= e($username) ?>" required autofocus autocomplete="username">
            </div>
            <div class="field">
                <label for="password">كلمة المرور</label>
                <input class="input" id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <button class="btn btn-primary btn-lg" style="width:100%" type="submit"><?= icon('lock', 20) ?> دخول</button>
        </form>

        <div class="demo-box">
            حساب تجريبي: <b>admin</b> / <b>Stars@123</b>
            <br><button type="button" class="btn btn-gold btn-sm" id="fillDemo">تعبئة تلقائية</button>
        </div>
    </div>
</main>
<script>
    document.getElementById('fillDemo').addEventListener('click', function () {
        document.getElementById('username').value = 'admin';
        document.getElementById('password').value = 'Stars@123';
        document.getElementById('password').focus();
    });
</script>
<?php render_foot(); ?>
