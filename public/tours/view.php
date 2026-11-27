<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Dynamic Tour Package Viewer
 * Location: public/tours/view.php
 * Serves newly created or dynamic tour packages with identical styling & schema
 * ==============================================================================
 */

require_once __DIR__ . '/../api/db.php';

$slug = trim($_GET['slug'] ?? '');
if (empty($slug)) {
    http_response_code(404);
    if (file_exists(__DIR__ . '/../404.html')) {
        include __DIR__ . '/../404.html';
    } else {
        echo "<h1>404 Tour Not Found</h1>";
    }
    exit;
}

try {
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM tours WHERE slug = ? AND is_published = 1 LIMIT 1");
    $stmt->execute([$slug]);
    $tour = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tour) {
        http_response_code(404);
        if (file_exists(__DIR__ . '/../404.html')) {
            include __DIR__ . '/../404.html';
        } else {
            echo "<h1>404 Tour Not Found</h1>";
        }
        exit;
    }

    // Related tours from same pillar
    $relStmt = $pdo->prepare("SELECT id, slug, title, hero_image, card_image, duration, category, price_display, routing FROM tours WHERE pillar_id = ? AND id != ? AND is_published = 1 ORDER BY featured DESC, id ASC LIMIT 3");
    $relStmt->execute([$tour['pillar_id'], $tour['id']]);
    $relatedTours = $relStmt->fetchAll(PDO::FETCH_ASSOC);

    // Settings
    $settings = [];
    try {
        $setStmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        while ($row = $setStmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Exception $e) {}

} catch (Exception $e) {
    http_response_code(500);
    echo "<h1>Database Error</h1><p>" . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

// Decode JSON fields
$galleryImages = json_decode($tour['gallery_images_json'] ?? '[]', true) ?: [];
$highlights    = json_decode($tour['highlights_json'] ?? '[]', true) ?: [];
$destinations  = json_decode($tour['destinations_json'] ?? '[]', true) ?: [];
$inclusions    = json_decode($tour['inclusions_json'] ?? '[]', true) ?: [];
$exclusions    = json_decode($tour['exclusions_json'] ?? '[]', true) ?: [];
$itinerary     = json_decode($tour['itinerary_json'] ?? '[]', true) ?: [];

// Fallback image handling
$heroImage = !empty($tour['hero_image']) ? $tour['hero_image'] : '/images/home/hero-lalibela.jpg';
$sitePhone = $settings['phone_number'] ?? '+251920009100';
$sitePhoneDisplay = $settings['phone_display'] ?? '+251 920 009 100';
$siteEmail = $settings['contact_email'] ?? 'info@abyssiniatouroperator.com';
$tourTitle = htmlspecialchars($tour['title']);
$seoTitle = htmlspecialchars($tour['seo_title'] ?: ($tour['title'] . ' | Abyssinian Tour Operator'));
$metaDesc = htmlspecialchars($tour['meta_description'] ?: mb_strimwidth(strip_tags($tour['overview']), 0, 155, '...'));
$tourUrl = 'https://abyssiniatouroperator.com/tours/' . urlencode($tour['slug']);
$tourImgUrl = str_starts_with($heroImage, 'http') ? $heroImage : ('https://abyssiniatouroperator.com' . $heroImage);

// Find compiled Astro CSS bundle
$astroCssFiles = [];
$distAstroDir = __DIR__ . '/../_astro';
if (is_dir($distAstroDir)) {
    $files = scandir($distAstroDir);
    foreach ($files as $f) {
        if (str_ends_with($f, '.css')) {
            $astroCssFiles[] = '/_astro/' . $f;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  
  <title><?= $seoTitle ?></title>
  <meta name="title" content="<?= $seoTitle ?>">
  <meta name="description" content="<?= $metaDesc ?>">
  <link rel="canonical" href="<?= $tourUrl ?>">
  <meta name="robots" content="index, follow">
  <meta name="author" content="Abyssinian Tour Operator">

  <!-- Open Graph -->
  <meta property="og:type" content="article">
  <meta property="og:url" content="<?= $tourUrl ?>">
  <meta property="og:title" content="<?= $seoTitle ?>">
  <meta property="og:description" content="<?= $metaDesc ?>">
  <meta property="og:image" content="<?= htmlspecialchars($tourImgUrl) ?>">
  <meta property="og:site_name" content="Abyssinian Tour Operator">
  <meta property="og:locale" content="en_US">

  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:url" content="<?= $tourUrl ?>">
  <meta name="twitter:title" content="<?= $seoTitle ?>">
  <meta name="twitter:description" content="<?= $metaDesc ?>">
  <meta name="twitter:image" content="<?= htmlspecialchars($tourImgUrl) ?>">

  <link rel="icon" type="image/svg+xml" href="/favicon.svg">

  <!-- Schema.org TouristTrip JSON-LD -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "BreadcrumbList",
        "itemListElement": [
          { "@type": "ListItem", "position": 1, "name": "Home", "item": "https://abyssiniatouroperator.com/" },
          { "@type": "ListItem", "position": 2, "name": "Tours", "item": "https://abyssiniatouroperator.com/tours" },
          { "@type": "ListItem", "position": 3, "name": "<?= addslashes($tour['pillar_title']) ?>", "item": "https://abyssiniatouroperator.com/tours?pillar=<?= $tour['pillar_id'] ?>" },
          { "@type": "ListItem", "position": 4, "name": "<?= addslashes($tour['title']) ?>", "item": "<?= $tourUrl ?>" }
        ]
      },
      {
        "@type": "TouristTrip",
        "name": "<?= addslashes($tour['title']) ?>",
        "description": "<?= addslashes($metaDesc) ?>",
        "url": "<?= $tourUrl ?>",
        "image": "<?= htmlspecialchars($tourImgUrl) ?>",
        "touristType": ["<?= addslashes($tour['category']) ?>", "Private Expeditions", "Cultural Tourism"],
        "offers": {
          "@type": "Offer",
          "price": "<?= $tour['price'] > 0 ? $tour['price'] : '1500' ?>",
          "priceCurrency": "USD",
          "availability": "https://schema.org/InStock",
          "validFrom": "2026-01-01",
          "url": "<?= $tourUrl ?>"
        },
        "provider": {
          "@type": "TravelAgency",
          "name": "Abyssinian Tour Operator",
          "url": "https://abyssiniatouroperator.com",
          "telephone": "<?= htmlspecialchars($sitePhone) ?>",
          "email": "<?= htmlspecialchars($siteEmail) ?>"
        }
      }
    ]
  }
  </script>

  <!-- Load site styles -->
  <?php foreach ($astroCssFiles as $cssFile): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($cssFile) ?>">
  <?php endforeach; ?>

  <style>
    /* In case CSS hashes vary, ensure essential responsive styles are guaranteed */
    :root {
      --color-primary: #1E5E44;
      --color-primary-dark: #164633;
      --color-gold: #D4AF37;
      --color-gold-dark: #8C6226;
      --color-sand-bg: #FAF4EB;
      --color-sand-border: #E8DCC8;
      --color-text-main: #241D17;
      --color-text-muted: #5D5247;
      --radius-sm: 8px;
      --radius-md: 12px;
    }
    .tour-detail-hero {
      position: relative;
      background-color: #1A1512;
      background-size: cover;
      background-position: center;
      color: #FFFFFF;
      padding: 5rem 0 4.5rem 0;
    }
    .tour-detail-hero .hero-overlay {
      position: absolute;
      inset: 0;
      background: linear-gradient(180deg, rgba(22, 18, 14, 0.70) 0%, rgba(22, 18, 14, 0.45) 50%, rgba(18, 14, 10, 0.82) 100%);
      z-index: 1;
    }
    .tour-detail-hero .hero-content {
      position: relative;
      z-index: 2;
    }
    .hero-breadcrumbs {
      font-size: 0.85rem;
      color: #CFC5B8;
      margin-bottom: 1.25rem;
      display: flex;
      align-items: center;
      gap: 0.4rem;
      flex-wrap: wrap;
    }
    .hero-breadcrumbs a { color: #E2D7C8; text-decoration: none; }
    .hero-breadcrumbs a:hover { color: #D4AF37; }
    .hero-breadcrumbs .current { color: #D4AF37; }
    .hero-badge-wrap { display: flex; gap: 0.5rem; margin-bottom: 0.85rem; flex-wrap: wrap; }
    .badge { display: inline-block; padding: 0.25rem 0.65rem; border-radius: 4px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
    .badge-gold { background: #D4AF37; color: #1A1512; }
    .badge-green { background: #1E5E44; color: #FFFFFF; }
    .tour-page-title {
      font-size: clamp(2rem, 3.5vw, 2.8rem);
      color: #FFFFFF;
      margin-bottom: 1.75rem;
      line-height: 1.2;
      font-weight: 800;
    }
    .tour-specs-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
      gap: 1rem;
      background: rgba(0, 0, 0, 0.55);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.18);
      border-radius: 8px;
      padding: 1.25rem 1.5rem;
      max-width: 960px;
    }
    .spec-item { display: flex; flex-direction: column; }
    .spec-label { font-size: 0.72rem; color: #BDB0A0; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 0.25rem; }
    .spec-value { color: #FFFFFF; font-size: 0.95rem; font-weight: 700; }
    
    .editorial-grid {
      display: grid;
      grid-template-columns: 1fr 340px;
      gap: 2.5rem;
      align-items: start;
    }
    @media (max-width: 991px) {
      .editorial-grid { grid-template-columns: 1fr; }
    }
    .tour-main-content { display: flex; flex-direction: column; gap: 2rem; }
    .tour-section-box { padding: 2.25rem; border-radius: 12px; }
    .card-white { background: #FFFFFF; border: 1px solid #E8DCC8; }
    .card-sand { background: #FAF4EB; border: 1px solid #E8DCC8; }
    .tour-section-box h2 { font-size: 1.55rem; margin-bottom: 1.25rem; color: #164633; }
    .tour-overview-text { font-size: 1.05rem; line-height: 1.8; color: #241D17; margin-bottom: 1.5rem; }
    
    .highlights-box {
      background-color: #FAF4EB;
      border: 1px solid #E8DCC8;
      border-radius: 8px;
      padding: 1.25rem 1.5rem;
    }
    .highlights-box h3 { font-size: 1.15rem; margin-bottom: 0.85rem; color: #164633; font-weight: 700; }
    .highlights-checklist { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.65rem; }
    .highlights-checklist li { display: flex; align-items: flex-start; gap: 0.75rem; font-size: 0.95rem; line-height: 1.5; color: #241D17; }
    .check-icon { color: #1E5E44; font-weight: 900; font-size: 1.1rem; line-height: 1; }

    /* Itinerary Timeline */
    .itinerary-timeline { display: flex; flex-direction: column; gap: 1.25rem; position: relative; }
    .itinerary-day-card {
      display: grid;
      grid-template-columns: 100px 1fr;
      gap: 1.25rem;
      background: #FFFFFF;
      border: 1px solid #E8DCC8;
      border-radius: 8px;
      padding: 1.25rem;
      align-items: start;
    }
    @media (max-width: 576px) {
      .itinerary-day-card { grid-template-columns: 1fr; gap: 0.75rem; }
    }
    .day-pill {
      display: inline-block;
      background: #1E5E44;
      color: #FFFFFF;
      font-size: 0.8rem;
      font-weight: 700;
      padding: 0.35rem 0.75rem;
      border-radius: 20px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      text-align: center;
    }
    .day-title { font-size: 1.15rem; color: #164633; margin: 0 0 0.5rem 0; font-weight: 700; }
    .day-desc { font-size: 0.95rem; line-height: 1.65; color: #4A3E31; margin: 0; }

    /* Inclusions / Exclusions */
    .inclusions-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
    @media (max-width: 600px) { .inclusions-grid { grid-template-columns: 1fr; } }
    .incl-heading { font-size: 1.1rem; margin-bottom: 0.85rem; font-weight: 700; }
    .text-green { color: #1E5E44; }
    .text-red { color: #C53030; }
    .incl-list, .excl-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.9rem; line-height: 1.5; color: #4A3E31; }
    .incl-list li::before { content: "✓ "; color: #1E5E44; font-weight: bold; }
    .excl-list li::before { content: "✕ "; color: #C53030; font-weight: bold; }

    /* Gallery Grid */
    .tour-gallery-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 1rem;
      margin-top: 1rem;
    }
    .gallery-item {
      border-radius: 8px;
      overflow: hidden;
      cursor: pointer;
      position: relative;
      height: 180px;
      border: 1px solid #E8DCC8;
      background: #EAE3D2;
    }
    .gallery-item img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.35s ease;
    }
    .gallery-item:hover img { transform: scale(1.06); }

    /* Lightbox Modal */
    .lightbox-modal {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.9);
      z-index: 99999;
      align-items: center;
      justify-content: center;
      padding: 1rem;
    }
    .lightbox-modal.active { display: flex; }
    .lightbox-modal img {
      max-width: 90vw;
      max-height: 85vh;
      border-radius: 8px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.8);
      object-fit: contain;
    }
    .lightbox-close {
      position: absolute;
      top: 1.5rem;
      right: 1.5rem;
      background: rgba(255,255,255,0.2);
      border: none;
      color: #FFF;
      font-size: 2rem;
      width: 44px;
      height: 44px;
      border-radius: 50%;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      line-height: 1;
    }

    /* Sidebar */
    .tour-sidebar { position: sticky; top: 100px; }
    .sidebar-booking-card { padding: 1.75rem; border-radius: 12px; }
    .booking-tag { display: inline-block; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.8px; color: #8C6226; text-transform: uppercase; margin-bottom: 0.35rem; }
    .sidebar-header h3 { font-size: 1.35rem; color: #164633; margin: 0 0 0.35rem 0; font-weight: 800; }
    .sidebar-sub { font-size: 0.85rem; color: #5D5247; margin: 0 0 1.25rem 0; }
    .price-notice { background-color: #FAF4EB; border: 1.5px solid #D4AF37; padding: 1rem; border-radius: 8px; margin-bottom: 1.25rem; text-align: center; }
    .price-notice .price-val { font-size: 1.85rem; font-weight: 800; color: #1E5E44; line-height: 1.1; margin-bottom: 0.25rem; }
    .quick-facts-sidebar { margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid #E8DCC8; }
    .quick-facts-sidebar h4 { font-size: 0.95rem; color: #164633; margin-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; }
    .quick-facts-sidebar ul { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.85rem; color: #4A3E31; }
    .b2b-notice-sidebar { margin-top: 1.25rem; padding: 1rem; background: #FAF4EB; border-radius: 6px; font-size: 0.82rem; }
    .b2b-notice-sidebar strong { color: #164633; display: block; margin-bottom: 0.2rem; }
    .b2b-notice-sidebar a { color: #8C6226; font-weight: 700; text-decoration: none; }
  </style>
</head>
<body>

  <!-- Top Utility Bar -->
  <header class="site-header">
    <div class="top-bar">
      <div class="header-container top-bar-inner">
        <div class="top-bar-tagline">
          <span class="pulse-dot"></span>
          <span>Official Inbound DMC &amp; Tour Operator &bull; Direct Heavy-Duty 4x4 Fleet Ownership</span>
        </div>
        <div class="top-bar-actions">
          <a href="https://wa.me/251920009100" target="_blank" rel="noopener noreferrer" class="top-link whatsapp-link" aria-label="Direct WhatsApp Dispatch">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
            <span>24/7 Field Dispatch: <?= htmlspecialchars($sitePhoneDisplay) ?></span>
          </a>
          <span class="sep">|</span>
          <a href="/b2b" class="top-link b2b-badge">
            <span>B2B Agent Portal (NET Tariffs)</span>
          </a>
        </div>
      </div>
    </div>

    <!-- Main Nav -->
    <div class="main-bar">
      <div class="header-container main-bar-inner">
        <button type="button" class="mobile-toggle js-mobile-menu-toggle" aria-label="Toggle navigation menu" aria-expanded="false">
          <span class="hamburger-line"></span>
          <span class="hamburger-line"></span>
          <span class="hamburger-line"></span>
        </button>

        <a href="/" class="brand-logo" aria-label="Abyssinian Tour Operator Home">
          <img src="/images/branding/abyssinian-logo.svg" alt="Abyssinian Tour Operator" class="logo-img desktop-logo" width="320" height="75">
          <img src="/images/branding/abyssinian-logo.svg" alt="Abyssinian Tour Operator" class="logo-img mobile-logo" width="180" height="45">
        </a>

        <nav class="desktop-nav" aria-label="Main Navigation">
          <ul class="nav-list">
            <li class="nav-item"><a href="/" class="nav-link">HOME</a></li>
            <li class="nav-item"><a href="/about-us" class="nav-link">ABOUT US</a></li>
            <li class="nav-item"><a href="/destinations" class="nav-link">DESTINATIONS</a></li>
            <li class="nav-item"><a href="/tours" class="nav-link active">ITINERARIES</a></li>
            <li class="nav-item"><a href="/testimonials" class="nav-link">TESTIMONIALS</a></li>
            <li class="nav-item"><a href="/b2b" class="nav-link">B2B PORTAL</a></li>
            <li class="nav-item"><a href="/travel-guide" class="nav-link">TRAVEL GUIDE</a></li>
            <li class="nav-item"><a href="/contact-us" class="nav-link">TOUR INQUIRY</a></li>
          </ul>
        </nav>

        <div class="header-actions">
          <a href="/contact-us?tour=<?= urlencode($tour['title']) ?>" class="btn btn-header-quote">GET QUOTE</a>
        </div>
      </div>
    </div>

    <!-- Mobile Slideout -->
    <div class="mobile-menu-drawer" id="mobileMenuDrawer" aria-hidden="true">
      <div class="drawer-header">
        <a href="/" class="drawer-brand">
          <img src="/images/branding/abyssinian-logo.svg" alt="Abyssinian Tour Operator" width="180" height="45">
        </a>
        <button type="button" class="drawer-close js-mobile-menu-close" aria-label="Close menu">&times;</button>
      </div>
      <nav class="drawer-nav">
        <ul class="drawer-list">
          <li><a href="/" class="drawer-link">HOME</a></li>
          <li><a href="/about-us" class="drawer-link">ABOUT US</a></li>
          <li><a href="/destinations" class="drawer-link">DESTINATIONS</a></li>
          <li><a href="/tours" class="drawer-link active">ITINERARIES</a></li>
          <li><a href="/testimonials" class="drawer-link">TESTIMONIALS</a></li>
          <li><a href="/feedback" class="drawer-link">LEAVE FEEDBACK</a></li>
          <li><a href="/b2b" class="drawer-link">B2B PORTAL</a></li>
          <li><a href="/travel-guide" class="drawer-link">TRAVEL GUIDE</a></li>
          <li><a href="/contact-us" class="drawer-link">TOUR INQUIRY</a></li>
        </ul>
      </nav>
      <div class="drawer-cta" style="padding: 1rem 1.5rem;">
        <a href="/contact-us?tour=<?= urlencode($tour['title']) ?>" class="btn btn-gold btn-block" style="text-align:center;">REQUEST QUOTE</a>
      </div>
    </div>
    <div class="drawer-backdrop js-drawer-backdrop" aria-hidden="true"></div>
  </header>

  <!-- Tour Hero Section -->
  <section class="tour-detail-hero" style="background-image: url('<?= htmlspecialchars($heroImage) ?>');">
    <div class="hero-overlay"></div>
    <div class="container hero-content">
      <div class="hero-breadcrumbs">
        <a href="/">Home</a>
        <span class="sep">&rsaquo;</span>
        <a href="/tours">Tours</a>
        <span class="sep">&rsaquo;</span>
        <a href="/tours?pillar=<?= $tour['pillar_id'] ?>"><?= htmlspecialchars($tour['pillar_title']) ?></a>
        <span class="sep">&rsaquo;</span>
        <span class="current"><?= $tourTitle ?></span>
      </div>

      <div class="hero-badge-wrap">
        <span class="badge badge-gold"><?= htmlspecialchars($tour['pillar_title']) ?></span>
        <span class="badge badge-green"><?= htmlspecialchars($tour['category'] ?: 'Private Expedition') ?></span>
      </div>

      <h1 class="tour-page-title"><?= $tourTitle ?></h1>

      <div class="tour-specs-strip">
        <div class="spec-item">
          <span class="spec-label">Duration</span>
          <span class="spec-value"><?= htmlspecialchars($tour['duration'] ?: ($tour['duration_days'] . ' Days')) ?></span>
        </div>
        <?php if (!empty($tour['price_display'])): ?>
          <div class="spec-item">
            <span class="spec-label">Private Rate (2 Pax)</span>
            <span class="spec-value" style="color: #48BB78; font-weight: 800;"><?= htmlspecialchars($tour['price_display']) ?> / person</span>
          </div>
        <?php endif; ?>
        <div class="spec-item">
          <span class="spec-label">Routing</span>
          <span class="spec-value"><?= htmlspecialchars($tour['routing'] ?: 'Direct Inbound Route') ?></span>
        </div>
        <div class="spec-item">
          <span class="spec-label">Fitness Level</span>
          <span class="spec-value"><?= htmlspecialchars($tour['fitness_level'] ?: 'Moderate') ?></span>
        </div>
        <div class="spec-item">
          <span class="spec-label">Best Season</span>
          <span class="spec-value"><?= htmlspecialchars($tour['best_time'] ?: 'October – April') ?></span>
        </div>
      </div>
    </div>
  </section>

  <!-- Tour Main Content Section -->
  <section class="section-pad">
    <div class="container">
      <div class="editorial-grid">
        <!-- Main Column -->
        <div class="tour-main-content">
          <!-- Overview Box -->
          <div class="card-white tour-section-box">
            <span class="section-label">EXPEDITION OVERVIEW</span>
            <h2>Expedition Overview</h2>
            <div class="tour-overview-text">
              <?= nl2br(htmlspecialchars($tour['overview'])) ?>
            </div>

            <?php if (!empty($highlights)): ?>
              <div class="highlights-box">
                <h3>Key Journey Highlights</h3>
                <ul class="highlights-checklist">
                  <?php foreach ($highlights as $h): ?>
                    <li>
                      <span class="check-icon">&#10003;</span>
                      <span><?= htmlspecialchars($h) ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>
          </div>

          <!-- Day-by-Day Itinerary -->
          <?php if (!empty($itinerary)): ?>
            <div class="card-sand tour-section-box">
              <span class="section-label">FIELD-TESTED ROUTING</span>
              <h2>Detailed Day-by-Day Itinerary</h2>

              <div class="itinerary-timeline">
                <?php foreach ($itinerary as $day): ?>
                  <div class="itinerary-day-card">
                    <div class="day-badge-col">
                      <span class="day-pill">Day <?= htmlspecialchars($day['day'] ?? '1') ?></span>
                    </div>
                    <div class="day-content-col">
                      <h3 class="day-title"><?= htmlspecialchars($day['title'] ?? '') ?></h3>
                      <p class="day-desc"><?= nl2br(htmlspecialchars($day['description'] ?? '')) ?></p>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <!-- Inclusions & Exclusions -->
          <?php if (!empty($inclusions) || !empty($exclusions)): ?>
            <div class="card-white tour-section-box">
              <span class="section-label">TRANSPARENT DMC TARIFFS</span>
              <h2>Ground Inclusions &amp; Logistics</h2>

              <div class="inclusions-grid">
                <?php if (!empty($inclusions)): ?>
                  <div class="incl-col">
                    <h3 class="incl-heading text-green">&#10004; What is Included</h3>
                    <ul class="incl-list">
                      <?php foreach ($inclusions as $inc): ?>
                        <li><?= htmlspecialchars($inc) ?></li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                <?php endif; ?>

                <?php if (!empty($exclusions)): ?>
                  <div class="incl-col">
                    <h3 class="incl-heading text-red">&#10008; What is Excluded</h3>
                    <ul class="excl-list">
                      <?php foreach ($exclusions as $exc): ?>
                        <li><?= htmlspecialchars($exc) ?></li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

          <!-- Photo Gallery (if available) -->
          <?php if (!empty($galleryImages)): ?>
            <div class="card-sand tour-section-box">
              <span class="section-label">FIELD PHOTOGRAPHY</span>
              <h2>Authentic Expedition Gallery</h2>
              <div class="tour-gallery-grid">
                <?php foreach ($galleryImages as $img): ?>
                  <div class="gallery-item" onclick="openLightbox('<?= htmlspecialchars($img) ?>')">
                    <img src="<?= htmlspecialchars($img) ?>" alt="<?= $tourTitle ?> Gallery" loading="lazy">
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>

        <!-- Sticky Booking Sidebar -->
        <aside class="tour-sidebar">
          <div class="card-white sidebar-booking-card">
            <div class="sidebar-header">
              <span class="booking-tag">DIRECT INBOUND DMC</span>
              <h3>Book This Expedition</h3>
              <p class="sidebar-sub">Private FIT, custom departures &amp; wholesale B2B bookings.</p>
            </div>

            <div class="sidebar-price-info">
              <?php if (!empty($tour['price_display'])): ?>
                <div class="price-notice">
                  <span style="font-size: 0.76rem; text-transform: uppercase; color: #8C6226; font-weight: 700; letter-spacing: 0.5px; display: block; margin-bottom: 0.25rem;">Moderate Private DMC Rate</span>
                  <div class="price-val">
                    <?= htmlspecialchars($tour['price_display']) ?> <span style="font-size: 0.88rem; color: #5D5247; font-weight: 500;">/ person</span>
                  </div>
                  <span style="font-size: 0.76rem; color: #7B6856; display: block;"><?= htmlspecialchars($tour['price_note'] ?: 'Based on 2 Travelers • Zero Middleman Markups') ?></span>
                </div>
              <?php else: ?>
                <div class="price-notice">
                  <strong>Direct Operator NET Rates</strong>
                  <span style="font-size: 0.85rem; color: #7B6856; display: block; margin-top: 0.25rem;">Guaranteed lowest native DMC tariffs without intermediary broker commissions.</span>
                </div>
              <?php endif; ?>
            </div>

            <div class="sidebar-actions">
              <a href="/contact-us?tour=<?= urlencode($tour['title']) ?>" class="btn btn-green btn-block" style="width: 100%; margin-bottom: 0.75rem; text-decoration: none; text-align: center; display: block; padding: 0.85rem; font-weight: 700; border-radius: 6px;">
                REQUEST CUSTOM QUOTE
              </a>

              <a href="https://wa.me/251920009100?text=Hello%20Abyssinian%20Tour%20Operator%2C%20I%20am%20interested%20in%20the%20<?= urlencode($tour['title']) ?>." target="_blank" rel="noopener noreferrer" class="btn btn-gold btn-block" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.85rem; font-weight: 700; border-radius: 6px; text-decoration: none;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                <span>WhatsApp: <?= htmlspecialchars($sitePhoneDisplay) ?></span>
              </a>
            </div>

            <div class="quick-facts-sidebar">
              <h4>Expedition Quick Specs</h4>
              <ul>
                <li><strong>Starting Point:</strong> <?= htmlspecialchars($tour['starting_point'] ?: 'Addis Ababa') ?></li>
                <li><strong>Ending Point:</strong> <?= htmlspecialchars($tour['ending_point'] ?: 'Addis Ababa') ?></li>
                <li><strong>Group Type:</strong> <?= htmlspecialchars($tour['group_type'] ?: 'Private Guided Tour') ?></li>
                <li><strong>Fleet Standard:</strong> Private Toyota 4x4 Land Cruiser</li>
                <li><strong>Turnaround:</strong> 12-Hour Custom Proposal</li>
              </ul>
            </div>

            <div class="b2b-notice-sidebar">
              <strong>Are you a Travel Agency?</strong>
              <p style="margin: 0.25rem 0 0.5rem 0;">Request unbranded white-label itineraries &amp; confidential NET tariffs.</p>
              <a href="/b2b">Visit B2B Portal &rarr;</a>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </section>

  <!-- Related Tours -->
  <?php if (!empty($relatedTours)): ?>
    <section class="section-pad" style="background-color: #FAF4EB; border-top: 1px solid #E8DCC8;">
      <div class="container">
        <div style="text-align: center; margin-bottom: 2rem;">
          <span class="section-label">RECOMMENDED COMBINATIONS</span>
          <h2>Explore Related Itineraries</h2>
        </div>
        <div class="tours-master-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem;">
          <?php foreach ($relatedTours as $rel): ?>
            <div class="card-white" style="border-radius: 8px; overflow: hidden; display: flex; flex-direction: column;">
              <img src="<?= htmlspecialchars($rel['card_image'] ?: $rel['hero_image']) ?>" alt="<?= htmlspecialchars($rel['title']) ?>" style="height: 190px; width: 100%; object-fit: cover;">
              <div style="padding: 1.25rem; display: flex; flex-direction: column; flex: 1;">
                <span style="font-size: 0.72rem; color: #8C6226; font-weight: 700; text-transform: uppercase;"><?= htmlspecialchars($rel['category']) ?></span>
                <h3 style="font-size: 1.15rem; margin: 0.35rem 0 0.75rem 0; color: #164633;"><?= htmlspecialchars($rel['title']) ?></h3>
                <p style="font-size: 0.85rem; color: #5D5247; margin: 0 0 1rem 0; flex: 1;"><?= htmlspecialchars($rel['duration']) ?> &bull; <?= htmlspecialchars($rel['routing']) ?></p>
                <a href="/tours/<?= urlencode($rel['slug']) ?>" class="btn btn-green btn-sm" style="text-align: center; padding: 0.5rem; text-decoration: none; border-radius: 4px;">View Itinerary &rarr;</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- Trust Bar -->
  <section class="trust-bar-section" style="background-color: #241D17; color: #FFFFFF; padding: 2rem 0; border-top: 1px solid #D4AF37;">
    <div class="container" style="display: flex; justify-content: space-around; flex-wrap: wrap; gap: 1.5rem; text-align: center;">
      <div>
        <div style="color: #D4AF37; font-size: 1.35rem; font-weight: 800;">20+ Years</div>
        <div style="font-size: 0.82rem; color: #CFC5B8; text-transform: uppercase;">Native Field Leadership</div>
      </div>
      <div>
        <div style="color: #D4AF37; font-size: 1.35rem; font-weight: 800;">100% Direct</div>
        <div style="font-size: 0.82rem; color: #CFC5B8; text-transform: uppercase;">Toyota 4x4 Fleet Ownership</div>
      </div>
      <div>
        <div style="color: #D4AF37; font-size: 1.35rem; font-weight: 800;">12-Hour</div>
        <div style="font-size: 0.82rem; color: #CFC5B8; text-transform: uppercase;">Guaranteed Proposal Turnaround</div>
      </div>
      <div>
        <div style="color: #D4AF37; font-size: 1.35rem; font-weight: 800;">Zero Middlemen</div>
        <div style="font-size: 0.82rem; color: #CFC5B8; text-transform: uppercase;">Direct Inbound DMC NET Tariffs</div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="site-footer">
    <div class="footer-accreditation">
      <div class="container footer-accreditation-inner">
        <div class="accred-item">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#D4AF37" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
          <span>Ministry of Tourism Accredited Inbound DMC &amp; Tour Operator</span>
        </div>
        <div class="accred-item">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#D4AF37" stroke-width="2"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
          <span>100% Direct Heavy-Duty Toyota 4x4 Fleet Ownership</span>
        </div>
        <div class="accred-item">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#D4AF37" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
          <span>Guaranteed 12-Hour B2B Proposal Turnaround</span>
        </div>
      </div>
    </div>

    <div class="footer-main">
      <div class="container footer-grid">
        <div class="footer-col col-brand">
          <div class="footer-logo-wrap">
            <img src="/images/branding/abyssinian-logo.svg" alt="Abyssinian Tour Operator" width="280" height="65" class="footer-logo">
          </div>
          <p class="footer-bio">
            Abyssinian Tour Operator is an officially accredited, native-owned Ethiopian Destination Management Company (DMC) and licensed Tour Operator headquartered in Addis Ababa.
          </p>
          <div class="footer-badges">
            <span class="trust-pill">20+ Years Field Leadership</span>
            <span class="trust-pill">Direct DMC &amp; Tour Operator</span>
          </div>
        </div>

        <div class="footer-col">
          <h4 class="footer-heading">NAVIGATION &amp; CLIENT DESK</h4>
          <ul class="footer-links">
            <li><a href="/">Home</a></li>
            <li><a href="/tours">All Master Itineraries</a></li>
            <li><a href="/destinations">Destinations Guide</a></li>
            <li><a href="/about-us">About Us &amp; Founder Profile</a></li>
            <li><a href="/testimonials">Client Testimonials &amp; Partner Reviews</a></li>
            <li><a href="/feedback">Share Traveler Feedback</a></li>
            <li><a href="/b2b">B2B Agent Portal &amp; NET Tariffs</a></li>
            <li><a href="/travel-guide">Pre-Trip Travel &amp; Packing Guide</a></li>
            <li><a href="/contact-us">Contact &amp; Booking Inquiry</a></li>
          </ul>
        </div>

        <div class="footer-col col-contact">
          <h4 class="footer-heading">FIELD DISPATCH &amp; HEADQUARTERS</h4>
          <div class="contact-details">
            <p class="contact-line">
              <span class="contact-label">Managing Director:</span>
              <span class="contact-val">Dessiew Abunie Dejenie</span>
            </p>
            <p class="contact-line">
              <span class="contact-label">Head Office:</span>
              <span class="contact-val">Bole Medhanialem, Olympic Building, Addis Ababa, Ethiopia</span>
            </p>
            <p class="contact-line">
              <span class="contact-label">24/7 Field Support / WhatsApp:</span>
              <a href="https://wa.me/251920009100" target="_blank" rel="noopener noreferrer" class="contact-val highlight-gold">
                <?= htmlspecialchars($sitePhoneDisplay) ?>
              </a>
            </p>
            <p class="contact-line">
              <span class="contact-label">Office Email:</span>
              <span class="contact-val"><?= htmlspecialchars($siteEmail) ?></span>
            </p>
          </div>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <p class="copyright">&copy; 2026 Abyssinian Tour Operator. All rights reserved.</p>
        <div class="footer-legal-links">
          <a href="/contact-us">Custom Itinerary Inquiry</a>
          <span class="sep">&bull;</span>
          <a href="/b2b">Confidential B2B NET Tariffs</a>
          <span class="sep">&bull;</span>
          <a href="/feedback">Leave Traveler Feedback</a>
        </div>
      </div>
    </div>
  </footer>

  <!-- Lightbox Container -->
  <div class="lightbox-modal" id="tourLightbox" onclick="closeLightbox(event)">
    <button class="lightbox-close" onclick="closeLightbox(event)">&times;</button>
    <img id="lightboxImg" src="" alt="Expedition Photo Zoom">
  </div>

  <!-- Floating Call Button -->
  <a href="tel:<?= preg_replace('/[^\d+]/', '', $sitePhone) ?>" class="floating-call-btn" aria-label="Call Abyssinian Tour Operator Now">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
      <path d="M20.01 15.38c-1.23 0-2.42-.2-3.53-.56a.977.977 0 00-1.01.24l-1.57 1.97c-2.83-1.35-5.48-3.9-6.89-6.83l1.95-1.66c.27-.28.35-.67.24-1.02-.37-1.11-.56-2.3-.56-3.53 0-.54-.45-.99-.99-.99H4.19C3.65 3 3 3.24 3 3.99 3 13.28 10.73 21 20.01 21c.71 0 .99-.63.99-1.18v-3.45c0-.54-.45-.99-.99-.99z"/>
    </svg>
    <span class="floating-call-text">Call Us</span>
  </a>

  <!-- Floating WhatsApp Button -->
  <a href="https://wa.me/251920009100?text=Hello%20Abyssinian%20Tour%20Operator" target="_blank" rel="noopener noreferrer" class="floating-whatsapp-btn" aria-label="Chat on WhatsApp">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor">
      <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/>
    </svg>
    <span class="floating-whatsapp-text">WhatsApp Us</span>
  </a>

  <!-- Lightbox & Mobile Menu Scripts -->
  <script>
    function openLightbox(url) {
      const modal = document.getElementById('tourLightbox');
      const img = document.getElementById('lightboxImg');
      img.src = url;
      modal.classList.add('active');
    }
    function closeLightbox(e) {
      if (e.target.id === 'tourLightbox' || e.target.classList.contains('lightbox-close')) {
        document.getElementById('tourLightbox').classList.remove('active');
      }
    }
    // Mobile Drawer Toggle
    document.addEventListener('DOMContentLoaded', () => {
      const toggle = document.querySelector('.js-mobile-menu-toggle');
      const close = document.querySelector('.js-mobile-menu-close');
      const drawer = document.getElementById('mobileMenuDrawer');
      const backdrop = document.querySelector('.js-drawer-backdrop');

      function openDrawer() {
        drawer.classList.add('open');
        backdrop.classList.add('active');
        document.body.style.overflow = 'hidden';
      }
      function closeDrawer() {
        drawer.classList.remove('open');
        backdrop.classList.remove('active');
        document.body.style.overflow = '';
      }

      if (toggle) toggle.addEventListener('click', openDrawer);
      if (close) close.addEventListener('click', closeDrawer);
      if (backdrop) backdrop.addEventListener('click', closeDrawer);
    });
  </script>
</body>
</html>
