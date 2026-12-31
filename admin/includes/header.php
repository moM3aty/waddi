<?php
if (!isset($currentAdmin)) {
    require_once __DIR__ . '/auth.php';
}
$pageTitle    = $pageTitle ?? 'لوحة التحكم';
$pageSubtitle = $pageSubtitle ?? 'إدارة شاملة لموقع ' . $siteName;
$logoAdminUrl = adminAsset(setting($settings, 'logo', 'css/logo.jpeg'));
$adminAvatar  = adminAsset($currentAdmin['avatar'] ?? 'css/logo.jpeg');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="light">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle) ?> | لوحة تحكم <?= e($siteName) ?></title>
  <meta name="robots" content="noindex, nofollow" />
  <meta name="theme-color" content="#0d1016" />

  <script>
    (function () {
      const t = localStorage.getItem('waddi_admin_theme') || 'light';
      document.documentElement.setAttribute('data-theme', t);
    })();
  </script>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

  <style>
    :root {
      --primary: <?= e($primaryColor) ?>;
      --primary-hover: #d95211;
      --primary-soft: rgba(242, 103, 34, 0.12);
      --primary-glow: rgba(242, 103, 34, 0.28);

      --sidebar-w: 274px;
      --topbar-h: 74px;

      /* Light Mode */
      --bg-body: #f3f5f9;
      --bg-card: #ffffff;
      --bg-card-subtle: #f8fafc;
      --bg-topbar: rgba(255, 255, 255, 0.86);
      --text-main: #0f172a;
      --text-muted: #64748b;
      --border-color: #e6eaf2;
      --input-bg: #f8fafc;
      --shadow-card: 0 10px 30px rgba(15, 23, 42, 0.05);
      --shadow-hover: 0 18px 38px rgba(15, 23, 42, 0.10);

      /* Sidebar Always Sleek Dark */
      --sb-bg: #0c0f15;
      --sb-border: rgba(255, 255, 255, 0.06);
      --sb-text: #94a3b8;
      --sb-text-hover: #ffffff;

      --radius-lg: 20px;
      --radius-md: 14px;
      --radius-sm: 10px;
    }

    html[data-theme="dark"] {
      --bg-body: #090c12;
      --bg-card: #121620;
      --bg-card-subtle: #181d2a;
      --bg-topbar: rgba(18, 22, 32, 0.84);
      --text-main: #f1f5f9;
      --text-muted: #94a3b8;
      --border-color: rgba(255, 255, 255, 0.08);
      --input-bg: #171c28;
      --shadow-card: 0 12px 30px rgba(0, 0, 0, 0.32);
      --shadow-hover: 0 18px 40px rgba(0, 0, 0, 0.45);
    }

    *, *::before, *::after {
      box-sizing: border-box;
    }

    body {
      font-family: 'Cairo', sans-serif;
      background-color: var(--bg-body);
      color: var(--text-main);
      margin: 0;
      overflow-x: hidden;
      transition: background-color 0.3s ease, color 0.3s ease;
    }

    /* Scrollbar Styling */
    ::-webkit-scrollbar {
      width: 7px;
      height: 7px;
    }
    ::-webkit-scrollbar-track {
      background: transparent;
    }
    ::-webkit-scrollbar-thumb {
      background: rgba(148, 163, 184, 0.38);
      border-radius: 50px;
    }
    ::-webkit-scrollbar-thumb:hover {
      background: var(--primary);
    }

    /* Layout Shell */
    .admin-shell {
      display: flex;
      min-height: 100vh;
    }

    /* ========== Sidebar ========== */
    .admin-sidebar {
      width: var(--sidebar-w);
      position: fixed;
      top: 0;
      right: 0;
      bottom: 0;
      background:
        radial-gradient(circle at 80% 0%, rgba(242, 103, 34, 0.14), transparent 36%),
        var(--sb-bg);
      border-left: 1px solid var(--sb-border);
      display: flex;
      flex-direction: column;
      z-index: 1045;
      transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .sb-brand {
      height: var(--topbar-h);
      padding: 0 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid var(--sb-border);
    }

    .sb-brand-link {
      display: flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
      color: #fff;
    }

    .sb-logo {
      width: 42px;
      height: 42px;
      border-radius: 12px;
      background: #000;
      border: 1px solid rgba(242, 103, 34, 0.45);
      padding: 3px;
      object-fit: contain;
    }

    .sb-brand-title {
      font-weight: 900;
      font-size: 1.05rem;
      line-height: 1.2;
      color: #fff;
    }

    .sb-brand-sub {
      font-size: 0.72rem;
      color: var(--primary);
      font-weight: 700;
    }

    .sb-close-btn {
      display: none;
      background: rgba(255, 255, 255, 0.08);
      border: none;
      color: #fff;
      width: 34px;
      height: 34px;
      border-radius: 10px;
      cursor: pointer;
    }

    .sb-nav {
      flex: 1;
      overflow-y: auto;
      padding: 18px 14px;
    }

    .sb-section-label {
      font-size: 0.71rem;
      font-weight: 800;
      color: #475569;
      padding: 12px 12px 6px;
      letter-spacing: 0.3px;
    }

    .sb-link {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 11px 14px;
      margin-bottom: 4px;
      border-radius: 13px;
      color: var(--sb-text);
      text-decoration: none;
      font-size: 0.91rem;
      font-weight: 700;
      position: relative;
      transition: all 0.25s ease;
    }

    .sb-link i.nav-ico {
      width: 22px;
      text-align: center;
      font-size: 1rem;
      transition: transform 0.25s ease, color 0.25s ease;
    }

    .sb-link:hover {
      color: var(--sb-text-hover);
      background: rgba(255, 255, 255, 0.05);
      transform: translateX(-2px);
    }

    .sb-link:hover i.nav-ico {
      color: var(--primary);
      transform: scale(1.1);
    }

    .sb-link.active {
      color: #ffffff;
      background: linear-gradient(135deg, var(--primary) 0%, #ff8243 100%);
      box-shadow: 0 10px 22px rgba(242, 103, 34, 0.32);
    }

    .sb-link.active i.nav-ico {
      color: #fff;
    }

    .sb-badge {
      margin-right: auto;
      background: #ef4444;
      color: #fff;
      font-size: 0.7rem;
      font-weight: 800;
      min-width: 22px;
      height: 22px;
      border-radius: 50px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 0 7px;
      box-shadow: 0 4px 10px rgba(239, 68, 68, 0.45);
      animation: badgePulse 2.4s infinite;
    }

    .sb-link.active .sb-badge {
      background: #0c0f15;
      color: #fff;
      box-shadow: none;
    }

    @keyframes badgePulse {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.08); }
    }

    .sb-footer {
      padding: 14px;
      border-top: 1px solid var(--sb-border);
    }

    .sb-admin-card {
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid rgba(255, 255, 255, 0.07);
      border-radius: 14px;
      padding: 10px 12px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .sb-admin-card img {
      width: 40px;
      height: 40px;
      border-radius: 7px;
      background: #000;
      border: 1px solid rgba(242, 103, 34, 0.4);
    }

    .sb-admin-name {
      font-size: 0.84rem;
      font-weight: 800;
      color: #fff;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .sb-admin-role {
      font-size: 0.72rem;
      color: #94a3b8;
    }

    .sb-logout-icon {
      margin-right: auto;
      width: 34px;
      height: 34px;
      border-radius: 10px;
      background: rgba(239, 68, 68, 0.14);
      color: #f87171;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
      transition: all 0.25s ease;
    }

    .sb-logout-icon:hover {
      background: #ef4444;
      color: #fff;
    }

    /* Overlay for Mobile Sidebar */
    .sb-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.55);
      backdrop-filter: blur(4px);
      z-index: 1040;
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s ease;
    }

    .sb-backdrop.show {
      opacity: 1;
      visibility: visible;
    }

    /* ========== Main Content Area ========== */
    .admin-main {
      flex: 1;
      margin-right: var(--sidebar-w);
      min-width: 0;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }

    /* Sticky Glass Topbar */
    .admin-topbar {
      position: sticky;
      top: 0;
      height: var(--topbar-h);
      background: var(--bg-topbar);
      backdrop-filter: blur(14px);
      border-bottom: 1px solid var(--border-color);
      padding: 0 28px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      z-index: 1020;
    }

    .topbar-left {
      display: flex;
      align-items: center;
      gap: 14px;
      min-width: 0;
    }

    .mobile-menu-btn {
      display: none;
      width: 42px;
      height: 42px;
      border-radius: 12px;
      border: 1px solid var(--border-color);
      background: var(--bg-card);
      color: var(--text-main);
      align-items: center;
      justify-content: center;
      cursor: pointer;
    }

    .page-head-title {
      font-size: 1.2rem;
      font-weight: 900;
      margin: 0;
      color: var(--text-main);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .page-head-sub {
      font-size: 0.78rem;
      color: var(--text-muted);
      margin: 0;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .topbar-actions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-shrink: 0;
    }

    .tb-icon-btn {
      width: 42px;
      height: 42px;
      border-radius: 12px;
      border: 1px solid var(--border-color);
      background: var(--bg-card);
      color: var(--text-main);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
      position: relative;
      cursor: pointer;
      transition: all 0.25s ease;
    }

    .tb-icon-btn:hover {
      border-color: var(--primary);
      color: var(--primary);
      transform: translateY(-2px);
    }

    .tb-dot-count {
      position: absolute;
      top: -4px;
      left: -4px;
      min-width: 19px;
      height: 19px;
      border-radius: 50px;
      background: #ef4444;
      color: #fff;
      font-size: 0.67rem;
      font-weight: 800;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 0 5px;
      border: 2px solid var(--bg-card);
    }

    .tb-site-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      height: 42px;
      padding: 0 16px;
      border-radius: 12px;
      background: var(--primary-soft);
      color: var(--primary);
      font-weight: 800;
      font-size: 0.85rem;
      text-decoration: none;
      border: 1px solid rgba(242, 103, 34, 0.2);
      transition: all 0.25s ease;
    }

    .tb-site-btn:hover {
      background: var(--primary);
      color: #fff;
      transform: translateY(-2px);
    }

    /* Inner Content */
    .admin-content {
      padding: 26px 28px 40px;
      flex: 1;
    }

    /* ========== Modern Reusable UI Components ========== */
    .dash-card {
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-card);
      transition: transform 0.28s ease, box-shadow 0.28s ease, border-color 0.28s ease;
    }

    .dash-card-hover:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-hover);
      border-color: rgba(242, 103, 34, 0.35);
    }

    .dash-card-header {
      padding: 18px 22px;
      border-bottom: 1px solid var(--border-color);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
    }

    .dash-card-title {
      font-size: 1.02rem;
      font-weight: 800;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 10px;
      color: var(--text-main);
    }

    .dash-card-title i {
      color: var(--primary);
    }

    .dash-card-body {
      padding: 22px;
    }

    /* Buttons */
    .btn-waddi {
      background: linear-gradient(135deg, var(--primary) 0%, #ff8243 100%);
      color: #fff !important;
      font-weight: 800;
      border: none;
      border-radius: 12px;
      padding: 10px 20px;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      box-shadow: 0 8px 18px rgba(242, 103, 34, 0.28);
      transition: all 0.25s ease;
    }

    .btn-waddi:hover {
      transform: translateY(-2px);
      box-shadow: 0 12px 24px rgba(242, 103, 34, 0.38);
      color: #fff;
    }

    .btn-soft {
      background: var(--bg-card-subtle);
      color: var(--text-main);
      border: 1px solid var(--border-color);
      font-weight: 700;
      border-radius: 12px;
      padding: 9px 16px;
      display: inline-flex;
      align-items: center;
      gap: 7px;
      transition: all 0.22s ease;
    }

    .btn-soft:hover {
      border-color: var(--primary);
      color: var(--primary);
    }

    /* Forms in Light & Dark Mode */
    .form-label {
      font-weight: 700;
      font-size: 0.87rem;
      color: var(--text-main);
      margin-bottom: 6px;
    }

    .form-control, .form-select {
      background-color: var(--input-bg);
      border: 1.5px solid var(--border-color);
      color: var(--text-main);
      border-radius: 12px;
      padding: 10px 14px;
      font-size: 0.92rem;
      font-family: 'Cairo', sans-serif;
      transition: all 0.22s ease;
    }

    .form-control:focus, .form-select:focus {
      background-color: var(--bg-card);
      color: var(--text-main);
      border-color: var(--primary);
      box-shadow: 0 0 0 4px rgba(242, 103, 34, 0.14);
    }

    .form-control::placeholder {
      color: var(--text-muted);
      opacity: 0.7;
    }

    /* Tables */
    .waddi-table {
      width: 100%;
      margin: 0;
      color: var(--text-main);
      border-collapse: separate;
      border-spacing: 0;
    }

    .waddi-table thead th {
      background: var(--bg-card-subtle);
      color: var(--text-muted);
      font-size: 0.8rem;
      font-weight: 800;
      padding: 14px 16px;
      border-bottom: 1px solid var(--border-color);
      white-space: nowrap;
    }

    .waddi-table tbody td {
      padding: 14px 16px;
      border-bottom: 1px solid var(--border-color);
      vertical-align: middle;
      font-size: 0.9rem;
    }

    .waddi-table tbody tr {
      transition: background-color 0.2s ease;
    }

    .waddi-table tbody tr:hover {
      background: var(--bg-card-subtle);
    }

    .waddi-table tbody tr:last-child td {
      border-bottom: none;
    }

    /* Filter Toolbar */
    .filter-bar {
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: 16px;
      padding: 14px 18px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 12px;
      margin-bottom: 20px;
      box-shadow: var(--shadow-card);
    }

    .filter-chip {
      padding: 7px 15px;
      border-radius: 50px;
      font-size: 0.83rem;
      font-weight: 700;
      border: 1px solid var(--border-color);
      background: var(--bg-card-subtle);
      color: var(--text-muted);
      cursor: pointer;
      transition: all 0.22s ease;
    }

    .filter-chip:hover {
      border-color: var(--primary);
      color: var(--primary);
    }

    .filter-chip.active {
      background: var(--primary);
      color: #fff;
      border-color: var(--primary);
      box-shadow: 0 6px 14px rgba(242, 103, 34, 0.28);
    }

    /* Visual Icon Picker Trigger Box */
    .icon-picker-box {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 14px;
      background: var(--input-bg);
      border: 1.5px solid var(--border-color);
      border-radius: 14px;
      transition: border-color 0.25s ease;
    }

    .icon-picker-box:hover {
      border-color: var(--primary);
    }

    .icon-preview-badge {
      width: 46px;
      height: 46px;
      border-radius: 12px;
      background: var(--primary-soft);
      color: var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.3rem;
      flex-shrink: 0;
      border: 1px solid rgba(242, 103, 34, 0.22);
    }

    /* Status Badges */
    .status-pill-soft {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 5px 12px;
      border-radius: 50px;
      font-size: 0.78rem;
      font-weight: 800;
      white-space: nowrap;
    }

    .status-new       { background: rgba(59, 130, 246, 0.14); color: #2563eb; }
    .status-contacted { background: rgba(245, 158, 11, 0.15); color: #d97706; }
    .status-completed { background: rgba(34, 197, 94, 0.14);  color: #16a34a; }
    .status-cancelled { background: rgba(239, 68, 68, 0.14);  color: #dc2626; }

    html[data-theme="dark"] .status-new       { color: #60a5fa; }
    html[data-theme="dark"] .status-contacted { color: #fbbf24; }
    html[data-theme="dark"] .status-completed { color: #4ade80; }
    html[data-theme="dark"] .status-cancelled { color: #f87171; }

    /* Modal Theme Support */
    .modal-content {
      background: var(--bg-card);
      color: var(--text-main);
      border: 1px solid var(--border-color);
      border-radius: 22px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.25);
    }
    .modal-header, .modal-footer {
      border-color: var(--border-color);
    }
    html[data-theme="dark"] .btn-close {
      filter: invert(1) grayscale(100%) brightness(200%);
    }

    /* SweetAlert2 Theme Match */
    .swal2-popup {
      font-family: 'Cairo', sans-serif !important;
      border-radius: 20px !important;
      background: var(--bg-card) !important;
      color: var(--text-main) !important;
      border: 1px solid var(--border-color) !important;
    }
    .swal2-title { color: var(--text-main) !important; font-weight: 800 !important; }
    .swal2-html-container { color: var(--text-muted) !important; }

    /* Icon Picker Grid Styles */
    .ip-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(92px, 1fr));
      gap: 10px;
      max-height: 360px;
      overflow-y: auto;
      padding: 6px;
    }
    .ip-item {
      background: var(--bg-card-subtle);
      border: 1.5px solid var(--border-color);
      border-radius: 14px;
      padding: 14px 8px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 7px;
      cursor: pointer;
      transition: all 0.2s ease;
      color: var(--text-main);
      text-align: center;
    }
    .ip-item i {
      font-size: 1.45rem;
      color: var(--text-main);
      transition: transform 0.2s ease, color 0.2s ease;
    }
    .ip-item span {
      font-size: 0.72rem;
      font-weight: 700;
      color: var(--text-muted);
      line-height: 1.2;
    }
    .ip-item:hover, .ip-item.selected {
      background: var(--primary-soft);
      border-color: var(--primary);
      transform: translateY(-2px);
    }
    .ip-item:hover i, .ip-item.selected i {
      color: var(--primary);
      transform: scale(1.15);
    }
    .ip-item:hover span, .ip-item.selected span {
      color: var(--primary);
    }

    /* Smooth Stagger Animations */
    .fade-up {
      opacity: 0;
      transform: translateY(18px);
      animation: dashFadeUp 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .delay-1 { animation-delay: 0.06s; }
    .delay-2 { animation-delay: 0.12s; }
    .delay-3 { animation-delay: 0.18s; }
    .delay-4 { animation-delay: 0.24s; }
    .delay-5 { animation-delay: 0.30s; }

    @keyframes dashFadeUp {
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* Responsive Sidebar */
    @media (max-width: 991.98px) {
      .admin-sidebar {
        transform: translateX(100%);
      }
      .admin-sidebar.open {
        transform: translateX(0);
      }
      .sb-close-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
      }
      .admin-main {
        margin-right: 0;
      }
      .mobile-menu-btn {
        display: inline-flex;
      }
      .admin-topbar {
        padding: 0 16px;
      }
      .admin-content {
        padding: 18px 16px 32px;
      }
      .tb-site-btn span {
        display: none;
      }
      .tb-site-btn {
        padding: 0;
        width: 42px;
        justify-content: center;
      }
    }
  </style>
</head>
<body>

<div class="admin-shell">

  <!-- Backdrop للموبايل -->
  <div class="sb-backdrop" id="sbBackdrop"></div>

  <!-- القائمة الجانبية -->
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="sb-brand">
      <a href="index.php" class="sb-brand-link">
        <img src="<?= e($logoAdminUrl) ?>" alt="شعار <?= e($siteName) ?>" class="sb-logo" />
        <div>
          <div class="sb-brand-title"><?= e($siteName) ?></div>
          <div class="sb-brand-sub">لوحة التحكم المتطورة</div>
        </div>
      </a>
      <button type="button" class="sb-close-btn" id="sbCloseBtn" aria-label="إغلاق القائمة">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <nav class="sb-nav">
      <div class="sb-section-label">القيادة والتفاعل</div>
      <a href="index.php" class="sb-link <?= $activePage === 'index.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-chart-pie nav-ico"></i>
        <span>لوحة القيادة</span>
      </a>
      <a href="leads.php" class="sb-link <?= $activePage === 'leads.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-inbox nav-ico"></i>
        <span>طلبات العملاء</span>
        <?php if ($newLeadsCount > 0): ?>
          <span class="sb-badge"><?= $newLeadsCount ?></span>
        <?php endif; ?>
      </a>

      <div class="sb-section-label">إدارة محتوى الموقع</div>
      <a href="sections.php" class="sb-link <?= $activePage === 'sections.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-layer-group nav-ico"></i>
        <span>الأقسام النصية والمصورة</span>
      </a>
      <a href="services.php" class="sb-link <?= $activePage === 'services.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-truck-fast nav-ico"></i>
        <span>الخدمات والمميزات</span>
      </a>
      <a href="works.php" class="sb-link <?= $activePage === 'works.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-images nav-ico"></i>
        <span>معرض الأعمال</span>
      </a>
      <a href="articles.php" class="sb-link <?= $activePage === 'articles.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-newspaper nav-ico"></i>
        <span>المقالات والنصائح</span>
      </a>
      <a href="testimonials.php" class="sb-link <?= $activePage === 'testimonials.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-star nav-ico"></i>
        <span>آراء العملاء</span>
      </a>
      <a href="faqs.php" class="sb-link <?= $activePage === 'faqs.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-circle-question nav-ico"></i>
        <span>الأسئلة الشائعة</span>
      </a>
      <a href="neighborhoods.php" class="sb-link <?= $activePage === 'neighborhoods.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-map-location-dot nav-ico"></i>
        <span>الأحياء والمدن</span>
      </a>

      <div class="sb-section-label">النظام والإعدادات</div>
      <a href="settings.php" class="sb-link <?= $activePage === 'settings.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-sliders nav-ico"></i>
        <span>الإعدادات والهيرو وSEO</span>
      </a>
      <a href="profile.php" class="sb-link <?= $activePage === 'profile.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-user-shield nav-ico"></i>
        <span>حساب المدير</span>
      </a>
    </nav>

    <div class="sb-footer">
      <div class="sb-admin-card">
        <img src="<?= e($adminAvatar) ?>" alt="<?= e($currentAdmin['full_name']) ?>" />
        <div style="min-width:0;">
          <div class="sb-admin-name"><?= e($currentAdmin['full_name']) ?></div>
          <div class="sb-admin-role"><?= e($currentAdmin['role']) ?></div>
        </div>
        <a href="logout.php" class="sb-logout-icon js-confirm-logout" title="تسجيل الخروج" aria-label="تسجيل الخروج">
          <i class="fa-solid fa-right-from-bracket"></i>
        </a>
      </div>
    </div>
  </aside>

  <!-- المحتوى الرئيسي -->
  <div class="admin-main">
    <header class="admin-topbar">
      <div class="topbar-left">
        <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="فتح القائمة">
          <i class="fa-solid fa-bars fa-lg"></i>
        </button>
        <div style="min-width:0;">
          <h1 class="page-head-title"><?= e($pageTitle) ?></h1>
          <p class="page-head-sub"><?= e($pageSubtitle) ?></p>
        </div>
      </div>

      <div class="topbar-actions">
        <button type="button" class="tb-icon-btn" id="themeToggleBtn" title="تبديل المظهر (ليلي / نهاري)" aria-label="تبديل المظهر">
          <i class="fa-solid fa-moon" id="themeIcon"></i>
        </button>

        <a href="leads.php?status=new" class="tb-icon-btn" title="الطلبات الجديدة">
          <i class="fa-solid fa-bell"></i>
          <?php if ($newLeadsCount > 0): ?>
            <span class="tb-dot-count"><?= $newLeadsCount ?></span>
          <?php endif; ?>
        </a>

        <a href="../index.php" target="_blank" rel="noopener" class="tb-site-btn">
          <i class="fa-solid fa-arrow-up-right-from-square"></i>
          <span>معاينة الموقع</span>
        </a>
      </div>
    </header>

    <main class="admin-content">