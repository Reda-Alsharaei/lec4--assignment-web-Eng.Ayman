<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();
$id  = input_int('id', $_SERVER['REQUEST_METHOD'] === 'POST' ? 'post' : 'get');

$stmt = $pdo->prepare('SELECT * FROM talents WHERE id = :id');
$stmt->execute([':id' => $id ?? 0]);
$talent = $stmt->fetch();
if (!$talent) {
    flash('error', 'الشخصية المطلوبة غير موجودة.');
    redirect('admin/manage.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    [$data, $errors] = validate_talent();

    $newImage = null;
    if (!$errors) {
        [$newImage, $imgError] = upload_image($_FILES['image'] ?? []);   // اختيارية في التعديل
        if ($imgError) {
            $errors[] = $imgError;
        }
    }
    if ($errors) {
        fail_with($errors, 'admin/edit.php?id=' . $id);
    }

    try {
        $pdo->prepare('UPDATE talents SET name = :n, age = :a, item_order = :o, image = :i WHERE id = :id')
            ->execute([':n' => $data['name'], ':a' => $data['age'], ':o' => $data['item_order'],
                       ':i' => $newImage ?? $talent['image'], ':id' => $id]);
    } catch (PDOException $e) {
        delete_image($newImage);
        fail_with(['تعذّر حفظ التعديلات، حاول مرة أخرى.'], 'admin/edit.php?id=' . $id);
    }
    if ($newImage !== null) {
        delete_image($talent['image']);      // نحذف الصورة القديمة بعد نجاح التحديث فقط
    }
    flash('success', 'تم تحديث ملف «' . $data['name'] . '»' . ($newImage ? ' واستبدال صورته.' : '.'));
    redirect('admin/manage.php');
}

render_head('تعديل شخصية');
admin_nav('manage');
?>
<main class="container">
    <div class="page-title"><div><h1>تعديل: <?= e($talent['name']) ?></h1><p>عدّل البيانات، أو اضغط على الصورة لاستبدالها</p></div></div>
    <?php render_talent_form('admin/edit.php?id=' . (int) $talent['id'], $talent); ?>
</main>
<?php render_foot(); ?>
