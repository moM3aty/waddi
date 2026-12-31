<?php
require_once __DIR__ . '/includes/auth.php';

$groupsMeta = [
    'services'  => ['label' => 'خدماتنا الرئيسية',   'icon' => 'fa-truck-fast',    'color' => '#F26722', 'bg' => 'rgba(242,103,34,0.13)', 'has_step' => false, 'desc' => 'البطاقات المعروضة في قسم خدماتنا (6 بطاقات حالياً)'],
    'why_us'    => ['label' => 'لماذا ودّي؟',         'icon' => 'fa-shield-halved', 'color' => '#2563eb', 'bg' => 'rgba(37,99,235,0.12)',  'has_step' => true,  'desc' => 'مميزات الشركة المرقّمة (01 - 04)'],
    'steps'     => ['label' => 'كيف نعمل؟ (الخطوات)','icon' => 'fa-shoe-prints',   'color' => '#16a34a', 'bg' => 'rgba(22,163,74,0.12)',  'has_step' => true,  'desc' => 'خطوات النقل الأربع المبسطة (1 - 4)'],
    'idea_plan' => ['label' => 'خطة تنظيم (فكرة 2)', 'icon' => 'fa-list-check',    'color' => '#9333ea', 'bg' => 'rgba(147,51,234,0.12)', 'has_step' => false, 'desc' => 'بطاقات قائمة الترتيب الذكية لليوم الأول'],
];
$allowedGroups = array_keys($groupsMeta);

/**
 * تنظيف كلاس الأيقونة المختارة من المكتبة
 */
function sanitizeIconClass(?string $cls): string {
    $c = trim((string)$cls);
    if (preg_match('/^fa-(solid|regular|brands)\s+fa-[a-z0-9-]+$/i', $c)) {
        return $c;
    }
    return 'fa-solid fa-star';
}

// ====== معالجة طلبات POST ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('services.php');
    $action      = $_POST['action'] ?? '';
    $returnGroup = trim((string)($_POST['return_group'] ?? 'all'));
    $redirectUrl = 'services.php' . (in_array($returnGroup, $allowedGroups, true) ? '?group=' . urlencode($returnGroup) : '');

    if ($action === 'add_card') {
        $groupKey  = trim((string)($_POST['group_key'] ?? 'services'));
        $stepLabel = trim((string)($_POST['step_label'] ?? ''));
        $icon      = sanitizeIconClass($_POST['icon'] ?? 'fa-solid fa-truck-fast');
        $title     = trim((string)($_POST['title'] ?? ''));
        $desc      = trim((string)($_POST['description'] ?? ''));
        $sortOrder = isset($_POST['sort_order']) && $_POST['sort_order'] !== '' ? (int)$_POST['sort_order'] : null;
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if (!in_array($groupKey, $allowedGroups, true)) {
            $groupKey = 'services';
        }
        if ($title === '' || $desc === '') {
            setFlash('warning', 'بيانات ناقصة', 'يرجى إدخال عنوان البطاقة والوصف.');
            header('Location: ' . $redirectUrl);
            exit;
        }
        if ($sortOrder === null) {
            $stMax = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM cards_items WHERE group_key = :gk");
            $stMax->execute([':gk' => $groupKey]);
            $sortOrder = (int)$stMax->fetchColumn();
        }

        $stmt = $pdo->prepare("
            INSERT INTO cards_items (group_key, step_label, icon, title, description, sort_order, is_active)
            VALUES (:gk, :step, :icon, :title, :desc, :sort, :active)
        ");
        $stmt->execute([
            ':gk'     => $groupKey,
            ':step'   => $stepLabel !== '' ? mb_substr($stepLabel, 0, 20) : null,
            ':icon'   => $icon,
            ':title'  => mb_substr($title, 0, 180),
            ':desc'   => $desc,
            ':sort'   => $sortOrder,
            ':active' => $isActive,
        ]);

        setFlash('success', 'تمت الإضافة بنجاح', 'تمت إضافة "' . $title . '" مع الأيقونة المختارة.');
        header('Location: services.php?group=' . urlencode($groupKey));
        exit;
    }

    if ($action === 'update_card') {
        $id        = (int)($_POST['id'] ?? 0);
        $groupKey  = trim((string)($_POST['group_key'] ?? 'services'));
        $stepLabel = trim((string)($_POST['step_label'] ?? ''));
        $icon      = sanitizeIconClass($_POST['icon'] ?? 'fa-solid fa-star');
        $title     = trim((string)($_POST['title'] ?? ''));
        $desc      = trim((string)($_POST['description'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if (!in_array($groupKey, $allowedGroups, true)) {
            $groupKey = 'services';
        }
        if ($id <= 0 || $title === '' || $desc === '') {
            setFlash('warning', 'بيانات غير مكتملة', 'يرجى التأكد من العنوان والوصف.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE cards_items SET
                group_key = :gk,
                step_label = :step,
                icon = :icon,
                title = :title,
                description = :desc,
                sort_order = :sort,
                is_active = :active
            WHERE id = :id
        ");
        $stmt->execute([
            ':gk'     => $groupKey,
            ':step'   => $stepLabel !== '' ? mb_substr($stepLabel, 0, 20) : null,
            ':icon'   => $icon,
            ':title'  => mb_substr($title, 0, 180),
            ':desc'   => $desc,
            ':sort'   => $sortOrder,
            ':active' => $isActive,
            ':id'     => $id,
        ]);

        setFlash('success', 'تم التحديث', 'تم حفظ تعديلات "' . $title . '" بنجاح.');
        header('Location: ' . $redirectUrl);
        exit;
    }

    if ($action === 'toggle_card') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE cards_items SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('success', 'تم تغيير الحالة', 'تم تحديث ظهور البطاقة في الموقع الرئيسي.');
        }
        header('Location: ' . $redirectUrl);
        exit;
    }

    if ($action === 'delete_card') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM cards_items WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('success', 'تم الحذف', 'تم حذف البطاقة نهائياً من قاعدة البيانات.');
        }
        header('Location: ' . $redirectUrl);
        exit;
    }
}

$pageTitle    = 'الخدمات والمميزات والخطوات';
$pageSubtitle = 'إدارة بطاقات الخدمات، لماذا ودّي، خطوات العمل، وخطة التنظيم بمُنتقي أيقونات مرئي';

$cards = $pdo->query("SELECT * FROM cards_items ORDER BY FIELD(group_key,'services','why_us','steps','idea_plan'), sort_order ASC, id ASC")->fetchAll();

$groupCounts = ['all' => count($cards), 'services' => 0, 'why_us' => 0, 'steps' => 0, 'idea_plan' => 0];
$cardsJsMap  = [];
foreach ($cards as $c) {
    if (isset($groupCounts[$c['group_key']])) {
        $groupCounts[$c['group_key']]++;
    }
    $cardsJsMap[(int)$c['id']] = [
        'id'          => (int)$c['id'],
        'group_key'   => $c['group_key'],
        'step_label'  => $c['step_label'] ?? '',
        'icon'        => $c['icon'] ?: 'fa-solid fa-star',
        'title'       => $c['title'],
        'description' => $c['description'],
        'sort_order'  => (int)$c['sort_order'],
        'is_active'   => (int)$c['is_active'],
    ];
}

$initialGroup = trim((string)($_GET['group'] ?? 'all'));
if ($initialGroup !== 'all' && !in_array($initialGroup, $allowedGroups, true)) {
    $initialGroup = 'all';
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
  .svc-card {
    padding: 22px;
    height: 100%;
    display: flex;
    flex-direction: column;
    position: relative;
    overflow: hidden;
  }
  .svc-card::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    left: 0;
    height: 4px;
    background: var(--grp-color, var(--primary));
    opacity: 0.9;
  }
  .svc-icon-tile {
    width: 56px;
    height: 56px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.45rem;
    background: var(--grp-bg, var(--primary-soft));
    color: var(--grp-color, var(--primary));
    flex-shrink: 0;
    transition: transform 0.28s ease;
  }
  .svc-card:hover .svc-icon-tile {
    transform: rotate(-6deg) scale(1.08);
  }
  .step-tag {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 30px;
    height: 26px;
    padding: 0 9px;
    border-radius: 50px;
    font-size: 0.78rem;
    font-weight: 900;
    background: var(--grp-bg, var(--primary-soft));
    color: var(--grp-color, var(--primary));
  }
  .grp-kpi-card {
    cursor: pointer;
    padding: 18px;
    transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
  }
  .grp-kpi-card.is-selected {
    border-color: var(--primary) !important;
    box-shadow: 0 12px 26px rgba(242, 103, 34, 0.16);
  }
</style>

<!-- بطاقات الإحصائيات والتنقل السريع بين المجموعات -->
<div class="row g-3 mb-4 fade-up">
  <?php foreach ($groupsMeta as $gKey => $gm): ?>
    <div class="col-6 col-xl-3">
      <div class="dash-card dash-card-hover grp-kpi-card js-grp-kpi <?= $initialGroup === $gKey ? 'is-selected' : '' ?>" data-group="<?= e($gKey) ?>">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:<?= e($gm['bg']) ?>;color:<?= e($gm['color']) ?>;">
            <i class="fa-solid <?= e($gm['icon']) ?> fa-lg"></i>
          </div>
          <div class="fw-black fs-3 kpi-counter" data-target="<?= $groupCounts[$gKey] ?>">0</div>
        </div>
        <div class="fw-extrabold mb-1"><?= e($gm['label']) ?></div>
        <div class="small" style="color: var(--text-muted); line-height: 1.5;"><?= e($gm['desc']) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- شريط البحث والفلاتر والإضافة -->
<div class="filter-bar fade-up delay-1">
  <div class="position-relative flex-grow-1" style="min-width: 220px;">
    <i class="fa-solid fa-magnifying-glass position-absolute top-50 translate-middle-y" style="right:14px;color:var(--text-muted);"></i>
    <input type="text" id="cardSearchInput" class="form-control" style="padding-right: 40px;" placeholder="ابحث بعنوان الخدمة، الميزة أو الوصف..." />
  </div>

  <select id="cardStatusFilter" class="form-select" style="width: auto; min-width: 140px;">
    <option value="all">كل الحالات</option>
    <option value="1">مفعّل</option>
    <option value="0">مخفي</option>
  </select>

  <button type="button" class="btn-waddi" id="openAddCardBtn">
    <i class="fa-solid fa-plus"></i>
    <span>إضافة عنصر جديد</span>
  </button>
</div>

<!-- شرائح المجموعات -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 fade-up delay-2">
  <div class="d-flex flex-wrap gap-2" id="groupFilterChips">
    <button type="button" class="filter-chip <?= $initialGroup === 'all' ? 'active' : '' ?>" data-group="all">الكل (<?= $groupCounts['all'] ?>)</button>
    <?php foreach ($groupsMeta as $gKey => $gm): ?>
      <button type="button" class="filter-chip <?= $initialGroup === $gKey ? 'active' : '' ?>" data-group="<?= e($gKey) ?>">
        <i class="fa-solid <?= e($gm['icon']) ?> me-1"></i> <?= e($gm['label']) ?> (<?= $groupCounts[$gKey] ?>)
      </button>
    <?php endforeach; ?>
  </div>
  <span class="small fw-bold" style="color: var(--text-muted);">
    النتائج: <strong id="cardsVisibleCount" style="color: var(--primary);"><?= $groupCounts['all'] ?></strong>
  </span>
</div>

<!-- شبكة البطاقات -->
<div class="row g-4 fade-up delay-3" id="cardsGrid">
  <?php foreach ($cards as $card): ?>
    <?php
      $gm         = $groupsMeta[$card['group_key']] ?? $groupsMeta['services'];
      $iconCls    = sanitizeIconClass($card['icon']);
      $searchBlob = $gm['label'] . ' ' . $card['title'] . ' ' . $card['description'] . ' ' . ($card['step_label'] ?? '');
    ?>
    <div class="col-md-6 col-xl-4 card-item"
         data-group="<?= e($card['group_key']) ?>"
         data-active="<?= (int)$card['is_active'] ?>"
         data-search="<?= e($searchBlob) ?>">
      <div class="dash-card dash-card-hover svc-card" style="--grp-color: <?= e($gm['color']) ?>; --grp-bg: <?= e($gm['bg']) ?>;">
        <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
          <div class="svc-icon-tile">
            <i class="<?= e($iconCls) ?>"></i>
          </div>
          <div class="d-flex flex-wrap justify-content-end gap-1">
            <?php if (!empty($card['step_label'])): ?>
              <span class="step-tag">خطوة <?= e($card['step_label']) ?></span>
            <?php endif; ?>
            <span class="status-pill-soft <?= (int)$card['is_active'] === 1 ? 'status-completed' : 'status-cancelled' ?>">
              <?= (int)$card['is_active'] === 1 ? 'ظاهر' : 'مخفي' ?>
            </span>
          </div>
        </div>

        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
          <span class="small fw-extrabold" style="color: var(--grp-color);">
            <i class="fa-solid <?= e($gm['icon']) ?> me-1"></i><?= e($gm['label']) ?>
          </span>
          <span class="small fw-bold" style="color: var(--text-muted);">ترتيب #<?= (int)$card['sort_order'] ?></span>
        </div>

        <h5 class="fw-black mb-2" style="font-size: 1.05rem;"><?= e($card['title']) ?></h5>
        <p class="small mb-3 flex-grow-1" style="color: var(--text-muted); line-height: 1.8;"><?= e($card['description']) ?></p>

        <div class="d-flex align-items-center gap-2 pt-3 border-top" style="border-color: var(--border-color) !important;">
          <button type="button" class="btn-waddi flex-grow-1 justify-content-center py-2 js-edit-card" data-id="<?= (int)$card['id'] ?>">
            <i class="fa-solid fa-pen-to-square"></i>
            <span>تعديل</span>
          </button>

          <form method="POST" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_card" />
            <input type="hidden" name="id" value="<?= (int)$card['id'] ?>" />
            <input type="hidden" name="return_group" class="js-return-group" value="<?= e($initialGroup) ?>" />
            <button type="submit" class="btn-soft py-2 px-3 <?= (int)$card['is_active'] === 1 ? 'text-warning' : 'text-success' ?>" title="<?= (int)$card['is_active'] === 1 ? 'إخفاء' : 'إظهار' ?>">
              <i class="fa-solid <?= (int)$card['is_active'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
            </button>
          </form>

          <form method="POST" class="d-inline js-confirm-delete" data-title="حذف البطاقة" data-text="هل أنت متأكد من حذف &quot;<?= e($card['title']) ?>&quot; نهائياً؟">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_card" />
            <input type="hidden" name="id" value="<?= (int)$card['id'] ?>" />
            <input type="hidden" name="return_group" class="js-return-group" value="<?= e($initialGroup) ?>" />
            <button type="submit" class="btn-soft py-2 px-3 text-danger" title="حذف">
              <i class="fa-solid fa-trash-can"></i>
            </button>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div id="cardsEmpty" class="dash-card text-center py-5 <?= count($cards) > 0 ? 'd-none' : '' ?>" style="color: var(--text-muted);">
  <i class="fa-solid fa-box-open fa-3x mb-3 opacity-50 d-block"></i>
  <p class="fw-bold mb-1">لا توجد عناصر مطابقة للفلتر الحالي</p>
  <small>جرّب تغيير التصنيف أو إضافة عنصر جديد الآن.</small>
</div>

<!-- مودال إضافة عنصر جديد بمُنتقي الأيقونات المرئي -->
<div class="modal fade" id="addCardModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="services.php" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_card" />
      <input type="hidden" name="return_group" class="js-return-group" value="<?= e($initialGroup) ?>" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-circle-plus me-2" style="color: var(--primary);"></i>إضافة خدمة / ميزة / خطوة</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label">المجموعة / القسم</label>
            <select name="group_key" id="addCardGroup" class="form-select" required>
              <?php foreach ($groupsMeta as $gKey => $gm): ?>
                <option value="<?= e($gKey) ?>" <?= $initialGroup === $gKey ? 'selected' : '' ?>><?= e($gm['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">رقم الخطوة (اختياري)</label>
            <input type="text" name="step_label" class="form-control" placeholder="01 أو 1" />
          </div>

          <!-- منتقي الأيقونة المرئي -->
          <div class="col-12">
            <label class="form-label">اختر الأيقونة مرئياً (بدون كتابة أي كود)</label>
            <input type="hidden" name="icon" id="addCardIcon" value="fa-solid fa-truck-fast" />
            <div class="icon-picker-box">
              <div class="icon-preview-badge">
                <i id="addIconPreview" class="fa-solid fa-truck-fast"></i>
              </div>
              <div class="flex-grow-1" style="min-width:0;">
                <div class="fw-extrabold" id="addIconLabel">شاحنة سريعة</div>
                <div class="small" style="color: var(--text-muted);">اضغط لاختيار أيقونة من المكتبة المرئية</div>
              </div>
              <button type="button"
                      class="btn-waddi btn-sm py-2 px-3"
                      data-icon-picker
                      data-target="#addCardIcon"
                      data-preview="#addIconPreview"
                      data-label="#addIconLabel">
                <i class="fa-solid fa-icons"></i>
                <span>اختيار أيقونة</span>
              </button>
            </div>
          </div>

          <div class="col-12">
            <label class="form-label">العنوان</label>
            <input type="text" name="title" class="form-control" placeholder="مثال: تغليف وتخزين الأثاث" required />
          </div>
          <div class="col-12">
            <label class="form-label">الوصف</label>
            <textarea name="description" rows="3" class="form-control" placeholder="اكتب وصفاً مختصراً وواضحاً..." required></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">الترتيب (تلقائي إذا ترك فارغاً)</label>
            <input type="number" name="sort_order" class="form-control" min="0" placeholder="تلقائي" />
          </div>
          <div class="col-md-6 d-flex align-items-end">
            <div class="form-check form-switch p-2 ps-5 rounded-3 w-100 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color); min-height: 45px;">
              <label class="form-check-label fw-bold small mb-0" for="addCardActive">إظهار بالموقع فوراً</label>
              <input class="form-check-input ms-0" type="checkbox" name="is_active" id="addCardActive" value="1" checked />
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn-waddi px-4"><i class="fa-solid fa-plus"></i> إضافة العنصر</button>
      </div>
    </form>
  </div>
</div>

<!-- مودال تعديل عنصر بمُنتقي الأيقونات المرئي -->
<div class="modal fade" id="editCardModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="services.php" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_card" />
      <input type="hidden" name="id" id="editCardId" />
      <input type="hidden" name="return_group" class="js-return-group" value="<?= e($initialGroup) ?>" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2" style="color: var(--primary);"></i>تعديل العنصر</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label">المجموعة / القسم</label>
            <select name="group_key" id="editCardGroup" class="form-select" required>
              <?php foreach ($groupsMeta as $gKey => $gm): ?>
                <option value="<?= e($gKey) ?>"><?= e($gm['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">رقم الخطوة</label>
            <input type="text" name="step_label" id="editCardStep" class="form-control" placeholder="01 أو 1" />
          </div>

          <!-- منتقي الأيقونة المرئي -->
          <div class="col-12">
            <label class="form-label">الأيقونة (اختيار مرئي بنقرة واحدة)</label>
            <input type="hidden" name="icon" id="editCardIcon" value="fa-solid fa-star" />
            <div class="icon-picker-box">
              <div class="icon-preview-badge">
                <i id="editIconPreview" class="fa-solid fa-star"></i>
              </div>
              <div class="flex-grow-1" style="min-width:0;">
                <div class="fw-extrabold" id="editIconLabel">تقييم ممتاز</div>
                <div class="small" style="color: var(--text-muted);">اضغط لتغيير الأيقونة من المكتبة</div>
              </div>
              <button type="button"
                      class="btn-waddi btn-sm py-2 px-3"
                      data-icon-picker
                      data-target="#editCardIcon"
                      data-preview="#editIconPreview"
                      data-label="#editIconLabel">
                <i class="fa-solid fa-icons"></i>
                <span>تغيير الأيقونة</span>
              </button>
            </div>
          </div>

          <div class="col-12">
            <label class="form-label">العنوان</label>
            <input type="text" name="title" id="editCardTitle" class="form-control" required />
          </div>
          <div class="col-12">
            <label class="form-label">الوصف</label>
            <textarea name="description" id="editCardDesc" rows="3" class="form-control" required></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">الترتيب</label>
            <input type="number" name="sort_order" id="editCardSort" class="form-control" min="0" />
          </div>
          <div class="col-md-6 d-flex align-items-end">
            <div class="form-check form-switch p-2 ps-5 rounded-3 w-100 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color); min-height: 45px;">
              <label class="form-check-label fw-bold small mb-0" for="editCardActive">إظهار بالموقع</label>
              <input class="form-check-input ms-0" type="checkbox" name="is_active" id="editCardActive" value="1" />
            </div>
          </div>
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
  const CARDS_DATA = <?= json_encode($cardsJsMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

  const filterCtrl = window.bindInstantFilter({
    searchSelector: '#cardSearchInput',
    itemSelector: '#cardsGrid .card-item',
    emptySelector: '#cardsEmpty',
    countSelector: '#cardsVisibleCount'
  });

  const groupChips  = Array.from(document.querySelectorAll('#groupFilterChips .filter-chip'));
  const groupKpis   = Array.from(document.querySelectorAll('.js-grp-kpi'));
  const returnInput = Array.from(document.querySelectorAll('.js-return-group'));
  let activeGroup   = <?= json_encode($initialGroup) ?>;

  function applyGroup(grp) {
    activeGroup = grp;
    groupChips.forEach(b => b.classList.toggle('active', b.dataset.group === grp));
    groupKpis.forEach(k => k.classList.toggle('is-selected', k.dataset.group === grp));
    returnInput.forEach(inp => { inp.value = grp; });
    filterCtrl.setFilter('group', grp);
  }

  if (activeGroup !== 'all') {
    applyGroup(activeGroup);
  }

  groupChips.forEach(btn => btn.addEventListener('click', () => applyGroup(btn.dataset.group)));
  groupKpis.forEach(kpi => kpi.addEventListener('click', () => {
    applyGroup(activeGroup === kpi.dataset.group ? 'all' : kpi.dataset.group);
  }));

  document.getElementById('cardStatusFilter').addEventListener('change', (e) => {
    filterCtrl.setFilter('active', e.target.value);
  });

  // مودال الإضافة
  const addModal = new bootstrap.Modal(document.getElementById('addCardModal'));
  document.getElementById('openAddCardBtn').addEventListener('click', () => {
    const grpSel = document.getElementById('addCardGroup');
    if (activeGroup !== 'all') {
      grpSel.value = activeGroup;
    }
    addModal.show();
  });

  // مودال التعديل
  const editModal = new bootstrap.Modal(document.getElementById('editCardModal'));
  document.querySelectorAll('.js-edit-card').forEach(btn => {
    btn.addEventListener('click', () => {
      const item = CARDS_DATA[btn.dataset.id];
      if (!item) return;
      document.getElementById('editCardId').value = item.id;
      document.getElementById('editCardGroup').value = item.group_key;
      document.getElementById('editCardStep').value = item.step_label;
      document.getElementById('editCardTitle').value = item.title;
      document.getElementById('editCardDesc').value = item.description;
      document.getElementById('editCardSort').value = item.sort_order;
      document.getElementById('editCardActive').checked = item.is_active === 1;

      const iconCls = item.icon || 'fa-solid fa-star';
      document.getElementById('editCardIcon').value = iconCls;
      document.getElementById('editIconPreview').className = iconCls;
      document.getElementById('editIconLabel').textContent = typeof window.getIconLabel === 'function'
        ? window.getIconLabel(iconCls)
        : 'أيقونة مختارة';

      editModal.show();
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>