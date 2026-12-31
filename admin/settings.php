<?php
require_once __DIR__ . '/includes/auth.php';

$allowedKeys = [
    'site_name', 'mobile_nav_title', 'phone', 'whatsapp', 'primary_color', 'works_initial_count',
    'hero_badge', 'hero_title_before', 'hero_title_highlight', 'hero_subtitle', 'hero_btn_wa', 'hero_btn_call',
    'why_badge', 'why_title', 'why_desc',
    'services_badge', 'services_title',
    'steps_badge', 'steps_title',
    'idea2_badge', 'idea2_title', 'idea2_desc',
    'works_badge', 'works_title', 'works_desc', 'works_btn',
    'areas_badge', 'areas_title', 'areas_desc',
    'calc_badge', 'calc_title', 'calc_desc', 'calc_btn',
    'articles_badge', 'articles_title',
    'testimonials_badge', 'testimonials_title',
    'faq_badge', 'faq_title',
    'site_title', 'meta_description', 'meta_keywords', 'meta_author', 'og_title', 'og_description',
    'footer_about', 'footer_region', 'footer_copyright', 'footer_dev_name', 'footer_dev_url',
];

$allowedTabs = ['brand', 'hero', 'headings', 'seo', 'footer'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('settings.php');

    $activeTab = trim((string)($_POST['active_tab'] ?? 'brand'));
    if (!in_array($activeTab, $allowedTabs, true)) {
        $activeTab = 'brand';
    }

    $upsert = $pdo->prepare("
        INSERT INTO settings (setting_key, setting_value)
        VALUES (:k, :v)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");

    foreach ($allowedKeys as $key) {
        if (!array_key_exists($key, $_POST)) {
            continue;
        }
        $val = trim((string)$_POST[$key]);

        if ($key === 'primary_color') {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $val)) {
                $val = '#F26722';
            }
        } elseif ($key === 'works_initial_count') {
            $num = (int)$val;
            $val = (string)max(4, min(100, $num));
        }

        $upsert->execute([':k' => $key, ':v' => $val]);
    }

    // رفع الشعار الجديد إن تم اختياره
    $uploadErrors = [];
    if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $res = uploadImage($_FILES['logo_file'], 'branding');
        if ($res['success']) {
            $oldLogo = setting($settings, 'logo', '');
            $upsert->execute([':k' => 'logo', ':v' => $res['path']]);
            deleteUploadedImage($oldLogo);
        } else {
            $uploadErrors[] = 'الشعار: ' . ($res['error'] ?? 'فشل الرفع');
        }
    }

    // رفع خلفية الهيرو الجديدة إن تم اختيارها
    if (isset($_FILES['hero_bg_file']) && $_FILES['hero_bg_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $res = uploadImage($_FILES['hero_bg_file'], 'branding');
        if ($res['success']) {
            $oldHero = setting($settings, 'hero_bg', '');
            $upsert->execute([':k' => 'hero_bg', ':v' => $res['path']]);
            deleteUploadedImage($oldHero);
        } else {
            $uploadErrors[] = 'خلفية الهيرو: ' . ($res['error'] ?? 'فشل الرفع');
        }
    }

    if (!empty($uploadErrors)) {
        setFlash('warning', 'تم حفظ النصوص مع تنبيه للصور', implode(' | ', $uploadErrors));
    } else {
        setFlash('success', 'تم الحفظ بنجاح', 'تم تحديث إعدادات الموقع وتطبيقها فوراً على الواجهة الرئيسية.');
    }

    header('Location: settings.php?tab=' . urlencode($activeTab));
    exit;
}

$activeTab = trim((string)($_GET['tab'] ?? 'brand'));
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'brand';
}

$pageTitle    = 'الإعدادات والهيرو والـ SEO';
$pageSubtitle = 'تخصيص هوية الموقع، الألوان، بيانات التواصل، العناوين، وتحسين محركات البحث';

$currentLogo   = setting($settings, 'logo', 'css/logo.jpeg');
$currentHeroBg = setting($settings, 'hero_bg', 'css/hero.jpg');
$curColor      = setting($settings, 'primary_color', '#F26722');

require_once __DIR__ . '/includes/header.php';
?>

<style>
  .settings-tabs {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 8px;
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    box-shadow: var(--shadow-card);
    margin-bottom: 22px;
  }
  .settings-tabs .nav-link {
    border-radius: 12px;
    font-weight: 800;
    font-size: 0.88rem;
    color: var(--text-muted);
    padding: 10px 16px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.22s ease;
    border: none;
    background: transparent;
  }
  .settings-tabs .nav-link:hover {
    color: var(--primary);
    background: var(--bg-card-subtle);
  }
  .settings-tabs .nav-link.active {
    background: linear-gradient(135deg, var(--primary) 0%, #ff8243 100%);
    color: #fff;
    box-shadow: 0 8px 18px rgba(242, 103, 34, 0.28);
  }
  .upload-zone {
    border: 2px dashed var(--border-color);
    border-radius: 16px;
    padding: 18px;
    background: var(--bg-card-subtle);
    transition: border-color 0.25s ease;
  }
  .upload-zone:hover {
    border-color: var(--primary);
  }
  .color-swatch {
    width: 32px;
    height: 32px;
    border-radius: 9px;
    border: 2px solid #fff;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.15);
    cursor: pointer;
    transition: transform 0.2s ease;
  }
  .color-swatch:hover {
    transform: scale(1.12);
  }
  .serp-preview {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 20px;
  }
  .serp-url {
    font-size: 0.8rem;
    color: #16a34a;
    font-weight: 700;
    direction: ltr;
    text-align: right;
  }
  .serp-title {
    font-size: 1.15rem;
    font-weight: 800;
    color: #2563eb;
    margin: 4px 0 6px;
    line-height: 1.4;
  }
  html[data-theme="dark"] .serp-title { color: #60a5fa; }
  .serp-desc {
    font-size: 0.88rem;
    color: var(--text-muted);
    line-height: 1.7;
    margin: 0;
  }
  .hero-live-preview {
    position: relative;
    border-radius: 18px;
    overflow: hidden;
    min-height: 240px;
    background-size: cover;
    background-position: center;
    display: flex;
    align-items: center;
    padding: 28px;
    color: #fff;
    border: 1px solid var(--border-color);
  }
  .hero-live-preview::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(to left, rgba(0,0,0,0.82), rgba(0,0,0,0.38));
  }
  .hero-live-preview > div {
    position: relative;
    z-index: 2;
  }
</style>

<form method="POST" action="settings.php" enctype="multipart/form-data" id="settingsForm">
  <?= csrf_field() ?>
  <input type="hidden" name="active_tab" id="activeTabInput" value="<?= e($activeTab) ?>" />

  <!-- أزرار التبويبات -->
  <ul class="nav settings-tabs fade-up" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link <?= $activeTab === 'brand' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tab-brand" data-tab-name="brand" type="button" role="tab">
        <i class="fa-solid fa-palette"></i> الهوية والتواصل
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link <?= $activeTab === 'hero' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tab-hero" data-tab-name="hero" type="button" role="tab">
        <i class="fa-solid fa-panorama"></i> قسم الهيرو
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link <?= $activeTab === 'headings' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tab-headings" data-tab-name="headings" type="button" role="tab">
        <i class="fa-solid fa-heading"></i> عناوين الأقسام
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link <?= $activeTab === 'seo' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tab-seo" data-tab-name="seo" type="button" role="tab">
        <i class="fa-solid fa-magnifying-glass-chart"></i> الـ SEO والمشاركة
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link <?= $activeTab === 'footer' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tab-footer" data-tab-name="footer" type="button" role="tab">
        <i class="fa-solid fa-shoe-prints"></i> الفوتر والحقوق
      </button>
    </li>
  </ul>

  <div class="tab-content fade-up delay-1">

    <!-- ========= 1. الهوية والتواصل ========= -->
    <div class="tab-pane fade <?= $activeTab === 'brand' ? 'show active' : '' ?>" id="tab-brand" role="tabpanel">
      <div class="row g-4">
        <div class="col-lg-7">
          <div class="dash-card h-100">
            <div class="dash-card-header">
              <h3 class="dash-card-title"><i class="fa-solid fa-building"></i> البيانات الأساسية والتواصل</h3>
            </div>
            <div class="dash-card-body">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">اسم الموقع / العلامة التجارية</label>
                  <input type="text" name="site_name" class="form-control" value="<?= e(setting($settings, 'site_name', 'ودّي Waddi')) ?>" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">عنوان قائمة الموبايل الجانبية</label>
                  <input type="text" name="mobile_nav_title" class="form-control" value="<?= e(setting($settings, 'mobile_nav_title', 'ودّي Waddi - جدة والمملكة')) ?>" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">رقم الهاتف (للاتصال المباشر)</label>
                  <input type="text" name="phone" class="form-control" dir="ltr" value="<?= e(setting($settings, 'phone', '0561340393')) ?>" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">رقم الواتساب (بكود الدولة بدون +)</label>
                  <input type="text" name="whatsapp" class="form-control" dir="ltr" placeholder="966561340393" value="<?= e(setting($settings, 'whatsapp', '966561340393')) ?>" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">عدد صور الأعمال الظاهرة مبدئياً</label>
                  <input type="number" name="works_initial_count" min="4" max="100" class="form-control" value="<?= e(setting($settings, 'works_initial_count', '16')) ?>" />
                  <small style="color:var(--text-muted);">باقي الصور تظهر عند الضغط على زر "شاهد جميع الأعمال".</small>
                </div>
                <div class="col-md-6">
                  <label class="form-label">اللون الأساسي للموقع واللوحة</label>
                  <div class="d-flex align-items-center gap-2">
                    <input type="color" id="primaryColorPicker" class="form-control form-control-color p-1" style="width:52px;height:44px;cursor:pointer;" value="<?= e($curColor) ?>" />
                    <input type="text" name="primary_color" id="primaryColorHex" class="form-control" dir="ltr" value="<?= e($curColor) ?>" />
                  </div>
                  <div class="d-flex align-items-center gap-2 mt-2">
                    <?php foreach (['#F26722', '#e11d48', '#2563eb', '#16a34a', '#d97706', '#7c3aed'] as $swatch): ?>
                      <button type="button" class="color-swatch js-swatch" style="background: <?= $swatch ?>;" data-color="<?= $swatch ?>" title="<?= $swatch ?>"></button>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="dash-card h-100">
            <div class="dash-card-header">
              <h3 class="dash-card-title"><i class="fa-solid fa-image"></i> شعار الموقع (Logo)</h3>
            </div>
            <div class="dash-card-body d-flex flex-column justify-content-center">
              <div class="upload-zone text-center">
                <div class="mx-auto mb-3 p-3 rounded-4 d-flex align-items-center justify-content-center" style="background:#000;max-width:240px;height:120px;">
                  <img id="logoPreviewImg" src="<?= e(adminAsset($currentLogo)) ?>" alt="معاينة الشعار" style="max-height:92px;max-width:100%;object-fit:contain;" />
                </div>
                <label class="btn-soft cursor-pointer mb-2" style="cursor:pointer;">
                  <i class="fa-solid fa-cloud-arrow-up"></i>
                  <span>اختيار شعار جديد</span>
                  <input type="file" name="logo_file" accept="image/*" class="d-none" data-preview-img="#logoPreviewImg" />
                </label>
                <div class="small mt-1" style="color:var(--text-muted);" dir="ltr">المسار الحالي: <?= e($currentLogo) ?></div>
                <div class="small" style="color:var(--text-muted);">يفضّل PNG أو JPEG أو WEBP بخلفية مناسبة للون الأسود.</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ========= 2. قسم الهيرو ========= -->
    <div class="tab-pane fade <?= $activeTab === 'hero' ? 'show active' : '' ?>" id="tab-hero" role="tabpanel">
      <div class="dash-card mb-4">
        <div class="dash-card-header">
          <h3 class="dash-card-title"><i class="fa-solid fa-display"></i> معاينة حية لقسم الهيرو</h3>
        </div>
        <div class="dash-card-body">
          <div class="hero-live-preview" id="heroLivePreview" style="background-image: url('<?= e(adminAsset($currentHeroBg)) ?>');">
            <div style="max-width: 680px;">
              <span class="d-inline-block px-3 py-1 rounded-pill mb-2 fw-bold" style="background: rgba(242,103,34,0.22); color: var(--primary); font-size: 0.8rem;" id="pvHeroBadge"><?= e(setting($settings, 'hero_badge')) ?></span>
              <h2 class="fw-black mb-2" style="font-size: clamp(1.4rem, 2.8vw, 2.1rem); line-height: 1.3;">
                <span id="pvHeroBefore"><?= e(setting($settings, 'hero_title_before')) ?></span>
                <span style="color: var(--primary);" id="pvHeroHighlight"><?= e(setting($settings, 'hero_title_highlight')) ?></span>
              </h2>
              <p class="mb-3 small" style="color: #e2e8f0; line-height: 1.8;" id="pvHeroSub"><?= e(setting($settings, 'hero_subtitle')) ?></p>
              <div class="d-flex flex-wrap gap-2">
                <span class="btn btn-sm rounded-pill px-4 fw-bold text-white" style="background: var(--primary);" id="pvBtnWa"><?= e(setting($settings, 'hero_btn_wa')) ?></span>
                <span class="btn btn-sm btn-outline-light rounded-pill px-4 fw-bold" id="pvBtnCall"><?= e(setting($settings, 'hero_btn_call')) ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="dash-card">
        <div class="dash-card-header">
          <h3 class="dash-card-title"><i class="fa-solid fa-pen-nib"></i> تعديل محتوى وخلفية الهيرو</h3>
        </div>
        <div class="dash-card-body">
          <div class="row g-3">
            <div class="col-12">
              <div class="upload-zone d-flex flex-column flex-md-row align-items-center gap-3">
                <img id="heroBgPreviewThumb" src="<?= e(adminAsset($currentHeroBg)) ?>" alt="خلفية الهيرو" class="rounded-3 object-fit-cover" style="width:170px;height:96px;border:1px solid var(--border-color);" />
                <div class="flex-grow-1 text-center text-md-end">
                  <div class="fw-bold mb-1">صورة خلفية الهيرو الرئيسية</div>
                  <div class="small mb-2" style="color:var(--text-muted);" dir="ltr">المسار الحالي: <?= e($currentHeroBg) ?></div>
                  <label class="btn-soft" style="cursor:pointer;">
                    <i class="fa-solid fa-upload"></i>
                    <span>رفع صورة خلفية جديدة</span>
                    <input type="file" name="hero_bg_file" id="heroBgFileInput" accept="image/*" class="d-none" data-preview-img="#heroBgPreviewThumb" />
                  </label>
                </div>
              </div>
            </div>
            <div class="col-12">
              <label class="form-label">الشارة العلوية (Badge)</label>
              <input type="text" name="hero_badge" data-live="#pvHeroBadge" class="form-control" value="<?= e(setting($settings, 'hero_badge')) ?>" />
            </div>
            <div class="col-md-8">
              <label class="form-label">العنوان الرئيسي (الجزء الأبيض)</label>
              <input type="text" name="hero_title_before" data-live="#pvHeroBefore" class="form-control" value="<?= e(setting($settings, 'hero_title_before')) ?>" />
            </div>
            <div class="col-md-4">
              <label class="form-label">الجزء الملوّن بالبرتقالي</label>
              <input type="text" name="hero_title_highlight" data-live="#pvHeroHighlight" class="form-control" value="<?= e(setting($settings, 'hero_title_highlight')) ?>" />
            </div>
            <div class="col-12">
              <label class="form-label">النص التوضيحي تحت العنوان</label>
              <textarea name="hero_subtitle" data-live="#pvHeroSub" rows="3" class="form-control"><?= e(setting($settings, 'hero_subtitle')) ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">نص زر واتساب</label>
              <input type="text" name="hero_btn_wa" data-live="#pvBtnWa" class="form-control" value="<?= e(setting($settings, 'hero_btn_wa')) ?>" />
            </div>
            <div class="col-md-6">
              <label class="form-label">نص زر الاتصال</label>
              <input type="text" name="hero_btn_call" data-live="#pvBtnCall" class="form-control" value="<?= e(setting($settings, 'hero_btn_call')) ?>" />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ========= 3. عناوين الأقسام ========= -->
    <div class="tab-pane fade <?= $activeTab === 'headings' ? 'show active' : '' ?>" id="tab-headings" role="tabpanel">
      <div class="row g-4">
        <?php
        $headingGroups = [
            ['icon' => 'fa-award',            'label' => 'قسم لماذا ودّي؟',             'prefix' => 'why',          'has_desc' => true,  'has_btn' => false],
            ['icon' => 'fa-truck-fast',       'label' => 'قسم خدماتنا',                 'prefix' => 'services',     'has_desc' => false, 'has_btn' => false],
            ['icon' => 'fa-shoe-prints',      'label' => 'قسم كيف نعمل؟ (الخطوات)',     'prefix' => 'steps',        'has_desc' => false, 'has_btn' => false],
            ['icon' => 'fa-list-check',       'label' => 'قسم خطة التنظيم (فكرة 2)',    'prefix' => 'idea2',        'has_desc' => true,  'has_btn' => false],
            ['icon' => 'fa-images',           'label' => 'قسم معرض الأعمال',            'prefix' => 'works',        'has_desc' => true,  'has_btn' => true],
            ['icon' => 'fa-map-location-dot', 'label' => 'قسم التغطية الشاملة والأحياء','prefix' => 'areas',        'has_desc' => true,  'has_btn' => false],
            ['icon' => 'fa-wand-magic-sparkles','label'=> 'قسم الأداة الذكية للطلبات',  'prefix' => 'calc',         'has_desc' => true,  'has_btn' => true],
            ['icon' => 'fa-newspaper',        'label' => 'قسم المقالات',                'prefix' => 'articles',     'has_desc' => false, 'has_btn' => false],
            ['icon' => 'fa-star',             'label' => 'قسم آراء العملاء',            'prefix' => 'testimonials', 'has_desc' => false, 'has_btn' => false],
            ['icon' => 'fa-circle-question',  'label' => 'قسم الأسئلة الشائعة',         'prefix' => 'faq',          'has_desc' => false, 'has_btn' => false],
        ];
        foreach ($headingGroups as $grp):
          $p = $grp['prefix'];
        ?>
          <div class="col-lg-6">
            <div class="dash-card h-100">
              <div class="dash-card-header py-3">
                <h3 class="dash-card-title fs-6"><i class="fa-solid <?= $grp['icon'] ?>"></i> <?= e($grp['label']) ?></h3>
              </div>
              <div class="dash-card-body">
                <div class="row g-2">
                  <div class="col-md-5">
                    <label class="form-label small">الشارة (Badge)</label>
                    <input type="text" name="<?= $p ?>_badge" class="form-control form-control-sm" value="<?= e(setting($settings, $p . '_badge')) ?>" />
                  </div>
                  <div class="col-md-7">
                    <label class="form-label small">العنوان الرئيسي</label>
                    <input type="text" name="<?= $p ?>_title" class="form-control form-control-sm" value="<?= e(setting($settings, $p . '_title')) ?>" />
                  </div>
                  <?php if ($grp['has_desc']): ?>
                    <div class="col-12">
                      <label class="form-label small">الوصف التوضيحي</label>
                      <textarea name="<?= $p ?>_desc" rows="2" class="form-control form-control-sm"><?= e(setting($settings, $p . '_desc')) ?></textarea>
                    </div>
                  <?php endif; ?>
                  <?php if ($grp['has_btn']): ?>
                    <div class="col-12">
                      <label class="form-label small">نص الزر</label>
                      <input type="text" name="<?= $p ?>_btn" class="form-control form-control-sm" value="<?= e(setting($settings, $p . '_btn')) ?>" />
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- ========= 4. الـ SEO والمشاركة ========= -->
    <div class="tab-pane fade <?= $activeTab === 'seo' ? 'show active' : '' ?>" id="tab-seo" role="tabpanel">
      <div class="row g-4">
        <div class="col-lg-7">
          <div class="dash-card">
            <div class="dash-card-header">
              <h3 class="dash-card-title"><i class="fa-brands fa-google"></i> إعدادات محركات البحث (SEO) و Open Graph</h3>
            </div>
            <div class="dash-card-body">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">عنوان الصفحة في المتصفح وجوجل (Title)</label>
                  <input type="text" name="site_title" id="seoTitleInput" class="form-control" value="<?= e(setting($settings, 'site_title')) ?>" />
                </div>
                <div class="col-12">
                  <label class="form-label">وصف الميتا (Meta Description)</label>
                  <textarea name="meta_description" id="seoDescInput" rows="3" class="form-control"><?= e(setting($settings, 'meta_description')) ?></textarea>
                </div>
                <div class="col-12">
                  <label class="form-label">الكلمات المفتاحية (Meta Keywords)</label>
                  <textarea name="meta_keywords" rows="3" class="form-control"><?= e(setting($settings, 'meta_keywords')) ?></textarea>
                </div>
                <div class="col-md-6">
                  <label class="form-label">عنوان المشاركة (OG Title)</label>
                  <input type="text" name="og_title" class="form-control" value="<?= e(setting($settings, 'og_title')) ?>" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">المؤلف / المصمم (Meta Author)</label>
                  <input type="text" name="meta_author" class="form-control" value="<?= e(setting($settings, 'meta_author')) ?>" />
                </div>
                <div class="col-12">
                  <label class="form-label">وصف المشاركة في واتساب وفيسبوك (OG Description)</label>
                  <textarea name="og_description" rows="2" class="form-control"><?= e(setting($settings, 'og_description')) ?></textarea>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="dash-card h-100">
            <div class="dash-card-header">
              <h3 class="dash-card-title"><i class="fa-solid fa-eye"></i> معاينة نتيجة البحث في جوجل</h3>
            </div>
            <div class="dash-card-body">
              <div class="serp-preview">
                <div class="serp-url">https://waddimoving.online/</div>
                <div class="serp-title" id="serpTitlePreview"><?= e(setting($settings, 'site_title')) ?></div>
                <p class="serp-desc" id="serpDescPreview"><?= e(setting($settings, 'meta_description')) ?></p>
              </div>
              <div class="mt-3 p-3 rounded-3 small" style="background: var(--primary-soft); color: var(--text-main);">
                <i class="fa-solid fa-lightbulb me-1" style="color:var(--primary);"></i>
                <strong>نصيحة SEO:</strong> يفضّل أن يكون العنوان بين 50–65 حرفاً والوصف بين 140–160 حرفاً مع وجود رقم التواصل والكلمة المفتاحية "نقل عفش جدة".
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ========= 5. الفوتر والحقوق ========= -->
    <div class="tab-pane fade <?= $activeTab === 'footer' ? 'show active' : '' ?>" id="tab-footer" role="tabpanel">
      <div class="dash-card">
        <div class="dash-card-header">
          <h3 class="dash-card-title"><i class="fa-solid fa-copyright"></i> بيانات التذييل (Footer) وحقوق الملكية</h3>
        </div>
        <div class="dash-card-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">نبذة الشركة في الفوتر</label>
              <textarea name="footer_about" rows="3" class="form-control"><?= e(setting($settings, 'footer_about')) ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">المنطقة الجغرافية</label>
              <input type="text" name="footer_region" class="form-control" value="<?= e(setting($settings, 'footer_region')) ?>" />
            </div>
            <div class="col-md-6">
              <label class="form-label">نص حقوق النشر</label>
              <input type="text" name="footer_copyright" class="form-control" value="<?= e(setting($settings, 'footer_copyright')) ?>" />
            </div>
            
          </div>
        </div>
      </div>
    </div>

  </div>

  <!-- شريط الحفظ الثابت بالأسفل -->
  <div class="dash-card mt-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-2 fade-up delay-2" style="position: sticky; bottom: 14px; z-index: 900;">
    <span class="small fw-bold" style="color: var(--text-muted);">
      <i class="fa-solid fa-circle-info me-1" style="color:var(--primary);"></i>
      تُحفظ تغييرات جميع التبويبات دفعة واحدة وتظهر فوراً في الموقع.
    </span>
    <button type="submit" class="btn-waddi px-4">
      <i class="fa-solid fa-floppy-disk"></i>
      <span>حفظ كافة الإعدادات</span>
    </button>
  </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // حفظ اسم التبويب النشط
  const tabInput = document.getElementById('activeTabInput');
  document.querySelectorAll('.settings-tabs [data-tab-name]').forEach(btn => {
    btn.addEventListener('shown.bs.tab', () => {
      tabInput.value = btn.dataset.tabName;
    });
  });

  // مزامنة منتقي اللون الأساسي
  const colorPicker = document.getElementById('primaryColorPicker');
  const colorHex    = document.getElementById('primaryColorHex');
  if (colorPicker && colorHex) {
    colorPicker.addEventListener('input', () => { colorHex.value = colorPicker.value.toUpperCase(); });
    colorHex.addEventListener('input', () => {
      if (/^#[0-9a-fA-F]{6}$/.test(colorHex.value)) {
        colorPicker.value = colorHex.value;
      }
    });
    document.querySelectorAll('.js-swatch').forEach(btn => {
      btn.addEventListener('click', () => {
        colorPicker.value = btn.dataset.color;
        colorHex.value = btn.dataset.color.toUpperCase();
      });
    });
  }

  // تحديث المعاينة الحية للهيرو
  document.querySelectorAll('[data-live]').forEach(input => {
    const target = document.querySelector(input.dataset.live);
    if (!target) return;
    input.addEventListener('input', () => {
      target.textContent = input.value;
    });
  });

  const heroFileInput = document.getElementById('heroBgFileInput');
  const heroLivePrev  = document.getElementById('heroLivePreview');
  if (heroFileInput && heroLivePrev) {
    heroFileInput.addEventListener('change', () => {
      const file = heroFileInput.files && heroFileInput.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = (e) => {
        heroLivePrev.style.backgroundImage = `url('${e.target.result}')`;
      };
      reader.readAsDataURL(file);
    });
  }

  // تحديث معاينة Google SERP
  const seoT = document.getElementById('seoTitleInput');
  const seoD = document.getElementById('seoDescInput');
  const pvT  = document.getElementById('serpTitlePreview');
  const pvD  = document.getElementById('serpDescPreview');
  if (seoT && pvT) seoT.addEventListener('input', () => { pvT.textContent = seoT.value; });
  if (seoD && pvD) seoD.addEventListener('input', () => { pvD.textContent = seoD.value; });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>