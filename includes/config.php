<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Riyadh');

define('SITE_URL', 'https://waddimoving.online');
define('DB_HOST', 'localhost');
define('DB_NAME', 'u315614949_waddi');
define('DB_USER', 'u315614949_userWaddi');
define('DB_PASS', 'VYC^!Gv5');
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die('
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <title>خطأ في الاتصال بقاعدة البيانات</title>
        <style>
            body { font-family: Tahoma, Arial, sans-serif; background: #0f1115; color: #fff; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
            .box { background: #181c24; border: 1px solid #F26722; border-radius: 16px; padding: 32px; max-width: 480px; text-align: center; }
            h2 { color: #F26722; margin-top: 0; }
            p { color: #cbd5e1; line-height: 1.8; }
        </style>
    </head>
    <body>
        <div class="box">
            <h2>تعذر الاتصال بقاعدة البيانات</h2>
            <p>يرجى التأكد من استيراد ملف <strong>database.sql</strong> وصحة بيانات الاتصال في <code>includes/config.php</code>.</p>
        </div>
    </body>
    </html>
    ');
}