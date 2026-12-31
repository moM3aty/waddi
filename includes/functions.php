<?php
require_once __DIR__ . '/config.php';

/**
 * تنظيف النصوص للعرض الآمن (حماية XSS)
 */
function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * السماح بوسم <strong> فقط داخل النصوص الغنية الموثوقة
 */
function richText(?string $str): string {
    $safe = htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
    return str_replace(['&lt;strong&gt;', '&lt;/strong&gt;'], ['<strong>', '</strong>'], $safe);
}

/**
 * توليد والتحقق من رمز الحماية CSRF
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return !empty($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * رسائل التنبيه لـ SweetAlert2
 */
function setFlash(string $type, string $title, string $text = ''): void {
    $_SESSION['flash_alert'] = [
        'type'  => $type,
        'title' => $title,
        'text'  => $text,
    ];
}

function getFlash(): ?array {
    if (!empty($_SESSION['flash_alert'])) {
        $alert = $_SESSION['flash_alert'];
        unset($_SESSION['flash_alert']);
        return $alert;
    }
    return null;
}

/**
 * جلب كل إعدادات الموقع دفعة واحدة مع كاش داخلي للطلب
 */
function getSettings(PDO $pdo): array {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    $cache = [];
    foreach ($stmt->fetchAll() as $row) {
        $cache[$row['setting_key']] = $row['setting_value'];
    }
    return $cache;
}

function setting(array $settings, string $key, string $default = ''): string {
    return isset($settings[$key]) && $settings[$key] !== '' ? (string)$settings[$key] : $default;
}

/**
 * جلب الأقسام النصية والمصورة مفهرسة بـ section_key
 */
function getSections(PDO $pdo, bool $onlyActive = true): array {
    $sql = "SELECT * FROM page_sections" . ($onlyActive ? " WHERE is_active = 1" : "") . " ORDER BY sort_order ASC, id ASC";
    $rows = $pdo->query($sql)->fetchAll();
    $indexed = [];
    foreach ($rows as $row) {
        $indexed[$row['section_key']] = $row;
    }
    return $indexed;
}

/**
 * جلب البطاقات/الخدمات حسب المجموعة
 */
function getCardsByGroup(PDO $pdo, string $groupKey, bool $onlyActive = true): array {
    $sql = "SELECT * FROM cards_items WHERE group_key = :gk" . ($onlyActive ? " AND is_active = 1" : "") . " ORDER BY sort_order ASC, id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':gk' => $groupKey]);
    return $stmt->fetchAll();
}

/**
 * تشفير كلمة مرور المدير الافتراضية تلقائياً عند أول تشغيل
 */
function ensureDefaultAdminHash(PDO $pdo): void {
    $stmt = $pdo->query("SELECT id FROM admins WHERE password = 'INIT_ADMIN_123'");
    $rows = $stmt->fetchAll();
    if (!empty($rows)) {
        $hash = password_hash('Admin@123', PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE admins SET password = :p WHERE id = :id");
        foreach ($rows as $r) {
            $upd->execute([':p' => $hash, ':id' => $r['id']]);
        }
    }
}

/**
 * تسجيل زيارة يومية (مرة لكل جلسة في اليوم)
 */
function trackVisit(PDO $pdo): void {
    $today = date('Y-m-d');
    if (isset($_SESSION['tracked_visit_date']) && $_SESSION['tracked_visit_date'] === $today) {
        return;
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO daily_visits (visit_date, visits_count) VALUES (:d, 1) ON DUPLICATE KEY UPDATE visits_count = visits_count + 1");
        $stmt->execute([':d' => $today]);
        $_SESSION['tracked_visit_date'] = $today;
    } catch (Throwable $e) {
        // تجاهل بصمت في الواجهة العامة
    }
}

/**
 * رفع الصور بأمان إلى مجلد uploads/
 */
function uploadImage(array $file, string $subFolder = ''): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'empty' => true, 'error' => 'لم يتم اختيار ملف'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'حدث خطأ أثناء رفع الملف (كود: ' . $file['error'] . ')'];
    }
    if ($file['size'] > 8 * 1024 * 1024) {
        return ['success' => false, 'error' => 'حجم الصورة يتجاوز الحد الأقصى (8 ميجابايت)'];
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) {
        return ['success' => false, 'error' => 'صيغة الصورة غير مدعومة (يُسمح بـ JPG, PNG, WEBP, GIF فقط)'];
    }

    $ext = $allowedMimes[$mime];
    $dirRel = 'uploads' . ($subFolder !== '' ? '/' . trim($subFolder, '/') : '');
    $dirAbs = dirname(__DIR__) . '/' . $dirRel;

    if (!is_dir($dirAbs)) {
        mkdir($dirAbs, 0755, true);
    }

    $fileName = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    $destAbs = $dirAbs . '/' . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destAbs)) {
        return ['success' => false, 'error' => 'فشل حفظ الصورة على السيرفر، تأكد من صلاحيات مجلد uploads'];
    }

    return [
        'success' => true,
        'path'    => $dirRel . '/' . $fileName,
    ];
}

/**
 * حذف صورة مرفوعة سابقاً من مجلد uploads فقط (حماية لمجلد css الأساسي)
 */
function deleteUploadedImage(?string $path): void {
    if (!$path || strpos($path, 'uploads/') !== 0) {
        return;
    }
    $abs = dirname(__DIR__) . '/' . ltrim($path, '/');
    if (is_file($abs)) {
        @unlink($abs);
    }
}

/**
 * تنسيق التاريخ بالعربية
 */
function formatArabicDate(?string $datetime): string {
    if (!$datetime) return '-';
    $ts = strtotime($datetime);
    return date('Y/m/d - h:i A', $ts);
}