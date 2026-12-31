<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle    = 'لوحة القيادة';
$pageSubtitle = 'نظرة شاملة وإحصائيات حية لأداء موقع ' . $siteName;

// ====== إحصائيات عامة ======
$totalVisits = (int)$pdo->query("SELECT COALESCE(SUM(visits_count), 0) FROM daily_visits")->fetchColumn();

$todayDate = date('Y-m-d');
$stmtToday = $pdo->prepare("SELECT COALESCE(visits_count, 0) FROM daily_visits WHERE visit_date = :d");
$stmtToday->execute([':d' => $todayDate]);
$todayVisits = (int)$stmtToday->fetchColumn();

$totalLeads = (int)$pdo->query("SELECT COUNT(*) FROM leads")->fetchColumn();

$statusMap = ['new' => 0, 'contacted' => 0, 'completed' => 0, 'cancelled' => 0];
$stmtStatus = $pdo->query("SELECT status, COUNT(*) AS cnt FROM leads GROUP BY status");
foreach ($stmtStatus->fetchAll() as $row) {
    if (isset($statusMap[$row['status']])) {
        $statusMap[$row['status']] = (int)$row['cnt'];
    }
}

$totalWorks         = (int)$pdo->query("SELECT COUNT(*) FROM works WHERE is_active = 1")->fetchColumn();
$totalWorksAll      = (int)$pdo->query("SELECT COUNT(*) FROM works")->fetchColumn();
$totalServices      = (int)$pdo->query("SELECT COUNT(*) FROM cards_items WHERE group_key = 'services' AND is_active = 1")->fetchColumn();
$totalArticles      = (int)$pdo->query("SELECT COUNT(*) FROM articles WHERE is_active = 1")->fetchColumn();
$totalTestimonials  = (int)$pdo->query("SELECT COUNT(*) FROM testimonials WHERE is_active = 1")->fetchColumn();
$totalFaqs          = (int)$pdo->query("SELECT COUNT(*) FROM faqs WHERE is_active = 1")->fetchColumn();
$totalNeighborhoods = (int)$pdo->query("SELECT COUNT(*) FROM neighborhoods WHERE is_active = 1")->fetchColumn();
$totalSections      = (int)$pdo->query("SELECT COUNT(*) FROM page_sections WHERE is_active = 1")->fetchColumn();

// ====== بيانات الزيارات والطلبات لآخر 30 يوم ======
$startDate30 = date('Y-m-d', strtotime('-29 days'));

$visitsByDate = [];
$stmtVisitsRange = $pdo->prepare("SELECT visit_date, visits_count FROM daily_visits WHERE visit_date >= :start ORDER BY visit_date ASC");
$stmtVisitsRange->execute([':start' => $startDate30]);
foreach ($stmtVisitsRange->fetchAll() as $r) {
    $visitsByDate[$r['visit_date']] = (int)$r['visits_count'];
}

$leadsByDate = [];
$stmtLeadsRange = $pdo->prepare("SELECT DATE(created_at) AS d, COUNT(*) AS cnt FROM leads WHERE created_at >= :start GROUP BY DATE(created_at)");
$stmtLeadsRange->execute([':start' => $startDate30 . ' 00:00:00']);
foreach ($stmtLeadsRange->fetchAll() as $r) {
    $leadsByDate[$r['d']] = (int)$r['cnt'];
}

$arabicMonths = [
    1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
    5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
    9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
];

$labels30 = [];
$visits30 = [];
$leads30  = [];
for ($i = 29; $i >= 0; $i--) {
    $ts = strtotime("-{$i} days");
    $d  = date('Y-m-d', $ts);
    $labels30[] = date('j', $ts) . ' ' . $arabicMonths[(int)date('n', $ts)];
    $visits30[] = $visitsByDate[$d] ?? 0;
    $leads30[]  = $leadsByDate[$d] ?? 0;
}

// ====== توزيع الطلبات حسب نوع الخدمة ======
$serviceLabels = [];
$serviceCounts = [];
$stmtSvc = $pdo->query("SELECT service_type, COUNT(*) AS cnt FROM leads GROUP BY service_type ORDER BY cnt DESC");
foreach ($stmtSvc->fetchAll() as $r) {
    $serviceLabels[] = $r['service_type'];
    $serviceCounts[] = (int)$r['cnt'];
}

// ====== توزيع الطلبات حسب حجم المسكن ======
$sizeLabels = [];
$sizeCounts = [];
$stmtSize = $pdo->query("SELECT home_size, COUNT(*) AS cnt FROM leads GROUP BY home_size ORDER BY cnt DESC");
foreach ($stmtSize->fetchAll() as $r) {
    $sizeLabels[] = $r['home_size'];
    $sizeCounts[] = (int)$r['cnt'];
}

// ====== أحدث 6 طلبات ======
$recentLeads = $pdo->query("SELECT * FROM leads ORDER BY created_at DESC, id DESC LIMIT 6")->fetchAll();

// نسبة الإنجاز والتحويل
$visits30Sum    = array_sum($visits30);
$conversionRate = $totalVisits > 0 ? round(($totalLeads / $totalVisits) * 100, 1) : 0;

$statusLabels = [
    'new'       => ['text' => 'جديد',         'cls' => 'status-new',       'icon' => 'fa-sparkles'],
    'contacted' => ['text' => 'جاري التواصل', 'cls' => 'status-contacted', 'icon' => 'fa-phone-volume'],
    'completed' => ['text' => 'مكتمل',        'cls' => 'status-completed', 'icon' => 'fa-circle-check'],
    'cancelled' => ['text' => 'ملغي',         'cls' => 'status-cancelled', 'icon' => 'fa-ban'],
];

require_once __DIR__ . '/includes/header.php';
?>

<style>
  .welcome-banner {
    position: relative;
    overflow: hidden;
    border-radius: 22px;
    padding: 28px 30px;
    background:
      radial-gradient(circle at 12% 20%, rgba(242, 103, 34, 0.35), transparent 46%),
      linear-gradient(125deg, #0d1118 0%, #151c28 55%, #1c1512 100%);
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 0 18px 42px rgba(0, 0, 0, 0.16);
    margin-bottom: 24px;
  }
  .welcome-banner::after {
    content: '';
    position: absolute;
    left: -60px;
    bottom: -60px;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    border: 26px solid rgba(242, 103, 34, 0.10);
    pointer-events: none;
  }
  .kpi-card {
    position: relative;
    overflow: hidden;
    padding: 22px;
    height: 100%;
  }
  .kpi-card::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    left: 0;
    height: 4px;
    background: var(--kpi-accent, var(--primary));
    opacity: 0.9;
  }
  .kpi-ico {
    width: 52px;
    height: 52px;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
    background: var(--kpi-bg, var(--primary-soft));
    color: var(--kpi-accent, var(--primary));
    flex-shrink: 0;
  }
  .kpi-val {
    font-size: 2rem;
    font-weight: 900;
    line-height: 1.15;
    color: var(--text-main);
    margin-bottom: 4px;
  }
  .kpi-label {
    font-size: 0.86rem;
    font-weight: 700;
    color: var(--text-muted);
  }
  .kpi-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 0.75rem;
    font-weight: 800;
    padding: 4px 10px;
    border-radius: 50px;
    background: var(--bg-card-subtle);
    color: var(--text-muted);
    border: 1px solid var(--border-color);
  }
  .chart-box {
    position: relative;
    width: 100%;
    height: 300px;
  }
  .chart-box-sm {
    position: relative;
    width: 100%;
    height: 260px;
  }
  .quick-module-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 18px;
    text-decoration: none;
    color: var(--text-main);
    height: 100%;
  }
  .quick-module-card .qm-ico {
    width: 44px;
    height: 44px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    background: var(--primary-soft);
    color: var(--primary);
    flex-shrink: 0;
    transition: all 0.25s ease;
  }
  .quick-module-card:hover .qm-ico {
    background: var(--primary);
    color: #fff;
    transform: rotate(-6deg) scale(1.06);
  }
  .range-pills .filter-chip {
    padding: 5px 13px;
    font-size: 0.78rem;
  }
  .donut-legend-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-top: 14px;
  }
  .donut-legend-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--text-main);
    padding: 6px 10px;
    border-radius: 10px;
    background: var(--bg-card-subtle);
  }
  .donut-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    display: inline-block;
    margin-left: 8px;
    flex-shrink: 0;
  }
</style>

<!-- شريط الترحيب والاختصارات -->
<section class="welcome-banner fade-up">
  <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
    <div class="col-lg-7">
      <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-2" style="background: rgba(242,103,34,0.18); border: 1px solid rgba(242,103,34,0.35); font-size: 0.8rem; font-weight: 700; color: #ffad82;">
        <i class="fa-solid fa-wand-magic-sparkles"></i>
        <span>أهلاً بعودتك، <?= e($currentAdmin['full_name']) ?></span>
      </div>
      <h2 class="fw-black mb-2" style="font-size: clamp(1.35rem, 2.4vw, 1.9rem);">
        إليك ملخص أداء موقع <span style="color: var(--primary);"><?= e($siteName) ?></span> اليوم
      </h2>
      <p class="mb-0" style="color: #cbd5e1; font-size: 0.94rem; line-height: 1.75;">
        آخر تسجيل دخول: <strong dir="ltr"><?= e(formatArabicDate($currentAdmin['last_login'])) ?></strong>
        • معدل تحويل الزوار لطلبات: <strong class="text-warning"><?= $conversionRate ?>%</strong>
        • إجمالي زيارات آخر 30 يوم: <strong class="text-white"><?= number_format($visits30Sum) ?></strong>
      </p>
    </div>
    <div class="col-lg-5 d-flex flex-wrap gap-2 justify-content-lg-end">
      <a href="leads.php?status=new" class="btn-waddi text-decoration-none">
        <i class="fa-solid fa-inbox"></i>
        <span>الطلبات الجديدة (<?= $statusMap['new'] ?>)</span>
      </a>
      <a href="works.php" class="btn btn-outline-light rounded-3 fw-bold px-3 d-inline-flex align-items-center gap-2">
        <i class="fa-solid fa-cloud-arrow-up"></i>
        <span>رفع أعمال</span>
      </a>
      <a href="settings.php" class="btn btn-outline-light rounded-3 fw-bold px-3 d-inline-flex align-items-center gap-2">
        <i class="fa-solid fa-sliders"></i>
        <span>الإعدادات</span>
      </a>
    </div>
  </div>
</section>

<!-- بطاقات الـ KPI المتحركة -->
<div class="row g-3 g-lg-4 mb-4">
  <div class="col-sm-6 col-xl-3 fade-up delay-1">
    <div class="dash-card dash-card-hover kpi-card" style="--kpi-accent: #F26722; --kpi-bg: rgba(242,103,34,0.13);">
      <div class="d-flex align-items-start justify-content-between mb-3">
        <div>
          <div class="kpi-val kpi-counter" data-target="<?= $totalVisits ?>">0</div>
          <div class="kpi-label">إجمالي زيارات الموقع</div>
        </div>
        <div class="kpi-ico"><i class="fa-solid fa-eye"></i></div>
      </div>
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span class="kpi-pill"><i class="fa-solid fa-calendar-day text-success"></i> اليوم: <strong><?= number_format($todayVisits) ?></strong></span>
        <span class="small fw-bold" style="color: #16a34a;">نشط الآن</span>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3 fade-up delay-2">
    <div class="dash-card dash-card-hover kpi-card" style="--kpi-accent: #2563eb; --kpi-bg: rgba(37,99,235,0.12);">
      <div class="d-flex align-items-start justify-content-between mb-3">
        <div>
          <div class="kpi-val kpi-counter" data-target="<?= $totalLeads ?>">0</div>
          <div class="kpi-label">إجمالي طلبات العملاء</div>
        </div>
        <div class="kpi-ico"><i class="fa-solid fa-inbox"></i></div>
      </div>
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span class="kpi-pill"><i class="fa-solid fa-bell text-danger"></i> جديد: <strong><?= $statusMap['new'] ?></strong></span>
        <span class="kpi-pill"><i class="fa-solid fa-check text-success"></i> مكتمل: <strong><?= $statusMap['completed'] ?></strong></span>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3 fade-up delay-3">
    <div class="dash-card dash-card-hover kpi-card" style="--kpi-accent: #16a34a; --kpi-bg: rgba(22,163,74,0.12);">
      <div class="d-flex align-items-start justify-content-between mb-3">
        <div>
          <div class="kpi-val kpi-counter" data-target="<?= $totalWorks ?>">0</div>
          <div class="kpi-label">صور معرض الأعمال النشطة</div>
        </div>
        <div class="kpi-ico"><i class="fa-solid fa-images"></i></div>
      </div>
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span class="kpi-pill"><i class="fa-solid fa-layer-group"></i> الإجمالي: <strong><?= $totalWorksAll ?></strong></span>
        <a href="works.php" class="small fw-bold text-decoration-none" style="color: var(--primary);">إدارة المعرض ←</a>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3 fade-up delay-4">
    <div class="dash-card dash-card-hover kpi-card" style="--kpi-accent: #9333ea; --kpi-bg: rgba(147,51,234,0.12);">
      <div class="d-flex align-items-start justify-content-between mb-3">
        <div>
          <div class="kpi-val kpi-counter" data-target="<?= $totalServices ?>">0</div>
          <div class="kpi-label">الخدمات الرئيسية الفعّالة</div>
        </div>
        <div class="kpi-ico"><i class="fa-solid fa-truck-fast"></i></div>
      </div>
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span class="kpi-pill"><i class="fa-solid fa-newspaper"></i> مقالات: <strong><?= $totalArticles ?></strong></span>
        <a href="services.php" class="small fw-bold text-decoration-none" style="color: var(--primary);">تعديل الخدمات ←</a>
      </div>
    </div>
  </div>
</div>

<!-- الصف الأول من الرسوم البيانية -->
<div class="row g-4 mb-4">
  <div class="col-xl-8 fade-up delay-2">
    <div class="dash-card h-100">
      <div class="dash-card-header">
        <h3 class="dash-card-title">
          <i class="fa-solid fa-chart-area"></i>
          <span>تحليل الزيارات وطلبات النقل</span>
        </h3>
        <div class="d-flex gap-2 range-pills" id="rangeSwitch">
          <button type="button" class="filter-chip active" data-days="7">7 أيام</button>
          <button type="button" class="filter-chip" data-days="14">14 يوم</button>
          <button type="button" class="filter-chip" data-days="30">30 يوم</button>
        </div>
      </div>
      <div class="dash-card-body">
        <div class="chart-box">
          <canvas id="visitsLeadsChart"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-4 fade-up delay-3">
    <div class="dash-card h-100">
      <div class="dash-card-header">
        <h3 class="dash-card-title">
          <i class="fa-solid fa-chart-pie"></i>
          <span>توزيع أنواع الخدمات المطلوبة</span>
        </h3>
      </div>
      <div class="dash-card-body d-flex flex-column justify-content-between">
        <?php if (!empty($serviceLabels)): ?>
          <div style="position: relative; height: 195px;">
            <canvas id="servicesDonutChart"></canvas>
          </div>
          <div class="donut-legend-list" id="servicesLegend"></div>
        <?php else: ?>
          <div class="text-center py-5" style="color: var(--text-muted);">
            <i class="fa-solid fa-chart-pie fa-3x mb-3 opacity-50 d-block"></i>
            <p class="mb-0 fw-bold">لا توجد طلبات مسجلة حتى الآن</p>
            <small>ستظهر الرسوم تلقائياً فور وصول أول طلب من الموقع.</small>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- الصف الثاني: حجم المسكن + أحدث الطلبات -->
<div class="row g-4 mb-4">
  <div class="col-xl-5 fade-up delay-3">
    <div class="dash-card h-100">
      <div class="dash-card-header">
        <h3 class="dash-card-title">
          <i class="fa-solid fa-chart-column"></i>
          <span>الطلبات حسب حجم المسكن</span>
        </h3>
      </div>
      <div class="dash-card-body">
        <?php if (!empty($sizeLabels)): ?>
          <div class="chart-box-sm">
            <canvas id="homeSizeChart"></canvas>
          </div>
        <?php else: ?>
          <div class="text-center py-5" style="color: var(--text-muted);">
            <i class="fa-solid fa-house fa-3x mb-3 opacity-50 d-block"></i>
            <p class="mb-0 fw-bold">لا توجد بيانات أحجام مساكن بعد</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-xl-7 fade-up delay-4">
    <div class="dash-card h-100 overflow-hidden">
      <div class="dash-card-header">
        <h3 class="dash-card-title">
          <i class="fa-solid fa-clock-rotate-left"></i>
          <span>أحدث طلبات العملاء</span>
        </h3>
        <a href="leads.php" class="btn-soft btn-sm text-decoration-none">
          <span>عرض الكل</span>
          <i class="fa-solid fa-arrow-left"></i>
        </a>
      </div>
      <div class="table-responsive">
        <table class="waddi-table">
          <thead>
            <tr>
              <th>#</th>
              <th>حجم المسكن</th>
              <th>الخدمة</th>
              <th>المنطقة</th>
              <th>الحالة</th>
              <th>التاريخ</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentLeads)): ?>
              <tr>
                <td colspan="6" class="text-center py-5" style="color: var(--text-muted);">
                  لا توجد طلبات مسجلة حتى الآن.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($recentLeads as $lead): ?>
                <?php $st = $statusLabels[$lead['status']] ?? $statusLabels['new']; ?>
                <tr>
                  <td class="fw-bold" style="color: var(--text-muted);">#<?= (int)$lead['id'] ?></td>
                  <td class="fw-bold"><?= e($lead['home_size']) ?></td>
                  <td><span class="small"><?= e($lead['service_type']) ?></span></td>
                  <td><?= e($lead['area']) ?></td>
                  <td>
                    <span class="status-pill-soft <?= $st['cls'] ?>">
                      <i class="fa-solid <?= $st['icon'] ?>"></i>
                      <?= $st['text'] ?>
                    </span>
                  </td>
                  <td class="small" style="color: var(--text-muted); white-space: nowrap;" dir="ltr">
                    <?= e(formatArabicDate($lead['created_at'])) ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- شريط الوصول السريع لأقسام المحتوى -->
<div class="row g-3 fade-up delay-5">
  <div class="col-6 col-md-4 col-xl-2">
    <a href="sections.php" class="dash-card dash-card-hover quick-module-card">
      <div class="qm-ico"><i class="fa-solid fa-layer-group"></i></div>
      <div>
        <div class="fw-black fs-5"><?= $totalSections ?></div>
        <div class="small fw-bold" style="color: var(--text-muted);">الأقسام</div>
      </div>
    </a>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <a href="articles.php" class="dash-card dash-card-hover quick-module-card">
      <div class="qm-ico"><i class="fa-solid fa-newspaper"></i></div>
      <div>
        <div class="fw-black fs-5"><?= $totalArticles ?></div>
        <div class="small fw-bold" style="color: var(--text-muted);">المقالات</div>
      </div>
    </a>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <a href="testimonials.php" class="dash-card dash-card-hover quick-module-card">
      <div class="qm-ico"><i class="fa-solid fa-star"></i></div>
      <div>
        <div class="fw-black fs-5"><?= $totalTestimonials ?></div>
        <div class="small fw-bold" style="color: var(--text-muted);">الآراء</div>
      </div>
    </a>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <a href="faqs.php" class="dash-card dash-card-hover quick-module-card">
      <div class="qm-ico"><i class="fa-solid fa-circle-question"></i></div>
      <div>
        <div class="fw-black fs-5"><?= $totalFaqs ?></div>
        <div class="small fw-bold" style="color: var(--text-muted);">الأسئلة</div>
      </div>
    </a>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <a href="neighborhoods.php" class="dash-card dash-card-hover quick-module-card">
      <div class="qm-ico"><i class="fa-solid fa-map-location-dot"></i></div>
      <div>
        <div class="fw-black fs-5"><?= $totalNeighborhoods ?></div>
        <div class="small fw-bold" style="color: var(--text-muted);">الأحياء والمدن</div>
      </div>
    </a>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <a href="profile.php" class="dash-card dash-card-hover quick-module-card">
      <div class="qm-ico"><i class="fa-solid fa-user-shield"></i></div>
      <div>
        <div class="fw-black fs-5"><i class="fa-solid fa-check text-success fs-6"></i></div>
        <div class="small fw-bold" style="color: var(--text-muted);">حساب المدير</div>
      </div>
    </a>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const PRIMARY      = <?= json_encode($primaryColor, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const LABELS_30    = <?= json_encode($labels30, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const VISITS_30    = <?= json_encode($visits30) ?>;
  const LEADS_30     = <?= json_encode($leads30) ?>;
  const SVC_LABELS   = <?= json_encode($serviceLabels, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const SVC_COUNTS   = <?= json_encode($serviceCounts) ?>;
  const SIZE_LABELS  = <?= json_encode($sizeLabels, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const SIZE_COUNTS  = <?= json_encode($sizeCounts) ?>;

  const PALETTE = [PRIMARY, '#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899'];

  Chart.defaults.font.family = "'Cairo', sans-serif";
  Chart.defaults.font.weight = '700';

  function themeColors() {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    return {
      text: isDark ? '#cbd5e1' : '#475569',
      grid: isDark ? 'rgba(255,255,255,0.07)' : 'rgba(15,23,42,0.07)',
      tooltipBg: isDark ? '#0f141e' : '#0f172a',
      border: isDark ? '#121620' : '#ffffff'
    };
  }

  let currentDays = 7;
  let visitsChart = null;
  let donutChart  = null;
  let sizeChart   = null;

  function buildCharts() {
    const tc = themeColors();

    // 1. الزيارات وطلبات النقل
    const vCtx = document.getElementById('visitsLeadsChart').getContext('2d');
    const sliceLabels = LABELS_30.slice(-currentDays);
    const sliceVisits = VISITS_30.slice(-currentDays);
    const sliceLeads  = LEADS_30.slice(-currentDays);

    const gradOrange = vCtx.createLinearGradient(0, 0, 0, 290);
    gradOrange.addColorStop(0, 'rgba(242, 103, 34, 0.32)');
    gradOrange.addColorStop(1, 'rgba(242, 103, 34, 0.00)');

    const gradBlue = vCtx.createLinearGradient(0, 0, 0, 290);
    gradBlue.addColorStop(0, 'rgba(37, 99, 235, 0.22)');
    gradBlue.addColorStop(1, 'rgba(37, 99, 235, 0.00)');

    if (visitsChart) visitsChart.destroy();
    visitsChart = new Chart(vCtx, {
      type: 'line',
      data: {
        labels: sliceLabels,
        datasets: [
          {
            label: 'الزيارات',
            data: sliceVisits,
            borderColor: PRIMARY,
            backgroundColor: gradOrange,
            fill: true,
            tension: 0.42,
            borderWidth: 3,
            pointRadius: currentDays > 14 ? 2 : 4,
            pointHoverRadius: 6,
            pointBackgroundColor: PRIMARY,
            yAxisID: 'y'
          },
          {
            label: 'طلبات النقل',
            data: sliceLeads,
            borderColor: '#2563eb',
            backgroundColor: gradBlue,
            fill: true,
            tension: 0.42,
            borderWidth: 3,
            pointRadius: currentDays > 14 ? 2 : 4,
            pointHoverRadius: 6,
            pointBackgroundColor: '#2563eb',
            yAxisID: 'y1'
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: {
            position: 'top',
            align: 'end',
            labels: { color: tc.text, usePointStyle: true, boxWidth: 9, padding: 16 }
          },
          tooltip: {
            backgroundColor: tc.tooltipBg,
            padding: 12,
            cornerRadius: 12,
            rtl: true,
            textDirection: 'rtl'
          }
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { color: tc.text, maxTicksLimit: 10 }
          },
          y: {
            position: 'right',
            beginAtZero: true,
            grid: { color: tc.grid },
            ticks: { color: tc.text, precision: 0 }
          },
          y1: {
            position: 'left',
            beginAtZero: true,
            grid: { drawOnChartArea: false },
            ticks: { color: '#2563eb', precision: 0 }
          }
        }
      }
    });

    // 2. Doughnut أنواع الخدمات
    const donutEl = document.getElementById('servicesDonutChart');
    if (donutEl && SVC_LABELS.length > 0) {
      if (donutChart) donutChart.destroy();
      donutChart = new Chart(donutEl.getContext('2d'), {
        type: 'doughnut',
        data: {
          labels: SVC_LABELS,
          datasets: [{
            data: SVC_COUNTS,
            backgroundColor: PALETTE.slice(0, SVC_LABELS.length),
            borderColor: tc.border,
            borderWidth: 3,
            hoverOffset: 8
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '66%',
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: tc.tooltipBg,
              padding: 10,
              cornerRadius: 10,
              rtl: true
            }
          }
        }
      });

      const legendWrap = document.getElementById('servicesLegend');
      if (legendWrap) {
        const total = SVC_COUNTS.reduce((a, b) => a + b, 0) || 1;
        legendWrap.innerHTML = '';
        SVC_LABELS.forEach((lbl, idx) => {
          const pct = Math.round((SVC_COUNTS[idx] / total) * 100);
          const color = PALETTE[idx % PALETTE.length];
          const item = document.createElement('div');
          item.className = 'donut-legend-item';
          const left = document.createElement('span');
          left.className = 'd-flex align-items-center text-truncate';
          left.style.maxWidth = '74%';
          const dot = document.createElement('span');
          dot.className = 'donut-dot';
          dot.style.background = color;
          left.appendChild(dot);
          const textNode = document.createTextNode(lbl);
          left.appendChild(textNode);

          const right = document.createElement('span');
          right.style.color = color;
          right.textContent = `${SVC_COUNTS[idx]} (${pct}%)`;

          item.appendChild(left);
          item.appendChild(right);
          legendWrap.appendChild(item);
        });
      }
    }

    // 3. Bar Chart أحجام المساكن
    const sizeEl = document.getElementById('homeSizeChart');
    if (sizeEl && SIZE_LABELS.length > 0) {
      if (sizeChart) sizeChart.destroy();
      sizeChart = new Chart(sizeEl.getContext('2d'), {
        type: 'bar',
        data: {
          labels: SIZE_LABELS,
          datasets: [{
            label: 'عدد الطلبات',
            data: SIZE_COUNTS,
            backgroundColor: [PRIMARY, '#2563eb', '#10b981', '#f59e0b', '#8b5cf6'],
            borderRadius: 10,
            borderSkipped: false,
            barThickness: 26
          }]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: tc.tooltipBg,
              padding: 10,
              cornerRadius: 10,
              rtl: true
            }
          },
          scales: {
            x: {
              beginAtZero: true,
              grid: { color: tc.grid },
              ticks: { color: tc.text, precision: 0 }
            },
            y: {
              grid: { display: false },
              ticks: { color: tc.text }
            }
          }
        }
      });
    }
  }

  buildCharts();

  // أزرار تبديل الفترة الزمنية (7 / 14 / 30 يوم)
  document.querySelectorAll('#rangeSwitch .filter-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#rangeSwitch .filter-chip').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      currentDays = parseInt(btn.dataset.days, 10) || 7;
      buildCharts();
    });
  });

  // تحديث ألوان الرسوم البيانية تلقائياً عند التبديل بين الليلي والنهاري
  window.addEventListener('waddi:themechange', () => {
    buildCharts();
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>