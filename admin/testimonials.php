<?php
require_once __DIR__ . '/includes/auth.php';

// ====== معالجة طلبات POST ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('testimonials.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'add_testimonial') {
        $clientName = trim((string)($_POST['client_name'] ?? ''));
        $location   = trim((string)($_POST['location'] ?? 'جدة'));
        $rating     = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $quote      = trim((string)($_POST['quote'] ?? ''));
        $sortOrder  = isset($_POST['sort_order']) && $_POST['sort_order'] !== '' ? (int)$_POST['sort_order'] : null;
        $isActive   = isset($_POST['is_active']) ? 1 : 0;

        if ($clientName === '' || $quote === '') {
            setFlash('warning', 'بيانات ناقصة', 'يرجى كتابة اسم العميل ونص التقييم.');
            header('Location: testimonials.php');
            exit;
        }

        if ($sortOrder === null) {
            $sortOrder = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM testimonials")->fetchColumn();
        }

        $stmt = $pdo->prepare("
            INSERT INTO testimonials (client_name, location, rating, quote, sort_order, is_active)
            VALUES (:name, :loc, :rating, :quote, :sort, :active)
        ");
        $stmt->execute([
            ':name'   => mb_substr($clientName, 0, 120),
            ':loc'    => mb_substr($location !== '' ? $location : 'جدة', 0, 120),
            ':rating' => $rating,
            ':quote'  => $quote,
            ':sort'   => $sortOrder,
            ':active' => $isActive,
        ]);

        setFlash('success', 'تمت الإضافة', 'تم إضافة رأي العميل "' . $clientName . '" بنجاح.');
        header('Location: testimonials.php');
        exit;
    }

    if ($action === 'update_testimonial') {
        $id         = (int)($_POST['id'] ?? 0);
        $clientName = trim((string)($_POST['client_name'] ?? ''));
        $location   = trim((string)($_POST['location'] ?? 'جدة'));
        $rating     = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $quote      = trim((string)($_POST['quote'] ?? ''));
        $sortOrder  = (int)($_POST['sort_order'] ?? 0);
        $isActive   = isset($_POST['is_active']) ? 1 : 0;

        if ($id <= 0 || $clientName === '' || $quote === '') {
            setFlash('warning', 'بيانات غير مكتملة', 'يرجى التأكد من اسم العميل ونص التقييم.');
            header('Location: testimonials.php');
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE testimonials SET
                client_name = :name,
                location = :loc,
                rating = :rating,
                quote = :quote,
                sort_order = :sort,
                is_active = :active
            WHERE id = :id
        ");
        $stmt->execute([
            ':name'   => mb_substr($clientName, 0, 120),
            ':loc'    => mb_substr($location !== '' ? $location : 'جدة', 0, 120),
            ':rating' => $rating,
            ':quote'  => $quote,
            ':sort'   => $sortOrder,
            ':active' => $isActive,
            ':id'     => $id,
        ]);

        setFlash('success', 'تم التحديث', 'تم حفظ تعديلات التقييم بنجاح.');
        header('Location: testimonials.php');
        exit;
    }

    if ($action === 'toggle_testimonial') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE testimonials SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('success', 'تم التحديث', 'تم تغيير حالة عرض رأي العميل بالموقع.');
        }
        header('Location: testimonials.php');
        exit;
    }

    if ($action === 'delete_testimonial') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('success', 'تم الحذف', 'تم حذف رأي العميل نهائياً.');
        }
        header('Location: testimonials.php');
        exit;
    }
}

$pageTitle    = 'آراء وتقييمات العملاء';
$pageSubtitle = 'إدارة شهادات العملاء الظاهرة في الموقع مع التقييم التفاعلي بالنجوم';

$testimonials = $pdo->query("SELECT * FROM testimonials ORDER BY sort_order ASC, id DESC")->fetchAll();

$totalCount   = count($testimonials);
$activeCount  = 0;
$fiveStarCnt  = 0;
$ratingSum    = 0;
$reviewsJsMap = [];

foreach ($testimonials as $t) {
    $r = max(1, min(5, (int)$t['rating']));
    $ratingSum += $r;
    if ((int)$t['is_active'] === 1) $activeCount++;
    if ($r === 5) $fiveStarCnt++;

    $reviewsJsMap[(int)$t['id']] = [
        'id'          => (int)$t['id'],
        'client_name' => $t['client_name'],
        'location'    => $t['location'] ?? 'جدة',
        'rating'      => $r,
        'quote'       => $t['quote'],
        'sort_order'  => (int)$t['sort_order'],
        'is_active'   => (int)$t['is_active'],
    ];
}

$avgRating = $totalCount > 0 ? round($ratingSum / $totalCount, 1) : 5.0;
$avatarColors = ['#F26722', '#2563eb', '#16a34a', '#9333ea', '#0891b2', '#d97706'];

require_once __DIR__ . '/includes/header.php';
?>

<style>
  .review-card {
    padding: 22px;
    display: flex;
    flex-direction: column;
    height: 100%;
    position: relative;
  }
  .review-quote-mark {
    position: absolute;
    left: 20px;
    top: 16px;
    font-size: 2.2rem;
    color: var(--primary);
    opacity: 0.14;
    pointer-events: none;
  }
  .review-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-weight: 900;
    font-size: 1.15rem;
    flex-shrink: 0;
  }
  .stars-display {
    color: #f59e0b;
    font-size: 0.92rem;
    letter-spacing: 2px;
  }
  .stars-display .fa-star.is-dim {
    color: var(--border-color);
  }
  .star-picker {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    border-radius: 14px;
    background: var(--bg-card-subtle);
    border: 1.5px solid var(--border-color);
  }
  .star-picker button {
    background: transparent;
    border: none;
    padding: 0;
    font-size: 1.65rem;
    cursor: pointer;
    color: var(--border-color);
    transition: transform 0.18s ease, color 0.18s ease;
  }
  .star-picker button.is-lit {
    color: #f59e0b;
  }
  .star-picker button:hover {
    transform: scale(1.2);
  }
</style>

<!-- بطاقات الإحصائيات -->
<div class="row g-3 mb-4 fade-up">
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:var(--primary-soft);color:var(--primary);"><i class="fa-solid fa-comments fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $totalCount ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">إجمالي التقييمات</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(245,158,11,0.15);color:#d97706;"><i class="fa-solid fa-star fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4"><?= number_format($avgRating, 1) ?> <span class="fs-6" style="color:var(--text-muted);">/ 5</span></div>
        <div class="small fw-bold" style="color:var(--text-muted);">متوسط التقييم</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(34,197,94,0.14);color:#16a34a;"><i class="fa-solid fa-circle-check fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $activeCount ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">آراء ظاهرة بالموقع</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(37,99,235,0.12);color:#2563eb;"><i class="fa-solid fa-award fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $fiveStarCnt ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">تقييم 5 نجوم</div>
      </div>
    </div>
  </div>
</div>

<!-- شريط البحث والفلاتر -->
<div class="filter-bar fade-up delay-1">
  <div class="position-relative flex-grow-1" style="min-width: 220px;">
    <i class="fa-solid fa-magnifying-glass position-absolute top-50 translate-middle-y" style="right:14px;color:var(--text-muted);"></i>
    <input type="text" id="revSearchInput" class="form-control" style="padding-right: 40px;" placeholder="ابحث باسم العميل، الحي أو نص التقييم..." />
  </div>

  <div class="d-flex flex-wrap gap-2" id="revRatingChips">
    <button type="button" class="filter-chip active" data-rating="all">الكل</button>
    <button type="button" class="filter-chip" data-rating="5"><i class="fa-solid fa-star text-warning me-1"></i>5 نجوم</button>
    <button type="button" class="filter-chip" data-rating="4"><i class="fa-solid fa-star text-warning me-1"></i>4 نجوم</button>
    <button type="button" class="filter-chip" data-rating="low">3 أو أقل</button>
  </div>

  <select id="revStatusFilter" class="form-select" style="width: auto; min-width: 135px;">
    <option value="all">كل الحالات</option>
    <option value="1">مفعّل</option>
    <option value="0">مخفي</option>
  </select>

  <button type="button" class="btn-waddi" data-bs-toggle="modal" data-bs-target="#addReviewModal">
    <i class="fa-solid fa-plus"></i>
    <span>إضافة تقييم</span>
  </button>
</div>

<div class="d-flex justify-content-end mb-3 fade-up delay-2">
  <span class="small fw-bold" style="color: var(--text-muted);">
    النتائج: <strong id="revVisibleCount" style="color: var(--primary);"><?= $totalCount ?></strong>
  </span>
</div>

<!-- شبكة التقييمات -->
<div class="row g-4 fade-up delay-3" id="reviewsGrid">
  <?php foreach ($testimonials as $idx => $t): ?>
    <?php
      $rating      = max(1, min(5, (int)$t['rating']));
      $ratingGroup = $rating <= 3 ? 'low' : (string)$rating;
      $avatarColor = $avatarColors[$idx % count($avatarColors)];
      $initial     = mb_substr(trim($t['client_name']), 0, 1);
      $searchBlob  = $t['client_name'] . ' ' . ($t['location'] ?? '') . ' ' . $t['quote'];
    ?>
    <div class="col-md-6 col-xl-4 rev-item"
         data-rating="<?= e($ratingGroup) ?>"
         data-active="<?= (int)$t['is_active'] ?>"
         data-search="<?= e($searchBlob) ?>">
      <div class="dash-card dash-card-hover review-card">
        <i class="fa-solid fa-quote-left review-quote-mark"></i>

        <div class="d-flex align-items-center gap-3 mb-3">
          <div class="review-avatar" style="background: <?= $avatarColor ?>;"><?= e($initial) ?></div>
          <div style="min-width:0;">
            <h6 class="fw-black mb-0 text-truncate"><?= e($t['client_name']) ?></h6>
            <div class="small" style="color: var(--text-muted);">
              <i class="fa-solid fa-location-dot me-1" style="color: var(--primary);"></i>
              <?= e($t['location'] ?: 'جدة') ?>
            </div>
          </div>
        </div>

        <div class="d-flex align-items-center justify-content-between mb-3">
          <div class="stars-display" aria-label="تقييم <?= $rating ?> من 5">
            <?php for ($s = 1; $s <= 5; $s++): ?>
              <i class="fa-solid fa-star <?= $s > $rating ? 'is-dim' : '' ?>"></i>
            <?php endfor; ?>
          </div>
          <div class="d-flex gap-1 align-items-center">
            <span class="small fw-bold" style="color: var(--text-muted);">#<?= (int)$t['sort_order'] ?></span>
            <span class="status-pill-soft <?= (int)$t['is_active'] === 1 ? 'status-completed' : 'status-cancelled' ?>">
              <?= (int)$t['is_active'] === 1 ? 'ظاهر' : 'مخفي' ?>
            </span>
          </div>
        </div>

        <p class="small mb-4 flex-grow-1" style="color: var(--text-main); line-height: 1.9;">"<?= e($t['quote']) ?>"</p>

        <div class="d-flex align-items-center gap-2 pt-3 border-top" style="border-color: var(--border-color) !important;">
          <button type="button" class="btn-waddi flex-grow-1 justify-content-center py-2 js-edit-rev" data-id="<?= (int)$t['id'] ?>">
            <i class="fa-solid fa-pen-to-square"></i>
            <span>تعديل</span>
          </button>
          <form method="POST" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_testimonial" />
            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>" />
            <button type="submit" class="btn-soft py-2 px-3 <?= (int)$t['is_active'] === 1 ? 'text-warning' : 'text-success' ?>" title="<?= (int)$t['is_active'] === 1 ? 'إخفاء' : 'إظهار' ?>">
              <i class="fa-solid <?= (int)$t['is_active'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
            </button>
          </form>
          <form method="POST" class="d-inline js-confirm-delete" data-title="حذف التقييم" data-text="هل تريد حذف تقييم العميل &quot;<?= e($t['client_name']) ?>&quot;؟">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_testimonial" />
            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>" />
            <button type="submit" class="btn-soft py-2 px-3 text-danger" title="حذف">
              <i class="fa-solid fa-trash-can"></i>
            </button>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div id="reviewsEmpty" class="dash-card text-center py-5 <?= count($testimonials) > 0 ? 'd-none' : '' ?>" style="color: var(--text-muted);">
  <i class="fa-solid fa-star fa-3x mb-3 opacity-50 d-block"></i>
  <p class="fw-bold mb-1">لا توجد تقييمات مطابقة للفلتر الحالي</p>
  <small>اضغط على "إضافة تقييم" لنشر شهادات عملائك.</small>
</div>

<!-- مودال إضافة تقييم -->
<div class="modal fade" id="addReviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="testimonials.php" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_testimonial" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-star me-2 text-warning"></i>إضافة رأي عميل جديد</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-7">
            <label class="form-label">اسم العميل</label>
            <input type="text" name="client_name" class="form-control" placeholder="مثال: م. خالد الغامدي" required />
          </div>
          <div class="col-md-5">
            <label class="form-label">المدينة / الحي</label>
            <input type="text" name="location" class="form-control" placeholder="جدة - الشاطئ" value="جدة" />
          </div>

          <div class="col-12">
            <label class="form-label d-block">تقييم العميل (اضغط على النجمة)</label>
            <input type="hidden" name="rating" id="addRevRating" value="5" />
            <div class="star-picker" data-star-input="#addRevRating">
              <?php for ($s = 1; $s <= 5; $s++): ?>
                <button type="button" class="is-lit" data-val="<?= $s ?>" aria-label="<?= $s ?> نجوم"><i class="fa-solid fa-star"></i></button>
              <?php endfor; ?>
              <span class="small fw-bold ms-2" style="color: var(--text-muted);" data-star-text>5 / 5</span>
            </div>
          </div>

          <div class="col-12">
            <label class="form-label">نص رأي العميل</label>
            <textarea name="quote" rows="4" class="form-control" placeholder="اكتب شهادة العميل وتجربته مع فريق ودّي..." required></textarea>
          </div>

          <div class="col-md-6">
            <label class="form-label">الترتيب</label>
            <input type="number" name="sort_order" class="form-control" min="0" placeholder="تلقائي" />
          </div>
          <div class="col-md-6 d-flex align-items-end">
            <div class="form-check form-switch p-2 ps-5 rounded-3 w-100 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color); min-height: 45px;">
              <label class="form-check-label fw-bold small mb-0" for="addRevActive">إظهار بالموقع</label>
              <input class="form-check-input ms-0" type="checkbox" name="is_active" id="addRevActive" value="1" checked />
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn-waddi px-4"><i class="fa-solid fa-plus"></i> إضافة التقييم</button>
      </div>
    </form>
  </div>
</div>

<!-- مودال تعديل تقييم -->
<div class="modal fade" id="editReviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="testimonials.php" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_testimonial" />
      <input type="hidden" name="id" id="editRevId" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2" style="color: var(--primary);"></i>تعديل رأي العميل</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-7">
            <label class="form-label">اسم العميل</label>
            <input type="text" name="client_name" id="editRevName" class="form-control" required />
          </div>
          <div class="col-md-5">
            <label class="form-label">المدينة / الحي</label>
            <input type="text" name="location" id="editRevLoc" class="form-control" />
          </div>

          <div class="col-12">
            <label class="form-label d-block">تقييم العميل</label>
            <input type="hidden" name="rating" id="editRevRating" value="5" />
            <div class="star-picker" id="editStarPicker" data-star-input="#editRevRating">
              <?php for ($s = 1; $s <= 5; $s++): ?>
                <button type="button" class="is-lit" data-val="<?= $s ?>" aria-label="<?= $s ?> نجوم"><i class="fa-solid fa-star"></i></button>
              <?php endfor; ?>
              <span class="small fw-bold ms-2" style="color: var(--text-muted);" data-star-text>5 / 5</span>
            </div>
          </div>

          <div class="col-12">
            <label class="form-label">نص رأي العميل</label>
            <textarea name="quote" id="editRevQuote" rows="4" class="form-control" required></textarea>
          </div>

          <div class="col-md-6">
            <label class="form-label">الترتيب</label>
            <input type="number" name="sort_order" id="editRevSort" class="form-control" min="0" />
          </div>
          <div class="col-md-6 d-flex align-items-end">
            <div class="form-check form-switch p-2 ps-5 rounded-3 w-100 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color); min-height: 45px;">
              <label class="form-check-label fw-bold small mb-0" for="editRevActive">إظهار بالموقع</label>
              <input class="form-check-input ms-0" type="checkbox" name="is_active" id="editRevActive" value="1" />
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
  const REVIEWS_DATA = <?= json_encode($reviewsJsMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

  const filterCtrl = window.bindInstantFilter({
    searchSelector: '#revSearchInput',
    itemSelector: '#reviewsGrid .rev-item',
    emptySelector: '#reviewsEmpty',
    countSelector: '#revVisibleCount'
  });

  document.querySelectorAll('#revRatingChips .filter-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#revRatingChips .filter-chip').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      filterCtrl.setFilter('rating', btn.dataset.rating);
    });
  });

  document.getElementById('revStatusFilter').addEventListener('change', (e) => {
    filterCtrl.setFilter('active', e.target.value);
  });

  // منطق منتقي النجوم التفاعلي
  function paintStars(picker, val) {
    picker.querySelectorAll('button').forEach(btn => {
      btn.classList.toggle('is-lit', parseInt(btn.dataset.val, 10) <= val);
    });
    const label = picker.querySelector('[data-star-text]');
    if (label) label.textContent = `${val} / 5`;
  }

  document.querySelectorAll('.star-picker').forEach(picker => {
    const input = document.querySelector(picker.dataset.starInput);
    picker.querySelectorAll('button').forEach(btn => {
      btn.addEventListener('click', () => {
        const val = parseInt(btn.dataset.val, 10);
        if (input) input.value = val;
        paintStars(picker, val);
      });
    });
  });

  const editModal = new bootstrap.Modal(document.getElementById('editReviewModal'));
  document.querySelectorAll('.js-edit-rev').forEach(btn => {
    btn.addEventListener('click', () => {
      const r = REVIEWS_DATA[btn.dataset.id];
      if (!r) return;
      document.getElementById('editRevId').value = r.id;
      document.getElementById('editRevName').value = r.client_name;
      document.getElementById('editRevLoc').value = r.location;
      document.getElementById('editRevRating').value = r.rating;
      document.getElementById('editRevQuote').value = r.quote;
      document.getElementById('editRevSort').value = r.sort_order;
      document.getElementById('editRevActive').checked = r.is_active === 1;
      paintStars(document.getElementById('editStarPicker'), r.rating);
      editModal.show();
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>