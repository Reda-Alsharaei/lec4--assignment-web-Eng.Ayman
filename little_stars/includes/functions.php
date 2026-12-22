<?php
/**
 * دوال مساعدة: الإخراج الآمن، الرسائل، CSRF، التحقق، رفع الصور، الترقيم.
 */
declare(strict_types=1);

/* ---------- الإخراج والروابط ---------- */

/** تهريب النص قبل عرضه (htmlspecialchars) */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** عودة آمنة لصفحة داخلية (تمنع Open Redirect) */
function redirect_back(string $fallback): never
{
    $target = $_POST['_back'] ?? '';
    if (is_string($target) && preg_match('#^(admin/)?[a-z_]*\.php(\?[A-Za-z0-9_=&%.+\-]*)?$#', $target)) {
        redirect($target);
    }
    redirect($fallback);
}

function back_field(): string
{
    $path = ltrim(substr((string) ($_SERVER['REQUEST_URI'] ?? ''), strlen(BASE_URL)), '/');
    return '<input type="hidden" name="_back" value="' . e($path) . '">';
}

/* ---------- الرسائل (Flash) ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/** حفظ المدخلات القديمة لإعادة عرضها بعد خطأ التحقق */
function remember_old(array $data): void
{
    unset($data['_csrf'], $data['password']);
    $_SESSION['old'] = $data;
}

function old(string $key, mixed $default = ''): mixed
{
    static $old = null;
    if ($old === null) {
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
    }
    return $old[$key] ?? $default;
}

function fail_with(array $errors, string $backTo): never
{
    foreach ($errors as $err) {
        flash('error', $err);
    }
    remember_old($_POST);
    redirect_back($backTo);
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method Not Allowed');
    }
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(419);
        exit('انتهت صلاحية الجلسة أو الطلب غير صالح. ارجع للصفحة السابقة وحدّثها.');
    }
}

/* ---------- قراءة المدخلات ---------- */

function input_str(string $key, string $source = 'post'): string
{
    $v = ($source === 'get' ? $_GET : $_POST)[$key] ?? '';
    return is_string($v) ? trim(preg_replace('/\s+/u', ' ', $v) ?? '') : '';
}

/** عدد صحيح أو null إن لم تكن القيمة رقماً صحيحاً صالحاً */
function input_int(string $key, string $source = 'post'): ?int
{
    $v = ($source === 'get' ? $_GET : $_POST)[$key] ?? null;
    if (!is_string($v)) {
        return null;
    }
    $v = trim($v);
    return preg_match('/^-?\d{1,9}$/', $v) ? (int) $v : null;
}

function str_len(string $s): int
{
    return mb_strlen($s, 'UTF-8');
}

/* ---------- نصوص عربية: العمر ---------- */

function age_label(int $age): string
{
    return match (true) {
        $age === 1 => 'سنة واحدة',
        $age === 2 => 'سنتان',
        $age >= 3 && $age <= 10 => $age . ' سنوات',
        default => $age . ' سنة',
    };
}

function initials(string $name): string
{
    return $name === '' ? '★' : mb_substr(trim($name), 0, 1, 'UTF-8');
}

function fmt_date(?string $date, bool $time = false): string
{
    $ts = $date ? strtotime($date) : false;
    // علامتا عزل الاتجاه تمنعان انقلاب التاريخ داخل النص العربي
    return $ts ? "\u{2066}" . date($time ? 'Y-m-d H:i' : 'Y-m-d', $ts) . "\u{2069}" : '—';
}

/** عبارة "منذ ..." بالعربية */
function time_ago(?string $date): string
{
    $ts = $date ? strtotime($date) : false;
    if (!$ts) {
        return '—';
    }
    $d = max(0, time() - $ts);
    return match (true) {
        $d < 3600   => 'منذ دقائق',
        $d < 86400  => 'منذ ' . (int) floor($d / 3600) . ' ساعة',
        $d < 172800 => 'أمس',
        $d < 2592000 => 'منذ ' . (int) floor($d / 86400) . ' أيام',
        default     => fmt_date($date),
    };
}

/* ---------- الصور ---------- */

/**
 * التحقق من الصورة المرفوعة وحفظها باسم فريد.
 * @return array{0:?string,1:?string} [اسم الملف, رسالة الخطأ]
 */
function upload_image(array $file): array
{
    $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($code === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        return [null, 'حجم الصورة أكبر من الحد المسموح (3 ميجابايت).'];
    }
    if ($code === UPLOAD_ERR_PARTIAL) {
        return [null, 'لم يكتمل رفع الصورة، حاول مرة أخرى.'];
    }
    if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'تعذّر رفع الصورة، حاول مرة أخرى.'];
    }
    if ($file['size'] > MAX_UPLOAD) {
        return [null, 'حجم الصورة أكبر من الحد المسموح (3 ميجابايت).'];
    }

    // 1) النوع الحقيقي من محتوى الملف وليس من اسمه
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $info = @getimagesize($file['tmp_name']);
    if (!isset(ALLOWED_IMAGES[$mime]) || $info === false) {
        return [null, 'الملف ليس صورة مسموحة. الصيغ المتاحة: JPG, PNG, WEBP, GIF.'];
    }
    if ($info[0] > 6000 || $info[1] > 6000 || $info[0] < 50 || $info[1] < 50) {
        return [null, 'أبعاد الصورة غير مناسبة (من 50 إلى 6000 بكسل).'];
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        return [null, 'مجلد الرفع غير متاح.'];
    }

    // 2) اسم فريد وامتداد من النوع الحقيقي (لا نستخدم اسم المستخدم أبداً)
    $ext  = ALLOWED_IMAGES[$mime];
    $name = 'star_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = UPLOAD_DIR . $name;

    // 3) إعادة ترميز الصورة: تُسقط أي كود مخفي داخل الملف
    if (function_exists('imagecreatefromstring')) {
        $img = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
        if ($img === false) {
            return [null, 'الملف المرفوع ليس صورة سليمة.'];
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $ok = match ($ext) {
            'jpg'   => imagejpeg($img, $dest, 90),
            'png'   => imagepng($img, $dest, 6),
            'webp'  => function_exists('imagewebp') ? imagewebp($img, $dest, 90) : false,
            default => imagegif($img, $dest),
        };
        imagedestroy($img);
        if (!$ok) {
            @unlink($dest);
            return [null, 'تعذّرت معالجة الصورة. جرّب صيغة JPG أو PNG.'];
        }
    } elseif (!move_uploaded_file($file['tmp_name'], $dest)) {
        return [null, 'تعذّر حفظ الصورة على الخادم.'];
    }
    return [$name, null];
}

/** حذف ملف صورة من uploads (مع التحقق من الاسم) */
function delete_image(?string $name): bool
{
    if ($name && preg_match('/^[A-Za-z0-9_.\-]+$/', $name)) {
        $path = UPLOAD_DIR . $name;
        if (is_file($path)) {
            return @unlink($path);
        }
    }
    return false;
}

function image_url(?string $name): string
{
    return ($name && is_file(UPLOAD_DIR . $name)) ? url('uploads/' . rawurlencode($name)) : url('assets/images/placeholder.svg');
}

/* ---------- الترقيم ---------- */

function paginate(int $total, int $perPage): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min(max(1, input_int('page', 'get') ?? 1), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per' => $perPage, 'total' => $total];
}

function pagination_html(array $p, array $query = [], string $fragment = ''): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    unset($query['page']);
    $link = fn(int $n): string => '?' . http_build_query($query + ['page' => $n]) . $fragment;
    $html = '<nav class="pagination" aria-label="الصفحات">';
    if ($p['page'] > 1) {
        $html .= '<a class="page-link" href="' . e($link($p['page'] - 1)) . '">السابق</a>';
    }
    for ($i = 1; $i <= $p['pages']; $i++) {
        $html .= '<a class="page-link' . ($i === $p['page'] ? ' active' : '') . '" href="' . e($link($i)) . '">' . $i . '</a>';
    }
    if ($p['page'] < $p['pages']) {
        $html .= '<a class="page-link" href="' . e($link($p['page'] + 1)) . '">التالي</a>';
    }
    return $html . '</nav>';
}

/** تحقق مشترك من بيانات الشخصية. يعيد [بيانات منظّفة, أخطاء] */
function validate_talent(): array
{
    $name  = input_str('name');
    $age   = input_int('age');
    $order = input_int('item_order');
    $errors = [];

    if ($name === '' || str_len($name) < 2 || str_len($name) > 80) {
        $errors[] = 'الاسم مطلوب (من حرفين إلى 80 حرفاً).';
    } elseif (!preg_match('/^[\p{L}\p{M}\s\'\-\.]+$/u', $name)) {
        $errors[] = 'الاسم يجب أن يحتوي على حروف فقط.';
    }
    if ($age === null || $age < MIN_AGE || $age > MAX_AGE) {
        $errors[] = 'العمر يجب أن يكون رقماً صحيحاً بين ' . MIN_AGE . ' و' . MAX_AGE . '.';
    }
    if ($order === null || $order < 1 || $order > 9999) {
        $errors[] = 'رقم الترتيب يجب أن يكون رقماً صحيحاً بين 1 و9999.';
    }
    return [['name' => $name, 'age' => (int) $age, 'item_order' => (int) $order], $errors];
}
