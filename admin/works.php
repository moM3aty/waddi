<?php
require_once __DIR__ . '/includes/auth.php';

$defaultCategories = [
    'نقل وتغليف',
    'تغليف احترافي',
    'فك وتركيب',
    'أسطول الشاحنات',
    'نقل أجهزة',
    'أوناش رفع',
];

/**
 * إعادة ترتيب مصفوفة $_FILES عند الرفع المتعدد
 */
function normalizeMultipleFiles(array $filesPost): array {
    $normalized = [];
    if (!isset($filesPost['name']) || !is_array($filesPost['name'])) {
        return $normalized;
    }
    $count = count($filesPost['name']);
    for ($i = 0; $i < $count; $i++) {
        if (($filesPost['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $normalized[] = [
            'name'     => $filesPost['name'][$i],
            'type'     => $filesPost['type'][$i] ?? '',
            'tmp_name' => $filesPost['tmp_name'][$i] ?? '',
            'error'    => $filesPost['error'][$i],
            'size'     => $filesPost['size'][$i] ?? 0,
        ];
    }
    return $normalized;
}

// ====== معالجة طلبات POST ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // حماية في حال تجاوز حجم الملفات حد post_max_size في PHP
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        setFlash('error', 'حجم الملفات كبير جداً', 'تجاوز مجموع الصور الحد المسموح به على السيرفر، جرّب رفع عدد أقل في كل مرة.');
        header('Location: works.php');
        exit;
    }

    requireValidCsrf('works.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'upload_works') {
        $baseTitle = trim((string)($_POST['title'] ?? ''));
        $category  = trim((string)($_POST['category'] ?? 'نقل وتغليف'));
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if ($category === '') $category = 'نقل وتغليف';
        if ($baseTitle === '') $baseTitle = 'أعمال نقل عفش ودّي جدة';

        $files = isset($_FILES['images']) ? normalizeMultipleFiles($_FILES['images']) : [];
        if (empty($files)) {
            setFlash('warning', 'لم يتم اختيار صور', 'يرجى اختيار صورة واحدة على الأقل للرفع.');
            header('Location: works.php');
            exit;
        }

        $nextOrder = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM works")->fetchColumn();
        $stmtIns = $pdo->prepare("
            INSERT INTO works (title, category, image_path, sort_order, is_active)
            VALUES (:title, :cat, :path, :sort, :active)
        ");

        $uploaded = 0;
        $errors   = [];
        $totalFiles = count($files);

        foreach ($files as $idx => $file) {
            $res = uploadImage($file, 'works');
            if ($res['success']) {
                $finalTitle = $totalFiles > 1 ? ($baseTitle . ' ' . ($idx + 1)) : $baseTitle;
                $stmtIns->execute([
                    ':title'  => mb_substr($finalTitle, 0, 180),
                    ':cat'    => mb_substr($category, 0, 80),
                    ':path'   => $res['path'],
                    ':sort'   => $nextOrder++,
                    ':active' => $isActive,
                ]);
                $uploaded++;
            } else {
                $errors[] = ($file['name'] ?? 'صورة') . ': ' . ($res['error'] ?? 'فشل الرفع');
            }
        }

        if ($uploaded > 0 && empty($errors)) {
            setFlash('success', 'تم الرفع بنجاح', "تم إضافة {$uploaded} صورة إلى معرض الأعمال بنجاح.");
        } elseif ($uploaded > 0) {
            setFlash('warning', "تم رفع {$uploaded} صورة مع بعض الملاحظات", implode(' | ', array_slice($errors, 0, 3)));
        } else {
            setFlash('error', 'فشل الرفع', implode(' | ', array_slice($errors, 0, 3)));
        }

        header('Location: works.php');
        exit;
    }

    if ($action === 'update_work') {
        $id        = (int)($_POST['id'] ?? 0);
        $title     = trim((string)($_POST['title'] ?? ''));
        $category  = trim((string)($_POST['category'] ?? 'نقل وتغليف'));
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        $stmtCur = $pdo->prepare("SELECT * FROM works WHERE id = :id LIMIT 1");
        $stmtCur->execute([':id' => $id]);
        $current = $stmtCur->fetch();

        if (!$current) {
            setFlash('error', 'غير موجود', 'الصورة المطلوبة غير موجودة.');
            header('Location: works.php');
            exit;
        }

        if ($title === '') $title = $current['title'];
        if ($category === '') $category = 'نقل وتغليف';

        $imagePath = $current['image_path'];
        $warnMsg   = '';

        if (isset($_FILES['replace_image']) && $_FILES['replace_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $res = uploadImage($_FILES['replace_image'], 'works');
            if ($res['success']) {
                deleteUploadedImage($current['image_path']);
                $imagePath = $res['path'];
            } else {
                $warnMsg = $res['error'] ?? 'فشل استبدال الصورة';
            }
        }

        $upd = $pdo->prepare("
            UPDATE works SET title = :title, category = :cat, image_path = :path, sort_order = :sort, is_active = :active
            WHERE id = :id
        ");
        $upd->execute([
            ':title'  => mb_substr($title, 0, 180),
            ':cat'    => mb_substr($category, 0, 80),
            ':path'   => $imagePath,
            ':sort'   => $sortOrder,
            ':active' => $isActive,
            ':id'     => $id,
        ]);

        if ($warnMsg !== '') {
            setFlash('warning', 'تم حفظ البيانات مع تنبيه للصورة', $warnMsg);
        } else {
            setFlash('success', 'تم التحديث', 'تم حفظ تعديلات الصورة بنجاح.');
        }

        header('Location: works.php');
        exit;
    }

    if ($action === 'toggle_work') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE works SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('success', 'تم التحديث', 'تم تغيير حالة عرض الصورة في المعرض.');
        }
        header('Location: works.php');
        exit;
    }

    if ($action === 'delete_work') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $st = $pdo->prepare("SELECT image_path FROM works WHERE id = :id LIMIT 1");
            $st->execute([':id' => $id]);
            $row = $st->fetch();
            if ($row) {
                $del = $pdo->prepare("DELETE FROM works WHERE id = :id");
                $del->execute([':id' => $id]);
                deleteUploadedImage($row['image_path']);
                setFlash('success', 'تم الحذف', 'تم حذف الصورة من معرض الأعمال.');
            }
        }
        header('Location: works.php');
        exit;
    }

    if ($action === 'bulk_action') {
        $bulkType = trim((string)($_POST['bulk_type'] ?? ''));
        $rawIds   = $_POST['ids'] ?? [];
        $ids      = array_values(array_filter(array_map('intval', is_array($rawIds) ? $rawIds : []), fn($v) => $v > 0));

        if (empty($ids)) {
            setFlash('warning', 'لا يوجد تحديد', 'حدد صورة واحدة على الأقل لتنفيذ الإجراء الجماعي.');
            header('Location: works.php');
            exit;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        if ($bulkType === 'show') {
            $st = $pdo->prepare("UPDATE works SET is_active = 1 WHERE id IN ($placeholders)");
            $st->execute($ids);
            setFlash('success', 'تم التفعيل الجماعي', 'تم إظهار ' . count($ids) . ' صورة في الموقع.');
        } elseif ($bulkType === 'hide') {
            $st = $pdo->prepare("UPDATE works SET is_active = 0 WHERE id IN ($placeholders)");
            $st->execute($ids);
            setFlash('success', 'تم الإخفاء الجماعي', 'تم إخفاء ' . count($ids) . ' صورة مؤقتاً.');
        } elseif ($bulkType === 'delete') {
            $stSel = $pdo->prepare("SELECT image_path FROM works WHERE id IN ($placeholders)");
            $stSel->execute($ids);
            $paths = $stSel->fetchAll(PDO::FETCH_COLUMN);

            $stDel = $pdo->prepare("DELETE FROM works WHERE id IN ($placeholders)");
            $stDel->execute($ids);
            foreach ($paths as $p) {
                deleteUploadedImage($p);
            }
            setFlash('success', 'تم الحذف الجماعي', 'تم حذف ' . count($ids) . ' صورة من المعرض.');
        }

        header('Location: works.php');
        exit;
    }
}

$pageTitle    = 'معرض الأعمال';
$pageSubtitle = 'إدارة صور الأعمال، الرفع المتعدد، التصنيفات، والترتيب مع معاينة مكبّرة';

$works = $pdo->query("SELECT * FROM works ORDER BY sort_order ASC, id ASC")->fetchAll();

$totalWorks   = count($works);
$activeWorks  = 0;
$hiddenWorks  = 0;
$catCounts    = [];
$worksJsList  = [];

foreach ($works as $w) {
    if ((int)$w['is_active'] === 1) $activeWorks++; else $hiddenWorks++;
    $cat = $w['category'] ?: 'نقل وتغليف';
    $catCounts[$cat] = ($catCounts[$cat] ?? 0) + 1;

    $worksJsList[] = [
        'id'         => (int)$w['id'],
        'title'      => $w['title'],
        'category'   => $cat,
        'image_path' => $w['image_path'],
        'image_url'  => adminAsset($w['image_path']),
        'sort_order' => (int)$w['sort_order'],
        'is_active'  => (int)$w['is_active'],
    ];
}

$allCategories = array_values(array_unique(array_merge($defaultCategories, array_keys($catCounts))));

require_once __DIR__ . '/includes/header.php';
?>

<style>
  .work-admin-card {
    overflow: hidden;
    display: flex;
    flex-direction: column;
    height: 100%;
    position: relative;
  }
  .work-admin-card.is-picked {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 3px rgba(242, 103, 34, 0.25);
  }
  .work-thumb-wrap {
    position: relative;
    aspect-ratio: 4 / 3;
    background: #0c0f15;
    overflow: hidden;
    cursor: pointer;
  }
  .work-thumb-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.45s ease;
  }
  .work-admin-card:hover .work-thumb-wrap img {
    transform: scale(1.07);
  }
  .work-thumb-shade {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.68) 0%, transparent 45%, rgba(0,0,0,0.45) 100%);
    pointer-events: none;
  }
  .work-select-box {
    position: absolute;
    top: 10px;
    right: 10px;
    z-index: 4;
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: rgba(15, 23, 42, 0.72);
    backdrop-filter: blur(6px);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    border: 1px solid rgba(255,255,255,0.25);
  }
  .work-select-box input {
    width: 16px;
    height: 16px;
    accent-color: var(--primary);
    cursor: pointer;
  }
  .work-status-float {
    position: absolute;
    top: 10px;
    left: 10px;
    z-index: 3;
    backdrop-filter: blur(8px);
  }
  .work-order-float {
    position: absolute;
    bottom: 10px;
    right: 10px;
    z-index: 3;
    background: var(--primary);
    color: #fff;
    font-size: 0.72rem;
    font-weight: 800;
    padding: 3px 9px;
    border-radius: 50px;
  }
  .work-zoom-hint {
    position: absolute;
    bottom: 10px;
    left: 10px;
    z-index: 3;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: rgba(0,0,0,0.65);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
  }
  .drop-zone {
    border: 2px dashed var(--border-color);
    border-radius: 18px;
    padding: 28px 20px;
    text-align: center;
    background: var(--bg-card-subtle);
    cursor: pointer;
    transition: all 0.25s ease;
  }
  .drop-zone:hover, .drop-zone.dragover {
    border-color: var(--primary);
    background: var(--primary-soft);
  }
  .multi-preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(84px, 1fr));
    gap: 10px;
    margin-top: 14px;
    max-height: 220px;
    overflow-y: auto;
  }
  .multi-preview-item {
    aspect-ratio: 1;
    border-radius: 12px;
    overflow: hidden;
    border: 1.5px solid var(--border-color);
    position: relative;
  }
  .multi-preview-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .bulk-toolbar {
    position: sticky;
    bottom: 14px;
    z-index: 950;
    background: #0c0f15;
    color: #fff;
    border: 1px solid rgba(242, 103, 34, 0.45);
    border-radius: 16px;
    padding: 12px 18px;
    box-shadow: 0 18px 36px rgba(0, 0, 0, 0.35);
    display: none;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 22px;
    animation: dashFadeUp 0.3s ease forwards;
  }
  .bulk-toolbar.show {
    display: flex;
  }
  .lb-nav-btn {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 1px solid rgba(255,255,255,0.2);
    background: rgba(12, 15, 21, 0.8);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
    z-index: 5;
  }
  .lb-nav-btn:hover {
    background: var(--primary);
    border-color: var(--primary);
  }
</style>

<!-- إحصائيات المعرض -->
<div class="row g-3 mb-4 fade-up">
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:var(--primary-soft);color:var(--primary);"><i class="fa-solid fa-images fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $totalWorks ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">إجمالي الصور</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(34,197,94,0.14);color:#16a34a;"><i class="fa-solid fa-eye fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $activeWorks ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">صور مفعّلة بالموقع</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(239,68,68,0.14);color:#dc2626;"><i class="fa-solid fa-eye-slash fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $hiddenWorks ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">صور مخفية</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(37,99,235,0.12);color:#2563eb;"><i class="fa-solid fa-tags fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= count($catCounts) ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">التصنيفات المستخدمة</div>
      </div>
    </div>
  </div>
</div>

<!-- شريط البحث والإضافة -->
<div class="filter-bar fade-up delay-1">
  <div class="position-relative flex-grow-1" style="min-width: 220px;">
    <i class="fa-solid fa-magnifying-glass position-absolute top-50 translate-middle-y" style="right:14px;color:var(--text-muted);"></i>
    <input type="text" id="workSearchInput" class="form-control" style="padding-right: 40px;" placeholder="ابحث بعنوان الصورة أو التصنيف..." />
  </div>

  <select id="workStatusFilter" class="form-select" style="width: auto; min-width: 140px;">
    <option value="all">كل الحالات</option>
    <option value="1">مفعّل بالموقع</option>
    <option value="0">مخفي مؤقتاً</option>
  </select>

  <button type="button" class="btn-soft" id="selectAllWorksBtn">
    <i class="fa-regular fa-square-check"></i>
    <span>تحديد الظاهر</span>
  </button>

  <button type="button" class="btn-waddi" data-bs-toggle="modal" data-bs-target="#uploadWorksModal">
    <i class="fa-solid fa-cloud-arrow-up"></i>
    <span>رفع صور جديدة</span>
  </button>
</div>

<!-- شرائح التصنيفات -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 fade-up delay-2">
  <div class="d-flex flex-wrap gap-2" id="workCategoryChips">
    <button type="button" class="filter-chip active" data-category="all">الكل (<?= $totalWorks ?>)</button>
    <?php foreach ($catCounts as $catName => $cnt): ?>
      <button type="button" class="filter-chip" data-category="<?= e($catName) ?>"><?= e($catName) ?> (<?= $cnt ?>)</button>
    <?php endforeach; ?>
  </div>
  <span class="small fw-bold" style="color: var(--text-muted);">
    النتائج: <strong id="worksVisibleCount" style="color: var(--primary);"><?= $totalWorks ?></strong>
  </span>
</div>

<!-- شبكة الصور -->
<div class="row g-3 g-lg-4 fade-up delay-3" id="worksAdminGrid">
  <?php foreach ($works as $idx => $w): ?>
    <?php
      $cat = $w['category'] ?: 'نقل وتغليف';
      $searchBlob = $w['title'] . ' ' . $cat . ' ' . $w['image_path'];
    ?>
    <div class="col-6 col-md-4 col-xl-3 work-grid-item"
         data-category="<?= e($cat) ?>"
         data-active="<?= (int)$w['is_active'] ?>"
         data-search="<?= e($searchBlob) ?>">
      <div class="dash-card dash-card-hover work-admin-card" data-work-id="<?= (int)$w['id'] ?>">
        <div class="work-thumb-wrap js-open-lightbox" data-idx="<?= $idx ?>">
          <img src="<?= e(adminAsset($w['image_path'])) ?>" alt="<?= e($w['title']) ?>" loading="lazy" />
          <div class="work-thumb-shade"></div>

          <label class="work-select-box" onclick="event.stopPropagation();" title="تحديد للإجراء الجماعي">
            <input type="checkbox" class="js-work-checkbox" value="<?= (int)$w['id'] ?>" />
          </label>

          <span class="status-pill-soft work-status-float <?= (int)$w['is_active'] === 1 ? 'status-completed' : 'status-cancelled' ?>">
            <?= (int)$w['is_active'] === 1 ? 'ظاهر' : 'مخفي' ?>
          </span>

          <span class="work-order-float">#<?= (int)$w['sort_order'] ?></span>
          <span class="work-zoom-hint"><i class="fa-solid fa-magnifying-glass-plus"></i></span>
        </div>

        <div class="p-3 d-flex flex-column flex-grow-1">
          <div class="small fw-extrabold mb-1" style="color: var(--primary);">
            <i class="fa-solid fa-tag me-1"></i><?= e($cat) ?>
          </div>
          <div class="fw-bold small mb-3 flex-grow-1 text-truncate" title="<?= e($w['title']) ?>"><?= e($w['title']) ?></div>

          <div class="d-flex align-items-center gap-1 pt-2 border-top" style="border-color: var(--border-color) !important;">
            <button type="button" class="btn-soft py-1 px-2 flex-grow-1 justify-content-center js-edit-work" data-idx="<?= $idx ?>">
              <i class="fa-solid fa-pen-to-square"></i>
              <span class="small">تعديل</span>
            </button>

            <form method="POST" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_work" />
              <input type="hidden" name="id" value="<?= (int)$w['id'] ?>" />
              <button type="submit" class="btn-soft py-1 px-2 <?= (int)$w['is_active'] === 1 ? 'text-warning' : 'text-success' ?>" title="<?= (int)$w['is_active'] === 1 ? 'إخفاء' : 'إظهار' ?>">
                <i class="fa-solid <?= (int)$w['is_active'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
              </button>
            </form>

            <form method="POST" class="d-inline js-confirm-delete" data-title="حذف الصورة" data-text="هل أنت متأكد من حذف &quot;<?= e($w['title']) ?>&quot; من المعرض؟">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_work" />
              <input type="hidden" name="id" value="<?= (int)$w['id'] ?>" />
              <button type="submit" class="btn-soft py-1 px-2 text-danger" title="حذف">
                <i class="fa-solid fa-trash-can"></i>
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div id="worksEmpty" class="dash-card text-center py-5 <?= count($works) > 0 ? 'd-none' : '' ?>" style="color: var(--text-muted);">
  <i class="fa-solid fa-images fa-3x mb-3 opacity-50 d-block"></i>
  <p class="fw-bold mb-1">لا توجد صور مطابقة للفلتر الحالي</p>
  <small>اضغط على "رفع صور جديدة" لإضافة أعمال فريقك.</small>
</div>

<!-- شريط الإجراءات الجماعية العائم -->
<form method="POST" action="works.php" id="bulkWorksForm" class="bulk-toolbar">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="bulk_action" />
  <input type="hidden" name="bulk_type" id="bulkTypeInput" value="" />
  <div id="bulkIdsContainer"></div>

  <div class="d-flex align-items-center gap-2">
    <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: var(--primary); font-size: 0.85rem;">
      تم تحديد <span id="bulkSelectedCount">0</span> صورة
    </span>
    <button type="button" class="btn btn-sm btn-link text-light text-decoration-none" id="clearSelectionBtn">إلغاء التحديد</button>
  </div>

  <div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-sm btn-success rounded-3 fw-bold px-3 js-bulk-btn" data-type="show">
      <i class="fa-solid fa-eye me-1"></i> إظهار المحدد
    </button>
    <button type="button" class="btn btn-sm btn-warning rounded-3 fw-bold px-3 js-bulk-btn" data-type="hide">
      <i class="fa-solid fa-eye-slash me-1"></i> إخفاء المحدد
    </button>
    <button type="button" class="btn btn-sm btn-danger rounded-3 fw-bold px-3 js-bulk-btn" data-type="delete">
      <i class="fa-solid fa-trash-can me-1"></i> حذف المحدد
    </button>
  </div>
</form>

<!-- مودال رفع صور متعددة -->
<div class="modal fade" id="uploadWorksModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form method="POST" action="works.php" enctype="multipart/form-data" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="upload_works" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-cloud-arrow-up me-2" style="color: var(--primary);"></i>رفع صور جديدة (متعدد)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">عنوان العمل / الوصف البديل (Alt)</label>
            <input type="text" name="title" class="form-control" value="أعمال نقل عفش ودّي جدة" required />
            <small style="color: var(--text-muted);">عند رفع عدة صور سيتم ترقيمها تلقائياً.</small>
          </div>
          <div class="col-md-6">
            <label class="form-label">التصنيف</label>
            <input type="text" name="category" list="worksCategoriesList" class="form-control" value="نقل وتغليف" placeholder="اختر أو اكتب تصنيفاً جديداً" required />
            <datalist id="worksCategoriesList">
              <?php foreach ($allCategories as $cName): ?>
                <option value="<?= e($cName) ?>"></option>
              <?php endforeach; ?>
            </datalist>
          </div>
        </div>

        <label class="drop-zone w-100 d-block" id="worksDropZone">
          <input type="file" name="images[]" id="multiWorksInput" accept="image/*" multiple class="d-none" required />
          <i class="fa-solid fa-cloud-arrow-up fa-3x mb-2" style="color: var(--primary);"></i>
          <div class="fw-black mb-1">اسحب الصور وأفلتها هنا أو اضغط للاختيار</div>
          <div class="small" style="color: var(--text-muted);">يدعم الرفع المتعدد (JPG, PNG, WEBP, GIF — بحد أقصى 8MB لكل صورة)</div>
          <div class="mt-2 small fw-bold d-none" id="multiSelectedSummary" style="color: var(--primary);"></div>
        </label>

        <div class="multi-preview-grid d-none" id="multiPreviewGrid"></div>

        <div class="form-check form-switch mt-3 p-2 ps-5 rounded-3 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color);">
          <label class="form-check-label fw-bold small mb-0" for="uploadWorkActive">عرض الصور مباشرة في الموقع بعد الرفع</label>
          <input class="form-check-input ms-0" type="checkbox" name="is_active" id="uploadWorkActive" value="1" checked />
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn-waddi px-4"><i class="fa-solid fa-upload"></i> رفع وحفظ الصور</button>
      </div>
    </form>
  </div>
</div>

<!-- مودال تعديل صورة واحدة -->
<div class="modal fade" id="editWorkModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="works.php" enctype="multipart/form-data" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_work" />
      <input type="hidden" name="id" id="editWorkId" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2" style="color: var(--primary);"></i>تعديل بيانات الصورة</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="text-center mb-3 p-2 rounded-4" style="background: var(--bg-card-subtle); border: 1px solid var(--border-color);">
          <img id="editWorkPreview" src="" alt="معاينة" class="rounded-3 object-fit-cover w-100 mb-2" style="max-height: 210px;" />
          <label class="btn-soft btn-sm w-100 justify-content-center" style="cursor:pointer;">
            <i class="fa-solid fa-arrows-rotate"></i> استبدال ملف الصورة (اختياري)
            <input type="file" name="replace_image" accept="image/*" class="d-none" data-preview-img="#editWorkPreview" />
          </label>
        </div>

        <div class="mb-3">
          <label class="form-label">عنوان الصورة</label>
          <input type="text" name="title" id="editWorkTitle" class="form-control" required />
        </div>
        <div class="row g-3">
          <div class="col-md-7">
            <label class="form-label">التصنيف</label>
            <input type="text" name="category" id="editWorkCat" list="worksCategoriesList" class="form-control" required />
          </div>
          <div class="col-md-5">
            <label class="form-label">الترتيب</label>
            <input type="number" name="sort_order" id="editWorkSort" class="form-control" min="0" />
          </div>
        </div>
        <div class="form-check form-switch mt-3 p-2 ps-5 rounded-3 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color);">
          <label class="form-check-label fw-bold small mb-0" for="editWorkActive">إظهار الصورة في المعرض</label>
          <input class="form-check-input ms-0" type="checkbox" name="is_active" id="editWorkActive" value="1" />
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn-waddi px-4"><i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات</button>
      </div>
    </form>
  </div>
</div>

<!-- مودال Lightbox للمعاينة المكبّرة -->
<div class="modal fade" id="workLightboxModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-dark border-0 overflow-hidden">
      <div class="modal-header border-0 pb-2 text-white">
        <div style="min-width:0;">
          <h6 class="modal-title fw-bold text-truncate mb-0" id="lbTitle"></h6>
          <small style="color: #cbd5e1;" id="lbMeta"></small>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>
      <div class="modal-body p-2 position-relative text-center" style="background: #000;">
        <button type="button" class="lb-nav-btn" style="right: 14px;" id="lbPrevBtn" aria-label="السابقة"><i class="fa-solid fa-chevron-right"></i></button>
        <img id="lbImage" src="" alt="" class="img-fluid rounded-3" style="max-height: 76vh; margin: auto;" />
        <button type="button" class="lb-nav-btn" style="left: 14px;" id="lbNextBtn" aria-label="التالية"><i class="fa-solid fa-chevron-left"></i></button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const WORKS_DATA = <?= json_encode($worksJsList, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

  // ====== الفلاتر والبحث ======
  const filterCtrl = window.bindInstantFilter({
    searchSelector: '#workSearchInput',
    itemSelector: '#worksAdminGrid .work-grid-item',
    emptySelector: '#worksEmpty',
    countSelector: '#worksVisibleCount'
  });

  document.querySelectorAll('#workCategoryChips .filter-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#workCategoryChips .filter-chip').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      filterCtrl.setFilter('category', btn.dataset.category);
    });
  });

  document.getElementById('workStatusFilter').addEventListener('change', (e) => {
    filterCtrl.setFilter('active', e.target.value);
  });

  // ====== التحديد الجماعي ======
  const bulkToolbar = document.getElementById('bulkWorksForm');
  const bulkCountEl = document.getElementById('bulkSelectedCount');
  const bulkIdsBox  = document.getElementById('bulkIdsContainer');
  const bulkTypeInp = document.getElementById('bulkTypeInput');
  const checkboxes  = Array.from(document.querySelectorAll('.js-work-checkbox'));

  function syncBulkUI() {
    const selected = checkboxes.filter(c => c.checked);
    bulkCountEl.textContent = selected.length;
    bulkToolbar.classList.toggle('show', selected.length > 0);
    checkboxes.forEach(c => {
      const card = c.closest('.work-admin-card');
      if (card) card.classList.toggle('is-picked', c.checked);
    });
  }

  checkboxes.forEach(c => c.addEventListener('change', syncBulkUI));

  document.getElementById('selectAllWorksBtn').addEventListener('click', () => {
    const visibleChecks = checkboxes.filter(c => !c.closest('.work-grid-item').classList.contains('d-none'));
    const allChecked = visibleChecks.length > 0 && visibleChecks.every(c => c.checked);
    visibleChecks.forEach(c => { c.checked = !allChecked; });
    syncBulkUI();
  });

  document.getElementById('clearSelectionBtn').addEventListener('click', () => {
    checkboxes.forEach(c => { c.checked = false; });
    syncBulkUI();
  });

  document.querySelectorAll('.js-bulk-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const selected = checkboxes.filter(c => c.checked);
      if (selected.length === 0) return;

      const type = btn.dataset.type;
      const submitBulk = () => {
        bulkTypeInp.value = type;
        bulkIdsBox.innerHTML = '';
        selected.forEach(c => {
          const h = document.createElement('input');
          h.type = 'hidden';
          h.name = 'ids[]';
          h.value = c.value;
          bulkIdsBox.appendChild(h);
        });
        bulkToolbar.submit();
      };

      if (type === 'delete') {
        window.confirmAction({
          title: 'تأكيد الحذف الجماعي',
          text: `هل أنت متأكد من حذف ${selected.length} صورة نهائياً؟`,
          confirmText: 'نعم، احذف المحدد'
        }).then(res => { if (res.isConfirmed) submitBulk(); });
      } else {
        submitBulk();
      }
    });
  });

  // ====== معاينة الرفع المتعدد والسحب والإفلات ======
  const dropZone   = document.getElementById('worksDropZone');
  const multiInput = document.getElementById('multiWorksInput');
  const previewBox = document.getElementById('multiPreviewGrid');
  const summaryEl  = document.getElementById('multiSelectedSummary');

  function renderMultiPreview(fileList) {
    previewBox.innerHTML = '';
    const files = Array.from(fileList || []).filter(f => f.type.startsWith('image/'));
    if (files.length === 0) {
      previewBox.classList.add('d-none');
      summaryEl.classList.add('d-none');
      return;
    }
    summaryEl.textContent = `تم تجهيز ${files.length} صورة للرفع`;
    summaryEl.classList.remove('d-none');
    previewBox.classList.remove('d-none');

    files.slice(0, 24).forEach(file => {
      const reader = new FileReader();
      reader.onload = (ev) => {
        const div = document.createElement('div');
        div.className = 'multi-preview-item';
        const img = document.createElement('img');
        img.src = ev.target.result;
        img.alt = file.name;
        div.appendChild(img);
        previewBox.appendChild(div);
      };
      reader.readAsDataURL(file);
    });
  }

  multiInput.addEventListener('change', () => renderMultiPreview(multiInput.files));
  ['dragenter', 'dragover'].forEach(evName => {
    dropZone.addEventListener(evName, (e) => {
      e.preventDefault();
      dropZone.classList.add('dragover');
    });
  });
  ['dragleave', 'drop'].forEach(evName => {
    dropZone.addEventListener(evName, (e) => {
      e.preventDefault();
      dropZone.classList.remove('dragover');
    });
  });
  dropZone.addEventListener('drop', (e) => {
    const dt = e.dataTransfer;
    if (dt && dt.files && dt.files.length > 0) {
      multiInput.files = dt.files;
      renderMultiPreview(dt.files);
    }
  });

  // ====== تعديل صورة ======
  const editModal = new bootstrap.Modal(document.getElementById('editWorkModal'));
  document.querySelectorAll('.js-edit-work').forEach(btn => {
    btn.addEventListener('click', () => {
      const item = WORKS_DATA[parseInt(btn.dataset.idx, 10)];
      if (!item) return;
      document.getElementById('editWorkId').value = item.id;
      document.getElementById('editWorkPreview').src = item.image_url;
      document.getElementById('editWorkTitle').value = item.title;
      document.getElementById('editWorkCat').value = item.category;
      document.getElementById('editWorkSort').value = item.sort_order;
      document.getElementById('editWorkActive').checked = item.is_active === 1;
      editModal.show();
    });
  });

  // ====== Lightbox للتصفح المكبّر ======
  const lbModalEl = document.getElementById('workLightboxModal');
  const lbModal   = new bootstrap.Modal(lbModalEl);
  let lbIndex     = 0;

  function showLightbox(idx) {
    if (!WORKS_DATA.length) return;
    lbIndex = (idx + WORKS_DATA.length) % WORKS_DATA.length;
    const w = WORKS_DATA[lbIndex];
    document.getElementById('lbImage').src = w.image_url;
    document.getElementById('lbImage').alt = w.title;
    document.getElementById('lbTitle').textContent = w.title;
    document.getElementById('lbMeta').textContent = `${w.category} • ترتيب #${w.sort_order} • (${lbIndex + 1} / ${WORKS_DATA.length})`;
  }

  document.querySelectorAll('.js-open-lightbox').forEach(el => {
    el.addEventListener('click', () => {
      showLightbox(parseInt(el.dataset.idx, 10));
      lbModal.show();
    });
  });

  document.getElementById('lbPrevBtn').addEventListener('click', () => showLightbox(lbIndex - 1));
  document.getElementById('lbNextBtn').addEventListener('click', () => showLightbox(lbIndex + 1));
  document.addEventListener('keydown', (e) => {
    if (!lbModalEl.classList.contains('show')) return;
    if (e.key === 'ArrowRight') showLightbox(lbIndex - 1);
    if (e.key === 'ArrowLeft') showLightbox(lbIndex + 1);
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>