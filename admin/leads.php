<?php
require_once __DIR__ . '/includes/auth.php';

$allowedStatuses = ['new', 'contacted', 'completed', 'cancelled'];
$statusMeta = [
    'new'       => ['text' => 'جديد',         'cls' => 'status-new',       'icon' => 'fa-sparkles'],
    'contacted' => ['text' => 'جاري التواصل', 'cls' => 'status-contacted', 'icon' => 'fa-phone-volume'],
    'completed' => ['text' => 'مكتمل',        'cls' => 'status-completed', 'icon' => 'fa-circle-check'],
    'cancelled' => ['text' => 'ملغي',         'cls' => 'status-cancelled', 'icon' => 'fa-ban'],
];

// ====== تصدير CSV (متوافق مع Excel والعربية) ======
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $expStatus = trim((string)($_GET['status'] ?? 'all'));
    if (in_array($expStatus, $allowedStatuses, true)) {
        $stmt = $pdo->prepare("SELECT id, home_size, service_type, area, status, notes, ip_address, created_at FROM leads WHERE status = :s ORDER BY id DESC");
        $stmt->execute([':s' => $expStatus]);
    } else {
        $stmt = $pdo->query("SELECT id, home_size, service_type, area, status, notes, ip_address, created_at FROM leads ORDER BY id DESC");
    }

    $csvSafe = function ($v): string {
        $s = (string)$v;
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@'], true)) {
            $s = "'" . $s;
        }
        return $s;
    };

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="waddi-leads-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['رقم الطلب', 'حجم المسكن', 'نوع الخدمة', 'المدينة والحي', 'الحالة', 'الملاحظات', 'IP', 'التاريخ']);
    foreach ($stmt->fetchAll() as $r) {
        fputcsv($out, [
            $r['id'],
            $csvSafe($r['home_size']),
            $csvSafe($r['service_type']),
            $csvSafe($r['area']),
            $statusMeta[$r['status']]['text'] ?? $r['status'],
            $csvSafe($r['notes']),
            $csvSafe($r['ip_address']),
            $r['created_at'],
        ]);
    }
    fclose($out);
    exit;
}

// ====== معالجة طلبات POST ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('leads.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'update_lead') {
        $id     = (int)($_POST['id'] ?? 0);
        $status = trim((string)($_POST['status'] ?? 'new'));
        $notes  = trim((string)($_POST['notes'] ?? ''));

        if ($id > 0 && in_array($status, $allowedStatuses, true)) {
            $stmt = $pdo->prepare("UPDATE leads SET status = :s, notes = :n WHERE id = :id");
            $stmt->execute([':s' => $status, ':n' => $notes !== '' ? $notes : null, ':id' => $id]);
            setFlash('success', 'تم التحديث', 'تم حفظ حالة الطلب والملاحظات بنجاح.');
        } else {
            setFlash('error', 'خطأ', 'بيانات التحديث غير صالحة.');
        }
        header('Location: leads.php');
        exit;
    }

    if ($action === 'add_lead') {
        $homeSize    = trim((string)($_POST['home_size'] ?? ''));
        $serviceType = trim((string)($_POST['service_type'] ?? ''));
        $area        = trim((string)($_POST['area'] ?? 'غير محدد'));
        $status      = trim((string)($_POST['status'] ?? 'new'));
        $notes       = trim((string)($_POST['notes'] ?? ''));

        if ($homeSize === '' || $serviceType === '') {
            setFlash('warning', 'بيانات ناقصة', 'يرجى تحديد حجم المسكن ونوع الخدمة.');
        } else {
            if (!in_array($status, $allowedStatuses, true)) $status = 'new';
            $stmt = $pdo->prepare("INSERT INTO leads (home_size, service_type, area, status, notes, ip_address) VALUES (:hs, :st, :ar, :s, :n, 'يدوي')");
            $stmt->execute([
                ':hs' => mb_substr($homeSize, 0, 120),
                ':st' => mb_substr($serviceType, 0, 150),
                ':ar' => mb_substr($area !== '' ? $area : 'غير محدد', 0, 150),
                ':s'  => $status,
                ':n'  => $notes !== '' ? $notes : null,
            ]);
            setFlash('success', 'تمت الإضافة', 'تم تسجيل الطلب الجديد بنجاح في قائمة الطلبات.');
        }
        header('Location: leads.php');
        exit;
    }

    if ($action === 'delete_lead') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM leads WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('success', 'تم الحذف', 'تم حذف الطلب نهائياً من قاعدة البيانات.');
        }
        header('Location: leads.php');
        exit;
    }

    if ($action === 'delete_cancelled') {
        $deleted = $pdo->exec("DELETE FROM leads WHERE status = 'cancelled'");
        setFlash('success', 'تم التنظيف', "تم حذف {$deleted} طلب ملغي بنجاح.");
        header('Location: leads.php');
        exit;
    }
}

$pageTitle    = 'طلبات العملاء';
$pageSubtitle = 'متابعة الطلبات الواردة من الأداة الذكية بالموقع وتنظيم حالات التواصل';

$leads    = $pdo->query("SELECT * FROM leads ORDER BY created_at DESC, id DESC")->fetchAll();
$counts   = ['all' => count($leads), 'new' => 0, 'contacted' => 0, 'completed' => 0, 'cancelled' => 0];
$servicesList = [];

foreach ($leads as $l) {
    if (isset($counts[$l['status']])) {
        $counts[$l['status']]++;
    }
    if (!empty($l['service_type'])) {
        $servicesList[$l['service_type']] = true;
    }
}
$servicesList = array_keys($servicesList);

$initialStatus = trim((string)($_GET['status'] ?? 'all'));
if ($initialStatus !== 'all' && !in_array($initialStatus, $allowedStatuses, true)) {
    $initialStatus = 'all';
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- إحصائيات الحالات -->
<div class="row g-3 mb-4 fade-up">
  <div class="col-6 col-lg">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:var(--primary-soft);color:var(--primary);"><i class="fa-solid fa-layer-group"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $counts['all'] ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">إجمالي الطلبات</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:rgba(59,130,246,0.14);color:#2563eb;"><i class="fa-solid fa-sparkles"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $counts['new'] ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">طلبات جديدة</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:rgba(245,158,11,0.15);color:#d97706;"><i class="fa-solid fa-phone-volume"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $counts['contacted'] ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">جاري التواصل</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:rgba(34,197,94,0.14);color:#16a34a;"><i class="fa-solid fa-circle-check"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $counts['completed'] ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">مكتملة</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:rgba(239,68,68,0.14);color:#dc2626;"><i class="fa-solid fa-ban"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $counts['cancelled'] ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">ملغاة</div>
      </div>
    </div>
  </div>
</div>

<!-- شريط الأدوات والفلاتر -->
<div class="filter-bar fade-up delay-1">
  <div class="position-relative flex-grow-1" style="min-width: 220px;">
    <i class="fa-solid fa-magnifying-glass position-absolute top-50 translate-middle-y" style="right:14px;color:var(--text-muted);"></i>
    <input type="text" id="leadSearch" class="form-control" style="padding-right: 40px;" placeholder="ابحث بالمنطقة، حجم المسكن، الخدمة أو رقم الطلب..." />
  </div>

  <select id="leadServiceFilter" class="form-select" style="width: auto; min-width: 200px;">
    <option value="all">جميع الخدمات</option>
    <?php foreach ($servicesList as $svc): ?>
      <option value="<?= e($svc) ?>"><?= e($svc) ?></option>
    <?php endforeach; ?>
  </select>

  <div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn-waddi" data-bs-toggle="modal" data-bs-target="#addLeadModal">
      <i class="fa-solid fa-plus"></i>
      <span>إضافة طلب يدوي</span>
    </button>
    <a href="leads.php?export=csv&status=<?= e($initialStatus) ?>" id="exportCsvBtn" class="btn-soft text-decoration-none">
      <i class="fa-solid fa-file-excel text-success"></i>
      <span>تصدير CSV</span>
    </a>
    <?php if ($counts['cancelled'] > 0): ?>
      <form method="POST" class="d-inline js-confirm-delete" data-title="تنظيف الطلبات الملغاة" data-text="هل تريد حذف جميع الطلبات الملغاة (<?= $counts['cancelled'] ?>) نهائياً؟">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete_cancelled" />
        <button type="submit" class="btn-soft text-danger">
          <i class="fa-solid fa-broom"></i>
          <span>حذف الملغاة</span>
        </button>
      </form>
    <?php endif; ?>
  </div>
</div>

<!-- شرائح الفلترة بالحالة -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 fade-up delay-2">
  <div class="d-flex flex-wrap gap-2" id="statusFilterChips">
    <button type="button" class="filter-chip <?= $initialStatus === 'all' ? 'active' : '' ?>" data-status="all">الكل (<?= $counts['all'] ?>)</button>
    <button type="button" class="filter-chip <?= $initialStatus === 'new' ? 'active' : '' ?>" data-status="new">جديد (<?= $counts['new'] ?>)</button>
    <button type="button" class="filter-chip <?= $initialStatus === 'contacted' ? 'active' : '' ?>" data-status="contacted">جاري التواصل (<?= $counts['contacted'] ?>)</button>
    <button type="button" class="filter-chip <?= $initialStatus === 'completed' ? 'active' : '' ?>" data-status="completed">مكتمل (<?= $counts['completed'] ?>)</button>
    <button type="button" class="filter-chip <?= $initialStatus === 'cancelled' ? 'active' : '' ?>" data-status="cancelled">ملغي (<?= $counts['cancelled'] ?>)</button>
  </div>
  <div class="small fw-bold" style="color: var(--text-muted);">
    نتائج العرض: <strong id="leadsVisibleCount" style="color: var(--primary);"><?= $counts['all'] ?></strong>
  </div>
</div>

<!-- جدول الطلبات -->
<div class="dash-card overflow-hidden fade-up delay-3">
  <div class="table-responsive">
    <table class="waddi-table">
      <thead>
        <tr>
          <th>#</th>
          <th>حجم المسكن</th>
          <th>نوع الخدمة</th>
          <th>المدينة والحي</th>
          <th>الحالة</th>
          <th>ملاحظات الإدارة</th>
          <th>التاريخ</th>
          <th class="text-center">إجراءات</th>
        </tr>
      </thead>
      <tbody id="leadsTableBody">
        <?php foreach ($leads as $lead): ?>
          <?php
            $st = $statusMeta[$lead['status']] ?? $statusMeta['new'];
            $searchBlob = '#' . $lead['id'] . ' ' . $lead['home_size'] . ' ' . $lead['service_type'] . ' ' . $lead['area'] . ' ' . ($lead['notes'] ?? '');
          ?>
          <tr class="lead-row"
              data-status="<?= e($lead['status']) ?>"
              data-service="<?= e($lead['service_type']) ?>"
              data-search="<?= e($searchBlob) ?>">
            <td class="fw-bold" style="color: var(--text-muted);">#<?= (int)$lead['id'] ?></td>
            <td class="fw-bold"><?= e($lead['home_size']) ?></td>
            <td><?= e($lead['service_type']) ?></td>
            <td>
              <span class="d-inline-flex align-items-center gap-1">
                <i class="fa-solid fa-location-dot" style="color: var(--primary);"></i>
                <?= e($lead['area']) ?>
              </span>
            </td>
            <td>
              <span class="status-pill-soft <?= $st['cls'] ?>">
                <i class="fa-solid <?= $st['icon'] ?>"></i>
                <?= $st['text'] ?>
              </span>
            </td>
            <td style="max-width: 210px;">
              <?php if (!empty($lead['notes'])): ?>
                <span class="small d-inline-block text-truncate" style="max-width: 200px;" title="<?= e($lead['notes']) ?>"><?= e($lead['notes']) ?></span>
              <?php else: ?>
                <span class="small" style="color: var(--text-muted);">—</span>
              <?php endif; ?>
            </td>
            <td class="small" style="color: var(--text-muted); white-space: nowrap;" dir="ltr">
              <?= e(formatArabicDate($lead['created_at'])) ?>
            </td>
            <td>
              <div class="d-flex justify-content-center gap-1">
                <button type="button"
                        class="btn-soft py-1 px-2 js-edit-lead"
                        title="تعديل الحالة والملاحظات"
                        data-id="<?= (int)$lead['id'] ?>"
                        data-size="<?= e($lead['home_size']) ?>"
                        data-service="<?= e($lead['service_type']) ?>"
                        data-area="<?= e($lead['area']) ?>"
                        data-status="<?= e($lead['status']) ?>"
                        data-notes="<?= e($lead['notes'] ?? '') ?>"
                        data-date="<?= e(formatArabicDate($lead['created_at'])) ?>">
                  <i class="fa-solid fa-pen-to-square"></i>
                </button>
                <button type="button"
                        class="btn-soft py-1 px-2 js-copy-lead"
                        title="نسخ تفاصيل الطلب"
                        data-copy="<?= e("طلب نقل #" . $lead['id'] . "\n- حجم المسكن: " . $lead['home_size'] . "\n- الخدمة: " . $lead['service_type'] . "\n- المنطقة: " . $lead['area'] . "\n- الحالة: " . $st['text'] . (!empty($lead['notes']) ? "\n- ملاحظات: " . $lead['notes'] : '')) ?>">
                  <i class="fa-regular fa-copy"></i>
                </button>
                <form method="POST" class="d-inline js-confirm-delete" data-title="حذف الطلب #<?= (int)$lead['id'] ?>" data-text="هل أنت متأكد من حذف هذا الطلب نهائياً؟">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_lead" />
                  <input type="hidden" name="id" value="<?= (int)$lead['id'] ?>" />
                  <button type="submit" class="btn-soft py-1 px-2 text-danger" title="حذف">
                    <i class="fa-solid fa-trash-can"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div id="leadsEmpty" class="text-center py-5 <?= count($leads) > 0 ? 'd-none' : '' ?>" style="color: var(--text-muted);">
    <i class="fa-solid fa-inbox fa-3x mb-3 opacity-50 d-block"></i>
    <p class="fw-bold mb-1">لا توجد طلبات مطابقة للفلتر الحالي</p>
    <small>جرّب تغيير حالة البحث أو إضافة طلب جديد يدوياً.</small>
  </div>
</div>

<!-- مودال تعديل حالة الطلب وملاحظاته -->
<div class="modal fade" id="editLeadModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_lead" />
      <input type="hidden" name="id" id="editLeadId" />
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2" style="color:var(--primary);"></i>إدارة الطلب <span id="editLeadNumber"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>
      <div class="modal-body">
        <div class="p-3 rounded-3 mb-3" style="background: var(--bg-card-subtle); border: 1px solid var(--border-color);">
          <div class="row g-2 small">
            <div class="col-6"><strong style="color:var(--text-muted);">حجم المسكن:</strong><div class="fw-bold" id="editLeadSize"></div></div>
            <div class="col-6"><strong style="color:var(--text-muted);">المنطقة:</strong><div class="fw-bold" id="editLeadArea"></div></div>
            <div class="col-12"><strong style="color:var(--text-muted);">نوع الخدمة:</strong><div class="fw-bold" id="editLeadService"></div></div>
            <div class="col-12"><strong style="color:var(--text-muted);">تاريخ الطلب:</strong><div class="fw-bold" dir="ltr" id="editLeadDate"></div></div>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="editLeadStatus">حالة المتابعة</label>
          <select name="status" id="editLeadStatus" class="form-select">
            <option value="new">جديد</option>
            <option value="contacted">جاري التواصل</option>
            <option value="completed">مكتمل</option>
            <option value="cancelled">ملغي</option>
          </select>
        </div>
        <div>
          <label class="form-label" for="editLeadNotes">ملاحظات داخلية (موعد المعاينة، السعر المتفق عليه، إلخ)</label>
          <textarea name="notes" id="editLeadNotes" rows="3" class="form-control" placeholder="اكتب ملاحظاتك هنا..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn-waddi"><i class="fa-solid fa-floppy-disk"></i> حفظ التحديثات</button>
      </div>
    </form>
  </div>
</div>

<!-- مودال إضافة طلب يدوي -->
<div class="modal fade" id="addLeadModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_lead" />
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-circle-plus me-2" style="color:var(--primary);"></i>تسجيل طلب نقل يدوي</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">حجم المسكن</label>
          <select name="home_size" class="form-select" required>
            <option value="شقة غرفة أو غرفتين">شقة غرفة أو غرفتين</option>
            <option value="شقة 3 أو 4 غرف">شقة 3 أو 4 غرف</option>
            <option value="فيلا / دور كامل">فيلا / دور كامل</option>
            <option value="مكتب أو شركة">مكتب أو شركة</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">نوع الخدمة</label>
          <select name="service_type" class="form-select" required>
            <option value="نقل شامل (فك + تغليف + تركيب)">نقل شامل (فك + تغليف + تركيب)</option>
            <option value="نقل مع فك وتركيب فقط">نقل مع فك وتركيب فقط</option>
            <option value="توفير دينا مع عمالة تحميل">توفير دينا مع عمالة تحميل</option>
            <option value="نقل مع ونش رفع عفش">نقل مع ونش رفع عفش</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">المدينة والحي</label>
          <input type="text" name="area" class="form-control" placeholder="مثال: جدة - أبحر الشمالية" required />
        </div>
        <div class="mb-3">
          <label class="form-label">الحالة</label>
          <select name="status" class="form-select">
            <option value="new">جديد</option>
            <option value="contacted">جاري التواصل</option>
            <option value="completed">مكتمل</option>
          </select>
        </div>
        <div>
          <label class="form-label">ملاحظات (اختياري)</label>
          <textarea name="notes" rows="2" class="form-control" placeholder="رقم هاتف العميل أو تفاصيل إضافية..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn-waddi"><i class="fa-solid fa-plus"></i> تسجيل الطلب</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const filterCtrl = window.bindInstantFilter({
    searchSelector: '#leadSearch',
    itemSelector: '#leadsTableBody .lead-row',
    emptySelector: '#leadsEmpty',
    countSelector: '#leadsVisibleCount'
  });

  const exportBtn = document.getElementById('exportCsvBtn');
  const initialStatus = <?= json_encode($initialStatus) ?>;
  if (initialStatus !== 'all') {
    filterCtrl.setFilter('status', initialStatus);
  }

  document.querySelectorAll('#statusFilterChips .filter-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#statusFilterChips .filter-chip').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const st = btn.dataset.status;
      filterCtrl.setFilter('status', st);
      if (exportBtn) {
        exportBtn.href = 'leads.php?export=csv&status=' + encodeURIComponent(st);
      }
    });
  });

  document.getElementById('leadServiceFilter').addEventListener('change', (e) => {
    filterCtrl.setFilter('service', e.target.value);
  });

  const editModal = new bootstrap.Modal(document.getElementById('editLeadModal'));
  document.querySelectorAll('.js-edit-lead').forEach(btn => {
    btn.addEventListener('click', () => {
      document.getElementById('editLeadId').value = btn.dataset.id;
      document.getElementById('editLeadNumber').textContent = '#' + btn.dataset.id;
      document.getElementById('editLeadSize').textContent = btn.dataset.size;
      document.getElementById('editLeadArea').textContent = btn.dataset.area;
      document.getElementById('editLeadService').textContent = btn.dataset.service;
      document.getElementById('editLeadDate').textContent = btn.dataset.date;
      document.getElementById('editLeadStatus').value = btn.dataset.status;
      document.getElementById('editLeadNotes').value = btn.dataset.notes;
      editModal.show();
    });
  });

  document.querySelectorAll('.js-copy-lead').forEach(btn => {
    btn.addEventListener('click', () => {
      const txt = btn.dataset.copy;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(() => {
          window.WaddiToast.fire({ icon: 'success', title: 'تم نسخ تفاصيل الطلب' });
        }).catch(() => {
          window.WaddiToast.fire({ icon: 'info', title: 'تعذر النسخ التلقائي' });
        });
      }
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>