<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    [$data, $errors] = validate_talent();

    $image = null;
    if (!$errors) {
        [$image, $imgError] = upload_image($_FILES['image'] ?? []);
        if ($imgError) {
            $errors[] = $imgError;
        } elseif ($image === null) {
            $errors[] = 'اختر صورة للشخصية.';
        }
    }
    if ($errors) {
        fail_with($errors, 'admin/add.php');
    }

    try {
        db()->prepare('INSERT INTO talents (name, age, item_order, image) VALUES (:n, :a, :o, :i)')
            ->execute([':n' => $data['name'], ':a' => $data['age'], ':o' => $data['item_order'], ':i' => $image]);
    } catch (PDOException $e) {
        delete_image($image);                // لا نترك صورة يتيمة إن فشل الحفظ
        fail_with(['تعذّر حفظ الملف، حاول مرة أخرى.'], 'admin/add.php');
    }
    flash('success', 'تمت إضافة «' . $data['name'] . '» إلى المعرض بنجاح.');
    redirect('admin/manage.php');
}

render_head('إضافة شخصية');
admin_nav('add');
?>
<main class="container">
    <div class="page-title"><div><h1>إضافة شخصية جديدة</h1><p>املأ البيانات وارفع الصورة، وستظهر مباشرة في المعرض</p></div></div>
    <?php render_talent_form('admin/add.php'); ?>
</main>
<?php render_foot(); ?>
