<?php
/**
 * القوالب المشتركة: رأس الصفحة، شريط التنقل (عام/إدارة)، وتذييل الصفحة.
 */
declare(strict_types=1);

function asset(string $file): string
{
    $path = ROOT_PATH . '/' . $file;
    return url($file) . '?v=' . (is_file($path) ? filemtime($path) : 1);
}

/** بداية الصفحة: <head> + فتح <body> */
function render_head(string $title, string $bodyClass = ''): void
{
    ?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
    <link rel="icon" href="<?= e(url('assets/images/favicon.svg')) ?>" type="image/svg+xml">
    <!-- الخط يُحمَّل عند توفر الإنترنت فقط؛ وإلا يُستخدم خط النظام تلقائياً -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap">
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="bg-blobs" aria-hidden="true"><i></i><i></i><i></i></div>
<?php
}

function brand_html(): string
{
    return '<a class="brand" href="' . e(url('index.php')) . '"><span class="brand-mark">' . icon('star', 20)
         . '</span><span class="brand-text"><strong>LITTLE STARS</strong><small>نجومنا الصغار</small></span></a>';
}

/** شريط التنقل العام */
function public_nav(string $active = 'gallery'): void
{
    $admin = current_admin();
    ?>
<header class="navbar">
    <div class="container navbar-in">
        <?= brand_html() ?>
        <nav class="nav-links" id="navLinks" aria-label="التنقل">
            <a href="<?= e(url('index.php')) ?>" class="<?= $active === 'gallery' ? 'active' : '' ?>"><?= icon('grid', 18) ?> المعرض</a>
            <a href="<?= e(url('index.php#about')) ?>"><?= icon('info', 18) ?> عن المنصة</a>
            <?php if ($admin): ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url('admin/index.php')) ?>"><?= icon('dashboard', 18) ?> لوحة الإدارة</a>
            <?php else: ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url('admin/login.php')) ?>"><?= icon('lock', 18) ?> دخول المسؤول</a>
            <?php endif; ?>
        </nav>
        <button class="icon-btn nav-toggle" type="button" data-nav-toggle aria-label="القائمة"><?= icon('menu', 22) ?></button>
    </div>
</header>
<?php
}

/** شريط التنقل الخاص بالإدارة */
function admin_nav(string $active): void
{
    $admin = current_admin();
    $items = [
        'dashboard' => ['لوحة التحكم', 'dashboard', 'admin/index.php'],
        'manage'    => ['إدارة الملفات', 'users', 'admin/manage.php'],
        'add'       => ['إضافة شخصية', 'plus', 'admin/add.php'],
    ];
    ?>
<header class="navbar admin-bar">
    <div class="container navbar-in">
        <?= brand_html() ?>
        <nav class="nav-links" id="navLinks" aria-label="التنقل">
            <?php foreach ($items as $key => [$label, $ico, $href]): ?>
                <a href="<?= e(url($href)) ?>" class="<?= $active === $key ? 'active' : '' ?>"><?= icon($ico, 18) ?> <?= e($label) ?></a>
            <?php endforeach; ?>
            <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener"><?= icon('external', 18) ?> المعرض</a>
        </nav>
        <div class="nav-user">
            <span class="avatar"><?= e(initials($admin['full_name'] ?? '')) ?></span>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/logout.php')) ?>"><?= icon('logout', 16) ?> خروج</a>
        </div>
        <button class="icon-btn nav-toggle" type="button" data-nav-toggle aria-label="القائمة"><?= icon('menu', 22) ?></button>
    </div>
</header>
<?php
}

/** نهاية الصفحة: نافذة التأكيد + التنبيهات + السكربتات */
function render_foot(array $extraJs = []): void
{
    ?>
<div class="modal" id="confirmModal" aria-hidden="true">
    <div class="modal-backdrop" data-modal-close></div>
    <div class="modal-dialog modal-sm" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
        <div class="confirm-body">
            <span class="confirm-icon"><?= icon('trash', 28) ?></span>
            <h3 id="confirmTitle">تأكيد الحذف</h3>
            <p id="confirmText">هل أنت متأكد؟</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-modal-close>تراجع</button>
            <button type="button" class="btn btn-danger" id="confirmOk">نعم، احذف</button>
        </div>
    </div>
</div>
<div class="toast-stack" id="toastStack" aria-live="polite"></div>
<script>
    window.LS = { flashes: <?= json_encode(pull_flashes(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> };
</script>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
<?php foreach ($extraJs as $js): ?><script src="<?= e(asset($js)) ?>"></script><?php endforeach; ?>
</body>
</html>
<?php
}

/** نموذج الإضافة/التعديل المشترك */
function render_talent_form(string $action, ?array $t = null): void
{
    $isEdit = $t !== null;
    $next   = (int) db()->query('SELECT COALESCE(MAX(item_order),0)+1 FROM talents')->fetchColumn();
    $name   = old('name', $t['name'] ?? '');
    $age    = old('age', $t['age'] ?? '');
    $order  = old('item_order', $t['item_order'] ?? $next);
    ?>
<form class="card form-card" method="post" action="<?= e(url($action)) ?>" enctype="multipart/form-data" id="talentForm" novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><?php endif; ?>
    <div class="form-layout">
        <div class="form-photo">
            <span class="label"><?= $isEdit ? 'الصورة الشخصية' : 'الصورة الشخصية <b class="req">*</b>' ?></span>
            <label class="dropzone" id="dropzone" for="image">
                <img id="imgPreview" alt="معاينة الصورة" src="<?= $isEdit ? e(image_url($t['image'])) : '' ?>" <?= $isEdit ? '' : 'hidden' ?>>
                <span class="dz-empty" id="dzEmpty" <?= $isEdit ? 'hidden' : '' ?>>
                    <span class="dz-icon"><?= icon('upload', 28) ?></span>
                    <strong>اسحب الصورة هنا أو اضغط للاختيار</strong>
                    <small>JPG, PNG, WEBP, GIF — حتى 3 ميجابايت</small>
                </span>
                <span class="dz-badge" id="dzBadge" <?= $isEdit ? '' : 'hidden' ?>><?= icon('refresh', 14) ?> <span id="dzBadgeText"><?= $isEdit ? 'الصورة الحالية — اضغط للاستبدال' : '' ?></span></span>
            </label>
            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif" <?= $isEdit ? '' : 'required' ?> data-current="<?= $isEdit ? '1' : '0' ?>">
        </div>

        <div class="form-fields">
            <div class="field">
                <label for="name">اسم الشخصية <b class="req">*</b></label>
                <input class="input" id="name" name="name" maxlength="80" required value="<?= e($name) ?>" placeholder="مثال: لينا القحطاني">
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="age">العمر <b class="req">*</b></label>
                    <input class="input" id="age" name="age" type="number" min="<?= MIN_AGE ?>" max="<?= MAX_AGE ?>" step="1" required value="<?= e($age) ?>" placeholder="<?= MIN_AGE ?> – <?= MAX_AGE ?>">
                    <span class="hint">من <?= MIN_AGE ?> إلى <?= MAX_AGE ?> سنة</span>
                </div>
                <div class="field">
                    <label for="item_order">رقم الترتيب <b class="req">*</b></label>
                    <input class="input" id="item_order" name="item_order" type="number" min="1" max="9999" step="1" required value="<?= e($order) ?>">
                    <span class="hint">الأصغر يظهر أولاً في المعرض</span>
                </div>
            </div>

            <div class="live-card" aria-hidden="true">
                <span class="label">هكذا ستظهر البطاقة</span>
                <div class="mini-card">
                    <span class="mini-rank"><?= icon('star', 14) ?> <b id="lcOrder"><?= e($order) ?></b></span>
                    <strong id="lcName"><?= e($name ?: 'اسم الشخصية') ?></strong>
                    <span class="pill" id="lcAge"><?= $age !== '' ? e(age_label((int) $age)) : 'العمر' ?></span>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary btn-lg" type="submit"><?= icon('check', 20) ?> <?= $isEdit ? 'حفظ التعديلات' : 'حفظ الملف' ?></button>
                <a class="btn btn-ghost btn-lg" href="<?= e(url('admin/manage.php')) ?>">إلغاء</a>
            </div>
        </div>
    </div>
</form>
<?php
}
