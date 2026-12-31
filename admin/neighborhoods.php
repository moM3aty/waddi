<?php
require_once __DIR__ . '/includes/auth.php';

$allowedRegions = [
    'jeddah' => ['label' => 'أحياء جدة',   'icon' => 'fa-building-user',    'color' => '#F26722', 'bg' => 'rgba(242,103,34,0.13)'],
    'ksa'    => ['label' => 'مدن المملكة', 'icon' => 'fa-map-location-dot', 'color' => '#2563eb', 'bg' => 'rgba(37,99,235,0.12)'],
];

// ====== معالجة طلبات POST ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('neighborhoods.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'add_area') {
        $name       = trim((string)($_POST['name'] ?? ''));
        $regionType = isset($allowedRegions[$_POST['region_type'] ?? '']) ? $_POST['region_type'] : 'jeddah';
        $sortOrder  = isset($_POST['sort_order']) && $_POST['sort_order'] !== '' ? (int)$_POST['sort_order'] : null;
        $isActive   = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '') {
            setFlash('warning', 'اسم مطلوب', 'يرجى كتابة اسم الحي أو المدينة.');
            header('Location: neighborhoods.php');
            exit;
        }

        if ($sortOrder === null) {
            $stMax = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM neighborhoods WHERE region_type = :rt");
            $stMax->execute([':rt' => $regionType]);
            $sortOrder = (int)$stMax->fetchColumn();
        }

        $stmt = $pdo->prepare("
            INSERT INTO neighborhoods (name, region_type, sort_order, is_active)
            VALUES (:name, :rt, :sort, :active)
        ");
        $stmt->execute([
            ':name'   => mb_substr($name, 0, 100),
            ':rt'     => $regionType,
            ':sort'   => $sortOrder,
            ':active' => $isActive,
        ]);

        setFlash('success', 'تمت الإضافة', 'تم إضافة "' . $name . '" إلى قائمة التغطية.');
        header('Location: neighborhoods.php');
        exit;
    }

    if ($action === 'bulk_add_areas') {
        $regionType = isset($allowedRegions[$_POST['region_type'] ?? '']) ? $_POST['region_type'] : 'jeddah';
        $rawText    = trim((string)($_POST['bulk_names'] ?? ''));
        $isActive   = isset($_POST['is_active']) ? 1 : 0;

        if ($rawText === '') {
            setFlash('warning', 'قائمة فارغة', 'ألصق أسماء الأحياء أو المدن (كل اسم في سطر أو مفصولة بفاصلة).');
            header('Location: neighborhoods.php');
            exit;
        }

        $parts = preg_split('/[\r\n,،]+/u', $rawText);
        $parts = array_filter(array_map('trim', $parts), function ($s) {
            return $s !== '';
        });

        $stExisting = $pdo->prepare("SELECT LOWER(TRIM(name)) FROM neighborhoods WHERE region_type = :rt");
        $stExisting->execute([':rt' => $regionType]);
        $existing = array_flip($stExisting->fetchAll(PDO::FETCH_COLUMN));

        $stMax = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM neighborhoods WHERE region_type = :rt");
        $stMax->execute([':rt' => $regionType]);
        $nextOrder = (int)$stMax->fetchColumn();

        $stIns = $pdo->prepare("
            INSERT INTO neighborhoods (name, region_type, sort_order, is_active)
            VALUES (:name, :rt, :sort, :active)
        ");

        $added   = 0;
        $skipped = 0;

        $pdo->beginTransaction();
        try {
            foreach ($parts as $item) {
                $clean = mb_substr($item, 0, 100);
                $key   = mb_strtolower($clean, 'UTF-8');
                if (isset($existing[$key])) {
                    $skipped++;
                    continue;
                }
                $stIns->execute([
                    ':name'   => $clean,
                    ':rt'     => $regionType,
                    ':sort'   => $nextOrder++,
                    ':active' => $isActive,
                ]);
                $existing[$key] = true;
                $added++;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            setFlash('error', 'خطأ أثناء الإضافة', 'تعذر حفظ القائمة الجماعية، يرجى المحاولة مرة أخرى.');
            header('Location: neighborhoods.php');
            exit;
        }

        $msg = "تم إضافة {$added} منطقة جديدة" . ($skipped > 0 ? " وتجاهل {$skipped} مكرر." : ".");
        setFlash($added > 0 ? 'success' : 'info', 'انتهت الإضافة الجماعية', $msg);
        header('Location: neighborhoods.php');
        exit;
    }

    if ($action === 'update_area') {
        $id         = (int)($_POST['id'] ?? 0);
        $name       = trim((string)($_POST['name'] ?? ''));
        $regionType = isset($allowedRegions[$_POST['region_type'] ?? '']) ? $_POST['region_type'] : 'jeddah';
        $sortOrder  = (int)($_POST['sort_order'] ?? 0);
        $isActive   = isset($_POST['is_active']) ? 1 : 0;

        if ($id <= 0 || $name === '') {
            setFlash('warning', 'بيانات غير مكتملة', 'يرجى التأكد من اسم المنطقة.');
            header('Location: neighborhoods.php');
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE neighborhoods SET name = :name, region_type = :rt, sort_order = :sort, is_active = :active
            WHERE id = :id
        ");
        $stmt->execute([
            ':name'   => mb_substr($name, 0, 100),
            ':rt'     => $regionType,
            ':sort'   => $sortOrder,
            ':active' => $isActive,
            ':id'     => $id,
        ]);

        setFlash('success', 'تم التحديث', 'تم حفظ تعديلات "' . $name . '" بنجاح.');
        header('Location: neighborhoods.php');
        exit;
    }

    if ($action === 'toggle_area') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE neighborhoods SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('success', 'تم التحديث', 'تم تغيير حالة عرض المنطقة في الموقع.');
        }
        header('Location: neighborhoods.php');
        exit;
    }

    if ($action === 'delete_area') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM neighborhoods WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('success', 'تم الحذف', 'تم حذف المنطقة نهائياً.');
        }
        header('Location: neighborhoods.php');
        exit;
    }
}

$pageTitle    = 'الأحياء ومدن التغطية';
$pageSubtitle = 'إدارة أحياء جدة ومدن المملكة الظاهرة في قسم التغطية والأداة الذكية للطلبات';

$areas = $pdo->query("SELECT * FROM neighborhoods ORDER BY FIELD(region_type,'jeddah','ksa'), sort_order ASC, id ASC")->fetchAll();

$counts     = ['all' => count($areas), 'jeddah' => 0, 'ksa' => 0, 'active' => 0];
$areasJsMap = [];

foreach ($areas as $ar) {
    $rt = isset($allowedRegions[$ar['region_type']]) ? $ar['region_type'] : 'jeddah';
    $counts[$rt]++;
    if ((int)$ar['is_active'] === 1) $counts['active']++;

    $areasJsMap[(int)$ar['id']] = [
        'id'          => (int)$ar['id'],
        'name'        => $ar['name'],
        'region_type' => $rt,
        'sort_order'  => (int)$ar['sort_order'],
        'is_active'   => (int)$ar['is_active'],
    ];
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
  .area-chip-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 13px 15px;
    border-radius: 14px;
    background: var(--bg-card);
    border: 1.5px solid var(--border-color);
    box-shadow: var(--shadow-card);
    transition: all 0.22s ease;
    height: 100%;
  }
  .area-chip-card:hover {
    border-color: var(--primary);
    transform: translateY(-2px);
  }
  .area-chip-card.is-hidden {
    opacity: 0.62;
    border-style: dashed;
  }
  .area-type-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
  }
  .area-mini-btn {
    width: 30px;
    height: 30px;
    padding: 0;
    border-radius: 9px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.78rem;
  }
</style>

<!-- إحصائيات -->
<div class="row g-3 mb-4 fade-up">
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:var(--primary-soft);color:var(--primary);"><i class="fa-solid fa-earth-asia fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $counts['all'] ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">إجمالي المناطق</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(242,103,34,0.13);color:#F26722;"><i class="fa-solid fa-building-user fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $counts['jeddah'] ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">أحياء جدة</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(37,99,235,0.12);color:#2563eb;"><i class="fa-solid fa-map-location-dot fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $counts['ksa'] ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">مدن المملكة</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(34,197,94,0.14);color:#16a34a;"><i class="fa-solid fa-circle-check fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $counts['active'] ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">مفعّلة بالموقع</div>
      </div>
    </div>
  </div>
</div>

<!-- شريط الأدوات -->
<div class="filter-bar fade-up delay-1">
  <div class="position-relative flex-grow-1" style="min-width: 220px;">
    <i class="fa-solid fa-magnifying-glass position-absolute top-50 translate-middle-y" style="right:14px;color:var(--text-muted);"></i>
    <input type="text" id="areaSearchInput" class="form-control" style="padding-right: 40px;" placeholder="ابحث باسم الحي أو المدينة..." />
  </div>

  <select id="areaStatusFilter" class="form-select" style="width: auto; min-width: 135px;">
    <option value="all">كل الحالات</option>
    <option value="1">ظاهر</option>
    <option value="0">مخفي</option>
  </select>

  <button type="button" class="btn-soft" data-bs-toggle="modal" data-bs-target="#bulkAddModal">
    <i class="fa-solid fa-list-ul" style="color: var(--primary);"></i>
    <span>إضافة جماعية سريعة</span>
  </button>

  <button type="button" class="btn-waddi" data-bs-toggle="modal" data-bs-target="#addAreaModal">
    <i class="fa-solid fa-plus"></i>
    <span>إضافة منطقة</span>
  </button>
</div>

<!-- شرائح التصنيف -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 fade-up delay-2">
  <div class="d-flex flex-wrap gap-2" id="areaTypeChips">
    <button type="button" class="filter-chip active" data-type="all">الكل (<?= $counts['all'] ?>)</button>
    <button type="button" class="filter-chip" data-type="jeddah"><i class="fa-solid fa-building-user me-1"></i>أحياء جدة (<?= $counts['jeddah'] ?>)</button>
    <button type="button" class="filter-chip" data-type="ksa"><i class="fa-solid fa-map-location-dot me-1"></i>مدن المملكة (<?= $counts['ksa'] ?>)</button>
  </div>
  <span class="small fw-bold" style="color: var(--text-muted);">
    النتائج: <strong id="areasVisibleCount" style="color: var(--primary);"><?= $counts['all'] ?></strong>
  </span>
</div>

<!-- شبكة الأحياء والمدن -->
<div class="row g-3 fade-up delay-3" id="areasGrid">
  <?php foreach ($areas as $ar): ?>
    <?php
      $rt         = isset($allowedRegions[$ar['region_type']]) ? $ar['region_type'] : 'jeddah';
      $meta       = $allowedRegions[$rt];
      $searchBlob = $ar['name'] . ' ' . $meta['label'];
    ?>
    <div class="col-sm-6 col-lg-4 col-xl-3 area-item"
         data-type="<?= e($rt) ?>"
         data-active="<?= (int)$ar['is_active'] ?>"
         data-search="<?= e($searchBlob) ?>">
      <div class="area-chip-card <?= (int)$ar['is_active'] === 0 ? 'is-hidden' : '' ?>">
        <div class="d-flex align-items-center gap-2" style="min-width:0;">
          <span class="area-type-dot" style="background: <?= e($meta['color']) ?>;" title="<?= e($meta['label']) ?>"></span>
          <div style="min-width:0;">
            <div class="fw-extrabold text-truncate" title="<?= e($ar['name']) ?>"><?= e($ar['name']) ?></div>
            <div class="small" style="color: var(--text-muted); font-size: 0.74rem;">
              <?= e($meta['label']) ?> • #<?= (int)$ar['sort_order'] ?>
              <?php if ((int)$ar['is_active'] === 0): ?>
                <span class="text-danger fw-bold">• مخفي</span>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="d-flex align-items-center gap-1 flex-shrink-0">
          <button type="button" class="btn-soft area-mini-btn js-edit-area" data-id="<?= (int)$ar['id'] ?>" title="تعديل">
            <i class="fa-solid fa-pen"></i>
          </button>
          <form method="POST" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_area" />
            <input type="hidden" name="id" value="<?= (int)$ar['id'] ?>" />
            <button type="submit" class="btn-soft area-mini-btn <?= (int)$ar['is_active'] === 1 ? 'text-warning' : 'text-success' ?>" title="<?= (int)$ar['is_active'] === 1 ? 'إخفاء' : 'إظهار' ?>">
              <i class="fa-solid <?= (int)$ar['is_active'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
            </button>
          </form>
          <form method="POST" class="d-inline js-confirm-delete" data-title="حذف المنطقة" data-text="هل تريد حذف &quot;<?= e($ar['name']) ?>&quot; من قائمة التغطية؟">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_area" />
            <input type="hidden" name="id" value="<?= (int)$ar['id'] ?>" />
            <button type="submit" class="btn-soft area-mini-btn text-danger" title="حذف">
              <i class="fa-solid fa-trash-can"></i>
            </button>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div id="areasEmpty" class="dash-card text-center py-5 <?= count($areas) > 0 ? 'd-none' : '' ?>" style="color: var(--text-muted);">
  <i class="fa-solid fa-map-location-dot fa-3x mb-3 opacity-50 d-block"></i>
  <p class="fw-bold mb-1">لا توجد مناطق مطابقة للبحث</p>
  <small>يمكنك استخدام "إضافة جماعية سريعة" لإدخال عشرات الأحياء دفعة واحدة.</small>
</div>

<!-- مودال إضافة منطقة واحدة -->
<div class="modal fade" id="addAreaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="neighborhoods.php" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_area" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-location-dot me-2" style="color: var(--primary);"></i>إضافة حي أو مدينة</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">الاسم</label>
          <input type="text" name="name" class="form-control" placeholder="مثال: أبحر الشمالية أو الطائف" required />
        </div>
        <div class="row g-3">
          <div class="col-md-7">
            <label class="form-label">التصنيف</label>
            <select name="region_type" class="form-select">
              <option value="jeddah">أحياء جدة</option>
              <option value="ksa">مدن المملكة</option>
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label">الترتيب</label>
            <input type="number" name="sort_order" class="form-control" min="0" placeholder="تلقائي" />
          </div>
        </div>
        <div class="form-check form-switch mt-3 p-2 ps-5 rounded-3 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color);">
          <label class="form-check-label fw-bold small mb-0" for="addAreaActive">إظهار بالموقع</label>
          <input class="form-check-input ms-0" type="checkbox" name="is_active" id="addAreaActive" value="1" checked />
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn-waddi px-4"><i class="fa-solid fa-plus"></i> إضافة</button>
      </div>
    </form>
  </div>
</div>

<!-- مودال الإضافة الجماعية السريعة -->
<div class="modal fade" id="bulkAddModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="neighborhoods.php" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="bulk_add_areas" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-list-ul me-2" style="color: var(--primary);"></i>إضافة جماعية سريعة</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">اختر النوع</label>
          <select name="region_type" class="form-select">
            <option value="jeddah">أحياء جدة</option>
            <option value="ksa">مدن المملكة</option>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label">أسماء الأحياء / المدن</label>
          <textarea name="bulk_names" rows="6" class="form-control" placeholder="اكتب كل اسم في سطر مستقل أو مفصولاً بفاصلة:&#10;أبحر الشمالية&#10;الشاطئ&#10;المرجان&#10;السلامة&#10;الروضة" required></textarea>
          <small style="color: var(--text-muted);">سيتم تجاهل الأسماء المكررة تلقائياً للحفاظ على نظافة القائمة.</small>
        </div>
        <div class="form-check form-switch mt-3 p-2 ps-5 rounded-3 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color);">
          <label class="form-check-label fw-bold small mb-0" for="bulkAreaActive">تفعيل الجميع مباشرة</label>
          <input class="form-check-input ms-0" type="checkbox" name="is_active" id="bulkAreaActive" value="1" checked />
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn-waddi px-4"><i class="fa-solid fa-bolt"></i> إضافة القائمة دفعة واحدة</button>
      </div>
    </form>
  </div>
</div>

<!-- مودال تعديل منطقة -->
<div class="modal fade" id="editAreaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="neighborhoods.php" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_area" />
      <input type="hidden" name="id" id="editAreaId" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2" style="color: var(--primary);"></i>تعديل المنطقة</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">الاسم</label>
          <input type="text" name="name" id="editAreaName" class="form-control" required />
        </div>
        <div class="row g-3">
          <div class="col-md-7">
            <label class="form-label">التصنيف</label>
            <select name="region_type" id="editAreaType" class="form-select">
              <option value="jeddah">أحياء جدة</option>
              <option value="ksa">مدن المملكة</option>
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label">الترتيب</label>
            <input type="number" name="sort_order" id="editAreaSort" class="form-control" min="0" />
          </div>
        </div>
        <div class="form-check form-switch mt-3 p-2 ps-5 rounded-3 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color);">
          <label class="form-check-label fw-bold small mb-0" for="editAreaActive">إظهار بالموقع</label>
          <input class="form-check-input ms-0" type="checkbox" name="is_active" id="editAreaActive" value="1" />
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn-waddi px-4"><i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const AREAS_DATA = <?= json_encode($areasJsMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

  const filterCtrl = window.bindInstantFilter({
    searchSelector: '#areaSearchInput',
    itemSelector: '#areasGrid .area-item',
    emptySelector: '#areasEmpty',
    countSelector: '#areasVisibleCount'
  });

  document.querySelectorAll('#areaTypeChips .filter-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#areaTypeChips .filter-chip').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      filterCtrl.setFilter('type', btn.dataset.type);
    });
  });

  document.getElementById('areaStatusFilter').addEventListener('change', (e) => {
    filterCtrl.setFilter('active', e.target.value);
  });

  const editModal = new bootstrap.Modal(document.getElementById('editAreaModal'));
  document.querySelectorAll('.js-edit-area').forEach(btn => {
    btn.addEventListener('click', () => {
      const a = AREAS_DATA[btn.dataset.id];
      if (!a) return;
      document.getElementById('editAreaId').value = a.id;
      document.getElementById('editAreaName').value = a.name;
      document.getElementById('editAreaType').value = a.region_type;
      document.getElementById('editAreaSort').value = a.sort_order;
      document.getElementById('editAreaActive').checked = a.is_active === 1;
      editModal.show();
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>