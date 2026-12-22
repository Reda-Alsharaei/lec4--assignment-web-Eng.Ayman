<?php
/** إدارة الملفات: بحث، ترتيب، تغيير موضع الظهور، تعديل، حذف */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo  = db();
$q    = input_str('q', 'get');
$sort = input_str('sort', 'get');

$sorts = [   // قائمة بيضاء لعبارات ORDER BY
    'order'    => ['حسب الترتيب', 'item_order ASC, id ASC'],
    'age_asc'  => ['العمر ↑', 'age ASC, item_order ASC, id ASC'],
    'age_desc' => ['العمر ↓', 'age DESC, item_order ASC, id ASC'],
    'newest'   => ['الأحدث', 'created_at DESC, id DESC'],
];
if (!isset($sorts[$sort])) {
    $sort = 'order';
}

$where = '';
$params = [];
if ($q !== '') {
    $where = 'WHERE name LIKE :q';
    $params[':q'] = '%' . addcslashes($q, '%_\\') . '%';
}
$cnt = $pdo->prepare("SELECT COUNT(*) FROM talents $where");
$cnt->execute($params);
$pg = paginate((int) $cnt->fetchColumn(), ADMIN_PER_PAGE);

$stmt = $pdo->prepare("SELECT * FROM talents $where ORDER BY {$sorts[$sort][1]} LIMIT :lim OFFSET :off");
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $pg['per'], PDO::PARAM_INT);
$stmt->bindValue(':off', $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$rows  = $stmt->fetchAll();
$query = array_filter(['q' => $q, 'sort' => $sort === 'order' ? '' : $sort], fn($v) => $v !== '');
$canMove = $sort === 'order' && $q === '';   // أزرار الرفع/الخفض منطقية فقط مع الترتيب الأصلي

render_head('إدارة الملفات');
admin_nav('manage');
?>
<main class="container">
    <div class="page-title">
        <div><h1>إدارة الملفات</h1><p><?= (int) $pg['total'] ?> ملف • استخدم الأسهم لتغيير ترتيب الظهور في المعرض</p></div>
        <a class="btn btn-primary btn-lg" href="<?= e(url('admin/add.php')) ?>"><?= icon('plus', 20) ?> إضافة شخصية</a>
    </div>

    <div class="card">
        <form class="toolbar-flat" method="get" action="">
            <div class="search" style="max-width:360px">
                <?= icon('search', 20) ?>
                <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث بالاسم…">
            </div>
            <select class="select" name="sort" style="width:auto" onchange="this.form.submit()" aria-label="الترتيب">
                <?php foreach ($sorts as $key => [$label]): ?><option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">بحث</button>
            <?php if ($query): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/manage.php')) ?>">مسح</a><?php endif; ?>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>الشخصية</th><th>العمر</th><th>الترتيب</th><th>تاريخ الإضافة</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($rows as $i => $t):
                    $isFirst = $pg['page'] === 1 && $i === 0;
                    $isLast  = $pg['page'] === $pg['pages'] && $i === count($rows) - 1; ?>
                    <tr>
                        <td><div class="cell-person"><img class="thumb" src="<?= e(image_url($t['image'])) ?>" alt=""><div><strong><?= e($t['name']) ?></strong><small>ID: <?= (int) $t['id'] ?></small></div></div></td>
                        <td><span class="pill"><?= e(age_label((int) $t['age'])) ?></span></td>
                        <td><span class="order-badge"><?= (int) $t['item_order'] ?></span></td>
                        <td><?= e(fmt_date($t['created_at'], true)) ?></td>
                        <td>
                            <div class="row-actions">
                                <?php foreach ([['up', 'رفع للأعلى', 'arrow-up', $isFirst], ['down', 'خفض للأسفل', 'arrow-down', $isLast]] as [$dir, $title, $ico, $disabled]): ?>
                                <form method="post" action="<?= e(url('admin/move.php')) ?>">
                                    <?= csrf_field() ?><?= back_field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="dir" value="<?= $dir ?>">
                                    <button class="icon-btn <?= $dir ?>" type="submit" title="<?= $title ?>" <?= (!$canMove || $disabled) ? 'disabled' : '' ?>><?= icon($ico, 18) ?></button>
                                </form>
                                <?php endforeach; ?>
                                <a class="icon-btn" href="<?= e(url('admin/edit.php?id=' . (int) $t['id'])) ?>" title="تعديل"><?= icon('edit', 18) ?></a>
                                <form method="post" action="<?= e(url('admin/delete.php')) ?>" class="js-confirm" data-confirm-title="حذف الشخصية" data-confirm-text="سيتم حذف «<?= e($t['name']) ?>» وصورتها نهائياً. هل أنت متأكد؟">
                                    <?= csrf_field() ?><?= back_field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                    <button class="icon-btn del" type="submit" title="حذف"><?= icon('trash', 18) ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?><tr><td colspan="5" style="text-align:center;padding:48px;color:var(--muted)">لا توجد ملفات مطابقة.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-foot">
            <span><?= $canMove ? 'أزرار الأسهم تعدّل رقم الترتيب وتُعيد ترقيم القائمة 1..ن' : 'أزرار الترتيب متاحة عند اختيار «حسب الترتيب» بدون بحث' ?></span>
            <?= pagination_html($pg, $query) ?>
        </div>
    </div>
</main>
<?php render_foot(); ?>
