<?php
require_once __DIR__ . '/includes/auth.php';

// ====== معالجة طلبات POST ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('faqs.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'add_faq') {
        $question  = trim((string)($_POST['question'] ?? ''));
        $answer    = trim((string)($_POST['answer'] ?? ''));
        $sortOrder = isset($_POST['sort_order']) && $_POST['sort_order'] !== '' ? (int)$_POST['sort_order'] : null;
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if ($question === '' || $answer === '') {
            setFlash('warning', 'بيانات ناقصة', 'يرجى كتابة نص السؤال والإجابة.');
            header('Location: faqs.php');
            exit;
        }

        if ($sortOrder === null) {
            $sortOrder = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM faqs")->fetchColumn();
        }

        $stmt = $pdo->prepare("
            INSERT INTO faqs (question, answer, sort_order, is_active)
            VALUES (:q, :a, :sort, :active)
        ");
        $stmt->execute([
            ':q'      => mb_substr($question, 0, 300),
            ':a'      => $answer,
            ':sort'   => $sortOrder,
            ':active' => $isActive,
        ]);

        setFlash('success', 'تمت الإضافة', 'تم إضافة السؤال الشائع بنجاح.');
        header('Location: faqs.php');
        exit;
    }

    if ($action === 'update_faq') {
        $id        = (int)($_POST['id'] ?? 0);
        $question  = trim((string)($_POST['question'] ?? ''));
        $answer    = trim((string)($_POST['answer'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if ($id <= 0 || $question === '' || $answer === '') {
            setFlash('warning', 'بيانات ناقصة', 'يرجى التأكد من نص السؤال والإجابة.');
            header('Location: faqs.php');
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE faqs SET question = :q, answer = :a, sort_order = :sort, is_active = :active
            WHERE id = :id
        ");
        $stmt->execute([
            ':q'      => mb_substr($question, 0, 300),
            ':a'      => $answer,
            ':sort'   => $sortOrder,
            ':active' => $isActive,
            ':id'     => $id,
        ]);

        setFlash('success', 'تم التحديث', 'تم حفظ تعديلات السؤال والإجابة.');
        header('Location: faqs.php');
        exit;
    }

    if ($action === 'toggle_faq') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE faqs SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('success', 'تم التحديث', 'تم تغيير حالة عرض السؤال في الموقع.');
        }
        header('Location: faqs.php');
        exit;
    }

    if ($action === 'delete_faq') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM faqs WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('success', 'تم الحذف', 'تم حذف السؤال الشائع نهائياً.');
        }
        header('Location: faqs.php');
        exit;
    }
}

$pageTitle    = 'الأسئلة الشائعة (FAQ)';
$pageSubtitle = 'إدارة إجابات استفسارات العملاء المتكررة لتسهيل الحجز ودعم نتائج جوجل الغنية';

$faqs = $pdo->query("SELECT * FROM faqs ORDER BY sort_order ASC, id ASC")->fetchAll();

$totalFaqs  = count($faqs);
$activeFaqs = 0;
$hiddenFaqs = 0;
$faqsJsMap  = [];

foreach ($faqs as $f) {
    if ((int)$f['is_active'] === 1) $activeFaqs++; else $hiddenFaqs++;
    $faqsJsMap[(int)$f['id']] = [
        'id'         => (int)$f['id'],
        'question'   => $f['question'],
        'answer'     => $f['answer'],
        'sort_order' => (int)$f['sort_order'],
        'is_active'  => (int)$f['is_active'],
    ];
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
  .faq-admin-item {
    overflow: hidden;
    margin-bottom: 14px;
    transition: border-color 0.25s ease, box-shadow 0.25s ease;
  }
  .faq-admin-item:hover {
    border-color: rgba(242, 103, 34, 0.35);
  }
  .faq-trigger {
    width: 100%;
    text-align: right;
    background: transparent;
    border: none;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    color: var(--text-main);
    cursor: pointer;
  }
  .faq-order-num {
    width: 34px;
    height: 34px;
    border-radius: 11px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--primary-soft);
    color: var(--primary);
    font-weight: 900;
    font-size: 0.85rem;
    flex-shrink: 0;
  }
  .faq-chevron {
    color: var(--text-muted);
    transition: transform 0.28s ease, color 0.28s ease;
  }
  .faq-trigger:not(.collapsed) .faq-chevron {
    transform: rotate(180deg);
    color: var(--primary);
  }
  .faq-answer-body {
    padding: 0 20px 18px 20px;
    color: var(--text-muted);
    line-height: 1.9;
    font-size: 0.94rem;
    border-top: 1px dashed var(--border-color);
    padding-top: 16px;
  }
</style>

<!-- إحصائيات سريعة -->
<div class="row g-3 mb-4 fade-up">
  <div class="col-6 col-md-4">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:var(--primary-soft);color:var(--primary);"><i class="fa-solid fa-circle-question fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $totalFaqs ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">إجمالي الأسئلة</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(34,197,94,0.14);color:#16a34a;"><i class="fa-solid fa-eye fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $activeFaqs ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">أسئلة ظاهرة</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-md-4">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(245,158,11,0.15);color:#d97706;"><i class="fa-solid fa-eye-slash fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $hiddenFaqs ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">مخفية مؤقتاً</div>
      </div>
    </div>
  </div>
</div>

<!-- شريط الأدوات -->
<div class="filter-bar fade-up delay-1">
  <div class="position-relative flex-grow-1" style="min-width: 220px;">
    <i class="fa-solid fa-magnifying-glass position-absolute top-50 translate-middle-y" style="right:14px;color:var(--text-muted);"></i>
    <input type="text" id="faqSearchInput" class="form-control" style="padding-right: 40px;" placeholder="ابحث داخل السؤال أو الإجابة..." />
  </div>

  <select id="faqStatusFilter" class="form-select" style="width: auto; min-width: 140px;">
    <option value="all">كل الحالات</option>
    <option value="1">مفعّل</option>
    <option value="0">مخفي</option>
  </select>

  <button type="button" class="btn-soft" id="toggleAllFaqsBtn">
    <i class="fa-solid fa-up-down"></i>
    <span>فتح / طي الكل</span>
  </button>

  <button type="button" class="btn-waddi" data-bs-toggle="modal" data-bs-target="#addFaqModal">
    <i class="fa-solid fa-plus"></i>
    <span>سؤال جديد</span>
  </button>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 fade-up delay-2">
  <span class="small" style="color: var(--text-muted);">
    <i class="fa-solid fa-lightbulb text-warning me-1"></i>
    صياغة إجابات واضحة ومباشرة تعزّز ظهور الموقع في قسم الأسئلة المطروحة في جوجل.
  </span>
  <span class="small fw-bold" style="color: var(--text-muted);">
    النتائج: <strong id="faqsVisibleCount" style="color: var(--primary);"><?= $totalFaqs ?></strong>
  </span>
</div>

<!-- قائمة الأسئلة -->
<div id="faqsList" class="fade-up delay-3">
  <?php foreach ($faqs as $idx => $faq): ?>
    <?php
      $collapseId = 'faqBody_' . (int)$faq['id'];
      $searchBlob = $faq['question'] . ' ' . $faq['answer'];
    ?>
    <div class="dash-card faq-admin-item faq-item"
         data-active="<?= (int)$faq['is_active'] ?>"
         data-search="<?= e($searchBlob) ?>">
      <div class="d-flex flex-wrap flex-md-nowrap align-items-center">
        <button type="button"
                class="faq-trigger flex-grow-1 <?= $idx === 0 ? '' : 'collapsed' ?>"
                data-bs-toggle="collapse"
                data-bs-target="#<?= $collapseId ?>"
                aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>">
          <div class="d-flex align-items-center gap-3 text-end">
            <span class="faq-order-num"><?= (int)$faq['sort_order'] ?></span>
            <span class="fw-extrabold" style="font-size: 1rem; line-height: 1.5;"><?= e($faq['question']) ?></span>
          </div>
          <i class="fa-solid fa-chevron-down faq-chevron"></i>
        </button>

        <div class="d-flex align-items-center gap-2 px-3 pb-3 pb-md-0 flex-shrink-0">
          <span class="status-pill-soft <?= (int)$faq['is_active'] === 1 ? 'status-completed' : 'status-cancelled' ?>">
            <?= (int)$faq['is_active'] === 1 ? 'ظاهر' : 'مخفي' ?>
          </span>
          <button type="button" class="btn-soft py-1 px-2 js-edit-faq" data-id="<?= (int)$faq['id'] ?>" title="تعديل">
            <i class="fa-solid fa-pen-to-square"></i>
          </button>
          <form method="POST" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_faq" />
            <input type="hidden" name="id" value="<?= (int)$faq['id'] ?>" />
            <button type="submit" class="btn-soft py-1 px-2 <?= (int)$faq['is_active'] === 1 ? 'text-warning' : 'text-success' ?>" title="<?= (int)$faq['is_active'] === 1 ? 'إخفاء' : 'إظهار' ?>">
              <i class="fa-solid <?= (int)$faq['is_active'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
            </button>
          </form>
          <form method="POST" class="d-inline js-confirm-delete" data-title="حذف السؤال" data-text="هل أنت متأكد من حذف هذا السؤال وإجابته نهائياً؟">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_faq" />
            <input type="hidden" name="id" value="<?= (int)$faq['id'] ?>" />
            <button type="submit" class="btn-soft py-1 px-2 text-danger" title="حذف">
              <i class="fa-solid fa-trash-can"></i>
            </button>
          </form>
        </div>
      </div>

      <div id="<?= $collapseId ?>" class="collapse faq-collapse <?= $idx === 0 ? 'show' : '' ?>">
        <div class="faq-answer-body">
          <?= nl2br(e($faq['answer'])) ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div id="faqsEmpty" class="dash-card text-center py-5 <?= count($faqs) > 0 ? 'd-none' : '' ?>" style="color: var(--text-muted);">
  <i class="fa-solid fa-circle-question fa-3x mb-3 opacity-50 d-block"></i>
  <p class="fw-bold mb-1">لا توجد أسئلة مطابقة لبحثك</p>
  <small>اضغط على "سؤال جديد" لإضافة إجابات جديدة.</small>
</div>

<!-- مودال إضافة سؤال -->
<div class="modal fade" id="addFaqModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="faqs.php" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_faq" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-circle-plus me-2" style="color: var(--primary);"></i>إضافة سؤال شائع جديد</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">نص السؤال</label>
          <input type="text" name="question" class="form-control" placeholder="مثال: هل تقدمون ضماناً على الأثاث أثناء النقل؟" required />
        </div>
        <div class="mb-3">
          <label class="form-label">الإجابة الكاملة</label>
          <textarea name="answer" rows="4" class="form-control" placeholder="اكتب إجابة وافية وواضحة للعميل..." required></textarea>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">الترتيب</label>
            <input type="number" name="sort_order" class="form-control" min="0" placeholder="تلقائي" />
          </div>
          <div class="col-md-6 d-flex align-items-end">
            <div class="form-check form-switch p-2 ps-5 rounded-3 w-100 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color); min-height: 45px;">
              <label class="form-check-label fw-bold small mb-0" for="addFaqActive">إظهار بالموقع</label>
              <input class="form-check-input ms-0" type="checkbox" name="is_active" id="addFaqActive" value="1" checked />
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn-waddi px-4"><i class="fa-solid fa-plus"></i> حفظ السؤال</button>
      </div>
    </form>
  </div>
</div>

<!-- مودال تعديل سؤال -->
<div class="modal fade" id="editFaqModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="faqs.php" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_faq" />
      <input type="hidden" name="id" id="editFaqId" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2" style="color: var(--primary);"></i>تعديل السؤال والإجابة</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">نص السؤال</label>
          <input type="text" name="question" id="editFaqQ" class="form-control" required />
        </div>
        <div class="mb-3">
          <label class="form-label">الإجابة الكاملة</label>
          <textarea name="answer" id="editFaqA" rows="4" class="form-control" required></textarea>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">الترتيب</label>
            <input type="number" name="sort_order" id="editFaqSort" class="form-control" min="0" />
          </div>
          <div class="col-md-6 d-flex align-items-end">
            <div class="form-check form-switch p-2 ps-5 rounded-3 w-100 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color); min-height: 45px;">
              <label class="form-check-label fw-bold small mb-0" for="editFaqActive">إظهار بالموقع</label>
              <input class="form-check-input ms-0" type="checkbox" name="is_active" id="editFaqActive" value="1" />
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
  const FAQS_DATA = <?= json_encode($faqsJsMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

  const filterCtrl = window.bindInstantFilter({
    searchSelector: '#faqSearchInput',
    itemSelector: '#faqsList .faq-item',
    emptySelector: '#faqsEmpty',
    countSelector: '#faqsVisibleCount'
  });

  document.getElementById('faqStatusFilter').addEventListener('change', (e) => {
    filterCtrl.setFilter('active', e.target.value);
  });

  // فتح / طي جميع الأسئلة
  let allExpanded = false;
  document.getElementById('toggleAllFaqsBtn').addEventListener('click', () => {
    allExpanded = !allExpanded;
    document.querySelectorAll('.faq-collapse').forEach(el => {
      const inst = bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
      if (allExpanded) inst.show(); else inst.hide();
    });
  });

  // مودال التعديل
  const editModal = new bootstrap.Modal(document.getElementById('editFaqModal'));
  document.querySelectorAll('.js-edit-faq').forEach(btn => {
    btn.addEventListener('click', () => {
      const f = FAQS_DATA[btn.dataset.id];
      if (!f) return;
      document.getElementById('editFaqId').value = f.id;
      document.getElementById('editFaqQ').value = f.question;
      document.getElementById('editFaqA').value = f.answer;
      document.getElementById('editFaqSort').value = f.sort_order;
      document.getElementById('editFaqActive').checked = f.is_active === 1;
      editModal.show();
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>