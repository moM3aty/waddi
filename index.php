<?php
require_once __DIR__ . '/includes/functions.php';

trackVisit($pdo);

$settings     = getSettings($pdo);
$sections     = getSections($pdo, true);
$whyCards     = getCardsByGroup($pdo, 'why_us', true);
$serviceCards = getCardsByGroup($pdo, 'services', true);
$stepCards    = getCardsByGroup($pdo, 'steps', true);
$ideaPlan     = getCardsByGroup($pdo, 'idea_plan', true);

$worksRows = $pdo->query("SELECT id, title, category, image_path FROM works WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
$neighborhoods = $pdo->query("SELECT id, name, region_type FROM neighborhoods WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
$articles = $pdo->query("SELECT id, title, content, image_path, image_alt FROM articles WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
$testimonials = $pdo->query("SELECT id, client_name, comment, rating, city FROM testimonials WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
$faqs = $pdo->query("SELECT id, question, answer FROM faqs WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();

$siteTitle       = setting($settings, 'site_title', 'ودّي Waddi | شركة نقل عفش في جدة وجميع أنحاء المملكة مع الفك والتغليف');
$metaDescription = setting($settings, 'meta_description', '');
$metaKeywords    = setting($settings, 'meta_keywords', '');
$metaAuthor      = setting($settings, 'meta_author', 'GMTWEB');
$ogTitle         = setting($settings, 'og_title', $siteTitle);
$ogDescription   = setting($settings, 'og_description', $metaDescription);
$phone           = setting($settings, 'phone', '0561340393');
$whatsapp        = setting($settings, 'whatsapp', '966561340393');
$logo            = setting($settings, 'logo', 'css/logo.jpeg');
$mobileNavTitle  = setting($settings, 'mobile_nav_title', 'ودّي Waddi - جدة والمملكة');
$heroBg          = setting($settings, 'hero_bg', 'css/hero.jpg');
$primaryColor    = setting($settings, 'primary_color', '#F26722');
$worksInitial    = max(1, (int)setting($settings, 'works_initial_count', '16'));

/**
 * دالة مساعدة لرسم قسم من جدول page_sections بنفس الـ HTML والـ CSS الأصلي
 */
function renderDynamicSection(?array $sec): void {
    if (!$sec || (int)$sec['is_active'] !== 1) {
        return;
    }

    $idAttr    = !empty($sec['html_id']) ? ' id="' . e($sec['html_id']) . '"' : '';
    $themeCls  = $sec['theme'] === 'soft' ? 'bg-soft' : 'bg-dark-brand';
    $titleCls  = $sec['theme'] === 'soft' ? 'section-title' : 'section-title text-white';
    $layout    = $sec['layout_type'];
    $img1      = e($sec['image'] ?? 'css/p (1).jpg');
    $alt1      = e($sec['image_alt'] ?? $sec['title']);
    $img2      = e($sec['image_2'] ?? 'css/p (12).jpg');
    $alt2      = e($sec['image_2_alt'] ?? $sec['title']);
    $btnText   = $sec['btn_text'] ?? '';
    $btnLink   = $sec['btn_link'] ?? '#contact';
    $btn2Text  = $sec['btn2_text'] ?? '';
    $btn2Link  = $sec['btn2_link'] ?? 'tel:0561340393';
    $isExternal1 = (strpos($btnLink, 'http') === 0) ? ' target="_blank" rel="noopener"' : '';
    $isExternal2 = (strpos($btn2Link, 'http') === 0) ? ' target="_blank" rel="noopener"' : '';

    echo '<section' . $idAttr . ' class="section-pad ' . $themeCls . '">' . "\n";
    echo '  <div class="container">' . "\n";

    if ($layout === 'tall_left') {
        echo '    <div class="row g-5 align-items-center">' . "\n";
        echo '      <div class="col-lg-5 reveal"><img src="' . $img1 . '" alt="' . $alt1 . '" class="clean-img-tall" loading="lazy" /></div>' . "\n";
        echo '      <div class="col-lg-7 reveal">' . "\n";
        echo '        <span class="badge-brand">' . e($sec['badge']) . '</span>' . "\n";
        echo '        <h2 class="' . $titleCls . '">' . e($sec['title']) . '</h2>' . "\n";
        echo '        <p class="section-desc">' . richText($sec['content']) . '</p>' . "\n";
        if (!empty($sec['content_2'])) {
            echo '        <p class="section-desc mb-4">' . richText($sec['content_2']) . '</p>' . "\n";
        }
        if ($btnText !== '') {
            echo '        <a href="' . e($btnLink) . '"' . $isExternal1 . ' class="btn btn-brand mt-2">' . e($btnText) . '</a>' . "\n";
        }
        echo '      </div>' . "\n";
        echo '    </div>' . "\n";
    } elseif ($layout === 'double_img') {
        echo '    <div class="row g-4 align-items-center">' . "\n";
        echo '      <div class="col-lg-6 reveal">' . "\n";
        echo '        <span class="badge-brand">' . e($sec['badge']) . '</span>' . "\n";
        echo '        <h2 class="' . $titleCls . '">' . e($sec['title']) . '</h2>' . "\n";
        echo '        <p class="section-desc">' . richText($sec['content']) . '</p>' . "\n";
        if (!empty($sec['content_2'])) {
            echo '        <p class="section-desc">' . richText($sec['content_2']) . '</p>' . "\n";
        }
        echo '      </div>' . "\n";
        echo '      <div class="col-lg-6 reveal">' . "\n";
        echo '        <div class="row g-3">' . "\n";
        echo '          <div class="col-6"><img src="' . $img1 . '" alt="' . $alt1 . '" class="clean-img" style="height:220px;" loading="lazy" /></div>' . "\n";
        echo '          <div class="col-6"><img src="' . $img2 . '" alt="' . $alt2 . '" class="clean-img" style="height:220px;" loading="lazy" /></div>' . "\n";
        echo '        </div>' . "\n";
        echo '      </div>' . "\n";
        echo '    </div>' . "\n";
    } elseif ($layout === 'contact_cta') {
        echo '    <div class="row g-5 align-items-center">' . "\n";
        echo '      <div class="col-lg-6 reveal">' . "\n";
        echo '        <span class="badge-brand">' . e($sec['badge']) . '</span>' . "\n";
        echo '        <h2 class="' . $titleCls . '">' . e($sec['title']) . '</h2>' . "\n";
        echo '        <p class="text-light opacity-75 fs-5 lh-lg mb-4">' . richText($sec['content']) . '</p>' . "\n";
        echo '        <div class="d-flex flex-wrap gap-3">' . "\n";
        if ($btnText !== '') {
            echo '          <a href="' . e($btnLink) . '"' . $isExternal1 . ' class="btn btn-brand">' . e($btnText) . '</a>' . "\n";
        }
        if ($btn2Text !== '') {
            echo '          <a href="' . e($btn2Link) . '"' . $isExternal2 . ' class="btn btn-outline-light rounded-pill px-4 py-2 fw-bold">' . e($btn2Text) . '</a>' . "\n";
        }
        echo '        </div>' . "\n";
        echo '      </div>' . "\n";
        echo '      <div class="col-lg-6 reveal"><img src="' . $img1 . '" alt="' . $alt1 . '" class="clean-img" loading="lazy" /></div>' . "\n";
        echo '    </div>' . "\n";
    } else {
        $rowCls = $layout === 'reverse' ? 'row g-5 align-items-center flex-lg-row-reverse' : 'row g-5 align-items-center';
        $hasSecondPara = !empty($sec['content_2']);
        $p1Cls = $hasSecondPara ? 'section-desc' : 'section-desc';
        echo '    <div class="' . $rowCls . '">' . "\n";
        echo '      <div class="col-lg-6 reveal"><img src="' . $img1 . '" alt="' . $alt1 . '" class="clean-img" loading="lazy" /></div>' . "\n";
        echo '      <div class="col-lg-6 reveal">' . "\n";
        echo '        <span class="badge-brand">' . e($sec['badge']) . '</span>' . "\n";
        echo '        <h2 class="' . $titleCls . '">' . e($sec['title']) . '</h2>' . "\n";
        echo '        <p class="' . $p1Cls . '">' . richText($sec['content']) . '</p>' . "\n";
        if ($hasSecondPara) {
            $p2Cls = $btnText !== '' ? 'section-desc mb-4' : 'section-desc';
            echo '        <p class="' . $p2Cls . '">' . richText($sec['content_2']) . '</p>' . "\n";
        }
        if ($btnText !== '') {
            echo '        <a href="' . e($btnLink) . '"' . $isExternal1 . ' class="btn btn-brand">' . e($btnText) . '</a>' . "\n";
        }
        echo '      </div>' . "\n";
        echo '    </div>' . "\n";
    }

    echo '  </div>' . "\n";
    echo '</section>' . "\n";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <title><?= e($siteTitle) ?></title>
  <meta name="description" content="<?= e($metaDescription) ?>" />
  <meta name="keywords" content="<?= e($metaKeywords) ?>" />
  <meta name="author" content="<?= e($metaAuthor) ?>" />
  <meta name="robots" content="index, follow" />
  <meta property="og:title" content="<?= e($ogTitle) ?>" />
  <meta property="og:description" content="<?= e($ogDescription) ?>" />
  <meta property="og:type" content="website" />
  <meta property="og:image" content="<?= e($heroBg) ?>" />
  <meta name="theme-color" content="#000000" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800;900&display=swap" rel="stylesheet" />

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" />

  <style>
    :root {
      --primary: <?= e($primaryColor) ?>;
      --primary-dark: #d95211;
      --black: #000000;
      --dark-soft: #000000;
      --gray-bg: #F7F7F7;
      --text-main: #222222;
      --text-muted: #5e5e5e;
      --border-soft: #e6e6e6;
      --radius: 16px;
      --shadow-sm: 0 8px 24px rgba(0, 0, 0, 0.08);
      --shadow-lg: 0 18px 40px rgba(0, 0, 0, 0.18);
      --nav-offset: 76px;
    }

    html {
      scroll-behavior: smooth;
      scroll-padding-top: var(--nav-offset);
    }

    html, body {
      width: 100%;
      max-width: 100%;
      overflow-x: clip;
      font-family: 'Cairo', sans-serif;
      color: var(--text-main);
      background-color: #ffffff;
      margin: 0;
      padding: 0;
    }

    section[id], header[id] {
      scroll-margin-top: var(--nav-offset);
    }

    *, *::before, *::after {
      box-sizing: border-box;
    }

    img {
      max-width: 100%;
      height: auto;
      display: block;
    }

    .section-pad {
      padding: 78px 0;
    }

    .bg-soft {
      background-color: var(--gray-bg);
    }

    .bg-dark-brand {
      background-color: #000000;
      color: #ffffff;
    }

    .bg-dark-brand .section-desc {
      color: #cfcfcf;
    }

    .text-brand {
      color: var(--primary) !important;
    }

    .btn-brand {
      background: var(--primary);
      color: #ffffff;
      font-weight: 700;
      border-radius: 50px;
      padding: 12px 28px;
      border: 2px solid var(--primary);
      transition: all 0.3s ease;
    }

    .btn-brand:hover {
      background: #000000;
      border-color: var(--primary);
      color: var(--primary);
      transform: translateY(-2px);
      box-shadow: 0 10px 22px rgba(0, 0, 0, 0.35);
    }

    .btn-outline-brand {
      background: transparent;
      color: var(--primary);
      font-weight: 700;
      border-radius: 50px;
      padding: 12px 28px;
      border: 2px solid var(--primary);
      transition: all 0.3s ease;
    }

    .btn-outline-brand:hover {
      background: #000000;
      color: var(--primary);
      transform: translateY(-2px);
    }

    .badge-brand {
      display: inline-block;
      background: rgba(242, 103, 34, 0.14);
      color: var(--primary);
      font-weight: 700;
      font-size: 0.88rem;
      padding: 6px 16px;
      border-radius: 50px;
      margin-bottom: 12px;
    }

    .section-title {
      font-weight: 900;
      font-size: clamp(1.7rem, 3vw, 2.5rem);
      line-height: 1.3;
      margin-bottom: 14px;
    }

    .section-desc {
      color: var(--text-muted);
      font-size: 1.05rem;
      line-height: 1.95;
    }

    .navbar {
      background: #000000;
      padding: 10px 0;
      transition: all 0.3s ease;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .navbar-brand img {
      height: 46px;
      width: auto;
      object-fit: contain;
    }

    .navbar .nav-link {
      color: #f1f1f1 !important;
      font-weight: 600;
      padding: 8px 14px !important;
      transition: color 0.25s ease;
    }

    .navbar .nav-link:hover,
    .navbar .nav-link.active {
      color: var(--primary) !important;
    }

    .offcanvas {
      background: #000000;
      color: #fff;
      max-width: 82vw;
    }

    .offcanvas .nav-link {
      color: #fff !important;
      font-size: 1.1rem;
      padding: 12px 0 !important;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
      cursor: pointer;
    }

    .offcanvas .nav-link:hover,
    .offcanvas .nav-link.active {
      color: var(--primary) !important;
    }

    .hero-section {
      position: relative;
      min-height: 92vh;
      display: flex;
      align-items: center;
      background-image: url('<?= e($heroBg) ?>');
      background-size: cover;
      background-position: center;
      padding-top: 90px;
      padding-bottom: 60px;
      overflow: hidden;
    }

    .hero-section::before {
      content: '';
      position: absolute;
      inset: 0;
      background: linear-gradient(to left, rgba(0, 0, 0, 0.78) 0%, rgba(0, 0, 0, 0.4) 55%, rgba(0, 0, 0, 0.14) 100%);
      z-index: 1;
    }

    .hero-content {
      position: relative;
      z-index: 2;
      color: #ffffff;
    }

    .hero-title {
      font-size: clamp(2rem, 4.4vw, 3.6rem);
      font-weight: 900;
      line-height: 1.25;
      margin-bottom: 18px;
    }

    .hero-subtitle {
      font-size: 1.15rem;
      line-height: 1.9;
      color: #f3f3f3;
      max-width: 650px;
      margin-bottom: 28px;
    }

    .clean-img {
      width: 100%;
      height: 360px;
      object-fit: cover;
      border-radius: var(--radius);
      box-shadow: var(--shadow-sm);
      transition: transform 0.45s ease, box-shadow 0.45s ease;
    }

    .clean-img:hover {
      transform: scale(1.02);
      box-shadow: var(--shadow-lg);
    }

    .clean-img-tall {
      width: 100%;
      height: 440px;
      object-fit: cover;
      border-radius: var(--radius);
      box-shadow: var(--shadow-sm);
      transition: transform 0.45s ease;
    }

    .clean-img-tall:hover {
      transform: translateY(-4px);
    }

    .info-card {
      background: #ffffff;
      border: 1px solid var(--border-soft);
      border-radius: var(--radius);
      padding: 28px 24px;
      height: 100%;
      transition: all 0.35s ease;
      position: relative;
      overflow: hidden;
    }

    .bg-dark-brand .info-card {
      background: #000000;
      border-color: rgba(255, 255, 255, 0.14);
      color: #ffffff;
    }

    .bg-dark-brand .info-card .text-muted {
      color: #cfcfcf !important;
    }

    .info-card::after {
      content: '';
      position: absolute;
      bottom: 0;
      right: 0;
      width: 0;
      height: 4px;
      background: var(--primary);
      transition: width 0.35s ease;
    }

    .info-card:hover {
      background: #000000 !important;
      color: var(--primary) !important;
      transform: translateY(-6px);
      box-shadow: var(--shadow-lg);
      border-color: var(--primary);
    }

    .info-card:hover h1,
    .info-card:hover h2,
    .info-card:hover h3,
    .info-card:hover h4,
    .info-card:hover h5,
    .info-card:hover h6,
    .info-card:hover p,
    .info-card:hover li,
    .info-card:hover .text-muted,
    .info-card:hover .step-num {
      color: var(--primary) !important;
    }

    .info-card:hover::after {
      width: 100%;
    }

    .article-card {
      background: #000000;
      border-radius: var(--radius);
      overflow: hidden;
      box-shadow: var(--shadow-sm);
      height: 100%;
      transition: all 0.35s ease;
      border: 1px solid rgba(255, 255, 255, 0.14);
      color: #ffffff;
    }

    .article-card .text-muted {
      color: #cfcfcf !important;
    }

    .article-card:hover {
      background: #000000;
      color: var(--primary);
      transform: translateY(-6px);
      box-shadow: var(--shadow-lg);
      border-color: var(--primary);
    }

    .article-card:hover h5,
    .article-card:hover p,
    .article-card:hover .text-muted {
      color: var(--primary) !important;
    }

    .step-num {
      font-size: 2rem;
      font-weight: 900;
      color: var(--primary);
      line-height: 1;
      margin-bottom: 10px;
    }

    .work-card {
      border-radius: 14px;
      overflow: hidden;
      background: #000000;
      box-shadow: var(--shadow-sm);
      cursor: pointer;
      aspect-ratio: 4 / 3;
      position: relative;
      border: 2px solid transparent;
      transition: all 0.35s ease;
    }

    .work-card img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.45s ease;
    }

    .work-card:hover {
      border-color: var(--primary);
      box-shadow: var(--shadow-lg);
    }

    .work-card:hover img {
      transform: scale(1.08);
    }

    .work-hidden {
      display: none;
    }

    .floating-actions {
      position: fixed;
      bottom: 22px;
      left: 20px;
      z-index: 1050;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .float-btn {
      width: 54px;
      height: 54px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-size: 1.45rem;
      text-decoration: none;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
      transition: transform 0.3s ease;
    }

    .float-btn:hover {
      transform: scale(1.1);
      color: #fff;
    }

    .float-wa {
      background: #25D366;
      animation: pulseWa 2.2s infinite;
    }

    .float-call {
      background: var(--primary);
    }

    @keyframes pulseWa {
      0% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.6); }
      70% { box-shadow: 0 0 0 14px rgba(37, 211, 102, 0); }
      100% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0); }
    }

    .reveal {
      opacity: 0;
      transform: translateY(28px);
      transition: opacity 0.7s ease, transform 0.7s ease;
    }

    .reveal.active {
      opacity: 1;
      transform: translateY(0);
    }

    #scrollProgress {
      position: fixed;
      top: 0;
      right: 0;
      height: 4px;
      background: var(--primary);
      width: 0%;
      z-index: 2000;
    }

    footer {
      background: #000000;
      color: #d6d6d6;
      padding: 60px 0 24px;
      border-top: 3px solid var(--primary);
    }

    footer a {
      color: #e8e8e8;
      text-decoration: none;
      transition: color 0.25s ease;
    }

    footer a:hover {
      color: var(--primary);
    }

    .gmt-link {
      color: var(--primary) !important;
      font-weight: 800;
    }

    .accordion-button {
      transition: all 0.3s ease;
    }

    .accordion-button:hover {
      background: #000000 !important;
      color: var(--primary) !important;
    }

    .accordion-button:not(.collapsed) {
      background: #000000;
      color: var(--primary);
      font-weight: 700;
    }

    .accordion-button:focus {
      box-shadow: 0 0 0 0.2rem rgba(242, 103, 34, 0.2);
    }

    .neighborhood-pill {
      background: #ffffff;
      color: #222222;
      padding: 9px 18px;
      border-radius: 50px;
      font-size: 0.95rem;
      transition: all 0.3s ease;
      border: 1px solid var(--border-soft);
    }

    .neighborhood-pill:hover {
      background: #000000;
      color: var(--primary);
      border-color: var(--primary);
      transform: translateY(-2px);
    }

    @media (max-width: 767px) {
      :root {
        --nav-offset: 70px;
      }
      .section-pad {
        padding: 52px 0;
      }
      .clean-img, .clean-img-tall {
        height: 270px;
      }
      .hero-section {
        min-height: 82vh;
        text-align: center;
      }
      .hero-section::before {
        background: rgba(0, 0, 0, 0.62);
      }
      .hero-subtitle {
        margin-left: auto;
        margin-right: auto;
      }
    }
  </style>
</head>
<body>

  <div id="scrollProgress"></div>

  <nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2" href="#home">
        <img src="<?= e($logo) ?>" alt="شعار شركة ودّي لنقل العفش في جدة وجميع أنحاء المملكة" />
      </a>
      <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav" aria-controls="mobileNav" aria-label="القائمة">
        <i class="fa-solid fa-bars fa-lg"></i>
      </button>
      <div class="collapse navbar-collapse" id="desktopNav">
        <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link" href="#home">الرئيسية</a></li>
          <li class="nav-item"><a class="nav-link" href="#about">من نحن</a></li>
          <li class="nav-item"><a class="nav-link" href="#services">خدماتنا</a></li>
          <li class="nav-item"><a class="nav-link" href="#works">أعمالنا</a></li>
          <li class="nav-item"><a class="nav-link" href="#articles">المقالات</a></li>
          <li class="nav-item"><a class="nav-link" href="#faq">الأسئلة</a></li>
          <li class="nav-item"><a class="nav-link" href="#contact">تواصل معنا</a></li>
        </ul>
        <a href="tel:<?= e($phone) ?>" class="btn btn-brand btn-sm px-4">اتصل: <?= e($phone) ?></a>
      </div>
    </div>
  </nav>

  <div class="offcanvas offcanvas-end" tabindex="-1" id="mobileNav" aria-labelledby="mobileNavLabel">
    <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
      <h5 class="offcanvas-title fw-bold text-brand" id="mobileNavLabel"><?= e($mobileNavTitle) ?></h5>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="إغلاق"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" href="#home">الرئيسية</a></li>
        <li class="nav-item"><a class="nav-link" href="#about">من نحن</a></li>
        <li class="nav-item"><a class="nav-link" href="#services">خدماتنا المتكاملة</a></li>
        <li class="nav-item"><a class="nav-link" href="#packing">التغليف والفك والتركيب</a></li>
        <li class="nav-item"><a class="nav-link" href="#works">معرض الأعمال</a></li>
        <li class="nav-item"><a class="nav-link" href="#articles">مقالات ونصائح</a></li>
        <li class="nav-item"><a class="nav-link" href="#faq">الأسئلة الشائعة</a></li>
        <li class="nav-item"><a class="nav-link" href="#contact">احجز الآن</a></li>
      </ul>
      <div class="d-grid gap-2 mt-4">
        <a href="https://wa.me/<?= e($whatsapp) ?>" class="btn btn-brand">تواصل واتساب</a>
        <a href="tel:<?= e($phone) ?>" class="btn btn-outline-light rounded-pill">اتصال مباشر: <?= e($phone) ?></a>
      </div>
    </div>
  </div>

  <header id="home" class="hero-section">
    <div class="container">
      <div class="row align-items-center">
        <div class="col-lg-8 hero-content">
          <span class="badge-brand"><?= e(setting($settings, 'hero_badge')) ?></span>
          <h1 class="hero-title"><?= e(setting($settings, 'hero_title_before')) ?> <span class="text-brand"><?= e(setting($settings, 'hero_title_highlight')) ?></span></h1>
          <p class="hero-subtitle">
            <?= e(setting($settings, 'hero_subtitle')) ?>
          </p>
          <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
            <a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener" class="btn btn-brand"><?= e(setting($settings, 'hero_btn_wa', 'احجز عبر واتساب الآن')) ?></a>
            <a href="tel:<?= e($phone) ?>" class="btn btn-outline-light rounded-pill px-4 py-2 fw-bold"><?= e(setting($settings, 'hero_btn_call', 'اتصال: ' . $phone)) ?></a>
          </div>
        </div>
      </div>
    </div>
  </header>

  <?php renderDynamicSection($sections['about'] ?? null); ?>

  <section class="section-pad bg-soft">
    <div class="container">
      <div class="text-center max-w-75 mx-auto mb-5 reveal">
        <span class="badge-brand"><?= e(setting($settings, 'why_badge')) ?></span>
        <h2 class="section-title"><?= e(setting($settings, 'why_title')) ?></h2>
        <p class="section-desc"><?= e(setting($settings, 'why_desc')) ?></p>
      </div>
      <div class="row g-4">
        <?php foreach ($whyCards as $card): ?>
          <div class="col-md-6 col-lg-3 reveal">
            <div class="info-card">
              <div class="step-num"><?= e($card['step_label'] ?: '') ?></div>
              <h5 class="fw-bold mb-2"><?= e($card['title']) ?></h5>
              <p class="text-muted mb-0"><?= e($card['description']) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php renderDynamicSection($sections['packing'] ?? null); ?>
  <?php renderDynamicSection($sections['fleet'] ?? null); ?>

  <section id="services" class="section-pad bg-dark-brand">
    <div class="container">
      <div class="text-center mb-5 reveal">
        <span class="badge-brand"><?= e(setting($settings, 'services_badge')) ?></span>
        <h2 class="section-title text-white"><?= e(setting($settings, 'services_title')) ?></h2>
      </div>
      <div class="row g-4">
        <?php foreach ($serviceCards as $card): ?>
          <div class="col-md-6 col-lg-4 reveal">
            <div class="info-card">
              <h5 class="fw-bold text-brand mb-2"><?= e($card['title']) ?></h5>
              <p class="text-muted mb-0"><?= e($card['description']) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php renderDynamicSection($sections['kitchen'] ?? null); ?>
  <?php renderDynamicSection($sections['appliances'] ?? null); ?>
  <?php renderDynamicSection($sections['carpentry'] ?? null); ?>
  <?php renderDynamicSection($sections['loading'] ?? null); ?>
  <?php renderDynamicSection($sections['crane'] ?? null); ?>

  <section class="section-pad bg-dark-brand">
    <div class="container">
      <div class="text-center mb-5 reveal">
        <span class="badge-brand"><?= e(setting($settings, 'steps_badge')) ?></span>
        <h2 class="section-title text-white"><?= e(setting($settings, 'steps_title')) ?></h2>
      </div>
      <div class="row g-4">
        <?php foreach ($stepCards as $card): ?>
          <div class="col-md-6 col-lg-3 reveal">
            <div class="info-card text-center">
              <div class="step-num"><?= e($card['step_label'] ?: '') ?></div>
              <h5 class="fw-bold"><?= e($card['title']) ?></h5>
              <p class="text-muted mb-0"><?= e($card['description']) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php renderDynamicSection($sections['team_quality'] ?? null); ?>
  <?php renderDynamicSection($sections['idea_climate'] ?? null); ?>

  <section class="section-pad bg-soft">
    <div class="container">
      <div class="text-center mb-5 reveal">
        <span class="badge-brand"><?= e(setting($settings, 'idea2_badge')) ?></span>
        <h2 class="section-title"><?= e(setting($settings, 'idea2_title')) ?></h2>
        <p class="section-desc"><?= e(setting($settings, 'idea2_desc')) ?></p>
      </div>
      <div class="row g-4">
        <?php foreach ($ideaPlan as $card): ?>
          <div class="col-md-4 reveal">
            <div class="info-card">
              <h5 class="fw-bold mb-2"><?= e($card['title']) ?></h5>
              <p class="text-muted mb-0"><?= e($card['description']) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php renderDynamicSection($sections['idea_kids'] ?? null); ?>
  <?php renderDynamicSection($sections['idea_art'] ?? null); ?>

  <section id="works" class="section-pad bg-dark-brand">
    <div class="container">
      <div class="text-center mb-5 reveal">
        <span class="badge-brand"><?= e(setting($settings, 'works_badge')) ?></span>
        <h2 class="section-title text-white"><?= e(setting($settings, 'works_title')) ?></h2>
        <p class="section-desc"><?= e(setting($settings, 'works_desc')) ?></p>
      </div>

      <div class="row g-3" id="worksGrid">
        <?php foreach ($worksRows as $idx => $work): ?>
          <div class="col-6 col-md-4 col-lg-3<?= $idx >= $worksInitial ? ' work-hidden' : '' ?>">
            <div class="work-card" data-img="<?= e($work['image_path']) ?>">
              <img src="<?= e($work['image_path']) ?>" alt="<?= e($work['title']) ?>" loading="lazy" />
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if (count($worksRows) > $worksInitial): ?>
        <div class="text-center mt-5 reveal">
          <button type="button" id="loadMoreWorksBtn" class="btn btn-brand px-5 py-3"><?= e(setting($settings, 'works_btn', 'شاهد جميع الأعمال')) ?></button>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="section-pad bg-soft">
    <div class="container">
      <div class="text-center mb-4 reveal">
        <span class="badge-brand"><?= e(setting($settings, 'areas_badge')) ?></span>
        <h2 class="section-title"><?= e(setting($settings, 'areas_title')) ?></h2>
        <p class="section-desc"><?= e(setting($settings, 'areas_desc')) ?></p>
      </div>
      <div class="d-flex flex-wrap justify-content-center gap-2 reveal">
        <?php foreach ($neighborhoods as $n): ?>
          <span class="neighborhood-pill"><?= e($n['name']) ?></span>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php renderDynamicSection($sections['guarantee'] ?? null); ?>

  <section class="section-pad bg-soft">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-9 reveal">
          <div class="p-4 p-md-5 rounded-4 bg-white border shadow-sm">
            <div class="text-center mb-4">
              <span class="badge-brand"><?= e(setting($settings, 'calc_badge')) ?></span>
              <h2 class="section-title"><?= e(setting($settings, 'calc_title')) ?></h2>
              <p class="text-muted"><?= e(setting($settings, 'calc_desc')) ?></p>
            </div>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-bold">حجم المسكن</label>
                <select id="calcSize" class="form-select rounded-3">
                  <option value="شقة غرفة أو غرفتين">شقة غرفة أو غرفتين</option>
                  <option value="شقة 3 أو 4 غرف">شقة 3 أو 4 غرف</option>
                  <option value="فيلا / دور كامل">فيلا / دور كامل</option>
                  <option value="مكتب أو شركة">مكتب أو شركة</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold">نوع الخدمة</label>
                <select id="calcService" class="form-select rounded-3">
                  <option value="نقل شامل (فك + تغليف + تركيب)">نقل شامل (فك + تغليف + تركيب)</option>
                  <option value="نقل مع فك وتركيب فقط">نقل مع فك وتركيب فقط</option>
                  <option value="توفير دينا مع عمالة تحميل">توفير دينا مع عمالة تحميل</option>
                  <option value="نقل مع ونش رفع عفش">نقل مع ونش رفع عفش</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold">المدينة والحي الحالي</label>
                <input type="text" id="calcArea" class="form-control rounded-3" placeholder="مثال: جدة - الحمدانية" />
              </div>
              <div class="col-12 text-center mt-4">
                <button type="button" id="sendEstimateBtn" class="btn btn-brand px-5"><?= e(setting($settings, 'calc_btn', 'أرسل التفاصيل على واتساب')) ?></button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section id="articles" class="section-pad bg-dark-brand">
    <div class="container">
      <div class="text-center mb-5 reveal">
        <span class="badge-brand"><?= e(setting($settings, 'articles_badge')) ?></span>
        <h2 class="section-title text-white"><?= e(setting($settings, 'articles_title')) ?></h2>
      </div>
      <div class="row g-4">
        <?php foreach ($articles as $art): ?>
          <div class="col-lg-4 reveal">
            <article class="article-card">
              <img src="<?= e($art['image_path']) ?>" alt="<?= e($art['image_alt'] ?: $art['title']) ?>" style="width:100%;height:220px;object-fit:cover;" loading="lazy" />
              <div class="p-4">
                <h5 class="fw-bold mb-2"><?= e($art['title']) ?></h5>
                <p class="text-muted mb-0"><?= e($art['content']) ?></p>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section-pad bg-soft">
    <div class="container">
      <div class="text-center mb-5 reveal">
        <span class="badge-brand"><?= e(setting($settings, 'testimonials_badge')) ?></span>
        <h2 class="section-title"><?= e(setting($settings, 'testimonials_title')) ?></h2>
      </div>
      <div class="row g-4">
        <?php foreach ($testimonials as $t): ?>
          <div class="col-md-4 reveal">
            <div class="info-card">
              <p class="text-muted"><?= e($t['comment']) ?></p>
              <h6 class="fw-bold mb-0 text-brand"><?= e($t['client_name']) ?></h6>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php renderDynamicSection($sections['fast_response'] ?? null); ?>

  <section id="faq" class="section-pad bg-soft">
    <div class="container">
      <div class="text-center mb-5 reveal">
        <span class="badge-brand"><?= e(setting($settings, 'faq_badge')) ?></span>
        <h2 class="section-title"><?= e(setting($settings, 'faq_title')) ?></h2>
      </div>
      <div class="row justify-content-center">
        <div class="col-lg-9 reveal">
          <div class="accordion" id="faqAccordion">
            <?php foreach ($faqs as $i => $faq): ?>
              <?php $collapseId = 'faq' . (int)$faq['id']; ?>
              <div class="accordion-item rounded-3 mb-3 border overflow-hidden">
                <h2 class="accordion-header">
                  <button class="accordion-button <?= $i === 0 ? '' : 'collapsed ' ?>fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $collapseId ?>">
                    <?= e($faq['question']) ?>
                  </button>
                </h2>
                <div id="<?= $collapseId ?>" class="accordion-collapse collapse <?= $i === 0 ? 'show' : '' ?>" data-bs-parent="#faqAccordion">
                  <div class="accordion-body text-muted"><?= e($faq['answer']) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <?php renderDynamicSection($sections['contact_cta'] ?? null); ?>

  <footer>
    <div class="container">
      <div class="row g-4 pb-4 border-bottom border-secondary border-opacity-25">
        <div class="col-lg-5">
          <img src="<?= e($logo) ?>" alt="ودّي Waddi" style="height:52px;width:auto;margin-bottom:14px;" />
          <p class="text-secondary lh-lg mb-0">
            <?= e(setting($settings, 'footer_about')) ?>
          </p>
        </div>
        <div class="col-6 col-lg-3">
          <h6 class="fw-bold text-white mb-3">روابط سريعة</h6>
          <ul class="list-unstyled d-grid gap-2">
            <li><a href="#home">الرئيسية</a></li>
            <li><a href="#about">من نحن</a></li>
            <li><a href="#services">خدماتنا</a></li>
            <li><a href="#works">معرض الأعمال</a></li>
            <li><a href="#articles">المقالات</a></li>
          </ul>
        </div>
        <div class="col-6 col-lg-4">
          <h6 class="fw-bold text-white mb-3">بيانات التواصل</h6>
          <ul class="list-unstyled d-grid gap-2 text-secondary">
            <li>المنطقة: <?= e(setting($settings, 'footer_region')) ?></li>
            <li>هاتف: <a href="tel:<?= e($phone) ?>" dir="ltr"><?= e($phone) ?></a></li>
            <li>واتساب: <a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener" dir="ltr"><?= e($phone) ?></a></li>
          </ul>
        </div>
      </div>
      <div class="pt-4 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 text-center">
        <p class="mb-0 small text-secondary"><?= e(setting($settings, 'footer_copyright')) ?></p>
        <p class="mb-0 small">
          تم التصميم بواسطة
          <a href="<?= e(setting($settings, 'footer_dev_url', 'https://www.facebook.com/profile.php?id=100090592885243')) ?>" target="_blank" rel="noopener" class="gmt-link"><?= e(setting($settings, 'footer_dev_name', 'GMTWEB')) ?></a>
        </p>
      </div>
    </div>
  </footer>

  <div class="floating-actions">
    <a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener" class="float-btn float-wa" aria-label="تواصل واتساب">
      <i class="fa-brands fa-whatsapp"></i>
    </a>
    <a href="tel:<?= e($phone) ?>" class="float-btn float-call" aria-label="اتصال مباشر">
      <i class="fa-solid fa-phone"></i>
    </a>
  </div>

  <div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content bg-transparent border-0">
        <div class="modal-body p-0 position-relative text-center">
          <button type="button" class="btn-close btn-close-white position-absolute top-0 start-0 m-3 bg-dark rounded-circle p-2" data-bs-dismiss="modal" aria-label="إغلاق"></button>
          <img id="modalImage" src="" alt="معاينة العمل" class="img-fluid rounded-4 shadow-lg" style="max-height:85vh;margin:auto;" />
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const navbarEl = document.querySelector('.navbar');
    const mobileNavEl = document.getElementById('mobileNav');
    const mobileOffcanvas = bootstrap.Offcanvas.getOrCreateInstance(mobileNavEl);

    function syncNavOffset() {
      const navHeight = navbarEl ? navbarEl.offsetHeight : 68;
      document.documentElement.style.setProperty('--nav-offset', `${navHeight + 10}px`);
    }

    function scrollToSection(selector) {
      const target = document.querySelector(selector);
      if (!target) return;

      const navHeight = navbarEl ? navbarEl.offsetHeight : 68;
      const top = target.getBoundingClientRect().top + window.scrollY - navHeight - 8;

      window.scrollTo({
        top: Math.max(0, top),
        behavior: 'smooth'
      });

      if (history.replaceState) {
        history.replaceState(null, '', selector);
      }
    }

    mobileNavEl.querySelectorAll('a[href^="#"]').forEach(link => {
      link.addEventListener('click', (e) => {
        const selector = link.getAttribute('href');
        const target = document.querySelector(selector);
        if (!target) return;

        e.preventDefault();

        const handleHidden = () => {
          mobileNavEl.removeEventListener('hidden.bs.offcanvas', handleHidden);
          scrollToSection(selector);
        };

        if (mobileNavEl.classList.contains('show')) {
          mobileNavEl.addEventListener('hidden.bs.offcanvas', handleHidden);
          mobileOffcanvas.hide();
        } else {
          scrollToSection(selector);
        }
      });
    });

    document.querySelectorAll('a[href^="#"]').forEach(link => {
      if (link.closest('#mobileNav')) return;
      link.addEventListener('click', (e) => {
        const selector = link.getAttribute('href');
        if (selector.length > 1 && document.querySelector(selector)) {
          e.preventDefault();
          scrollToSection(selector);
        }
      });
    });

    const navSections = Array.from(document.querySelectorAll('header[id], section[id]'));
    const allNavLinks = Array.from(document.querySelectorAll('.navbar .nav-link[href^="#"], #mobileNav .nav-link[href^="#"]'));

    function updateActiveNavLink() {
      const navHeight = navbarEl ? navbarEl.offsetHeight : 68;
      const scrollPos = window.scrollY + navHeight + 40;
      let currentId = 'home';

      navSections.forEach(sec => {
        if (sec.offsetTop <= scrollPos) {
          currentId = sec.id;
        }
      });

      allNavLinks.forEach(link => {
        link.classList.toggle('active', link.getAttribute('href') === `#${currentId}`);
      });
    }

    window.addEventListener('resize', syncNavOffset);
    window.addEventListener('load', () => {
      syncNavOffset();
      updateActiveNavLink();
    });

    const modalEl = new bootstrap.Modal(document.getElementById('imageModal'));
    const modalImg = document.getElementById('modalImage');

    document.querySelectorAll('#worksGrid .work-card').forEach(card => {
      card.addEventListener('click', () => {
        modalImg.src = card.dataset.img;
        modalEl.show();
      });
    });

    const loadMoreBtn = document.getElementById('loadMoreWorksBtn');
    if (loadMoreBtn) {
      loadMoreBtn.addEventListener('click', () => {
        document.querySelectorAll('.work-hidden').forEach(el => {
          el.classList.remove('work-hidden');
        });
        loadMoreBtn.style.display = 'none';
      });
    }

    window.addEventListener('scroll', () => {
      const scrollTop = document.documentElement.scrollTop || document.body.scrollTop;
      const scrollHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
      const progress = scrollHeight > 0 ? (scrollTop / scrollHeight) * 100 : 0;
      document.getElementById('scrollProgress').style.width = progress + '%';
      updateActiveNavLink();
    });

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('active');
        }
      });
    }, { threshold: 0.12 });

    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

    const WA_NUMBER = <?= json_encode($whatsapp, JSON_UNESCAPED_UNICODE) ?>;

    document.getElementById('sendEstimateBtn').addEventListener('click', () => {
      const size = document.getElementById('calcSize').value;
      const service = document.getElementById('calcService').value;
      const area = document.getElementById('calcArea').value.trim() || 'غير محدد';
      const msg = `السلام عليكم، أرغب في تنسيق طلب نقل من ودّي:\n- حجم المسكن: ${size}\n- نوع الخدمة: ${service}\n- المدينة والحي: ${area}`;
      const waUrl = `https://wa.me/${WA_NUMBER}?text=${encodeURIComponent(msg)}`;

      fetch('api/track_lead.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ size, service, area }),
        keepalive: true
      }).catch(() => {});

      window.open(waUrl, '_blank', 'noopener');
    });
  </script>
</body>
</html>