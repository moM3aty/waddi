<?php
require_once __DIR__ . '/includes/auth.php';

/**
 * تنسيق آمن لمحتوى المقال في المعاينة السريعة بدون ثغرات XSS
 */
function formatSafeArticlePreview(string $text): string {
    $escaped = e($text);
    $escaped = preg_replace('/&lt;(\/?)(strong|b|em|i)&gt;/i', '<$1$2>', $escaped);
    return nl2br($escaped);
}

// ====== معالجة طلبات POST ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        setFlash('error', 'حجم الصورة كبير جداً', 'تجاوز الملف الحد المسموح به على السيرفر.');
        header('Location: articles.php');
        exit;
    }

    requireValidCsrf('articles.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'add_article') {
        $title     = trim((string)($_POST['title'] ?? ''));
        $badge     = trim((string)($_POST['badge'] ?? 'نصيحة نقل'));
        $excerpt   = trim((string)($_POST['excerpt'] ?? ''));
        $content   = trim((string)($_POST['content'] ?? ''));
        $sortOrder = isset($_POST['sort_order']) && $_POST['sort_order'] !== '' ? (int)$_POST['sort_order'] : null;
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $excerpt === '' || $content === '') {
            setFlash('warning', 'بيانات ناقصة', 'يرجى إدخال عنوان المقال والملخص والمحتوى الكامل.');
            header('Location: articles.php');
            exit;
        }

        if ($sortOrder === null) {
            $sortOrder = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM articles")->fetchColumn();
        }

        $imagePath = null;
        $warnMsg   = '';
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $res = uploadImage($_FILES['image_file'], 'articles');
            if ($res['success']) {
                $imagePath = $res['path'];
            } else {
                $warnMsg = $res['error'] ?? 'فشل رفع صورة المقال';
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO articles (title, badge, excerpt, content, image, sort_order, is_active)
            VALUES (:title, :badge, :excerpt, :content, :image, :sort, :active)
        ");
        $stmt->execute([
            ':title'   => mb_substr($title, 0, 220),
            ':badge'   => mb_substr($badge !== '' ? $badge : 'نصيحة نقل', 0, 80),
            ':excerpt' => mb_substr($excerpt, 0, 500),
            ':content' => $content,
            ':image'   => $imagePath,
            ':sort'    => $sortOrder,
            ':active'  => $isActive,
        ]);

        if ($warnMsg !== '') {
            setFlash('warning', 'تم إضافة المقال مع تنبيه للصورة', $warnMsg);
        } else {
            setFlash('success', 'تم النشر بنجاح', 'تم إضافة المقال "' . $title . '" إلى الموقع.');
        }
        header('Location: articles.php');
        exit;
    }

    if ($action === 'update_article') {
        $id        = (int)($_POST['id'] ?? 0);
        $title     = trim((string)($_POST['title'] ?? ''));
        $badge     = trim((string)($_POST['badge'] ?? 'نصيحة نقل'));
        $excerpt   = trim((string)($_POST['excerpt'] ?? ''));
        $content   = trim((string)($_POST['content'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        $stCur = $pdo->prepare("SELECT * FROM articles WHERE id = :id LIMIT 1");
        $stCur->execute([':id' => $id]);
        $current = $stCur->fetch();

        if (!$current) {
            setFlash('error', 'غير موجود', 'المقال المطلوب غير موجود في قاعدة البيانات.');
            header('Location: articles.php');
            exit;
        }

        if ($title === '' || $excerpt === '' || $content === '') {
            setFlash('warning', 'بيانات ناقصة', 'يرجى تعبئة العنوان والملخص والمحتوى.');
            header('Location: articles.php');
            exit;
        }

        $imagePath = $current['image'];
        $warnMsg   = '';
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $res = uploadImage($_FILES['image_file'], 'articles');
            if ($res['success']) {
                deleteUploadedImage($current['image']);
                $imagePath = $res['path'];
            } else {
                $warnMsg = $res['error'] ?? 'فشل استبدال الصورة';
            }
        }

        $upd = $pdo->prepare("
            UPDATE articles SET
                title = :title,
                badge = :badge,
                excerpt = :excerpt,
                content = :content,
                image = :image,
                sort_order = :sort,
                is_active = :active
            WHERE id = :id
        ");
        $upd->execute([
            ':title'   => mb_substr($title, 0, 220),
            ':badge'   => mb_substr($badge !== '' ? $badge : 'نصيحة نقل', 0, 80),
            ':excerpt' => mb_substr($excerpt, 0, 500),
            ':content' => $content,
            ':image'   => $imagePath,
            ':sort'    => $sortOrder,
            ':active'  => $isActive,
            ':id'      => $id,
        ]);

        if ($warnMsg !== '') {
            setFlash('warning', 'تم حفظ المقال مع تنبيه للصورة', $warnMsg);
        } else {
            setFlash('success', 'تم التحديث', 'تم حفظ تعديلات المقال "' . $title . '" بنجاح.');
        }
        header('Location: articles.php');
        exit;
    }

    if ($action === 'toggle_article') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE articles SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('success', 'تم التحديث', 'تم تغيير حالة عرض المقال في الموقع.');
        }
        header('Location: articles.php');
        exit;
    }

    if ($action === 'delete_article') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stSel = $pdo->prepare("SELECT image FROM articles WHERE id = :id LIMIT 1");
            $stSel->execute([':id' => $id]);
            $row = $stSel->fetch();
            if ($row) {
                $stDel = $pdo->prepare("DELETE FROM articles WHERE id = :id");
                $stDel->execute([':id' => $id]);
                deleteUploadedImage($row['image']);
                setFlash('success', 'تم الحذف', 'تم حذف المقال وصورته نهائياً.');
            }
        }
        header('Location: articles.php');
        exit;
    }
}

$pageTitle    = 'المقالات والنصائح';
$pageSubtitle = 'إدارة مقالات المدونة ونصائح نقل العفش لتعزيز ثقة العملاء وظهور الموقع في جوجل';

$articles = $pdo->query("SELECT * FROM articles ORDER BY sort_order ASC, id DESC")->fetchAll();

$totalArticles  = count($articles);
$activeArticles = 0;
$hiddenArticles = 0;
$badgesList     = [];
$articlesJsMap  = [];

foreach ($articles as $a) {
    if ((int)$a['is_active'] === 1) $activeArticles++; else $hiddenArticles++;
    $b = $a['badge'] ?: 'نصيحة نقل';
    $badgesList[$b] = ($badgesList[$b] ?? 0) + 1;

    $articlesJsMap[(int)$a['id']] = [
        'id'           => (int)$a['id'],
        'title'        => $a['title'],
        'badge'        => $b,
        'excerpt'      => $a['excerpt'],
        'content'      => $a['content'],
        'preview_html' => formatSafeArticlePreview($a['content']),
        'image_url'    => !empty($a['image']) ? adminAsset($a['image']) : '',
        'sort_order'   => (int)$a['sort_order'],
        'is_active'    => (int)$a['is_active'],
        'date'         => !empty($a['created_at']) ? formatArabicDate($a['created_at']) : '',
    ];
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
  .article-admin-card {
    display: flex;
    flex-direction: column;
    height: 100%;
    overflow: hidden;
  }
  .article-cover {
    position: relative;
    height: 185px;
    background: linear-gradient(135deg, #111827, #1f2937);
    overflow: hidden;
    border-bottom: 1px solid var(--border-color);
  }
  .article-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.45s ease;
  }
  .article-admin-card:hover .article-cover img {
    transform: scale(1.06);
  }
  .article-cover-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(255,255,255,0.28);
    font-size: 3rem;
  }
  .article-badge-float {
    position: absolute;
    top: 12px;
    right: 12px;
    background: rgba(15, 23, 42, 0.84);
    backdrop-filter: blur(8px);
    color: #fff;
    padding: 4px 12px;
    border-radius: 50px;
    font-size: 0.74rem;
    font-weight: 800;
    border: 1px solid rgba(255,255,255,0.18);
  }
  .article-status-float {
    position: absolute;
    top: 12px;
    left: 12px;
    backdrop-filter: blur(8px);
  }
  .article-order-float {
    position: absolute;
    bottom: 10px;
    right: 12px;
    background: var(--primary);
    color: #fff;
    padding: 3px 10px;
    border-radius: 50px;
    font-size: 0.72rem;
    font-weight: 800;
  }
  .article-excerpt {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    font-size: 0.87rem;
    line-height: 1.75;
    color: var(--text-muted);
  }
  .upload-box {
    border: 2px dashed var(--border-color);
    border-radius: 14px;
    padding: 14px;
    background: var(--bg-card-subtle);
    transition: border-color 0.25s ease;
  }
  .upload-box:hover {
    border-color: var(--primary);
  }
</style>

<!-- إحصائيات المقالات -->
<div class="row g-3 mb-4 fade-up">
  <div class="col-6 col-md-4">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:var(--primary-soft);color:var(--primary);"><i class="fa-solid fa-newspaper fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $totalArticles ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">إجمالي المقالات</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(34,197,94,0.14);color:#16a34a;"><i class="fa-solid fa-circle-check fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $activeArticles ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">مقالات منشورة</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-md-4">
    <div class="dash-card p-3 d-flex align-items-center gap-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:rgba(245,158,11,0.14);color:#d97706;"><i class="fa-solid fa-eye-slash fa-lg"></i></div>
      <div>
        <div class="fw-black fs-4 kpi-counter" data-target="<?= $hiddenArticles ?>">0</div>
        <div class="small fw-bold" style="color:var(--text-muted);">مسودات / مخفية</div>
      </div>
    </div>
  </div>
</div>

<!-- شريط البحث والإضافة -->
<div class="filter-bar fade-up delay-1">
  <div class="position-relative flex-grow-1" style="min-width: 220px;">
    <i class="fa-solid fa-magnifying-glass position-absolute top-50 translate-middle-y" style="right:14px;color:var(--text-muted);"></i>
    <input type="text" id="artSearchInput" class="form-control" style="padding-right: 40px;" placeholder="ابحث بعنوان المقال، التصنيف أو الملخص..." />
  </div>

  <select id="artStatusFilter" class="form-select" style="width: auto; min-width: 145px;">
    <option value="all">جميع الحالات</option>
    <option value="1">منشور بالموقع</option>
    <option value="0">مخفي / مسودة</option>
  </select>

  <button type="button" class="btn-waddi" data-bs-toggle="modal" data-bs-target="#addArticleModal">
    <i class="fa-solid fa-pen-nib"></i>
    <span>مقال جديد</span>
  </button>
</div>

<!-- شرائح التصنيفات -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 fade-up delay-2">
  <div class="d-flex flex-wrap gap-2" id="artBadgeChips">
    <button type="button" class="filter-chip active" data-badge="all">الكل (<?= $totalArticles ?>)</button>
    <?php foreach ($badgesList as $bName => $cnt): ?>
      <button type="button" class="filter-chip" data-badge="<?= e($bName) ?>"><?= e($bName) ?> (<?= $cnt ?>)</button>
    <?php endforeach; ?>
  </div>
  <span class="small fw-bold" style="color: var(--text-muted);">
    النتائج: <strong id="artVisibleCount" style="color: var(--primary);"><?= $totalArticles ?></strong>
  </span>
</div>

<!-- شبكة المقالات -->
<div class="row g-4 fade-up delay-3" id="articlesGrid">
  <?php foreach ($articles as $art): ?>
    <?php
      $bName = $art['badge'] ?: 'نصيحة نقل';
      $searchBlob = $art['title'] . ' ' . $bName . ' ' . $art['excerpt'] . ' ' . strip_tags($art['content']);
    ?>
    <div class="col-md-6 col-xl-4 art-item"
         data-badge="<?= e($bName) ?>"
         data-active="<?= (int)$art['is_active'] ?>"
         data-search="<?= e($searchBlob) ?>">
      <div class="dash-card dash-card-hover article-admin-card">
        <div class="article-cover">
          <?php if (!empty($art['image'])): ?>
            <img src="<?= e(adminAsset($art['image'])) ?>" alt="<?= e($art['title']) ?>" loading="lazy" />
          <?php else: ?>
            <div class="article-cover-placeholder"><i class="fa-solid fa-newspaper"></i></div>
          <?php endif; ?>
          <span class="article-badge-float"><i class="fa-solid fa-bookmark me-1" style="color: var(--primary);"></i><?= e($bName) ?></span>
          <span class="status-pill-soft article-status-float <?= (int)$art['is_active'] === 1 ? 'status-completed' : 'status-cancelled' ?>">
            <?= (int)$art['is_active'] === 1 ? 'منشور' : 'مخفي' ?>
          </span>
          <span class="article-order-float">#<?= (int)$art['sort_order'] ?></span>
        </div>

        <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
          <?php if (!empty($art['created_at'])): ?>
            <div class="small mb-2" style="color: var(--text-muted);" dir="ltr">
              <i class="fa-regular fa-calendar me-1"></i><?= e(formatArabicDate($art['created_at'])) ?>
            </div>
          <?php endif; ?>

          <h5 class="fw-black mb-2" style="font-size: 1.04rem; line-height: 1.5;"><?= e($art['title']) ?></h5>
          <p class="article-excerpt mb-3 flex-grow-1"><?= e($art['excerpt']) ?></p>

          <div class="d-flex align-items-center gap-2 pt-3 border-top" style="border-color: var(--border-color) !important;">
            <button type="button" class="btn-soft py-2 px-3 js-preview-art" data-id="<?= (int)$art['id'] ?>" title="معاينة المقال">
              <i class="fa-solid fa-book-open"></i>
            </button>
            <button type="button" class="btn-waddi flex-grow-1 justify-content-center py-2 js-edit-art" data-id="<?= (int)$art['id'] ?>">
              <i class="fa-solid fa-pen-to-square"></i>
              <span>تعديل</span>
            </button>
            <form method="POST" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_article" />
              <input type="hidden" name="id" value="<?= (int)$art['id'] ?>" />
              <button type="submit" class="btn-soft py-2 px-3 <?= (int)$art['is_active'] === 1 ? 'text-warning' : 'text-success' ?>" title="<?= (int)$art['is_active'] === 1 ? 'إخفاء' : 'نشر' ?>">
                <i class="fa-solid <?= (int)$art['is_active'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
              </button>
            </form>
            <form method="POST" class="d-inline js-confirm-delete" data-title="حذف المقال" data-text="هل أنت متأكد من حذف المقال &quot;<?= e($art['title']) ?>&quot; نهائياً؟">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_article" />
              <input type="hidden" name="id" value="<?= (int)$art['id'] ?>" />
              <button type="submit" class="btn-soft py-2 px-3 text-danger" title="حذف">
                <i class="fa-solid fa-trash-can"></i>
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div id="articlesEmpty" class="dash-card text-center py-5 <?= count($articles) > 0 ? 'd-none' : '' ?>" style="color: var(--text-muted);">
  <i class="fa-solid fa-newspaper fa-3x mb-3 opacity-50 d-block"></i>
  <p class="fw-bold mb-1">لا توجد مقالات مطابقة للفلتر الحالي</p>
  <small>اضغط على "مقال جديد" لإضافة أول نصيحة لعملائك.</small>
</div>

<!-- مودال إضافة مقال -->
<div class="modal fade" id="addArticleModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <form method="POST" action="articles.php" enctype="multipart/form-data" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_article" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-nib me-2" style="color: var(--primary);"></i>إضافة مقال أو نصيحة جديدة</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label">عنوان المقال</label>
            <input type="text" name="title" class="form-control" placeholder="مثال: 7 نصائح ذهبية قبل يوم نقل عفش منزلك في جدة" required />
          </div>
          <div class="col-md-4">
            <label class="form-label">التصنيف / الشارة</label>
            <input type="text" name="badge" list="artBadgesDatalist" class="form-control" value="نصيحة نقل" required />
            <datalist id="artBadgesDatalist">
              <option value="نصيحة نقل"></option>
              <option value="دليل التغليف"></option>
              <option value="فك وتركيب"></option>
              <option value="مناخ جدة"></option>
              <option value="أسعار وتنظيم"></option>
            </datalist>
          </div>

          <div class="col-12">
            <div class="upload-box d-flex flex-column flex-md-row align-items-center gap-3">
              <img id="addArtImgPrev" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='100'%3E%3Crect width='160' height='100' fill='%231e293b'/%3E%3Ctext x='50%25' y='52%25' fill='%2394a3b8' font-family='Arial' font-size='13' text-anchor='middle' dominant-baseline='middle'%3Eصورة الغلاف%3C/text%3E%3C/svg%3E" alt="غلاف" class="rounded-3 object-fit-cover" style="width:155px;height:96px;border:1px solid var(--border-color);" />
              <div class="flex-grow-1 text-center text-md-end">
                <div class="fw-bold mb-1">صورة غلاف المقال (اختيارية)</div>
                <div class="small mb-2" style="color: var(--text-muted);">يفضّل مقاس أفقي 16:9 بصيغة JPG أو WEBP.</div>
                <label class="btn-soft btn-sm" style="cursor:pointer;">
                  <i class="fa-solid fa-cloud-arrow-up"></i> اختيار صورة
                  <input type="file" name="image_file" accept="image/*" class="d-none" data-preview-img="#addArtImgPrev" />
                </label>
              </div>
            </div>
          </div>

          <div class="col-12">
            <label class="form-label d-flex justify-content-between">
              <span>الملخص المختصر (يظهر في بطاقة المقال)</span>
              <small style="color: var(--text-muted);" id="addExcerptCount">0 / 500</small>
            </label>
            <textarea name="excerpt" id="addArtExcerpt" rows="2" maxlength="500" class="form-control" placeholder="سطران يشرحان فائدة المقال للقارئ..." required></textarea>
          </div>

          <div class="col-12">
            <label class="form-label">المحتوى الكامل للمقال</label>
            <textarea name="content" rows="7" class="form-control" placeholder="اكتب نص المقال كاملاً هنا... يمكنك استخدام <strong>كلمة مهمة</strong> لإبراز الكلمات بخط عريض." required></textarea>
          </div>

          <div class="col-md-6">
            <label class="form-label">الترتيب (تلقائي إن تُرك فارغاً)</label>
            <input type="number" name="sort_order" class="form-control" min="0" placeholder="تلقائي" />
          </div>
          <div class="col-md-6 d-flex align-items-end">
            <div class="form-check form-switch p-2 ps-5 rounded-3 w-100 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color); min-height: 45px;">
              <label class="form-check-label fw-bold small mb-0" for="addArtActive">نشر المقال فوراً بالموقع</label>
              <input class="form-check-input ms-0" type="checkbox" name="is_active" id="addArtActive" value="1" checked />
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn-waddi px-4"><i class="fa-solid fa-plus"></i> نشر المقال</button>
      </div>
    </form>
  </div>
</div>

<!-- مودال تعديل مقال -->
<div class="modal fade" id="editArticleModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <form method="POST" action="articles.php" enctype="multipart/form-data" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_article" />
      <input type="hidden" name="id" id="editArtId" />

      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2" style="color: var(--primary);"></i>تعديل المقال</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label">عنوان المقال</label>
            <input type="text" name="title" id="editArtTitle" class="form-control" required />
          </div>
          <div class="col-md-4">
            <label class="form-label">التصنيف / الشارة</label>
            <input type="text" name="badge" id="editArtBadge" list="artBadgesDatalist" class="form-control" required />
          </div>

          <div class="col-12">
            <div class="upload-box d-flex flex-column flex-md-row align-items-center gap-3">
              <img id="editArtImgPrev" src="" alt="غلاف المقال" class="rounded-3 object-fit-cover" style="width:155px;height:96px;border:1px solid var(--border-color);" />
              <div class="flex-grow-1 text-center text-md-end">
                <div class="fw-bold mb-1">صورة الغلاف الحالية</div>
                <div class="small mb-2" style="color: var(--text-muted);">اختر صورة جديدة فقط في حال أردت استبدالها.</div>
                <label class="btn-soft btn-sm" style="cursor:pointer;">
                  <i class="fa-solid fa-arrows-rotate"></i> استبدال الصورة
                  <input type="file" name="image_file" accept="image/*" class="d-none" data-preview-img="#editArtImgPrev" />
                </label>
              </div>
            </div>
          </div>

          <div class="col-12">
            <label class="form-label">الملخص المختصر</label>
            <textarea name="excerpt" id="editArtExcerpt" rows="2" maxlength="500" class="form-control" required></textarea>
          </div>

          <div class="col-12">
            <label class="form-label">المحتوى الكامل</label>
            <textarea name="content" id="editArtContent" rows="7" class="form-control" required></textarea>
          </div>

          <div class="col-md-6">
            <label class="form-label">الترتيب</label>
            <input type="number" name="sort_order" id="editArtSort" class="form-control" min="0" />
          </div>
          <div class="col-md-6 d-flex align-items-end">
            <div class="form-check form-switch p-2 ps-5 rounded-3 w-100 d-flex align-items-center justify-content-between" style="background: var(--bg-card-subtle); border: 1.5px solid var(--border-color); min-height: 45px;">
              <label class="form-check-label fw-bold small mb-0" for="editArtActive">إظهار المقال بالموقع</label>
              <input class="form-check-input ms-0" type="checkbox" name="is_active" id="editArtActive" value="1" />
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

<!-- مودال معاينة القراءة السريعة -->
<div class="modal fade" id="previewArticleModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <span class="badge rounded-pill px-3 py-1 mb-1" style="background: var(--primary-soft); color: var(--primary);" id="pvArtBadge"></span>
          <h5 class="modal-title fw-black mb-0" id="pvArtTitle"></h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>
      <div class="modal-body">
        <img id="pvArtImg" src="" alt="" class="w-100 rounded-4 object-fit-cover mb-3 d-none" style="max-height: 280px;" />
        <p class="fw-bold p-3 rounded-3 mb-3" style="background: var(--bg-card-subtle); border-right: 4px solid var(--primary); line-height: 1.8;" id="pvArtExcerpt"></p>
        <div id="pvArtBody" style="line-height: 2; font-size: 0.96rem; color: var(--text-main);"></div>
      </div>
      <div class="modal-footer">
        <span class="small me-auto" style="color: var(--text-muted);" id="pvArtDate" dir="ltr"></span>
        <button type="button" class="btn-soft" data-bs-dismiss="modal">إغلاق</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const ARTICLES_DATA = <?= json_encode($articlesJsMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const PLACEHOLDER_IMG = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='100'%3E%3Crect width='160' height='100' fill='%231e293b'/%3E%3Ctext x='50%25' y='52%25' fill='%2394a3b8' font-family='Arial' font-size='13' text-anchor='middle' dominant-baseline='middle'%3E%D8%A8%D8%AF%D9%88%D9%86%20%D8%B5%D9%88%D8%B1%D8%A9%3C/text%3E%3C/svg%3E";

  const filterCtrl = window.bindInstantFilter({
    searchSelector: '#artSearchInput',
    itemSelector: '#articlesGrid .art-item',
    emptySelector: '#articlesEmpty',
    countSelector: '#artVisibleCount'
  });

  document.querySelectorAll('#artBadgeChips .filter-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#artBadgeChips .filter-chip').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      filterCtrl.setFilter('badge', btn.dataset.badge);
    });
  });

  document.getElementById('artStatusFilter').addEventListener('change', (e) => {
    filterCtrl.setFilter('active', e.target.value);
  });

  const addEx = document.getElementById('addArtExcerpt');
  const addExCnt = document.getElementById('addExcerptCount');
  if (addEx && addExCnt) {
    addEx.addEventListener('input', () => {
      addExCnt.textContent = `${addEx.value.length} / 500`;
    });
  }

  const editModal = new bootstrap.Modal(document.getElementById('editArticleModal'));
  document.querySelectorAll('.js-edit-art').forEach(btn => {
    btn.addEventListener('click', () => {
      const a = ARTICLES_DATA[btn.dataset.id];
      if (!a) return;
      document.getElementById('editArtId').value = a.id;
      document.getElementById('editArtTitle').value = a.title;
      document.getElementById('editArtBadge').value = a.badge;
      document.getElementById('editArtExcerpt').value = a.excerpt;
      document.getElementById('editArtContent').value = a.content;
      document.getElementById('editArtSort').value = a.sort_order;
      document.getElementById('editArtActive').checked = a.is_active === 1;
      document.getElementById('editArtImgPrev').src = a.image_url || PLACEHOLDER_IMG;
      editModal.show();
    });
  });

  const pvModal = new bootstrap.Modal(document.getElementById('previewArticleModal'));
  document.querySelectorAll('.js-preview-art').forEach(btn => {
    btn.addEventListener('click', () => {
      const a = ARTICLES_DATA[btn.dataset.id];
      if (!a) return;
      document.getElementById('pvArtBadge').textContent = a.badge;
      document.getElementById('pvArtTitle').textContent = a.title;
      document.getElementById('pvArtExcerpt').textContent = a.excerpt;
      document.getElementById('pvArtBody').innerHTML = a.preview_html;
      document.getElementById('pvArtDate').textContent = a.date || '';
      const img = document.getElementById('pvArtImg');
      if (a.image_url) {
        img.src = a.image_url;
        img.alt = a.title;
        img.classList.remove('d-none');
      } else {
        img.classList.add('d-none');
      }
      pvModal.show();
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>