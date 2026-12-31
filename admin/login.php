<?php
require_once dirname(__DIR__) . '/includes/functions.php';

ensureDefaultAdminHash($pdo);

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$settings = getSettings($pdo);
$siteName = setting($settings, 'site_name', 'ودّي Waddi');
$logoPath = setting($settings, 'logo', 'css/logo.jpeg');
$heroPath = setting($settings, 'hero_bg', 'css/hero.jpg');
$primary  = setting($settings, 'primary_color', '#F26722');

$assetUrl = function (string $path): string {
    if (preg_match('#^(https?://|data:)#i', $path)) {
        return $path;
    }
    return '../' . ltrim($path, '/');
};

$logoUrl = $assetUrl($logoPath);
$heroUrl = $assetUrl($heroPath);

$alertData    = null;
$redirectNow  = false;
$usernameVal  = '';

// حماية بسيطة ضد تكرار المحاولات الفاشلة
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_lock_until'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $now = time();
    $usernameVal = trim((string)($_POST['username'] ?? ''));
    $passwordVal = (string)($_POST['password'] ?? '');

    if ($_SESSION['login_lock_until'] > $now) {
        $remain = $_SESSION['login_lock_until'] - $now;
        $alertData = [
            'icon'  => 'warning',
            'title' => 'تم إيقاف المحاولات مؤقتاً',
            'text'  => "يرجى الانتظار {$remain} ثانية قبل إعادة المحاولة لأسباب أمنية."
        ];
    } elseif (!verify_csrf()) {
        $alertData = [
            'icon'  => 'error',
            'title' => 'انتهت صلاحية الجلسة',
            'text'  => 'يرجى تحديث الصفحة والمحاولة مرة أخرى.'
        ];
    } elseif ($usernameVal === '' || $passwordVal === '') {
        $alertData = [
            'icon'  => 'warning',
            'title' => 'بيانات ناقصة',
            'text'  => 'يرجى إدخال اسم المستخدم وكلمة المرور.'
        ];
    } else {
        $stmt = $pdo->prepare("SELECT id, username, full_name, email, password, role, avatar FROM admins WHERE username = :u OR email = :e LIMIT 1");
        $stmt->execute([':u' => $usernameVal, ':e' => $usernameVal]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($passwordVal, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']   = (int)$admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['admin_role'] = $admin['role'];
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_lock_until'] = 0;

            $upd = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = :id");
            $upd->execute([':id' => $admin['id']]);

            $redirectNow = true;
            $alertData = [
                'icon'  => 'success',
                'title' => 'أهلاً بك يا ' . $admin['full_name'],
                'text'  => 'تم تسجيل الدخول بنجاح، جاري تحويلك إلى لوحة التحكم...'
            ];
        } else {
            $_SESSION['login_attempts']++;
            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['login_lock_until'] = $now + 60;
                $_SESSION['login_attempts'] = 0;
                $alertData = [
                    'icon'  => 'error',
                    'title' => 'محاولات متكررة خاطئة',
                    'text'  => 'تم تفعيل الحماية المؤقتة لمدة دقيقة واحدة.'
                ];
            } else {
                $left = 5 - $_SESSION['login_attempts'];
                $alertData = [
                    'icon'  => 'error',
                    'title' => 'بيانات الدخول غير صحيحة',
                    'text'  => "تأكد من اسم المستخدم وكلمة المرور. (متبقي {$left} محاولات)"
                ];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>تسجيل الدخول | لوحة تحكم <?= e($siteName) ?></title>
  <meta name="robots" content="noindex, nofollow" />
  <meta name="theme-color" content="#0b0d12" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" />

  <style>
    :root {
      --brand: <?= e($primary) ?>;
      --brand-glow: rgba(242, 103, 34, 0.35);
      --dark-bg: #080a0f;
      --dark-card: #11151d;
    }

    *, *::before, *::after {
      box-sizing: border-box;
    }

    html, body {
      margin: 0;
      padding: 0;
      font-family: 'Cairo', sans-serif;
      background: #080a0f;
      color: #f8fafc;
      min-height: 100vh;
      overflow-x: hidden;
    }

    .split-wrapper {
      display: grid;
      grid-template-columns: 1fr 1.15fr;
      min-height: 100vh;
      width: 100%;
    }

    /* ========== النصف الأيمن: نموذج الدخول ========== */
    .login-panel {
      position: relative;
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 48px 60px;
      background:
        radial-gradient(circle at 85% 15%, rgba(242, 103, 34, 0.14), transparent 40%),
        radial-gradient(circle at 10% 90%, rgba(242, 103, 34, 0.08), transparent 45%),
        #0b0e14;
      border-left: 1px solid rgba(255, 255, 255, 0.06);
      z-index: 2;
    }

    .login-box {
      width: 100%;
      max-width: 430px;
      margin: 0 auto;
      animation: slideUpFade 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes slideUpFade {
      from {
        opacity: 0;
        transform: translateY(28px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .brand-header {
      display: flex;
      align-items: center;
      gap: 14px;
      margin-bottom: 34px;
    }

    .brand-logo-wrap {
      width: 58px;
      height: 58px;
      border-radius: 16px;
      background: #000;
      border: 1px solid rgba(242, 103, 34, 0.45);
      box-shadow: 0 10px 25px rgba(242, 103, 34, 0.22);
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 4px;
      flex-shrink: 0;
    }

    .brand-logo-wrap img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      border-radius: 10px;
    }

    .brand-tag {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 0.78rem;
      font-weight: 700;
      color: var(--brand);
      background: rgba(242, 103, 34, 0.12);
      border: 1px solid rgba(242, 103, 34, 0.28);
      padding: 3px 11px;
      border-radius: 50px;
      margin-bottom: 4px;
    }

    .login-heading {
      font-size: 2rem;
      font-weight: 900;
      line-height: 1.3;
      color: #ffffff;
      margin-bottom: 8px;
    }

    .login-sub {
      color: #94a3b8;
      font-size: 0.96rem;
      line-height: 1.8;
      margin-bottom: 30px;
    }

    .field-group {
      margin-bottom: 20px;
    }

    .field-label {
      display: block;
      font-size: 0.88rem;
      font-weight: 700;
      color: #e2e8f0;
      margin-bottom: 8px;
    }

    .input-shell {
      position: relative;
      display: flex;
      align-items: center;
    }

    .input-shell .lead-icon {
      position: absolute;
      right: 16px;
      color: #64748b;
      font-size: 1rem;
      transition: color 0.25s ease;
      pointer-events: none;
    }

    .input-shell input {
      width: 100%;
      height: 54px;
      background: rgba(255, 255, 255, 0.04);
      border: 1.5px solid rgba(255, 255, 255, 0.1);
      border-radius: 14px;
      padding: 0 46px 0 48px;
      color: #ffffff;
      font-size: 0.97rem;
      font-family: 'Cairo', sans-serif;
      transition: all 0.25s ease;
      outline: none;
    }

    .input-shell input::placeholder {
      color: #64748b;
    }

    .input-shell input:focus {
      background: rgba(255, 255, 255, 0.07);
      border-color: var(--brand);
      box-shadow: 0 0 0 4px rgba(242, 103, 34, 0.18);
    }

    .input-shell:focus-within .lead-icon {
      color: var(--brand);
    }

    .toggle-pass {
      position: absolute;
      left: 14px;
      background: none;
      border: none;
      color: #64748b;
      padding: 6px;
      cursor: pointer;
      transition: color 0.25s ease;
    }

    .toggle-pass:hover {
      color: #fff;
    }

    .remember-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 26px;
      font-size: 0.88rem;
      color: #cbd5e1;
    }

    .custom-check {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      cursor: pointer;
      user-select: none;
    }

    .custom-check input {
      accent-color: var(--brand);
      width: 17px;
      height: 17px;
      cursor: pointer;
    }

    .btn-submit {
      width: 100%;
      height: 56px;
      border: none;
      border-radius: 14px;
      background: linear-gradient(135deg, var(--brand) 0%, #ff8243 100%);
      color: #ffffff;
      font-weight: 800;
      font-size: 1.05rem;
      font-family: 'Cairo', sans-serif;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      cursor: pointer;
      position: relative;
      overflow: hidden;
      box-shadow: 0 14px 30px rgba(242, 103, 34, 0.35);
      transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .btn-submit::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.26), transparent);
      transition: left 0.65s ease;
    }

    .btn-submit:hover {
      transform: translateY(-2px);
      box-shadow: 0 18px 36px rgba(242, 103, 34, 0.45);
    }

    .btn-submit:hover::before {
      left: 100%;
    }

    .btn-submit:active {
      transform: translateY(0);
    }

    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin-top: 26px;
      color: #94a3b8;
      text-decoration: none;
      font-size: 0.9rem;
      font-weight: 600;
      transition: color 0.25s ease;
    }

    .back-link:hover {
      color: var(--brand);
    }

    .login-footer-copy {
      margin-top: 40px;
      padding-top: 18px;
      border-top: 1px solid rgba(255, 255, 255, 0.07);
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.8rem;
      color: #64748b;
    }

    /* ========== النصف الأيسر: الخلفية البصرية المبهرة ========== */
    .visual-panel {
      position: relative;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 54px;
      overflow: hidden;
      background-color: #050608;
    }

    .visual-bg-img {
      position: absolute;
      inset: 0;
      background-image: url('<?= e($heroUrl) ?>');
      background-size: cover;
      background-position: center;
      transform: scale(1.06);
      animation: slowZoom 20s ease-in-out infinite alternate;
      filter: saturate(1.1) contrast(1.08);
    }

    @keyframes slowZoom {
      0% { transform: scale(1.04); }
      100% { transform: scale(1.13); }
    }

    .visual-overlay {
      position: absolute;
      inset: 0;
      background:
        linear-gradient(140deg, rgba(8, 10, 15, 0.90) 0%, rgba(12, 16, 24, 0.72) 50%, rgba(242, 103, 34, 0.28) 100%);
      z-index: 1;
    }

    .visual-grid {
      position: absolute;
      inset: 0;
      background-image:
        linear-gradient(rgba(255, 255, 255, 0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
      background-size: 46px 46px;
      mask-image: radial-gradient(circle at center, rgba(0, 0, 0, 0.85), transparent 80%);
      z-index: 1;
    }

    .glow-orb {
      position: absolute;
      border-radius: 50%;
      filter: blur(75px);
      z-index: 1;
      opacity: 0.55;
      animation: orbFloat 10s ease-in-out infinite alternate;
    }

    .orb-1 {
      width: 300px;
      height: 300px;
      background: var(--brand);
      top: -60px;
      left: -60px;
    }

    .orb-2 {
      width: 240px;
      height: 240px;
      background: #ff9a56;
      bottom: -50px;
      right: 12%;
      animation-delay: -4s;
    }

    @keyframes orbFloat {
      0% { transform: translate(0, 0) scale(1); }
      100% { transform: translate(28px, 34px) scale(1.12); }
    }

    .visual-content {
      position: relative;
      z-index: 3;
      height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 9px;
      align-self: flex-start;
      padding: 8px 18px;
      border-radius: 50px;
      background: rgba(15, 20, 30, 0.6);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.14);
      font-size: 0.84rem;
      font-weight: 700;
      color: #f8fafc;
    }

    .pulse-dot {
      width: 9px;
      height: 9px;
      border-radius: 50%;
      background: #22c55e;
      box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
      animation: livePulse 2s infinite;
    }

    @keyframes livePulse {
      0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
      70% { box-shadow: 0 0 0 10px rgba(34, 197, 94, 0); }
      100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
    }

    .hero-copy h2 {
      font-size: clamp(2rem, 3.2vw, 3rem);
      font-weight: 900;
      line-height: 1.3;
      margin-bottom: 16px;
      text-shadow: 0 10px 30px rgba(0, 0, 0, 0.45);
    }

    .hero-copy h2 span {
      color: var(--brand);
    }

    .hero-copy p {
      font-size: 1.05rem;
      line-height: 1.9;
      color: rgba(241, 245, 249, 0.86);
      max-width: 520px;
    }

    .glass-cards-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 14px;
      margin-top: 28px;
    }

    .glass-mini {
      background: rgba(12, 16, 24, 0.56);
      backdrop-filter: blur(16px);
      border: 1px solid rgba(255, 255, 255, 0.14);
      border-radius: 18px;
      padding: 18px 16px;
      transition: transform 0.3s ease, border-color 0.3s ease;
      animation: floatCard 6s ease-in-out infinite;
    }

    .glass-mini:nth-child(2) { animation-delay: 1s; }
    .glass-mini:nth-child(3) { animation-delay: 2s; }

    @keyframes floatCard {
      0%, 100% { transform: translateY(0); }
      50% { transform: translateY(-6px); }
    }

    .glass-mini:hover {
      border-color: var(--brand);
    }

    .glass-mini .ico {
      width: 40px;
      height: 40px;
      border-radius: 12px;
      background: rgba(242, 103, 34, 0.2);
      color: var(--brand);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.1rem;
      margin-bottom: 12px;
    }

    .glass-mini h6 {
      font-weight: 800;
      font-size: 0.94rem;
      margin: 0 0 4px;
      color: #fff;
    }

    .glass-mini span {
      font-size: 0.78rem;
      color: rgba(226, 232, 240, 0.75);
      display: block;
      line-height: 1.5;
    }

    /* ========== Responsive ========== */
    @media (max-width: 1100px) {
      .split-wrapper {
        grid-template-columns: 1fr 1fr;
      }
      .login-panel, .visual-panel {
        padding: 36px;
      }
      .glass-cards-grid {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 860px) {
      .split-wrapper {
        grid-template-columns: 1fr;
      }
      .visual-panel {
        display: none;
      }
      .login-panel {
        min-height: 100vh;
        padding: 32px 22px;
        border-left: none;
      }
    }

    /* تنسيق SweetAlert2 الداكن */
    .swal2-popup.waddi-swal {
      font-family: 'Cairo', sans-serif !important;
      background: #131722 !important;
      color: #f8fafc !important;
      border: 1px solid rgba(255, 255, 255, 0.1) !important;
      border-radius: 20px !important;
    }
    .swal2-popup.waddi-swal .swal2-title {
      color: #ffffff !important;
      font-weight: 800 !important;
    }
    .swal2-popup.waddi-swal .swal2-html-container {
      color: #cbd5e1 !important;
    }
  </style>
</head>
<body>

  <div class="split-wrapper">

    <!-- النصف الأيمن: نموذج تسجيل الدخول -->
    <main class="login-panel">
      <div class="login-box">
        <div class="brand-header">
          <div class="brand-logo-wrap">
            <img src="<?= e($logoUrl) ?>" alt="شعار <?= e($siteName) ?>" />
          </div>
          <div>
            <span class="brand-tag"><i class="fa-solid fa-shield-halved"></i> بوابة الإدارة المحمية</span>
            <div class="fw-black text-white fs-5"><?= e($siteName) ?></div>
          </div>
        </div>

        <h1 class="login-heading">مرحباً بعودتك </h1>
        <p class="login-sub">سجّل دخولك للوصول إلى لوحة التحكم وإدارة محتوى الموقع، الطلبات، المعرض والإحصائيات بكل سهولة.</p>

        <form method="POST" action="login.php" id="loginForm" autocomplete="on" novalidate>
          <?= csrf_field() ?>

          <div class="field-group">
            <label for="username" class="field-label">اسم المستخدم أو البريد الإلكتروني</label>
            <div class="input-shell">
              <i class="fa-solid fa-user lead-icon"></i>
              <input
                type="text"
                id="username"
                name="username"
                value="<?= e($usernameVal) ?>"
                placeholder="أدخل اسم المستخدم"
                autocomplete="username"
                required
              />
            </div>
          </div>

          <div class="field-group">
            <label for="password" class="field-label">كلمة المرور</label>
            <div class="input-shell">
              <i class="fa-solid fa-lock lead-icon"></i>
              <input
                type="password"
                id="password"
                name="password"
                placeholder="••••••••"
                autocomplete="current-password"
                required
              />
              <button type="button" class="toggle-pass" id="togglePassBtn" aria-label="إظهار أو إخفاء كلمة المرور">
                <i class="fa-solid fa-eye"></i>
              </button>
            </div>
          </div>

          <div class="remember-row">
            <label class="custom-check">
              <input type="checkbox" id="rememberUser" />
              <span>تذكّر اسم المستخدم</span>
            </label>
            <span class="small" style="color:#64748b;"><i class="fa-solid fa-lock text-success me-1"></i> اتصال مشفّر</span>
          </div>

          <button type="submit" class="btn-submit" id="submitBtn">
            <i class="fa-solid fa-right-to-bracket"></i>
            <span>تسجيل الدخول إلى لوحة التحكم</span>
          </button>
        </form>

        <div class="text-center">
          <a href="../index.php" class="back-link">
            <i class="fa-solid fa-arrow-right"></i>
            <span>العودة إلى الموقع الرئيسي</span>
          </a>
        </div>

        <div class="login-footer-copy">
          <span>© <?= date('Y') ?> <?= e($siteName) ?></span>
          <span>نظام إدارة محتوى متكامل</span>
        </div>
      </div>
    </main>

    <!-- النصف الأيسر: الخلفية الجذابة والبطاقات العائمة -->
    <aside class="visual-panel">
      <div class="visual-bg-img"></div>
      <div class="visual-overlay"></div>
      <div class="visual-grid"></div>
      <div class="glow-orb orb-1"></div>
      <div class="glow-orb orb-2"></div>

      <div class="visual-content">
        <div class="status-pill">
          <span class="pulse-dot"></span>
          <span>النظام يعمل بكفاءة • waddimoving.online</span>
        </div>

        <div class="hero-copy">
          <h2>تحكم كامل في موقع <span><?= e($siteName) ?></span><br />من مكان واحد بذكاء وسرعة</h2>
          <p>
            لوحة تحكم حديثة تتيح لك تحديث الأقسام والخدمات ومعرض الأعمال والمقالات، ومتابعة طلبات العملاء القادمة من الموقع مباشرة مع رسوم بيانية تفاعلية وإحصائيات حية.
          </p>

          <div class="glass-cards-grid">
            <div class="glass-mini">
              <div class="ico"><i class="fa-solid fa-chart-line"></i></div>
              <h6>إحصائيات وCharts</h6>
              <span>متابعة الزيارات وطلبات النقل اليومية لحظة بلحظة</span>
            </div>
            <div class="glass-mini">
              <div class="ico"><i class="fa-solid fa-icons"></i></div>
              <h6>مُنتقي أيقونات مرئي</h6>
              <span>اختر الأيقونة بنقرة واحدة دون كتابة أي كود أو Class</span>
            </div>
            <div class="glass-mini">
              <div class="ico"><i class="fa-solid fa-sliders"></i></div>
              <h6>تخصيص 100% ديناميك</h6>
              <span>تحكم كامل في الصور والنصوص والـ SEO والألوان</span>
            </div>
          </div>
        </div>
      </div>
    </aside>

  </div>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    // إظهار / إخفاء كلمة المرور
    const toggleBtn = document.getElementById('togglePassBtn');
    const passInput = document.getElementById('password');
    toggleBtn.addEventListener('click', () => {
      const isHidden = passInput.type === 'password';
      passInput.type = isHidden ? 'text' : 'password';
      toggleBtn.innerHTML = isHidden
        ? '<i class="fa-solid fa-eye-slash"></i>'
        : '<i class="fa-solid fa-eye"></i>';
    });

    // تذكّر اسم المستخدم محلياً
    const userInput = document.getElementById('username');
    const rememberBox = document.getElementById('rememberUser');
    const savedUser = localStorage.getItem('waddi_saved_admin');
    if (savedUser && !userInput.value) {
      userInput.value = savedUser;
      rememberBox.checked = true;
    }

    document.getElementById('loginForm').addEventListener('submit', () => {
      if (rememberBox.checked && userInput.value.trim() !== '') {
        localStorage.setItem('waddi_saved_admin', userInput.value.trim());
      } else {
        localStorage.removeItem('waddi_saved_admin');
      }
      const btn = document.getElementById('submitBtn');
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>جاري التحقق...</span>';
      btn.style.pointerEvents = 'none';
    });

    <?php if ($alertData): ?>
    Swal.fire({
      icon: <?= json_encode($alertData['icon']) ?>,
      title: <?= json_encode($alertData['title'], JSON_UNESCAPED_UNICODE) ?>,
      text: <?= json_encode($alertData['text'], JSON_UNESCAPED_UNICODE) ?>,
      confirmButtonText: 'حسناً',
      confirmButtonColor: <?= json_encode($primary) ?>,
      customClass: { popup: 'waddi-swal' },
      <?php if ($redirectNow): ?>
      showConfirmButton: false,
      timer: 1300,
      timerProgressBar: true,
      allowOutsideClick: false
      <?php endif; ?>
    }).then(() => {
      <?php if ($redirectNow): ?>
      window.location.href = 'index.php';
      <?php endif; ?>
    });
    <?php endif; ?>
  </script>
</body>
</html>