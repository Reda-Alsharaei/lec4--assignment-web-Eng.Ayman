<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
require_post();

$pdo = db();
$id  = input_int('id') ?? 0;

$stmt = $pdo->prepare('SELECT id, name, image FROM talents WHERE id = :id');
$stmt->execute([':id' => $id]);
$talent = $stmt->fetch();

if (!$talent) {
    flash('error', 'الشخصية غير موجودة أو حُذفت مسبقاً.');
    redirect_back('admin/manage.php');
}

try {
    $del = $pdo->prepare('DELETE FROM talents WHERE id = :id');
    $del->execute([':id' => $id]);
    // نحذف الصورة من uploads فقط بعد التأكد من نجاح حذف السجل
    if ($del->rowCount() === 1) {
        delete_image($talent['image']);
        flash('success', 'تم حذف «' . $talent['name'] . '» وصورتها.');
    }
} catch (PDOException $e) {
    flash('error', 'تعذّر حذف الشخصية، حاول مرة أخرى.');
}
redirect_back('admin/manage.php');
