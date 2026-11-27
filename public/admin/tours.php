<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Master Tour Packages Management (Full Fields & Multi-Image)
 * Location: public/admin/tours.php
 * ==============================================================================
 */

$activePage = 'tours';
$pageTitle  = 'Tour Packages Management';

require_once __DIR__ . '/header.php';
$pdo = get_db();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Helper for file uploads
function handle_image_upload(array $file, string $prefix = 'tour'): ?string {
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'svg'])) {
        return null;
    }
    $filename = $prefix . '-' . time() . '-' . mt_rand(1000, 9999) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        return '/uploads/' . $filename;
    }
    return null;
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        set_flash('error', 'Security token expired. Please try again.');
        header('Location: /admin/tours.php');
        exit;
    }

    $postAction = $_POST['post_action'] ?? '';

    // Quick toggle publish status
    if ($postAction === 'toggle_publish') {
        $tourId = (int)($_POST['tour_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE tours SET is_published = CASE WHEN is_published = 1 THEN 0 ELSE 1 END WHERE id = ?");
        $stmt->execute([$tourId]);
        set_flash('success', 'Tour publication status updated.');
        header('Location: /admin/tours.php');
        exit;
    }

    // Delete tour
    if ($postAction === 'delete') {
        $tourId = (int)($_POST['tour_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM tours WHERE id = ?");
        $stmt->execute([$tourId]);
        set_flash('success', 'Tour package permanently deleted.');
        header('Location: /admin/tours.php');
        exit;
    }

    // Save tour (Create or Update)
    if ($postAction === 'save') {
        $tourId         = (int)($_POST['id'] ?? 0);
        $title          = trim($_POST['title'] ?? '');
        $slug           = trim($_POST['slug'] ?? '');
        $seoTitle       = trim($_POST['seo_title'] ?? '');
        $metaDesc       = trim($_POST['meta_description'] ?? '');
        $pillarId       = (int)($_POST['pillar_id'] ?? 1);
        $pillarTitle    = trim($_POST['pillar_title'] ?? '');
        $category       = trim($_POST['category'] ?? '');
        $duration       = trim($_POST['duration'] ?? '');
        $durationDays   = (int)($_POST['duration_days'] ?? 1);
        $durationNights = (int)($_POST['duration_nights'] ?? 0);
        $routing        = trim($_POST['routing'] ?? '');
        $startingPoint  = trim($_POST['starting_point'] ?? 'Addis Ababa');
        $endingPoint    = trim($_POST['ending_point'] ?? 'Addis Ababa');
        $price          = (float)($_POST['price'] ?? 0);
        $priceDisplay   = trim($_POST['price_display'] ?? '');
        $priceNote      = trim($_POST['price_note'] ?? 'Based on 2 Travelers • Zero Middleman Markups');
        $fitnessLevel   = trim($_POST['fitness_level'] ?? 'Moderate');
        $groupType      = trim($_POST['group_type'] ?? 'Private Guided Tour');
        $bestTime       = trim($_POST['best_time'] ?? 'October – April');
        $heroImage      = trim($_POST['hero_image'] ?? '/images/home/hero-lalibela.jpg');
        $cardImage      = trim($_POST['card_image'] ?? $heroImage);
        $overview       = trim($_POST['overview'] ?? '');
        $isPublished    = isset($_POST['is_published']) ? 1 : 0;
        $featured       = isset($_POST['featured']) ? 1 : 0;

        // Auto-assign pillar title if missing
        $pillarTitles = [
            1 => 'Historic North & Cultural Heritage',
            2 => 'Extreme Adventure & Wilderness Treks',
            3 => 'South Omo Valley Ethnographic Safaris',
            4 => 'Endemic Wildlife & Afro-Alpine Safaris',
            5 => 'Specialist, Layover & City Departures'
        ];
        if (empty($pillarTitle)) {
            $pillarTitle = $pillarTitles[$pillarId] ?? 'Ethiopia Expedition';
        }

        // Hero Image File Upload
        if (!empty($_FILES['hero_image_file']['name'])) {
            $uploaded = handle_image_upload($_FILES['hero_image_file'], 'hero');
            if ($uploaded) {
                $heroImage = $uploaded;
                if (empty($_POST['card_image'])) {
                    $cardImage = $uploaded;
                }
            }
        }

        // Card Image File Upload
        if (!empty($_FILES['card_image_file']['name'])) {
            $uploadedCard = handle_image_upload($_FILES['card_image_file'], 'card');
            if ($uploadedCard) {
                $cardImage = $uploadedCard;
            }
        }

        // Multi-Image Gallery Handling
        // 1. Existing gallery images from textarea or hidden fields
        $existingGalleryRaw = trim($_POST['gallery_images_urls'] ?? '');
        $galleryImages = array_filter(array_map('trim', explode("\n", $existingGalleryRaw)));

        // 2. Multi-file upload for gallery
        if (!empty($_FILES['gallery_files']['name']) && is_array($_FILES['gallery_files']['name'])) {
            $countFiles = count($_FILES['gallery_files']['name']);
            for ($i = 0; $i < $countFiles; $i++) {
                if ($_FILES['gallery_files']['error'][$i] === UPLOAD_ERR_OK) {
                    $singleFile = [
                        'name'     => $_FILES['gallery_files']['name'][$i],
                        'type'     => $_FILES['gallery_files']['type'][$i],
                        'tmp_name' => $_FILES['gallery_files']['tmp_name'][$i],
                        'error'    => $_FILES['gallery_files']['error'][$i],
                        'size'     => $_FILES['gallery_files']['size'][$i]
                    ];
                    $uploadedGal = handle_image_upload($singleFile, 'gallery');
                    if ($uploadedGal) {
                        $galleryImages[] = $uploadedGal;
                    }
                }
            }
        }
        if (empty($galleryImages) && !empty($heroImage)) {
            $galleryImages = [$heroImage];
        }
        $galleryImagesJson = json_encode(array_values(array_unique($galleryImages)));

        // Highlights list
        $highlightsRaw = trim($_POST['highlights'] ?? '');
        $highlightsArr = array_filter(array_map('trim', explode("\n", $highlightsRaw)));
        $highlightsJson = json_encode(array_values($highlightsArr));

        // Destinations list
        $destinationsRaw = trim($_POST['destinations'] ?? '');
        $destinationsArr = array_filter(array_map('trim', preg_split('/[\n,]+/', $destinationsRaw)));
        $destinationsJson = json_encode(array_values($destinationsArr));

        // Inclusions
        $inclusionsRaw = trim($_POST['inclusions'] ?? '');
        $inclusionsArr = array_filter(array_map('trim', explode("\n", $inclusionsRaw)));
        $inclusionsJson = json_encode(array_values($inclusionsArr));

        // Exclusions
        $exclusionsRaw = trim($_POST['exclusions'] ?? '');
        $exclusionsArr = array_filter(array_map('trim', explode("\n", $exclusionsRaw)));
        $exclusionsJson = json_encode(array_values($exclusionsArr));

        // Day-by-Day Itinerary Builder
        $itinerary = [];
        $dayNums   = $_POST['itin_day'] ?? [];
        $dayTitles = $_POST['itin_title'] ?? [];
        $dayDescs  = $_POST['itin_desc'] ?? [];

        if (is_array($dayNums)) {
            for ($i = 0; $i < count($dayNums); $i++) {
                $dNum   = trim($dayNums[$i] ?? ($i + 1));
                $dTitle = trim($dayTitles[$i] ?? '');
                $dDesc  = trim($dayDescs[$i] ?? '');
                if (!empty($dTitle) || !empty($dDesc)) {
                    $itinerary[] = [
                        'day' => $dNum,
                        'title' => $dTitle,
                        'description' => $dDesc
                    ];
                }
            }
        }
        $itineraryJson = json_encode($itinerary);

        // Validate slug & title
        if (empty($title)) {
            set_flash('error', 'Tour title is required.');
            header('Location: /admin/tours.php?action=' . ($tourId ? 'edit&id=' . $tourId : 'create'));
            exit;
        }

        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
        }

        if (empty($seoTitle)) {
            $seoTitle = $title . ' | Abyssinian Tour Operator';
        }
        if (empty($metaDesc)) {
            $metaDesc = mb_strimwidth(strip_tags($overview), 0, 155, '...');
        }

        if ($tourId > 0) {
            // Update
            $stmt = $pdo->prepare("
                UPDATE tours SET
                    title = ?, slug = ?, seo_title = ?, meta_description = ?,
                    pillar_id = ?, pillar_title = ?, category = ?, duration = ?,
                    duration_days = ?, duration_nights = ?, routing = ?, starting_point = ?,
                    ending_point = ?, price = ?, price_display = ?, price_note = ?,
                    fitness_level = ?, group_type = ?, best_time = ?, hero_image = ?,
                    card_image = ?, gallery_images_json = ?, overview = ?, highlights_json = ?,
                    destinations_json = ?, inclusions_json = ?, exclusions_json = ?,
                    itinerary_json = ?, is_published = ?, featured = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([
                $title, $slug, $seoTitle, $metaDesc,
                $pillarId, $pillarTitle, $category, $duration,
                $durationDays, $durationNights, $routing, $startingPoint,
                $endingPoint, $price, $priceDisplay, $priceNote,
                $fitnessLevel, $groupType, $bestTime, $heroImage,
                $cardImage, $galleryImagesJson, $overview, $highlightsJson,
                $destinationsJson, $inclusionsJson, $exclusionsJson,
                $itineraryJson, $isPublished, $featured, $tourId
            ]);
            set_flash('success', "Tour package '{$title}' updated successfully.");
        } else {
            // Insert
            $stmt = $pdo->prepare("
                INSERT INTO tours (
                    title, slug, seo_title, meta_description, pillar_id, pillar_title,
                    category, duration, duration_days, duration_nights, routing,
                    starting_point, ending_point, price, price_display, price_note,
                    fitness_level, group_type, best_time, hero_image, card_image,
                    gallery_images_json, overview, highlights_json, destinations_json,
                    inclusions_json, exclusions_json, itinerary_json, is_published, featured
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $title, $slug, $seoTitle, $metaDesc, $pillarId, $pillarTitle,
                $category, $duration, $durationDays, $durationNights, $routing,
                $startingPoint, $endingPoint, $price, $priceDisplay, $priceNote,
                $fitnessLevel, $groupType, $bestTime, $heroImage, $cardImage,
                $galleryImagesJson, $overview, $highlightsJson, $destinationsJson,
                $inclusionsJson, $exclusionsJson, $itineraryJson, $isPublished, $featured
            ]);
            set_flash('success', "New tour package '{$title}' published successfully.");
        }

        header('Location: /admin/tours.php');
        exit;
    }
}

// EDIT / CREATE VIEW
if ($action === 'create' || $action === 'edit'):
    $tour = [
        'id' => 0,
        'title' => '',
        'slug' => '',
        'seo_title' => '',
        'meta_description' => '',
        'pillar_id' => 1,
        'pillar_title' => 'Historic North & Cultural Heritage',
        'category' => 'Cultural Heritage & UNESCO Monoliths',
        'duration' => '8 Days / 7 Nights',
        'duration_days' => 8,
        'duration_nights' => 7,
        'routing' => 'Addis Ababa ➔ Bahir Dar ➔ Gondar ➔ Simien ➔ Lalibela',
        'starting_point' => 'Addis Ababa (Bole International Airport)',
        'ending_point' => 'Addis Ababa (Bole International Airport)',
        'price' => 1850,
        'price_display' => 'From $1,850 / person',
        'price_note' => 'Based on 2 Travelers • Zero Middleman Markups',
        'fitness_level' => 'Moderate',
        'group_type' => 'Private Guided Tour',
        'best_time' => 'October – April (Dry Season)',
        'hero_image' => '/images/destinations/lalibela-st-george.jpg',
        'card_image' => '/images/destinations/lalibela-st-george.jpg',
        'gallery_images_json' => '[]',
        'overview' => '',
        'highlights_json' => '[]',
        'destinations_json' => '[]',
        'inclusions_json' => '[]',
        'exclusions_json' => '[]',
        'itinerary_json' => '[]',
        'is_published' => 1,
        'featured' => 0
    ];

    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM tours WHERE id = ?");
        $stmt->execute([$id]);
        $fetched = $stmt->fetch();
        if ($fetched) {
            $tour = array_merge($tour, $fetched);
        } else {
            set_flash('error', 'Tour package not found.');
            header('Location: /admin/tours.php');
            exit;
        }
    }

    // Unpack JSON arrays for textareas
    $highlightsText = '';
    if (!empty($tour['highlights_json'])) {
        $arr = json_decode($tour['highlights_json'], true);
        if (is_array($arr)) $highlightsText = implode("\n", $arr);
    }

    $destinationsText = '';
    if (!empty($tour['destinations_json'])) {
        $arr = json_decode($tour['destinations_json'], true);
        if (is_array($arr)) $destinationsText = implode(', ', $arr);
    }

    $inclusionsText = '';
    if (!empty($tour['inclusions_json'])) {
        $arr = json_decode($tour['inclusions_json'], true);
        if (is_array($arr)) $inclusionsText = implode("\n", $arr);
    }

    $exclusionsText = '';
    if (!empty($tour['exclusions_json'])) {
        $arr = json_decode($tour['exclusions_json'], true);
        if (is_array($arr)) $exclusionsText = implode("\n", $arr);
    }

    $galleryImages = [];
    if (!empty($tour['gallery_images_json'])) {
        $arr = json_decode($tour['gallery_images_json'], true);
        if (is_array($arr)) $galleryImages = $arr;
    }
    $galleryUrlsText = implode("\n", $galleryImages);

    $itinerary = [];
    if (!empty($tour['itinerary_json'])) {
        $arr = json_decode($tour['itinerary_json'], true);
        if (is_array($arr)) $itinerary = $arr;
    }
?>

<div class="admin-card">
  <div class="card-header-row">
    <div>
      <h2><?= ($action === 'edit') ? 'Edit Tour Package: ' . htmlspecialchars($tour['title']) : 'Publish New Tour Package' ?></h2>
      <p style="font-size: 0.85rem; color: var(--admin-text-muted);">Configure all expedition details, multi-image gallery, day-by-day itinerary, and SEO fields.</p>
    </div>
    <a href="/admin/tours.php" class="btn btn-secondary btn-sm">&larr; Back to All Packages</a>
  </div>

  <form method="POST" action="/admin/tours.php" enctype="multipart/form-data" id="tour-package-form">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
    <input type="hidden" name="post_action" value="save">
    <input type="hidden" name="id" value="<?= $tour['id'] ?>">

    <!-- SECTION 1: CORE ITINERARY IDENTITY -->
    <div style="border-bottom: 1px solid var(--admin-card-border); padding-bottom: 1.5rem; margin-bottom: 1.5rem;">
      <h3 style="font-size: 1.05rem; color: var(--admin-gold); margin-bottom: 1rem;">1. Core Expedition Identity &amp; Routing</h3>
      
      <div class="form-grid">
        <div class="form-group full-width">
          <label for="title">Package Title *</label>
          <input type="text" id="title" name="title" class="form-control" value="<?= htmlspecialchars($tour['title']) ?>" required placeholder="e.g. 8-Day Historic North & Lalibela UNESCO Circuit">
        </div>

        <div class="form-group">
          <label for="slug">URL Slug * (Unique web path)</label>
          <input type="text" id="slug" name="slug" class="form-control" value="<?= htmlspecialchars($tour['slug']) ?>" required placeholder="8-day-historic-north-circuit">
        </div>

        <div class="form-group">
          <label for="pillar_id">Expedition Pillar / Master Circuit *</label>
          <select id="pillar_id" name="pillar_id" class="form-control">
            <option value="1" <?= ($tour['pillar_id'] == 1) ? 'selected' : '' ?>>1 - Historic North &amp; Cultural Heritage</option>
            <option value="2" <?= ($tour['pillar_id'] == 2) ? 'selected' : '' ?>>2 - Extreme Adventure &amp; Wilderness Treks</option>
            <option value="3" <?= ($tour['pillar_id'] == 3) ? 'selected' : '' ?>>3 - South Omo Valley Ethnographic Safaris</option>
            <option value="4" <?= ($tour['pillar_id'] == 4) ? 'selected' : '' ?>>4 - Endemic Wildlife &amp; Afro-Alpine Safaris</option>
            <option value="5" <?= ($tour['pillar_id'] == 5) ? 'selected' : '' ?>>5 - Specialist, Layover &amp; City Departures</option>
          </select>
        </div>

        <div class="form-group">
          <label for="category">Category Badge / Subtitle</label>
          <input type="text" id="category" name="category" class="form-control" value="<?= htmlspecialchars($tour['category']) ?>" placeholder="e.g. Cultural Heritage & UNESCO Monoliths">
        </div>

        <div class="form-group">
          <label for="duration">Duration Display String *</label>
          <input type="text" id="duration" name="duration" class="form-control" value="<?= htmlspecialchars($tour['duration']) ?>" required placeholder="e.g. 8 Days / 7 Nights">
        </div>

        <div class="form-group">
          <label for="duration_days">Duration (Days)</label>
          <input type="number" id="duration_days" name="duration_days" class="form-control" value="<?= htmlspecialchars($tour['duration_days']) ?>" min="1" max="60">
        </div>

        <div class="form-group">
          <label for="duration_nights">Duration (Nights)</label>
          <input type="number" id="duration_nights" name="duration_nights" class="form-control" value="<?= htmlspecialchars($tour['duration_nights'] ?? 0) ?>" min="0" max="60">
        </div>

        <div class="form-group full-width">
          <label for="routing">Full Routing Circuit</label>
          <input type="text" id="routing" name="routing" class="form-control" value="<?= htmlspecialchars($tour['routing']) ?>" placeholder="Addis Ababa ➔ Bahir Dar ➔ Gondar ➔ Simien Mountains ➔ Axum ➔ Lalibela">
        </div>

        <div class="form-group">
          <label for="starting_point">Starting Point / Meet Location</label>
          <input type="text" id="starting_point" name="starting_point" class="form-control" value="<?= htmlspecialchars($tour['starting_point'] ?? 'Addis Ababa (Bole International Airport)') ?>">
        </div>

        <div class="form-group">
          <label for="ending_point">Ending Point / Departure Hub</label>
          <input type="text" id="ending_point" name="ending_point" class="form-control" value="<?= htmlspecialchars($tour['ending_point'] ?? 'Addis Ababa (Bole International Airport)') ?>">
        </div>
      </div>
    </div>

    <!-- SECTION 2: TARIFFS & EXPEDITION SPECS -->
    <div style="border-bottom: 1px solid var(--admin-card-border); padding-bottom: 1.5rem; margin-bottom: 1.5rem;">
      <h3 style="font-size: 1.05rem; color: var(--admin-gold); margin-bottom: 1rem;">2. Tariffs, Group Specs &amp; Fitness</h3>

      <div class="form-grid">
        <div class="form-group">
          <label for="price">Baseline Numeric Price (USD)</label>
          <input type="number" step="0.01" id="price" name="price" class="form-control" value="<?= htmlspecialchars($tour['price']) ?>" placeholder="1850.00">
        </div>

        <div class="form-group">
          <label for="price_display">Price Display Headline</label>
          <input type="text" id="price_display" name="price_display" class="form-control" value="<?= htmlspecialchars($tour['price_display'] ?? '') ?>" placeholder="e.g. From $1,850 / person">
        </div>

        <div class="form-group">
          <label for="price_note">Price Note / Basis</label>
          <input type="text" id="price_note" name="price_note" class="form-control" value="<?= htmlspecialchars($tour['price_note'] ?? 'Based on 2 Travelers • Zero Middleman Markups') ?>">
        </div>

        <div class="form-group">
          <label for="fitness_level">Fitness Level</label>
          <input type="text" id="fitness_level" name="fitness_level" class="form-control" value="<?= htmlspecialchars($tour['fitness_level'] ?? 'Moderate') ?>" placeholder="Easy / Moderate / Strenuous">
        </div>

        <div class="form-group">
          <label for="group_type">Group Type</label>
          <input type="text" id="group_type" name="group_type" class="form-control" value="<?= htmlspecialchars($tour['group_type'] ?? 'Private Guided Tour') ?>" placeholder="Private FIT or Small B2B Group">
        </div>

        <div class="form-group">
          <label for="best_time">Best Time to Visit (Season)</label>
          <input type="text" id="best_time" name="best_time" class="form-control" value="<?= htmlspecialchars($tour['best_time'] ?? 'October to May') ?>" placeholder="e.g. October to May (Dry Season)">
        </div>
      </div>
    </div>

    <!-- SECTION 3: VISUAL ASSETS & MULTI-IMAGE GALLERY -->
    <div style="border-bottom: 1px solid var(--admin-card-border); padding-bottom: 1.5rem; margin-bottom: 1.5rem;">
      <h3 style="font-size: 1.05rem; color: var(--admin-gold); margin-bottom: 1rem;">3. Visual Assets &amp; Multi-Image Gallery</h3>

      <div class="form-grid">
        <div class="form-group full-width">
          <label for="hero_image">Hero Cover Image Path or URL *</label>
          <input type="text" id="hero_image" name="hero_image" class="form-control" value="<?= htmlspecialchars($tour['hero_image']) ?>" placeholder="/images/destinations/lalibela-st-george.jpg">
        </div>

        <div class="form-group full-width">
          <label for="hero_image_file">Upload New Hero Cover Image</label>
          <input type="file" id="hero_image_file" name="hero_image_file" class="form-control" accept="image/jpeg,image/png,image/webp">
        </div>

        <!-- Multi-Image Gallery -->
        <div class="form-group full-width" style="background: rgba(0,0,0,0.2); padding: 1.25rem; border-radius: 8px; border: 1px solid var(--admin-card-border);">
          <label style="font-weight: 700; color: #FFFFFF; display: block; margin-bottom: 0.5rem;">
            📸 Multi-Image Gallery (Upload Multiple Images at once)
          </label>
          <p style="font-size: 0.82rem; color: var(--admin-text-muted); margin-bottom: 0.85rem;">
            Select multiple photos from your computer (.jpg, .png, .webp). They will be automatically saved into the expedition photo gallery.
          </p>
          <input type="file" name="gallery_files[]" class="form-control" multiple accept="image/jpeg,image/png,image/webp" style="margin-bottom: 1rem;">

          <label for="gallery_images_urls" style="font-size: 0.85rem; margin-top: 0.5rem;">Existing Gallery Image URLs (1 per line):</label>
          <textarea id="gallery_images_urls" name="gallery_images_urls" class="form-control" rows="4" placeholder="/images/destinations/lalibela-st-george.jpg&#10;/images/destinations/gondar-castles.jpg"><?= htmlspecialchars($galleryUrlsText) ?></textarea>

          <?php if (!empty($galleryImages)): ?>
            <div style="margin-top: 1rem;">
              <span style="font-size: 0.78rem; text-transform: uppercase; color: var(--admin-gold); letter-spacing: 0.5px; display: block; margin-bottom: 0.5rem;">
                Current Gallery Preview (<?= count($galleryImages) ?> photos):
              </span>
              <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <?php foreach ($galleryImages as $gImg): ?>
                  <div style="position: relative; width: 90px; height: 60px; border-radius: 4px; overflow: hidden; border: 1px solid var(--admin-card-border);">
                    <img src="<?= htmlspecialchars($gImg) ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- SECTION 4: CONTENT, HIGHLIGHTS & DESTINATIONS -->
    <div style="border-bottom: 1px solid var(--admin-card-border); padding-bottom: 1.5rem; margin-bottom: 1.5rem;">
      <h3 style="font-size: 1.05rem; color: var(--admin-gold); margin-bottom: 1rem;">4. Expedition Overview, Highlights &amp; Scope</h3>

      <div class="form-grid">
        <div class="form-group full-width">
          <label for="overview">Comprehensive Expedition Overview *</label>
          <textarea id="overview" name="overview" class="form-control" rows="5" required placeholder="Detailed logistical narrative, historical background, and traveler appeal..."><?= htmlspecialchars($tour['overview']) ?></textarea>
        </div>

        <div class="form-group full-width">
          <label for="highlights">Key Highlights (1 highlight per line)</label>
          <textarea id="highlights" name="highlights" class="form-control" rows="4" placeholder="12th-century UNESCO monoliths in Lalibela with exclusive clergy access&#10;Private boat cruise on Lake Tana to isolated painted monasteries&#10;Gentle escarpment trek in Simien Mountains observing Gelada baboons"><?= htmlspecialchars($highlightsText) ?></textarea>
        </div>

        <div class="form-group full-width">
          <label for="destinations">Destinations Visited (Comma-separated)</label>
          <input type="text" id="destinations" name="destinations" class="form-control" value="<?= htmlspecialchars($destinationsText) ?>" placeholder="Addis Ababa, Bahir Dar, Lake Tana, Gondar, Simien Mountains, Lalibela">
        </div>

        <div class="form-group">
          <label for="inclusions">What is Included (1 item per line)</label>
          <textarea id="inclusions" name="inclusions" class="form-control" rows="5" placeholder="All ground transportation in private air-conditioned Toyota 4x4 Land Cruisers&#10;Certified native English-speaking lead historical guide&#10;All accommodation on twin-share / double occupancy"><?= htmlspecialchars($inclusionsText) ?></textarea>
        </div>

        <div class="form-group">
          <label for="exclusions">What is Excluded (1 item per line)</label>
          <textarea id="exclusions" name="exclusions" class="form-control" rows="5" placeholder="Domestic and international flights&#10;Ethiopian entry e-Visa fees&#10;Travel and medical insurance&#10;Discretionary tipping for field crews"><?= htmlspecialchars($exclusionsText) ?></textarea>
        </div>
      </div>
    </div>

    <!-- SECTION 5: DAY-BY-DAY ITINERARY BUILDER -->
    <div style="border-bottom: 1px solid var(--admin-card-border); padding-bottom: 1.5rem; margin-bottom: 1.5rem;">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
        <div>
          <h3 style="font-size: 1.05rem; color: var(--admin-gold);">5. Day-by-Day Detailed Itinerary Builder</h3>
          <p style="font-size: 0.82rem; color: var(--admin-text-muted);">Build daily route stages, site visits, and accommodation arrangements.</p>
        </div>
        <button type="button" id="add-day-btn" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 0.35rem;">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
          <span>Add Itinerary Day</span>
        </button>
      </div>

      <div id="itinerary-days-container" style="display: flex; flex-direction: column; gap: 1rem;">
        <?php if (empty($itinerary)): ?>
          <div class="itin-day-row" style="background: var(--admin-surface); border: 1px solid var(--admin-card-border); padding: 1rem; border-radius: 6px;">
            <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 0.5rem;">
              <span style="font-weight: 700; color: var(--admin-gold); font-size: 0.9rem;">Day:</span>
              <input type="text" name="itin_day[]" value="1" style="width: 60px;" class="form-control">
              <span style="font-weight: 700; color: #FFFFFF; font-size: 0.9rem;">Title:</span>
              <input type="text" name="itin_title[]" class="form-control" style="flex: 1;" placeholder="Arrival in Addis Ababa &amp; Flight to Bahir Dar">
              <button type="button" class="btn btn-danger btn-sm js-remove-day">&times;</button>
            </div>
            <textarea name="itin_desc[]" class="form-control" rows="3" placeholder="Full day description of sites visited, transfers, meals, and overnight lodge..."></textarea>
          </div>
        <?php else: ?>
          <?php foreach ($itinerary as $idx => $dayItem): ?>
            <div class="itin-day-row" style="background: var(--admin-surface); border: 1px solid var(--admin-card-border); padding: 1rem; border-radius: 6px;">
              <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 0.5rem;">
                <span style="font-weight: 700; color: var(--admin-gold); font-size: 0.9rem;">Day:</span>
                <input type="text" name="itin_day[]" value="<?= htmlspecialchars($dayItem['day'] ?? ($idx + 1)) ?>" style="width: 60px;" class="form-control">
                <span style="font-weight: 700; color: #FFFFFF; font-size: 0.9rem;">Title:</span>
                <input type="text" name="itin_title[]" class="form-control" style="flex: 1;" value="<?= htmlspecialchars($dayItem['title'] ?? '') ?>" placeholder="Day Title">
                <button type="button" class="btn btn-danger btn-sm js-remove-day" title="Remove Day">&times;</button>
              </div>
              <textarea name="itin_desc[]" class="form-control" rows="3" placeholder="Day narrative..."><?= htmlspecialchars($dayItem['description'] ?? '') ?></textarea>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- SECTION 6: SEARCH ENGINE OPTIMIZATION (SEO) & PUBLICATION -->
    <div style="margin-bottom: 2rem;">
      <h3 style="font-size: 1.05rem; color: var(--admin-gold); margin-bottom: 1rem;">6. Technical SEO &amp; Publishing Status</h3>

      <div class="form-grid">
        <div class="form-group full-width">
          <label for="seo_title">Custom SEO Page Title (leave blank to auto-generate)</label>
          <input type="text" id="seo_title" name="seo_title" class="form-control" value="<?= htmlspecialchars($tour['seo_title'] ?? '') ?>" placeholder="8-Day Historic North Ethiopia & Lalibela Rock-Hewn Churches Tour">
        </div>

        <div class="form-group full-width">
          <label for="meta_description">Meta Description (150-160 characters for Google)</label>
          <textarea id="meta_description" name="meta_description" class="form-control" rows="2" placeholder="Experience Lalibela monolithic churches, Gondar castles, Lake Tana monasteries, and Simien Mountains with a direct licensed Ethiopian DMC."><?= htmlspecialchars($tour['meta_description'] ?? '') ?></textarea>
        </div>

        <div class="form-group full-width" style="display: flex; gap: 2rem; align-items: center; margin-top: 1rem; background: rgba(0,0,0,0.2); padding: 1rem; border-radius: 6px;">
          <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; color: #FFFFFF; font-weight: 600;">
            <input type="checkbox" name="is_published" value="1" <?= $tour['is_published'] ? 'checked' : '' ?> style="width: 20px; height: 20px;">
            <span>Publish Immediately (Visible to public travelers)</span>
          </label>
          <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; color: #FFFFFF; font-weight: 600;">
            <input type="checkbox" name="featured" value="1" <?= $tour['featured'] ? 'checked' : '' ?> style="width: 20px; height: 20px;">
            <span>Feature as Flagship Expedition</span>
          </label>
        </div>
      </div>
    </div>

    <div style="display: flex; gap: 1.25rem;">
      <button type="submit" class="btn btn-primary" style="padding: 0.85rem 2.5rem; font-size: 1rem;">
        <?= ($action === 'edit') ? 'Update Tour Package' : 'Publish Tour Package' ?>
      </button>
      <a href="/admin/tours.php" class="btn btn-secondary" style="padding: 0.85rem 1.75rem;">Cancel</a>
    </div>
  </form>
</div>

<!-- Dynamic Day Adder Script -->
<script>
document.addEventListener('DOMContentLoaded', () => {
  const container = document.getElementById('itinerary-days-container');
  const addBtn = document.getElementById('add-day-btn');

  if (addBtn && container) {
    addBtn.addEventListener('click', () => {
      const currentRows = container.querySelectorAll('.itin-day-row');
      const nextDay = currentRows.length + 1;
      const row = document.createElement('div');
      row.className = 'itin-day-row';
      row.style.background = 'var(--admin-surface)';
      row.style.border = '1px solid var(--admin-card-border)';
      row.style.padding = '1rem';
      row.style.borderRadius = '6px';
      row.innerHTML = `
        <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 0.5rem;">
          <span style="font-weight: 700; color: var(--admin-gold); font-size: 0.9rem;">Day:</span>
          <input type="text" name="itin_day[]" value="${nextDay}" style="width: 60px;" class="form-control">
          <span style="font-weight: 700; color: #FFFFFF; font-size: 0.9rem;">Title:</span>
          <input type="text" name="itin_title[]" class="form-control" style="flex: 1;" placeholder="Day ${nextDay} Destination & Activities">
          <button type="button" class="btn btn-danger btn-sm js-remove-day" title="Remove Day">&times;</button>
        </div>
        <textarea name="itin_desc[]" class="form-control" rows="3" placeholder="Full day description of sites visited, transfers, meals, and overnight lodge..."></textarea>
      `;
      container.appendChild(row);
      bindRemover(row.querySelector('.js-remove-day'));
    });
  }

  function bindRemover(btn) {
    if (!btn) return;
    btn.addEventListener('click', (e) => {
      const row = e.target.closest('.itin-day-row');
      if (row) row.remove();
    });
  }

  container?.querySelectorAll('.js-remove-day').forEach(btn => bindRemover(btn));
});
</script>

<?php
// LIST VIEW (Default)
else:
    $toursStmt = $pdo->query("SELECT * FROM tours ORDER BY is_published DESC, pillar_id ASC, id ASC");
    $allTours = $toursStmt->fetchAll();
?>

<div class="admin-card">
  <div class="card-header-row">
    <div>
      <h2>All Expedition Tour Packages (<?= count($allTours) ?>)</h2>
      <p style="font-size: 0.85rem; color: var(--admin-text-muted);">Manage itineraries, tariffs, gallery photos, and publication states across all 5 expedition pillars.</p>
    </div>
    <a href="/admin/tours.php?action=create" class="btn btn-primary">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Add New Package</span>
    </a>
  </div>

  <div class="table-responsive">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Tour Package</th>
          <th>Pillar / Category</th>
          <th>Duration</th>
          <th>Price</th>
          <th>Gallery</th>
          <th>Status</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($allTours as $t): 
          $galCount = 0;
          if (!empty($t['gallery_images_json'])) {
              $galArr = json_decode($t['gallery_images_json'], true);
              if (is_array($galArr)) $galCount = count($galArr);
          }
        ?>
          <tr>
            <td>
              <div style="display: flex; align-items: center; gap: 0.75rem;">
                <?php if ($t['hero_image']): ?>
                  <img src="<?= htmlspecialchars($t['hero_image']) ?>" alt="" style="width: 55px; height: 38px; object-fit: cover; border-radius: 4px; border: 1px solid var(--admin-card-border);">
                <?php endif; ?>
                <div>
                  <strong style="color: #FFFFFF; font-size: 0.95rem;"><?= htmlspecialchars($t['title']) ?></strong>
                  <div style="font-size: 0.78rem; color: var(--admin-text-muted);">
                    <a href="/tours/<?= htmlspecialchars($t['slug']) ?>" target="_blank" style="color: var(--admin-gold); text-decoration: none;">/tours/<?= htmlspecialchars($t['slug']) ?> &nearr;</a>
                  </div>
                </div>
              </div>
            </td>
            <td style="font-size: 0.85rem; color: var(--admin-text-muted);">
              <div><?= htmlspecialchars($t['pillar_title']) ?></div>
              <div style="font-size: 0.75rem; color: var(--admin-text-dim);"><?= htmlspecialchars($t['category']) ?></div>
            </td>
            <td>
              <span style="font-weight: 600;"><?= htmlspecialchars($t['duration']) ?></span>
              <div style="font-size: 0.75rem; color: var(--admin-text-dim);"><?= $t['duration_days'] ?> Days / <?= $t['duration_nights'] ?? 0 ?> Nights</div>
            </td>
            <td style="color: var(--admin-gold); font-weight: 700;">
              <?= htmlspecialchars($t['price_display'] ?: 'On Request') ?>
            </td>
            <td>
              <span class="badge badge-dim" title="<?= $galCount ?> gallery photos attached">
                📷 <?= $galCount ?> photos
              </span>
            </td>
            <td>
              <?php if ($t['is_published']): ?>
                <span class="badge badge-green">Published</span>
              <?php else: ?>
                <span class="badge badge-dim">Draft</span>
              <?php endif; ?>
              <?php if ($t['featured']): ?>
                <div style="margin-top: 0.25rem;"><span class="badge badge-gold">Flagship</span></div>
              <?php endif; ?>
            </td>
            <td style="text-align: right; white-space: nowrap;">
              <form method="POST" action="/admin/tours.php" style="display: inline-flex; gap: 0.35rem;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
                <input type="hidden" name="tour_id" value="<?= $t['id'] ?>">

                <button type="submit" name="post_action" value="toggle_publish" class="btn btn-secondary btn-sm" title="Toggle Publish Status">
                  <?= $t['is_published'] ? 'Unpublish' : 'Publish' ?>
                </button>

                <a href="/admin/tours.php?action=edit&id=<?= $t['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>

                <button type="submit" name="post_action" value="delete" class="btn btn-danger btn-sm" data-confirm="Are you sure you want to permanently delete this tour package?" title="Delete tour">
                  Delete
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
endif;
require_once __DIR__ . '/footer.php';
?>
