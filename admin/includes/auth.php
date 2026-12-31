<?php
require_once dirname(__DIR__, 2) . '/includes/functions.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$stmtAdmin = $pdo->prepare("SELECT id, username, full_name, email, role, avatar, last_login FROM admins WHERE id = :id LIMIT 1");
$stmtAdmin->execute([':id' => (int)$_SESSION['admin_id']]);
$currentAdmin = $stmtAdmin->fetch();

if (!$currentAdmin) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$settings     = getSettings($pdo);
$siteName     = setting($settings, 'site_name', 'ودّي Waddi');
$primaryColor = setting($settings, 'primary_color', '#F26722');

// عدد الطلبات الجديدة لإظهار شارة التنبيه الحية في القائمة الجانبية والعلوية
$newLeadsCount = (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE status = 'new'")->fetchColumn();

// اسم الملف الحالي لتمييز العنصر النشط في القائمة الجانبية
$activePage = basename($_SERVER['PHP_SELF'] ?? 'index.php');

/**
 * تحويل مسار الصورة من الجذر إلى مسار صالح داخل مجلد /admin
 */
function adminAsset(?string $path, string $fallback = 'css/logo.jpeg'): string {
    $p = trim((string)$path);
    if ($p === '') {
        $p = $fallback;
    }
    if (preg_match('#^(https?://|data:)#i', $p)) {
        return $p;
    }
    return '../' . ltrim($p, '/');
}

/**
 * التحقق السريع من رمز CSRF لأي طلب POST داخل الداشبورد
 */
function requireValidCsrf(string $redirectTo = ''): void {
    if (!verify_csrf()) {
        setFlash('error', 'خطأ أمني (CSRF)', 'انتهت صلاحية النموذج، يرجى تحديث الصفحة والمحاولة مرة أخرى.');
        $target = $redirectTo !== '' ? $redirectTo : ($_SERVER['PHP_SELF'] ?? 'index.php');
        header('Location: ' . $target);
        exit;
    }
}