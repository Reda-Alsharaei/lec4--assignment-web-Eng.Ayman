<?php
/** لوحة التحكم: إحصاءات حية من قاعدة البيانات */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();

$s = $pdo->query('SELECT COUNT(*) AS total, COALESCE(AVG(age),0) AS avg_age, COALESCE(MAX(item_order),0) AS max_order FROM talents')->fetch();
$youngest = $pdo->query('SELECT name, age FROM talents ORDER BY age ASC, id ASC LIMIT 1')->fetch();
$oldest   = $pdo->query('SELECT name, age FROM talents ORDER BY age DESC, id ASC LIMIT 1')->fetch();
$latest   = $pdo->query('SELECT id, name, age, item_order, image, created_at FROM talents ORDER BY created_at DESC, id DESC LIMIT 5')->fetchAll();
$week     = (int) $pdo->query('SELECT COUNT(*) FROM talents WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)')->fetchColumn();

// توزيع الأعمار (نملأ الأعمار الفارغة بحلقة ليبقى الرسم متصلاً)
$byAge = array_column($pdo->query('SELECT age, COUNT(*) AS c FROM talents GROUP BY age')->fetchAll(), 'c', 'age');
$ages = [];
if ($byAge) {
    for ($a = min(array_keys($byAge)); $a <= max(array_keys($byAge)); $a++) {
        $ages[$a] = (int) ($byAge[$a] ?? 0);
    }
}
$maxCount = $ages ? max($ages) : 1;

render_head('لوحة التحكم');
admin_nav('dashboard');
?>
<main class="container">
    <div class="page-title">
        <div><h1>مرحباً، <?= e(explode(' ', current_admin()['full_name'])[0]) ?> 👋</h1><p>نظرة سريعة على نجومك الصغار</p></div>
        <a class="btn btn-primary btn-lg" href="<?= e(url('admin/add.php')) ?>"><?= icon('plus', 20) ?> إضافة شخصية</a>
    </div>

    <section class="grid grid-4">
        <article class="card stat-card"><span class="ico v"><?= icon('users', 26) ?></span><div><small>عدد الملفات المسجلة</small><strong data-count="<?= (int) $s['total'] ?>">0</strong><em>+<?= $week ?> هذا الأسبوع</em></div></article>
        <article class="card stat-card"><span class="ico t"><?= icon('calendar', 26) ?></span><div><small>متوسط الأعمار</small><strong data-count="<?= e(number_format((float) $s['avg_age'], 1, '.', '')) ?>" data-dec="1">0</strong><em>سنة</em></div></article>
        <article class="card stat-card"><span class="ico g"><?= icon('star', 26) ?></span><div><small>الأصغر سناً</small><strong style="font-size:20px"><?= e($youngest['name'] ?? '—') ?></strong><em><?= $youngest ? e(age_label((int) $youngest['age'])) : '' ?></em></div></article>
        <article class="card stat-card"><span class="ico r"><?= icon('trend', 26) ?></span><div><small>الأكبر سناً</small><strong style="font-size:20px"><?= e($oldest['name'] ?? '—') ?></strong><em><?= $oldest ? e(age_label((int) $oldest['age'])) : '' ?></em></div></article>
    </section>

    <section class="grid grid-main mt">
        <div class="card">
            <div class="card-head"><h2>آخر الملفات المضافة</h2><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/manage.php?sort=newest')) ?>">عرض الكل</a></div>
            <?php foreach ($latest as $t): ?>
                <div class="list-item">
                    <img class="thumb" src="<?= e(image_url($t['image'])) ?>" alt="">
                    <div class="grow"><strong><?= e($t['name']) ?></strong><small><?= e(age_label((int) $t['age'])) ?> • <?= e(time_ago($t['created_at'])) ?></small></div>
                    <span class="order-badge">#<?= (int) $t['item_order'] ?></span>
                    <a class="icon-btn" href="<?= e(url('admin/edit.php?id=' . (int) $t['id'])) ?>" title="تعديل"><?= icon('edit', 18) ?></a>
                </div>
            <?php endforeach; ?>
            <?php if (!$latest): ?><div class="card-pad" style="text-align:center;color:var(--muted)">لا توجد ملفات بعد.</div><?php endif; ?>
        </div>

        <div class="grid" style="align-content:start">
            <div class="card">
                <div class="card-head"><h2>توزيع الأعمار</h2></div>
                <?php if ($ages): ?>
                <div class="bars">
                    <?php foreach ($ages as $age => $c): ?>
                        <div class="bar-col" title="<?= e($c . ' بعمر ' . $age) ?>"><span><?= $c ?: '' ?></span><div class="bar" style="height: <?= $c ? max(8, round($c / $maxCount * 100)) : 2 ?>%"></div><small><?= $age ?></small></div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?><div class="card-pad" style="text-align:center;color:var(--muted)">لا توجد بيانات.</div><?php endif; ?>
            </div>
            <div class="card">
                <div class="card-head"><h2>إجراءات سريعة</h2></div>
                <div class="quick">
                    <a href="<?= e(url('admin/add.php')) ?>"><span class="ico ico v"><?= icon('plus', 22) ?></span>إضافة شخصية</a>
                    <a href="<?= e(url('admin/manage.php')) ?>"><span class="ico ico t"><?= icon('users', 22) ?></span>إدارة الملفات</a>
                    <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener"><span class="ico ico g"><?= icon('grid', 22) ?></span>فتح المعرض</a>
                    <a href="<?= e(url('admin/manage.php?sort=order')) ?>"><span class="ico ico r"><?= icon('star', 22) ?></span>ترتيب الظهور</a>
                </div>
            </div>
        </div>
    </section>
</main>
<?php render_foot(); ?>
