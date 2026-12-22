<?php
/**
 * الصفحة العامة: هيرو تعريفي + معرض الشخصيات (بحث وترتيب يتمان في SQL).
 */
require_once __DIR__ . '/includes/bootstrap.php';

$pdo = db();

/* ---------- البحث والترتيب (GET) ---------- */
$q    = input_str('q', 'get');
$sort = input_str('sort', 'get');

// قائمة بيضاء: لا نضع مدخلات المستخدم داخل ORDER BY أبداً
$sortOptions = [
    'order'    => ['label' => 'حسب الترتيب',      'sql' => 'item_order ASC, id ASC',  'icon' => 'star'],
    'age_asc'  => ['label' => 'العمر: الأصغر أولاً', 'sql' => 'age ASC, item_order ASC, id ASC',  'icon' => 'arrow-up'],
    'age_desc' => ['label' => 'العمر: الأكبر أولاً', 'sql' => 'age DESC, item_order ASC, id ASC', 'icon' => 'arrow-down'],
];
if (!isset($sortOptions[$sort])) {
    $sort = 'order';
}

$where  = '';
$params = [];
if ($q !== '') {
    $where = 'WHERE name LIKE :q';
    $params[':q'] = '%' . addcslashes($q, '%_\\') . '%';
}

$cnt = $pdo->prepare("SELECT COUNT(*) FROM talents $where");
$cnt->execute($params);
$pg = paginate((int) $cnt->fetchColumn(), PER_PAGE);

$stmt = $pdo->prepare("SELECT id, name, age, item_order, image, created_at
                       FROM talents $where ORDER BY {$sortOptions[$sort]['sql']} LIMIT :lim OFFSET :off");
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $pg['per'], PDO::PARAM_INT);
$stmt->bindValue(':off', $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$talents = $stmt->fetchAll();

/* ---------- إحصاءات الهيرو + صور الواجهة (أول 3 حسب الترتيب) ---------- */
$stats  = $pdo->query('SELECT COUNT(*) AS total, COALESCE(AVG(age),0) AS avg_age, COALESCE(MIN(item_order),0) AS first_order FROM talents')->fetch();
$hero   = $pdo->query('SELECT name, image FROM talents ORDER BY item_order ASC, id ASC LIMIT 3')->fetchAll();
$query  = array_filter(['q' => $q, 'sort' => $sort === 'order' ? '' : $sort], fn($v) => $v !== '');

render_head('معرض النجوم الصغار', 'public');
public_nav('gallery');
?>

<section class="hero">
    <div class="container hero-in">
        <div>
            <span class="eyebrow"><?= icon('star', 16) ?> منصة المواهب الصغيرة</span>
            <h1>كل نجمٍ صغيرٍ <span class="grad">يستحق منصّته</span></h1>
            <p>معرضٌ أنيق يجمع ملفات الشخصيات والمواهب الصغيرة بصورها وأعمارها وترتيب ظهورها، تُدار بسهولة وتُعرض بجمال.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="#gallery"><?= icon('grid', 20) ?> تصفّح المعرض</a>
                <a class="btn btn-ghost btn-lg" href="<?= e(url('admin/login.php')) ?>"><?= icon('lock', 20) ?> لوحة الإدارة</a>
            </div>
            <div class="hero-stats">
                <div class="stat-chip"><span class="ico v"><?= icon('users', 22) ?></span><div><strong data-count="<?= (int) $stats['total'] ?>">0</strong><small>شخصية مسجّلة</small></div></div>
                <div class="stat-chip"><span class="ico t"><?= icon('calendar', 22) ?></span><div><strong data-count="<?= e(number_format((float) $stats['avg_age'], 1, '.', '')) ?>" data-dec="1">0</strong><small>متوسط الأعمار</small></div></div>
            </div>
        </div>
        <div class="hero-art" aria-hidden="true">
            <?php foreach ($hero as $i => $h): ?>
                <div class="photo p<?= $i + 1 ?>"><img src="<?= e(image_url($h['image'])) ?>" alt=""></div>
            <?php endforeach; ?>
            <span class="floating-star fs1"><?= icon('star', 34) ?></span>
            <span class="floating-star fs2"><?= icon('star', 26) ?></span>
            <span class="floating-star fs3"><?= icon('star', 22) ?></span>
        </div>
    </div>
</section>

<section class="section" id="gallery">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>معرض النجوم</h2>
                <p><?= (int) $pg['total'] ?> <?= $q !== '' ? 'نتيجة للبحث «' . e($q) . '»' : 'شخصية في المعرض' ?></p>
            </div>
        </div>

        <form class="toolbar" method="get" action="?#gallery">
            <div class="search">
                <?= icon('search', 20) ?>
                <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث عن شخصية بالاسم…" aria-label="بحث بالاسم">
            </div>
            <input type="hidden" name="sort" value="<?= e($sort) ?>">
            <button class="btn btn-primary" type="submit"><?= icon('search', 18) ?> بحث</button>
            <?php if ($q !== ''): ?><a class="btn btn-ghost" href="<?= e('?' . http_build_query(array_filter(['sort' => $sort === 'order' ? '' : $sort])) . '#gallery') ?>">مسح البحث</a><?php endif; ?>
            <div class="segmented" role="group" aria-label="الترتيب">
                <?php foreach ($sortOptions as $key => $opt): ?>
                    <a class="<?= $sort === $key ? 'active' : '' ?>" href="<?= e('?' . http_build_query(array_filter(['q' => $q, 'sort' => $key === 'order' ? '' : $key])) . '#gallery') ?>"><?= icon($opt['icon'], 15) ?> <?= e($opt['label']) ?></a>
                <?php endforeach; ?>
            </div>
        </form>

        <?php if ($talents): ?>
        <div class="cards">
            <?php foreach ($talents as $i => $t):
                $detail = ['name' => $t['name'], 'age' => age_label((int) $t['age']), 'order' => (int) $t['item_order'],
                           'image' => image_url($t['image']), 'date' => fmt_date($t['created_at'])]; ?>
                <button type="button" class="star-card" style="animation-delay: <?= min($i, 11) * 55 ?>ms" data-detail="<?= e(json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" aria-label="عرض ملف <?= e($t['name']) ?>">
                    <div class="frame">
                        <span class="rank"><?= icon('star', 14) ?> <?= (int) $t['item_order'] ?></span>
                        <img src="<?= e(image_url($t['image'])) ?>" alt="صورة <?= e($t['name']) ?>" loading="lazy">
                    </div>
                    <div class="info">
                        <h3><?= e($t['name']) ?></h3>
                        <span class="pill"><?= e(age_label((int) $t['age'])) ?></span>
                    </div>
                    <div class="more"><?= icon('eye', 16) ?> اضغط لعرض الملف</div>
                </button>
            <?php endforeach; ?>
        </div>
        <div class="pager-wrap"><?= pagination_html($pg, $query, '#gallery') ?></div>
        <?php else: ?>
        <div class="empty-state">
            <div class="big"><?= icon('search', 38) ?></div>
            <h3><?= $q !== '' ? 'لا توجد نتائج مطابقة' : 'المعرض فارغ حالياً' ?></h3>
            <p><?= $q !== '' ? 'جرّب كتابة جزء آخر من الاسم.' : 'لم تُضف أي شخصية بعد.' ?></p>
            <?php if ($q !== ''): ?><a class="btn btn-primary" href="<?= e(url('index.php#gallery')) ?>">عرض كل الشخصيات</a><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="about" id="about">
    <div class="container">
        <div class="section-head"><div><h2>لماذا LITTLE STARS؟</h2><p>منصة بسيطة في الاستخدام، قوية في الإدارة</p></div></div>
        <div class="about-grid">
            <div class="about-card"><span class="ico" style="background:var(--violet-soft);color:var(--violet-600)"><?= icon('upload', 26) ?></span><h3>ملفات تعريفية كاملة</h3><p>اسم وعمر وصورة ورقم ترتيب لكل شخصية، تُخزَّن بأمان في قاعدة البيانات.</p></div>
            <div class="about-card"><span class="ico" style="background:var(--teal-soft);color:var(--teal-600)"><?= icon('star', 26) ?></span><h3>ترتيب تحكّم به أنت</h3><p>يظهر المعرض تصاعدياً حسب رقم الترتيب عبر ORDER BY، ويمكن تغييره بضغطة.</p></div>
            <div class="about-card"><span class="ico" style="background:var(--gold-soft);color:var(--gold-600)"><?= icon('shield', 26) ?></span><h3>رفع آمن للصور</h3><p>تحقق من النوع الحقيقي والحجم، وأسماء فريدة، ومنع أي ملف تنفيذي.</p></div>
        </div>
    </div>
</section>

<footer class="footer"><div class="container">صُنع بحب لأجل النجوم الصغار <b>★</b> <?= e(APP_NAME) ?> © <?= date('Y') ?></div></footer>

<div class="modal" id="detailModal" aria-hidden="true">
    <div class="modal-backdrop" data-modal-close></div>
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-label="تفاصيل الشخصية">
        <button class="icon-btn modal-close" type="button" data-modal-close aria-label="إغلاق"><?= icon('x', 20) ?></button>
        <div class="detail">
            <div class="detail-photo"><img id="dImg" src="" alt=""></div>
            <div class="detail-body">
                <h3 id="dName"></h3>
                <div class="detail-meta">
                    <span class="pill" id="dAge"></span>
                    <span class="pill gold"><?= icon('star', 14) ?> الترتيب <b id="dOrder"></b></span>
                </div>
                <small>أُضيف بتاريخ <span id="dDate"></span></small>
            </div>
        </div>
    </div>
</div>

<?php render_foot(); ?>
