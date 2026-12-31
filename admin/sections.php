<?php
require_once __DIR__ . '/includes/auth.php';

$sectionLabels = [
    'about'         => 'من نحن',
    'packing'       => 'خدمة التغليف الاحترافي',
    'fleet'         => 'الأسطول الحديث',
    'kitchen'       => 'عناية خاصة بالمطبخ',
    'appliances'    => 'نقل الأجهزة الثقيلة',
    'carpentry'     => 'فك وتركيب احترافي',
    'loading'       => 'تنظيم التحميل',
    'crane'         => 'ونش رفع العفش (الأدوار العليا)',
    'team_quality'  => 'جودة ميدانية (صورتان)',
    'idea_climate'  => 'فكرة 1: نصيحة مناخية',
    'idea_kids'     => 'فكرة 3: عناية بالأسر',
    'idea_art'      => 'فكرة 4: قطع فنية',
    'guarantee'     => 'الضمان والثقة',
    'fast_response' => 'سرعة الاستجابة',
    'contact_cta'   => 'تواصل معنا (دعوة للحجز)',
];

$layoutLabels = [
    'normal'      => 'صورة يمين / نص يسار',
    'reverse'     => 'نص يمين / صورة يسار',
    'tall_left'   => 'صورة طولية + نص',
    'double_img'  => 'صورتان متجاورتان + نص',
    'contact_cta' => 'قسم تواصل بزرّين',
];

/**
 * التحقق من أمان روابط الأزرار
 */
function sanitizeSectionLink(?string $url): ?string {
    $u = trim((string)$url);
    if ($u === '') {
        return null;
    }
    if (preg_match('/^(#|tel:|mailto:|https?:\/\/|\/)/i', $u)) {
        return mb_substr($u, 0, 255);
    }
    // منع روابط javascript: أو data:
    if (preg_match('/^(javascript|data|vbscript):/i', $u)) {
        return '#contact';
    }
    return mb_substr($u, 0, 255);
}

// ====== معالجة طلبات POST ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('sections.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_section') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE page_sections SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('success', 'تم التحديث', 'تم تغيير حالة ظهور القسم في الموقع الرئيسي.');
        }
        header('Location: sections.php');
        exit;
    }

    if ($action === 'update_section') {
        $id = (int)($_POST['id'] ?? 0);
        $stmtCur = $pdo->prepare("SELECT * FROM page_sections WHERE id = :id LIMIT 1");
        $stmtCur->execute([':id' => $id]);
        $current = $stmtCur->fetch();

        if (!$current) {
            setFlash('error', 'غير موجود', 'القسم المطلوب غير موجود في قاعدة البيانات.');
            header('Location: sections.php');
            exit;
        }

        $badge     = trim((string)($_POST['badge'] ?? ''));
        $title     = trim((string)($_POST['title'] ?? ''));
        $content   = trim((string)($_POST['content'] ?? ''));
        $content2  = trim((string)($_POST['content_2'] ?? ''));
        $imageAlt  = trim((string)($_POST['image_alt'] ?? ''));
        $image2Alt = trim((string)($_POST['image_2_alt'] ?? ''));
        $btnText   = trim((string)($_POST['btn_text'] ?? ''));
        $btnLink   = sanitizeSectionLink($_POST['btn_link'] ?? '');
        $btn2Text  = trim((string)($_POST['btn2_text'] ?? ''));
        $btn2Link  = sanitizeSectionLink($_POST['btn2_link'] ?? '');
        $theme     = ($_POST['theme'] ?? 'dark') === 'soft' ? 'soft' : 'dark';
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if ($badge === '' || $title === '' || $content === '') {
            setFlash('warning', 'بيانات ناقصة', 'الشارة والعنوان والفقرة الأولى حقول مطلوبة.');
            header('Location: sections.php');
            exit;
        }

        $imagePath  = $current['image'];
        $image2Path = $current['image_2'];
        $uploadErrors = [];

        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $res1 = uploadImage($_FILES['image_file'], 'sections');
            if ($res1['success']) {
                deleteUploadedImage($current['image']);
                $imagePath = $res1['path'];
            } else {
                $uploadErrors[] = 'الصورة الأولى: ' . ($res1['error'] ?? 'فشل الرفع');
            }
        }

        if ($current['layout_type'] === 'double_img' && isset($_FILES['image_2_file']) && $_FILES['image_2_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $res2 = uploadImage($_FILES['image_2_file'], 'sections');
            if ($res2['success']) {
                deleteUploadedImage($current['image_2']);
                $image2Path = $res2['path'];
            } else {
                $uploadErrors[] = 'الصورة الثانية: ' . ($res2['error'] ?? 'فشل الرفع');
            }
        }

        $upd = $pdo->prepare("
            UPDATE page_sections SET
                badge = :badge,
                title = :title,
                content = :content,
                content_2 = :content_2,
                image = :image,
                image_alt = :image_alt,
                image_2 = :image_2,
                image_2_alt = :image_2_alt,
                btn_text = :btn_text,
                btn_link = :btn_link,
                btn2_text = :btn2_text,
                btn2_link = :btn2_link,
                theme = :theme,
                sort_order = :sort_order,
                is_active = :is_active
            WHERE id = :id
        ");

        $upd->execute([
            ':badge'       => mb_substr($badge, 0, 150),
            ':title'       => mb_substr($title, 0, 255),
            ':content'     => $content,
            ':content_2'   => $content2 !== '' ? $content2 : null,
            ':image'       => $imagePath,
            ':image_alt'   => $imageAlt !== '' ? mb_substr($imageAlt, 0, 255) : null,
            ':image_2'     => $image2Path,
            ':image_2_alt' => $image2Alt !== '' ? mb_substr($image2Alt, 0, 255) : null,
            ':btn_text'    => $btnText !== '' ? mb_substr($btnText, 0, 120) : null,
            ':btn_link'    => $btnText !== '' ? $btnLink : null,
            ':btn2_text'   => $btn2Text !== '' ? mb_substr($btn2Text, 0, 120) : null,
            ':btn2_link'   => $btn2Text !== '' ? $btn2Link : null,
            ':theme'       => $theme,
            ':sort_order'  => $sortOrder,
            ':is_active'   => $isActive,
            ':id'          => $id,
        ]);

        if (!empty($uploadErrors)) {
            setFlash('warning', 'تم حفظ النصوص مع تنبيه للصور', implode(' | ', $uploadErrors));
        } else {
            setFlash('success', 'تم حفظ القسم بنجاح', 'تم تحديث محتوى "' . $title . '" وتطبيقه مباشرة على الموقع.');
        }

        header('Location: sections.php');
        exit;
    }
}

$pageTitle    = 'الأقسام النصية والمصورة';
$pageSubtitle = 'إدارة وتعديل جميع أقسام الصفحة الرئيسية (الـ 15 قسماً) بالصور والنصوص والأزرار';

$sections = $pdo->query("SELECT * FROM page_sections ORDER BY sort_order ASC, id ASC")->fetchAll();

$totalSec  = count($sections);
$activeSec = 0;
$darkSec   = 0;
$softSec   = 0;
$sectionsJsMap = [];

foreach ($sections as $s) {
    if ((int)$s['is_active'] === 1) $activeSec++;
    if ($s['theme'] === 'dark') $darkSec++; else $softSec++;

    $sectionsJsMap[(int)$s['id']] = [
        'id'           => (int)$s['id'],
        'section_key'  => $s['section_key'],
        'friendly'     => $sectionLabels[$s['section_key']] ?? $s['section_key'],
        'html_id'      => $s['html_id'] ?? '',
        'badge'        => $s['badge'],
        'title'        => $s['title'],
        'content'      => $s['content'],
        'content_2'    => $s['content_2'] ?? '',
        'image'        => $s['image'] ?? '',
        'image_url'    => adminAsset($s['image'] ?? 'css/p (1).jpg'),
        'image_alt'    => $s['image_alt'] ?? '',
        'image_2'      => $s['image_2'] ?? '',
        'image_2_url'  => !empty($s['image_2']) ? adminAsset($s['image_2']) : '',
        'image_2_alt'  => $s['image_2_alt'] ?? '',
        'btn_text'     => $s['btn_text'] ?? '',
        'btn_link'     => $s['btn_link'] ?? '',
        'btn2_text'    => $s['btn2_text'] ?? '',
        'btn2_link'    => $s['btn2_link'] ?? '',
        'theme'        => $s['theme'],
        'layout_type'  => $s['layout_type'],
        'layout_label' => $layoutLabels[$s['layout_type']] ?? $s['layout_type'],
        'sort_order'   => (int)$s['sort_order'],
        'is_active'    => (int)$s['is_active'],
    ];
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
  .sec-card {
    display: flex;
    flex-direction: column;
    height: 100%;
    overflow: hidden;
  }
  .sec-media {
    position: relative;
    height: 175px;
    background: #0c0f15;
    overflow: hidden;
    border-bottom: 1px solid var(--border-color);
  }
  .sec-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.45s ease;
  }
  .sec-card:hover .sec-media img {
    transform: scale(1.06);
  }
  .sec-media-double {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2px;
    height: 100%;
    background: var(--border-color);
  }
  .sec-media-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.72) 0%, rgba(0,0,0,0.06) 55%, rgba(0,0,0,0.35) 100%);
    pointer-events: none;
  }
  .sec-top-badges {
    position: absolute;
    top: 12px;
    right: 12px;
    left: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    z-index: 2;
  }
  .sec-pill-dark {
    background: rgba(15, 23, 42, 0.85);
    backdrop-filter: blur(8px);
    color: #fff;
    border: 1px solid rgba(255,255,255,0.18);
    font-size: 0.72rem;
    font-weight: 800;
    padding: 4px 10px;
    border-radius: 50px;
  }
  .sec-pill-soft {
    background: rgba(255, 255, 255, 0.92);
    color: #0f172a;
    font-size: 0.72rem;
    font-weight: 800;
    padding: 4px 10px;
    border-radius: 50px;
  }
  .sec-order-badge {
    position: absolute;
    bottom: 10px;
    right: 12px;
    background: var(--primary);
    color: #fff;
    font-size: 0.73rem;
    font-weight: 800;
    padding: 3px 10px;
    border-radius: 50px;
    z-index: 2;
  }
  .sec-key-badge {
    position: absolute;
    bottom: 10px;
    left: 12px;
    background: rgba(0, 0, 0, 0.65);
    backdrop-filter: blur(6px);
    color: #f8fafc;
    font-size: 0.72rem;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 50px;
    z-index: 2;
    direction: ltr;
  }
  .sec-excerpt {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    font-size: 0.87rem;
    line-height: 1.7;
    color: var(--text-muted);
  }
  .upload-preview-box {
    border: 2px dashed var(--border-color);
    border-radius: 14px;
    padding: 12px;
    background: var(--bg-card-subtle);
    transition: border-color 0.25s ease;
  }
  .upload-preview-box:hover {
    border-color: var(--primary);
  }
</style>

<!-- ملخص سريع -->
<div class="row g-3 mb-4 fade-up">
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:var(--primary-soft);color:var(--primary);"><i class="fa-solid fa-layer-group fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $totalSec ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">إجمالي الأقسام</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(34,197,94,0.14);color:#16a34a;"><i class="fa-solid fa-circle-check fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $activeSec ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">أقسام ظاهرة بالموقع</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(15,23,42,0.12);color:var(--text-main);"><i class="fa-solid fa-moon fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $darkSec ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">أقسام بخلفية داكنة</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(245,158,11,0.15);color:#d97706;"><i class="fa-solid fa-sun fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $softSec ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">أقسام بخلفية فاتحة</div>
      </div>
    </div>
  </div>
</div>

<!-- شريط البحث والفلاتر -->
<div class="filter-bar fade-up delay-1">
  <div class="position-relative flex-grow-1" style="min-width: 230px;">
    <i class="fa-solid fa-magnifying-glass position-absolute top-50 translate-middle-y" style="right:14px;color:var(--text-muted);"></i>
    <input type="text" id="secSearchInput" class="form-control" style="padding-right: 40px;" placeholder="ابحث بعنوان القسم، الشارة، المحتوى أو اسم القسم..." />
  </div>

  <div class="d-flex flex-wrap gap-2" id="secThemeChips">
    <button type="button" class="filter-chip active" data-theme="all">الكل</button>
    <button type="button" class="filter-chip" data-theme="dark"><i class="fa-solid fa-moon me-1"></i> داكن</button>
    <button type="button" class="filter-chip" data-theme="soft"><i class="fa-solid fa-sun me-1"></i> فاتح</button>
  </div>

  <select id="secStatusFilter" class="form-select" style="width: auto; min-width: 145px;">
    <option value="all">جميع الحالات</option>
    <option value="1">مفعّل وظاهر</option>
    <option value="0">مخفي مؤقتاً</option>
  </select>

  <span class="small fw-bold ms-auto" style="color: var(--text-muted);">
    النتائج: <strong id="secVisibleCount" style="color: var(--primary);"><?= $totalSec ?></strong>
  </span>
</div>

<!-- شبكة بطاقات الأقسام -->
<div class="row g-4 fade-up delay-2" id="sectionsGrid">
  <?php foreach ($sections as $sec): ?>
    <?php
      $friendlyName = $sectionLabels[$sec['section_key']] ?? $sec['section_key'];
      $layoutName   = $layoutLabels[$sec['layout_type']] ?? $sec['layout_type'];
      $plainContent = trim(strip_tags($sec['content'] . ' ' . ($sec['content_2'] ?? '')));
      $searchBlob   = $friendlyName . ' ' . $sec['section_key'] . ' ' . $sec['badge'] . ' ' . $sec['title'] . ' ' . $plainContent;
    ?>
    <div class="col-md-6 col-xl-4 sec-item"
         data-theme="<?= e($sec['theme']) ?>"
         data-active="<?= (int)$sec['is_active'] ?>"
         data-search="<?= e($searchBlob) ?>">
      <div class="dash-card dash-card-hover sec-card">
        <div class="sec-media">
          <?php if ($sec['layout_type'] === 'double_img' && !empty($sec['image_2'])): ?>
            <div class="sec-media-double">
              <img src="<?= e(adminAsset($sec['image'])) ?>" alt="<?= e($sec['image_alt'] ?: $sec['title']) ?>" loading="lazy" />
              <img src="<?= e(adminAsset($sec['image_2'])) ?>" alt="<?= e($sec['image_2_alt'] ?: $sec['title']) ?>" loading="lazy" />
            </div>
          <?php else: ?>
            <img src="<?= e(adminAsset($sec['image'])) ?>" alt="<?= e($sec['image_alt'] ?: $sec['title']) ?>" loading="lazy" />
          <?php endif; ?>
          <div class="sec-media-overlay"></div>

          <div class="sec-top-badges">
            <span class="<?= $sec['theme'] === 'dark' ? 'sec-pill-dark' : 'sec-pill-soft' ?>">
              <i class="fa-solid <?= $sec['theme'] === 'dark' ? 'fa-moon' : 'fa-sun' ?> me-1"></i>
              <?= $sec['theme'] === 'dark' ? 'خلفية داكنة' : 'خلفية فاتحة' ?>
            </span>
            <span class="status-pill-soft <?= (int)$sec['is_active'] === 1 ? 'status-completed' : 'status-cancelled' ?>" style="backdrop-filter: blur(8px);">
              <i class="fa-solid <?= (int)$sec['is_active'] === 1 ? 'fa-eye' : 'fa-eye-slash' ?>"></i>
              <?= (int)$sec['is_active'] === 1 ? 'ظاهر' : 'مخفي' ?>
            </span>
          </div>

          <span class="sec-order-badge"><i class="fa-solid fa-hashtag"></i> ترتيب <?= (int)$sec['sort_order'] ?></span>
          <span class="sec-key-badge"><?= e($sec['section_key']) ?></span>
        </div>

        <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
          <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
            <span class="badge rounded-pill px-3 py-1 fw-bold" style="background: var(--primary-soft); color: var(--primary); font-size: 0.76rem;">
              <?= e($sec['badge']) ?>
            </span>
            <span class="small fw-bold" style="color: var(--text-muted);" title="نوع التصميم">
              <i class="fa-solid fa-table-columns me-1"></i><?= e($friendlyName) ?>
            </span>
          </div>

          <h5 class="fw-black mb-2" style="font-size: 1.04rem; line-height: 1.45;"><?= e($sec['title']) ?></h5>
          <p class="sec-excerpt mb-3 flex-grow-1"><?= e($plainContent) ?></p>

          <div class="d-flex flex-wrap gap-2 mb-3 small" style="color: var(--text-muted);">
            <span class="px-2 py-1 rounded-2" style="background: var(--bg-card-subtle); border: 1px solid var(--border-color);">
              <i class="fa-solid fa-grip me-1"></i><?= e($layoutName) ?>
            </span>
            <?php if (!empty($sec['btn_text'])): ?>
              <span class="px-2 py-1 rounded-2" style="background: var(--bg-card-subtle); border: 1px solid var(--border-color);">
                <i class="fa-solid fa-hand-pointer me-1" style="color:var(--primary);"></i><?= e($sec['btn_text']) ?>
              </span>
            <?php endif; ?>
            <?php if (!empty($sec['html_id'])): ?>
              <span class="px-2 py-1 rounded-2" dir="ltr" style="background: var(--bg-card-subtle); border: 1px solid var(--border-color);">
                #<?= e($sec['html_id']) ?>
              </span>
            <?php endif; ?>
          </div>

          <div class="d-flex align-items-center gap-2 pt-3 border-top" style="border-color: var(--border-color) !important;">
            <button type="button" class="btn-waddi flex-grow-1 justify-content-center py-2 js-edit-section" data-id="<?= (int)$sec['id'] ?>">
              <i class="fa-solid fa-pen-to-square"></i>
              <span>تعديل القسم</span>
            </button>

            <form method="POST" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_section" />
              <input type="hidden" name="id" value="<?= (int)$sec['id'] ?>" />
              <button type="submit"
                      class="btn-soft py-2 px-3 <?= (int)$sec['is_active'] === 1 ? 'text-warning' : 'text-success' ?>"
                      title="<?= (int)$sec['is_active'] === 1 ? 'إخفاء القسم مؤقتاً' : 'إظهار القسم بالموقع' ?>">
                <i class="fa-solid <?= (int)$sec['is_active'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div id="sectionsEmpty" class="dash-card text-center py-5 d-none fade-up" style="color: var(--text-muted);">
  <i class="fa-solid fa-layer-group fa-3x mb-3 opacity-50 d-block"></i>
  <p class="fw-bold mb-1">لا توجد أقسام مطابقة لبحثك</p>
  <small>جرّب مسح نص البحث أو اختيار "الكل" من الفلاتر.</small>
</div>

<!-- مودال تعديل القسم -->
<div class="modal fade" id="editSectionModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <form method="POST" action="sections.php" enctype="multipart/form-data" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_section" />
      <input type="hidden" name="id" id="secEditId" />

      <div class="modal-header">
        <div>
          <h5 class="modal-title fw-bold d-flex align-items-center gap-2 mb-0">
            <i class="fa-solid fa-layer-group" style="color: var(--primary);"></i>
            <span>تعديل قسم: <span id="secEditFriendly"></span></span>
          </h5>
          <small style="color: var(--text-muted);" id="secEditLayoutHint"></small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label">الشارة العلوية (Badge)</label>
            <input type="text" name="badge" id="secEditBadge" class="form-control" required />
          </div>
          <div class="col-md-7">
            <label class="form-label">العنوان الرئيسي للقسم</label>
            <input type="text" name="title" id="secEditTitle" class="form-control" required />
          </div>

          <div class="col-12">
            <label class="form-label">الفقرة الأولى (المحتوى الأساسي)</label>
            <textarea name="content" id="secEditContent" rows="4" class="form-control" required></textarea>
            <small style="color: var(--text-muted);">
              <i class="fa-solid fa-circle-info me-1" style="color: var(--primary);"></i>
              لإبراز كلمة بخط عريض يمكنك إحاطتها بالوسم <code dir="ltr">&lt;strong&gt;ودّي&lt;/strong&gt;</code> بأمان.
            </small>
          </div>

          <div class="col-12">
            <label class="form-label">الفقرة الثانية (اختيارية)</label>
            <textarea name="content_2" id="secEditContent2" rows="3" class="form-control" placeholder="اتركها فارغة إن كان القسم فقرة واحدة فقط..."></textarea>
          </div>

          <!-- الصورة الأولى -->
          <div class="col-md-6" id="secImg1Col">
            <div class="upload-preview-box h-100">
              <div class="fw-bold small mb-2"><i class="fa-solid fa-image me-1" style="color:var(--primary);"></i> الصورة الرئيسية</div>
              <img id="secEditImg1Prev" src="" alt="معاينة الصورة 1" class="w-100 rounded-3 object-fit-cover mb-2" style="height: 150px; border: 1px solid var(--border-color);" />
              <label class="btn-soft btn-sm w-100 justify-content-center mb-2" style="cursor:pointer;">
                <i class="fa-solid fa-cloud-arrow-up"></i> تغيير الصورة
                <input type="file" name="image_file" accept="image/*" class="d-none" data-preview-img="#secEditImg1Prev" />
              </label>
              <input type="text" name="image_alt" id="secEditImg1Alt" class="form-control form-control-sm" placeholder="وصف الصورة لمحركات البحث (Alt)" />
            </div>
          </div>

          <!-- الصورة الثانية (لقسم double_img فقط) -->
          <div class="col-md-6 d-none" id="secImg2Col">
            <div class="upload-preview-box h-100">
              <div class="fw-bold small mb-2"><i class="fa-solid fa-images me-1" style="color:var(--primary);"></i> الصورة الثانية</div>
              <img id="secEditImg2Prev" src="" alt="معاينة الصورة 2" class="w-100 rounded-3 object-fit-cover mb-2" style="height: 150px; border: 1px solid var(--border-color);" />
              <label class="btn-soft btn-sm w-100 justify-content-center mb-2" style="cursor:pointer;">
                <i class="fa-solid fa-cloud-arrow-up"></i> تغيير الصورة الثانية
                <input type="file" name="image_2_file" accept="image/*" class="d-none" data-preview-img="#secEditImg2Prev" />
              </label>
              <input type="text" name="image_2_alt" id="secEditImg2Alt" class="form-control form-control-sm" placeholder="وصف الصورة الثانية (Alt)" />
            </div>
          </div>

          <!-- إعدادات الأزرار -->
          <div class="col-md-6">
            <label class="form-label">نص الزر الأساسي (اختياري)</label>
            <input type="text" name="btn_text" id="secEditBtnText" class="form-control" placeholder="مثال: احجز الونش الآن" />
          </div>
          <div class="col-md-6">
            <label class="form-label">رابط الزر الأساسي</label>
            <input type="text" name="btn_link" id="secEditBtnLink" class="form-control" dir="ltr" placeholder="#contact أو tel:0561340393 أو https://..." />
          </div>

          <div class="col-md-6 d-none" id="secBtn2TextCol">
            <label class="form-label">نص الزر الثاني</label>
            <input type="text" name="btn2_text" id="secEditBtn2Text" class="form-control" placeholder="مثال: اتصال مباشر" />
          </div>
          <div class="col-md-6 d-none" id="secBtn2LinkCol">
            <label class="form-label">رابط الزر الثاني</label>
            <input type="text" name="btn2_link" id="secEditBtn2Link" class="form-control" dir="ltr" placeholder="tel:0561340393" />
          </div>

          <!-- إعدادات المظهر والحالة -->
          <div class="col-md-4">
            <label class="form-label">لون خلفية القسم</label>
            <select name="theme" id="secEditTheme" class="form-select">
              <option value="dark">داكن (أسود)</option>
              <option value="soft">فاتح (رمادي ناعم)</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">الترتيب</label>
            <input type="number" name="sort_order" id="secEditSort" class="form-control" min="0" max="999" />
          </div>
          <div class="col-md-4 d-flex align-items-end">
            <div class="form-check form-switch p-2 ps-5 rounded-3 w-100 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color); min-height: 45px;">
              <label class="form-check-label fw-bold small mb-0" for="secEditActive">إظهار القسم بالموقع</label>
              <input class="form-check-input ms-0" type="checkbox" name="is_active" id="secEditActive" value="1" style="cursor:pointer;" />
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn-waddi px-4">
          <i class="fa-solid fa-floppy-disk"></i>
          <span>حفظ تعديلات القسم</span>
        </button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const SECTIONS_DATA = <?= json_encode($sectionsJsMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

  const filterCtrl = window.bindInstantFilter({
    searchSelector: '#secSearchInput',
    itemSelector: '#sectionsGrid .sec-item',
    emptySelector: '#sectionsEmpty',
    countSelector: '#secVisibleCount'
  });

  document.querySelectorAll('#secThemeChips .filter-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#secThemeChips .filter-chip').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      filterCtrl.setFilter('theme', btn.dataset.theme);
    });
  });

  document.getElementById('secStatusFilter').addEventListener('change', (e) => {
    filterCtrl.setFilter('active', e.target.value);
  });

  const editModal = new bootstrap.Modal(document.getElementById('editSectionModal'));
  const img1Col   = document.getElementById('secImg1Col');
  const img2Col   = document.getElementById('secImg2Col');
  const btn2TCol  = document.getElementById('secBtn2TextCol');
  const btn2LCol  = document.getElementById('secBtn2LinkCol');

  document.querySelectorAll('.js-edit-section').forEach(btn => {
    btn.addEventListener('click', () => {
      const data = SECTIONS_DATA[btn.dataset.id];
      if (!data) return;

      document.getElementById('secEditId').value = data.id;
      document.getElementById('secEditFriendly').textContent = data.friendly;
      document.getElementById('secEditLayoutHint').textContent = 'نمط العرض: ' + data.layout_label + ' (' + data.section_key + ')';
      document.getElementById('secEditBadge').value = data.badge;
      document.getElementById('secEditTitle').value = data.title;
      document.getElementById('secEditContent').value = data.content;
      document.getElementById('secEditContent2').value = data.content_2;
      document.getElementById('secEditImg1Prev').src = data.image_url;
      document.getElementById('secEditImg1Alt').value = data.image_alt;
      document.getElementById('secEditBtnText').value = data.btn_text;
      document.getElementById('secEditBtnLink').value = data.btn_link;
      document.getElementById('secEditBtn2Text').value = data.btn2_text;
      document.getElementById('secEditBtn2Link').value = data.btn2_link;
      document.getElementById('secEditTheme').value = data.theme;
      document.getElementById('secEditSort').value = data.sort_order;
      document.getElementById('secEditActive').checked = data.is_active === 1;

      const isDouble = data.layout_type === 'double_img';
      img1Col.className = isDouble ? 'col-md-6' : 'col-12';
      img2Col.classList.toggle('d-none', !isDouble);
      if (isDouble && data.image_2_url) {
        document.getElementById('secEditImg2Prev').src = data.image_2_url;
        document.getElementById('secEditImg2Alt').value = data.image_2_alt;
      }

      const isCta = data.layout_type === 'contact_cta';
      btn2TCol.classList.toggle('d-none', !isCta);
      btn2LCol.classList.toggle('d-none', !isCta);

      editModal.show();
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>