<?php
/** تحريك شخصية خطوة للأعلى/الأسفل في ترتيب الظهور */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
require_post();

$pdo = db();
$id  = input_int('id') ?? 0;
$dir = input_str('dir');

if (!in_array($dir, ['up', 'down'], true)) {
    flash('error', 'اتجاه الحركة غير صالح.');
    redirect_back('admin/manage.php');
}

try {
    $pdo->beginTransaction();

    // نعيد ترقيم القائمة 1..ن (يحل تعارض الأرقام المتكررة) ثم نبدّل الجارين
    $ids = $pdo->query('SELECT id FROM talents ORDER BY item_order ASC, id ASC FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
    $pos = array_search((string) $id, array_map('strval', $ids), true);
    if ($pos === false) {
        throw new RuntimeException('الشخصية غير موجودة.');
    }
    $target = $dir === 'up' ? $pos - 1 : $pos + 1;
    if ($target >= 0 && $target < count($ids)) {
        [$ids[$pos], $ids[$target]] = [$ids[$target], $ids[$pos]];
    }
    $upd = $pdo->prepare('UPDATE talents SET item_order = :o WHERE id = :id');
    foreach ($ids as $i => $rowId) {
        $upd->execute([':o' => $i + 1, ':id' => $rowId]);
    }
    $pdo->commit();
    flash('success', 'تم تحديث ترتيب الظهور.');
} catch (RuntimeException $e) {
    $pdo->rollBack();
    flash('error', $e->getMessage());
} catch (PDOException $e) {
    $pdo->rollBack();
    flash('error', 'تعذّر تغيير الترتيب.');
}
redirect_back('admin/manage.php');
