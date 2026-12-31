<?php
require_once __DIR__ . '/includes/auth.php';

$adminId = (int)$currentAdmin['id'];

// جلب أحدث بيانات المدير من قاعدة البيانات
$stAdmin = $pdo->prepare("SELECT * FROM admins WHERE id = :id LIMIT 1");
$stAdmin->execute([':id' => $adminId]);
$adminRow = $stAdmin->fetch();

if (!$adminRow) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// ====== معالجة طلبات POST ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('profile.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));

        if ($fullName === '' || $username === '') {
            setFlash('warning', 'بيانات ناقصة', 'الاسم الكامل واسم المستخدم حقول مطلوبة.');
            header('Location: profile.php');
            exit;
        }

        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            setFlash('warning', 'اسم مستخدم غير صالح', 'يجب أن يتكون اسم المستخدم من 3–50 حرفاً إنجليزياً أو أرقاماً بدون مسافات.');
            header('Location: profile.php');
            exit;
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('warning', 'بريد غير صالح', 'يرجى إدخال عنوان بريد إلكتروني صحيح.');
            header('Location: profile.php');
            exit;
        }

        // التحقق من عدم تكرار اسم المستخدم
        $stCheck = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE username = :u AND id != :id");
        $stCheck->execute([':u' => $username, ':id' => $adminId]);
        if ((int)$stCheck->fetchColumn() > 0) {
            setFlash('error', 'مستخدم موجود بالفعل', 'اسم المستخدم هذا مستخدم لحساب آخر.');
            header('Location: profile.php');
            exit;
        }

        // التحقق من عدم تكرار البريد الإلكتروني إن وُجد
        if ($email !== '') {
            $stCheckMail = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE email = :e AND id != :id");
            $stCheckMail->execute([':e' => $email, ':id' => $adminId]);
            if ((int)$stCheckMail->fetchColumn() > 0) {
                setFlash('error', 'البريد مستخدم', 'عنوان البريد الإلكتروني هذا مسجل لحساب آخر.');
                header('Location: profile.php');
                exit;
            }
        }

        $avatarPath = $adminRow['avatar'] ?? null;
        $warnMsg    = '';

        if (isset($_FILES['avatar_file']) && $_FILES['avatar_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $res = uploadImage($_FILES['avatar_file'], 'avatars');
            if ($res['success']) {
                deleteUploadedImage($avatarPath);
                $avatarPath = $res['path'];
            } else {
                $warnMsg = $res['error'] ?? 'فشل رفع الصورة الشخصية';
            }
        }

        $upd = $pdo->prepare("
            UPDATE admins SET full_name = :fn, username = :u, email = :e, avatar = :av
            WHERE id = :id
        ");
        $upd->execute([
            ':fn' => mb_substr($fullName, 0, 120),
            ':u'  => $username,
            ':e'  => $email !== '' ? mb_substr($email, 0, 160) : null,
            ':av' => $avatarPath,
            ':id' => $adminId,
        ]);

        // تحديث قيم الجلسة إن وُجدت
        if (isset($_SESSION['admin_name'])) $_SESSION['admin_name'] = $fullName;
        if (isset($_SESSION['admin_username'])) $_SESSION['admin_username'] = $username;

        if ($warnMsg !== '') {
            setFlash('warning', 'تم حفظ البيانات مع تنبيه للصورة', $warnMsg);
        } else {
            setFlash('success', 'تم التحديث', 'تم حفظ بيانات حساب المدير بنجاح.');
        }
        header('Location: profile.php');
        exit;
    }

    if ($action === 'remove_avatar') {
        if (!empty($adminRow['avatar'])) {
            deleteUploadedImage($adminRow['avatar']);
            $upd = $pdo->prepare("UPDATE admins SET avatar = NULL WHERE id = :id");
            $upd->execute([':id' => $adminId]);
            setFlash('success', 'تمت الإزالة', 'تم حذف الصورة الشخصية والعودة للأحرف الأولى.');
        }
        header('Location: profile.php');
        exit;
    }

    if ($action === 'change_password') {
        $currentPass = (string)($_POST['current_password'] ?? '');
        $newPass     = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        if ($currentPass === '' || $newPass === '' || $confirmPass === '') {
            setFlash('warning', 'حقول مطلوبة', 'يرجى تعبئة كلمة المرور الحالية والجديدة والتأكيد.');
            header('Location: profile.php#security');
            exit;
        }

        if (!password_verify($currentPass, (string)$adminRow['password_hash'])) {
            setFlash('error', 'كلمة مرور خاطئة', 'كلمة المرور الحالية غير صحيحة.');
            header('Location: profile.php#security');
            exit;
        }

        if (mb_strlen($newPass) < 8) {
            setFlash('warning', 'كلمة مرور قصيرة', 'يجب أن تتكون كلمة المرور الجديدة من 8 أحرف على الأقل.');
            header('Location: profile.php#security');
            exit;
        }

        if ($newPass !== $confirmPass) {
            setFlash('error', 'عدم تطابق', 'كلمة المرور الجديدة وتأكيدها غير متطابقين.');
            header('Location: profile.php#security');
            exit;
        }

        if (password_verify($newPass, (string)$adminRow['password_hash'])) {
            setFlash('info', 'نفس كلمة المرور', 'اختر كلمة مرور مختلفة عن الكلمة الحالية لمزيد من الأمان.');
            header('Location: profile.php#security');
            exit;
        }

        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE admins SET password_hash = :ph WHERE id = :id");
        $upd->execute([':ph' => $newHash, ':id' => $adminId]);

        // تدوير معرّف الجلسة بعد تغيير كلمة المرور
        session_regenerate_id(true);

        setFlash('success', 'تم تغيير كلمة المرور', 'تم تحديث كلمة المرور وتأمين جلستك بنجاح.');
        header('Location: profile.php#security');
        exit;
    }
}

$pageTitle    = 'حساب المدير والأمان';
$pageSubtitle = 'تحديث بيانات الدخول والصورة الشخصية وتغيير كلمة المرور بأمان';

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$avatarInitial = mb_substr(trim((string)$adminRow['full_name']), 0, 1) ?: 'م';

require_once __DIR__ . '/includes/header.php';
?>

<style>
  .profile-hero-card {
    background:
      radial-gradient(circle at 12% 20%, rgba(242, 103, 34, 0.30), transparent 50%),
      linear-gradient(125deg, #0d1118 0%, #151c28 60%, #1c1512 100%);
    color: #fff;
    border-radius: 22px;
    padding: 28px;
    border: 1px solid rgba(255,255,255,0.08);
    box-shadow: 0 18px 40px rgba(0,0,0,0.16);
    margin-bottom: 24px;
  }
  .profile-avatar-ring {
    width: 96px;
    height: 96px;
    border-radius: 15px;
    border: 3px solid var(--primary);
    padding: 0px;
    background: rgba(255,255,255,0.06);
    flex-shrink: 0;
  }
  .profile-avatar-ring img,
  .profile-avatar-fallback {
    width: 100%;
    height: 100%;
    border-radius: 15px;
    
  }
  .profile-avatar-fallback {
    background: linear-gradient(135deg, var(--primary) 0%, #ff8243 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.2rem;
    font-weight: 900;
    color: #fff;
  }
  .pass-wrap {
    position: relative;
  }
  .pass-toggle-btn {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    background: transparent;
    border: none;
    color: var(--text-muted);
    cursor: pointer;
    padding: 4px 6px;
  }
  .strength-bar-track {
    height: 7px;
    border-radius: 99px;
    background: var(--bg-card-subtle);
    border: 1px solid var(--border-color);
    overflow: hidden;
    margin-top: 8px;
  }
  .strength-bar-fill {
    height: 100%;
    width: 0%;
    border-radius: 99px;
    transition: width 0.25s ease, background 0.25s ease;
  }
</style>

<!-- بطاقة الحساب العلوية -->
<section class="profile-hero-card fade-up">
  <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-4">
    <div class="d-flex flex-column flex-sm-row align-items-center gap-3 text-center text-sm-end">
      <div class="profile-avatar-ring">
        <?php if (!empty($adminRow['avatar'])): ?>
          <img id="heroAvatarImg" src="<?= e(adminAsset($adminRow['avatar'])) ?>" alt="<?= e($adminRow['full_name']) ?>" />
        <?php else: ?>
          <div class="profile-avatar-fallback" id="heroAvatarFallback"><?= e($avatarInitial) ?></div>
          <img id="heroAvatarImg" src="" alt="" class="d-none" />
        <?php endif; ?>
      </div>
      <div>
        <span class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-2" style="background: rgba(242,103,34,0.2); color: #ffb38b; font-size: 0.78rem; font-weight: 800;">
          <i class="fa-solid fa-user-shield"></i> مدير النظام
        </span>
        <h3 class="fw-black mb-1"><?= e($adminRow['full_name']) ?></h3>
        <div class="small" style="color: #cbd5e1;" dir="ltr">
          @<?= e($adminRow['username']) ?>
          <?php if (!empty($adminRow['email'])): ?> • <?= e($adminRow['email']) ?><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2">
      <div class="px-3 py-2 rounded-3 text-center" style="background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.12);">
        <div class="small" style="color: #94a3b8;">آخر دخول</div>
        <div class="fw-bold small" dir="ltr"><?= e(!empty($adminRow['last_login']) ? formatArabicDate($adminRow['last_login']) : 'الآن') ?></div>
      </div>
      <div class="px-3 py-2 rounded-3 text-center" style="background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.12);">
        <div class="small" style="color: #94a3b8;">الاتصال</div>
        <div class="fw-bold small <?= $isHttps ? 'text-success' : 'text-warning' ?>">
          <i class="fa-solid <?= $isHttps ? 'fa-lock' : 'fa-triangle-exclamation' ?> me-1"></i>
          <?= $isHttps ? 'HTTPS آمن' : 'HTTP محلي' ?>
        </div>
      </div>

    </div>
  </div>
</section>

<div class="row g-4">
  <!-- بيانات الحساب والصورة -->
  <div class="col-xl-7 fade-up delay-1">
    <div class="dash-card h-100">
      <div class="dash-card-header">
        <h3 class="dash-card-title"><i class="fa-solid fa-id-card"></i> بيانات الحساب والصورة الشخصية</h3>
      </div>
      <div class="dash-card-body">
        <form method="POST" action="profile.php" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_profile" />

          <div class="p-3 rounded-4 mb-4 d-flex flex-column flex-sm-row align-items-center gap-3" style="background: var(--bg-card-subtle); border: 1.5px dashed var(--border-color);">
            <div style="width:72px;height:72px;border-radius:15px;overflow:hidden;border:2px solid var(--primary);flex-shrink:0;">
              <?php if (!empty($adminRow['avatar'])): ?>
                <img id="avatarFormPreview" src="<?= e(adminAsset($adminRow['avatar'])) ?>" alt="الصورة الشخصية" class="w-100 h-100 p-10" />
              <?php else: ?>
                <img id="avatarFormPreview" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100' height='100'%3E%3Crect width='100' height='100' fill='%23F26722'/%3E%3Ctext x='50%25' y='54%25' fill='%23fff' font-family='Arial' font-size='40' font-weight='bold' text-anchor='middle' dominant-baseline='middle'%3E%E2%98%85%3C/text%3E%3C/svg%3E" alt="صورة افتراضية" class="w-100 h-100 object-fit-cover" />
              <?php endif; ?>
            </div>
            <div class="flex-grow-1 text-center text-sm-end">
              <div class="fw-bold mb-1">صورة المدير الشخصية</div>
              <div class="small mb-2" style="color: var(--text-muted);">يفضّل صورة مربعة بصيغة JPG أو PNG أو WEBP.</div>
              <div class="d-flex flex-wrap justify-content-center justify-content-sm-start gap-2">
                <label class="btn-soft btn-sm" style="cursor:pointer;">
                  <i class="fa-solid fa-cloud-arrow-up"></i> اختيار صورة
                  <input type="file" name="avatar_file" id="avatarFileInput" accept="image/*" class="d-none" data-preview-img="#avatarFormPreview" />
                </label>
                <?php if (!empty($adminRow['avatar'])): ?>
                  <button type="submit" form="removeAvatarForm" class="btn-soft btn-sm text-danger">
                    <i class="fa-solid fa-trash-can"></i> إزالة الصورة
                  </button>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">الاسم الكامل</label>
              <input type="text" name="full_name" class="form-control" value="<?= e($adminRow['full_name']) ?>" required />
            </div>
            <div class="col-md-6">
              <label class="form-label">اسم المستخدم (لتسجيل الدخول)</label>
              <input type="text" name="username" class="form-control" dir="ltr" value="<?= e($adminRow['username']) ?>" pattern="[a-zA-Z0-9._-]{3,50}" required />
            </div>
            <div class="col-12">
              <label class="form-label">البريد الإلكتروني</label>
              <input type="email" name="email" class="form-control" dir="ltr" placeholder="admin@waddimoving.online" value="<?= e($adminRow['email'] ?? '') ?>" />
            </div>
          </div>

          <div class="mt-4 d-flex justify-content-end">
            <button type="submit" class="btn-waddi px-4">
              <i class="fa-solid fa-floppy-disk"></i> حفظ بيانات الحساب
            </button>
          </div>
        </form>

        <?php if (!empty($adminRow['avatar'])): ?>
          <form method="POST" action="profile.php" id="removeAvatarForm" class="d-none js-confirm-delete" data-title="إزالة الصورة الشخصية" data-text="هل تريد حذف الصورة الشخصية والعودة للأحرف الأولى؟">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="remove_avatar" />
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- تغيير كلمة المرور والأمان -->
  <div class="col-xl-5 fade-up delay-2" id="security">
    <div class="dash-card h-100">
      <div class="dash-card-header">
        <h3 class="dash-card-title"><i class="fa-solid fa-shield-halved"></i> تغيير كلمة المرور</h3>
      </div>
      <div class="dash-card-body">
        <form method="POST" action="profile.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_password" />

          <div class="mb-3">
            <label class="form-label">كلمة المرور الحالية</label>
            <div class="pass-wrap">
              <input type="password" name="current_password" class="form-control" style="padding-left: 40px;" autocomplete="current-password" required />
              <button type="button" class="pass-toggle-btn js-toggle-pass" aria-label="إظهار/إخفاء"><i class="fa-regular fa-eye"></i></button>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label d-flex justify-content-between">
              <span>كلمة المرور الجديدة</span>
              <small id="passStrengthLabel" style="color: var(--text-muted);"></small>
            </label>
            <div class="pass-wrap">
              <input type="password" name="new_password" id="newPassInput" class="form-control" style="padding-left: 40px;" minlength="8" autocomplete="new-password" required />
              <button type="button" class="pass-toggle-btn js-toggle-pass" aria-label="إظهار/إخفاء"><i class="fa-regular fa-eye"></i></button>
            </div>
            <div class="strength-bar-track"><div class="strength-bar-fill" id="passStrengthFill"></div></div>
            <small style="color: var(--text-muted);">يفضّل 10 أحرف فأكثر مع حروف كبيرة وصغيرة وأرقام ورمز خاص.</small>
          </div>

          <div class="mb-4">
            <label class="form-label d-flex justify-content-between">
              <span>تأكيد كلمة المرور الجديدة</span>
              <small id="passMatchLabel"></small>
            </label>
            <div class="pass-wrap">
              <input type="password" name="confirm_password" id="confirmPassInput" class="form-control" style="padding-left: 40px;" minlength="8" autocomplete="new-password" required />
              <button type="button" class="pass-toggle-btn js-toggle-pass" aria-label="إظهار/إخفاء"><i class="fa-regular fa-eye"></i></button>
            </div>
          </div>

          <button type="submit" class="btn-waddi w-100 justify-content-center py-2">
            <i class="fa-solid fa-key"></i> تحديث كلمة المرور وتأمين الجلسة
          </button>
        </form>

      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // إظهار وإخفاء كلمة المرور
  document.querySelectorAll('.js-toggle-pass').forEach(btn => {
    btn.addEventListener('click', () => {
      const inp = btn.previousElementSibling;
      const ico = btn.querySelector('i');
      if (!inp) return;
      const isPass = inp.type === 'password';
      inp.type = isPass ? 'text' : 'password';
      ico.className = isPass ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    });
  });

  // معاينة الصورة الشخصية أيضاً داخل البانر العلوي
  const avInput = document.getElementById('avatarFileInput');
  const heroImg = document.getElementById('heroAvatarImg');
  const heroFb  = document.getElementById('heroAvatarFallback');
  if (avInput && heroImg) {
    avInput.addEventListener('change', () => {
      const file = avInput.files && avInput.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = (e) => {
        heroImg.src = e.target.result;
        heroImg.classList.remove('d-none');
        if (heroFb) heroFb.classList.add('d-none');
      };
      reader.readAsDataURL(file);
    });
  }

  // مقياس قوة كلمة المرور ومطابقتها
  const newInp   = document.getElementById('newPassInput');
  const confInp  = document.getElementById('confirmPassInput');
  const fillEl   = document.getElementById('passStrengthFill');
  const lblEl    = document.getElementById('passStrengthLabel');
  const matchEl  = document.getElementById('passMatchLabel');

  function evalStrength(pw) {
    let score = 0;
    if (pw.length >= 8) score++;
    if (pw.length >= 12) score++;
    if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score++;
    if (/[0-9]/.test(pw)) score++;
    if (/[^A-Za-z0-9]/.test(pw)) score++;

    if (!pw) return { w: 0, c: 'transparent', t: '' };
    if (score <= 2) return { w: 30, c: '#ef4444', t: 'ضعيفة' };
    if (score === 3) return { w: 60, c: '#f59e0b', t: 'متوسطة' };
    if (score === 4) return { w: 82, c: '#2563eb', t: 'جيدة جداً' };
    return { w: 100, c: '#16a34a', t: 'قوية جداً' };
  }

  function syncMatch() {
    if (!confInp.value) { matchEl.textContent = ''; return; }
    if (newInp.value === confInp.value) {
      matchEl.textContent = 'متطابقتان ✓';
      matchEl.style.color = '#16a34a';
    } else {
      matchEl.textContent = 'غير متطابقتين';
      matchEl.style.color = '#dc2626';
    }
  }

  if (newInp) {
    newInp.addEventListener('input', () => {
      const s = evalStrength(newInp.value);
      fillEl.style.width = s.w + '%';
      fillEl.style.background = s.c;
      lblEl.textContent = s.t;
      lblEl.style.color = s.c || 'var(--text-muted)';
      syncMatch();
    });
  }
  if (confInp) confInp.addEventListener('input', syncMatch);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>