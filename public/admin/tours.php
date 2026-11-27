<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Tour Packages Management
 * Location: public/admin/tours.php
 * ==============================================================================
 */

$activePage = 'tours';
$pageTitle  = 'Tour Packages Management';

require_once __DIR__ . '/header.php';
$pdo = get_db();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Handle POST actions (Save, Delete, Toggle Publish)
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
        set_flash('success', 'Tour package deleted successfully.');
        header('Location: /admin/tours.php');
        exit;
    }

    // Save tour (Create or Update)
    if ($postAction === 'save') {
        $tourId        = (int)($_POST['id'] ?? 0);
        $title         = trim($_POST['title'] ?? '');
        $slug          = trim($_POST['slug'] ?? '');
        $pillarId      = (int)($_POST['pillar_id'] ?? 1);
        $pillarTitle   = trim($_POST['pillar_title'] ?? '');
        $category      = trim($_POST['category'] ?? '');
        $duration      = trim($_POST['duration'] ?? '');
        $durationDays  = (int)($_POST['duration_days'] ?? 1);
        $routing       = trim($_POST['routing'] ?? '');
        $price         = (float)($_POST['price'] ?? 0);
        $priceDisplay  = trim($_POST['price_display'] ?? '');
        $fitnessLevel  = trim($_POST['fitness_level'] ?? 'Moderate');
        $groupType     = trim($_POST['group_type'] ?? 'Private Guided Tour');
        $bestTime      = trim($_POST['best_time'] ?? 'October – April');
        $heroImage     = trim($_POST['hero_image'] ?? '/images/home/hero-lalibela.jpg');
        $overview      = trim($_POST['overview'] ?? '');
        $isPublished   = isset($_POST['is_published']) ? 1 : 0;
        $featured      = isset($_POST['featured']) ? 1 : 0;

        // Highlights list
        $highlightsRaw = trim($_POST['highlights'] ?? '');
        $highlightsArr = array_filter(array_map('trim', explode("\n", $highlightsRaw)));
        $highlightsJson = json_encode(array_values($highlightsArr));

        // File upload handling for image
        if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $filename = 'tour-' . time() . '-' . mt_rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['image_file']['tmp_name'], $uploadDir . $filename)) {
                    $heroImage = '/uploads/' . $filename;
                }
            }
        }

        // Validate slug
        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
        }

        if (empty($title)) {
            set_flash('error', 'Tour title cannot be empty.');
            header('Location: /admin/tours.php?action=' . ($tourId ? 'edit&id=' . $tourId : 'create'));
            exit;
        }

        if ($tourId > 0) {
            // Update
            $stmt = $pdo->prepare("
                UPDATE tours SET
                    title = ?, slug = ?, pillar_id = ?, pillar_title = ?, category = ?,
                    duration = ?, duration_days = ?, routing = ?, price = ?, price_display = ?,
                    fitness_level = ?, group_type = ?, best_time = ?, hero_image = ?,
                    card_image = ?, overview = ?, highlights_json = ?, is_published = ?,
                    featured = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([
                $title, $slug, $pillarId, $pillarTitle, $category,
                $duration, $durationDays, $routing, $price, $priceDisplay,
                $fitnessLevel, $groupType, $bestTime, $heroImage,
                $heroImage, $overview, $highlightsJson, $isPublished,
                $featured, $tourId
            ]);
            set_flash('success', "Tour package '{$title}' updated successfully.");
        } else {
            // Insert
            $stmt = $pdo->prepare("
                INSERT INTO tours (
                    title, slug, pillar_id, pillar_title, category,
                    duration, duration_days, routing, price, price_display,
                    fitness_level, group_type, best_time, hero_image,
                    card_image, overview, highlights_json, is_published, featured
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $title, $slug, $pillarId, $pillarTitle, $category,
                $duration, $durationDays, $routing, $price, $priceDisplay,
                $fitnessLevel, $groupType, $bestTime, $heroImage,
                $heroImage, $overview, $highlightsJson, $isPublished, $featured
            ]);
            set_flash('success', "New tour package '{$title}' created successfully.");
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
        'pillar_id' => 1,
        'pillar_title' => 'Historic North & Cultural Heritage',
        'category' => 'Cultural Heritage & UNESCO Monoliths',
        'duration' => '8 Days / 7 Nights',
        'duration_days' => 8,
        'routing' => 'Addis Ababa ➔ Bahir Dar ➔ Gondar ➔ Lalibela',
        'price' => 1500,
        'price_display' => 'From $1,500 / person',
        'fitness_level' => 'Moderate',
        'group_type' => 'Private Guided Tour',
        'best_time' => 'October – April',
        'hero_image' => '/images/destinations/lalibela-st-george.jpg',
        'overview' => '',
        'highlights_json' => '[]',
        'is_published' => 1,
        'featured' => 0
    ];

    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM tours WHERE id = ?");
        $stmt->execute([$id]);
        $fetched = $stmt->fetch();
        if ($fetched) {
            $tour = $fetched;
        } else {
            set_flash('error', 'Tour package not found.');
            header('Location: /admin/tours.php');
            exit;
        }
    }

    $highlightsText = '';
    if (!empty($tour['highlights_json'])) {
        $hlList = json_decode($tour['highlights_json'], true);
        if (is_array($hlList)) {
            $highlightsText = implode("\n", $hlList);
        }
    }
?>

<div class="admin-card">
  <div class="card-header-row">
    <h2><?= ($action === 'edit') ? 'Edit Tour Package' : 'Create New Tour Package' ?></h2>
    <a href="/admin/tours.php" class="btn btn-secondary btn-sm">&larr; Back to All Tours</a>
  </div>

  <form method="POST" action="/admin/tours.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
    <input type="hidden" name="post_action" value="save">
    <input type="hidden" name="id" value="<?= $tour['id'] ?>">

    <div class="form-grid">
      <div class="form-group full-width">
        <label for="title">Tour Title *</label>
        <input type="text" id="title" name="title" class="form-control" value="<?= htmlspecialchars($tour['title']) ?>" required placeholder="e.g. 8-Day Historic North & Lalibela UNESCO Circuit">
      </div>

      <div class="form-group">
        <label for="slug">URL Slug *</label>
        <input type="text" id="slug" name="slug" class="form-control" value="<?= htmlspecialchars($tour['slug']) ?>" required placeholder="8-day-historic-north-circuit">
      </div>

      <div class="form-group">
        <label for="category">Category / Pillar Subtitle</label>
        <input type="text" id="category" name="category" class="form-control" value="<?= htmlspecialchars($tour['category']) ?>" placeholder="e.g. Cultural Heritage & UNESCO Monoliths">
      </div>

      <div class="form-group">
        <label for="pillar_id">Expedition Pillar</label>
        <select id="pillar_id" name="pillar_id" class="form-control">
          <option value="1" <?= ($tour['pillar_id'] == 1) ? 'selected' : '' ?>>1 - Historic North & Cultural Heritage</option>
          <option value="2" <?= ($tour['pillar_id'] == 2) ? 'selected' : '' ?>>2 - Extreme Adventure & Wilderness Treks</option>
          <option value="3" <?= ($tour['pillar_id'] == 3) ? 'selected' : '' ?>>3 - South Omo Valley Ethnographic Safaris</option>
          <option value="4" <?= ($tour['pillar_id'] == 4) ? 'selected' : '' ?>>4 - Endemic Wildlife & Afro-Alpine Safaris</option>
          <option value="5" <?= ($tour['pillar_id'] == 5) ? 'selected' : '' ?>>5 - Specialist, Layover & City Departures</option>
        </select>
      </div>

      <div class="form-group">
        <label for="duration">Duration Display *</label>
        <input type="text" id="duration" name="duration" class="form-control" value="<?= htmlspecialchars($tour['duration']) ?>" placeholder="e.g. 8 Days / 7 Nights">
      </div>

      <div class="form-group">
        <label for="duration_days">Duration (Days)</label>
        <input type="number" id="duration_days" name="duration_days" class="form-control" value="<?= htmlspecialchars($tour['duration_days']) ?>" min="1" max="60">
      </div>

      <div class="form-group">
        <label for="price_display">Price Display (Optional)</label>
        <input type="text" id="price_display" name="price_display" class="form-control" value="<?= htmlspecialchars($tour['price_display'] ?? '') ?>" placeholder="e.g. From $1,850 / person">
      </div>

      <div class="form-group">
        <label for="fitness_level">Fitness Level</label>
        <input type="text" id="fitness_level" name="fitness_level" class="form-control" value="<?= htmlspecialchars($tour['fitness_level'] ?? 'Moderate') ?>" placeholder="Easy / Moderate / Strenuous">
      </div>

      <div class="form-group">
        <label for="best_time">Best Time to Visit</label>
        <input type="text" id="best_time" name="best_time" class="form-control" value="<?= htmlspecialchars($tour['best_time'] ?? 'October – April') ?>" placeholder="e.g. October – April">
      </div>

      <div class="form-group full-width">
        <label for="routing">Routing Path</label>
        <input type="text" id="routing" name="routing" class="form-control" value="<?= htmlspecialchars($tour['routing']) ?>" placeholder="Addis Ababa ➔ Bahir Dar ➔ Gondar ➔ Simien ➔ Lalibela">
      </div>

      <div class="form-group full-width">
        <label for="hero_image">Hero Image Path or URL</label>
        <input type="text" id="hero_image" name="hero_image" class="form-control" value="<?= htmlspecialchars($tour['hero_image']) ?>" placeholder="/images/destinations/lalibela-st-george.jpg">
      </div>

      <div class="form-group full-width">
        <label for="image_file">Or Upload New Image File (.jpg, .png, .webp)</label>
        <input type="file" id="image_file" name="image_file" class="form-control" accept="image/jpeg,image/png,image/webp">
      </div>

      <div class="form-group full-width">
        <label for="overview">Expedition Overview</label>
        <textarea id="overview" name="overview" class="form-control" rows="5" placeholder="Detailed description of the itinerary and logistics..."><?= htmlspecialchars($tour['overview']) ?></textarea>
      </div>

      <div class="form-group full-width">
        <label for="highlights">Key Highlights (1 per line)</label>
        <textarea id="highlights" name="highlights" class="form-control" rows="4" placeholder="12th-century UNESCO monoliths in Lalibela&#10;Private boat cruise on Lake Tana&#10;Gelada baboon viewing in Simien"><?= htmlspecialchars($highlightsText) ?></textarea>
      </div>

      <div class="form-group" style="display: flex; flex-direction: row; gap: 1.5rem; align-items: center; margin-top: 1rem;">
        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; color: #FFFFFF;">
          <input type="checkbox" name="is_published" value="1" <?= $tour['is_published'] ? 'checked' : '' ?> style="width: 18px; height: 18px;">
          <span>Published (Visible to public)</span>
        </label>
        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; color: #FFFFFF;">
          <input type="checkbox" name="featured" value="1" <?= $tour['featured'] ? 'checked' : '' ?> style="width: 18px; height: 18px;">
          <span>Featured Flagship Itinerary</span>
        </label>
      </div>
    </div>

    <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
      <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem;">
        <?= ($action === 'edit') ? 'Update Tour Package' : 'Create Tour Package' ?>
      </button>
      <a href="/admin/tours.php" class="btn btn-secondary" style="padding: 0.75rem 1.5rem;">Cancel</a>
    </div>
  </form>
</div>

<?php
// LIST VIEW (Default)
else:
    $toursStmt = $pdo->query("SELECT * FROM tours ORDER BY is_published DESC, id ASC");
    $allTours = $toursStmt->fetchAll();
?>

<div class="admin-card">
  <div class="card-header-row">
    <h2>All Tour Packages (<?= count($allTours) ?>)</h2>
    <a href="/admin/tours.php?action=create" class="btn btn-primary">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Add New Package</span>
    </a>
  </div>

  <div class="table-responsive">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Tour</th>
          <th>Category</th>
          <th>Duration</th>
          <th>Price</th>
          <th>Status</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($allTours as $t): ?>
          <tr>
            <td>
              <div style="display: flex; align-items: center; gap: 0.75rem;">
                <?php if ($t['hero_image']): ?>
                  <img src="<?= htmlspecialchars($t['hero_image']) ?>" alt="" style="width: 50px; height: 35px; object-fit: cover; border-radius: 4px; border: 1px solid var(--admin-card-border);">
                <?php endif; ?>
                <div>
                  <strong style="color: #FFFFFF; font-size: 0.95rem;"><?= htmlspecialchars($t['title']) ?></strong>
                  <div style="font-size: 0.78rem; color: var(--admin-text-muted);">/tours/<?= htmlspecialchars($t['slug']) ?></div>
                </div>
              </div>
            </td>
            <td style="font-size: 0.85rem; color: var(--admin-text-muted);">
              <?= htmlspecialchars($t['category'] ?: $t['pillar_title']) ?>
            </td>
            <td><?= htmlspecialchars($t['duration']) ?></td>
            <td style="color: var(--admin-gold); font-weight: 600;"><?= htmlspecialchars($t['price_display'] ?: 'On Request') ?></td>
            <td>
              <?php if ($t['is_published']): ?>
                <span class="badge badge-green">Published</span>
              <?php else: ?>
                <span class="badge badge-dim">Draft</span>
              <?php endif; ?>
              <?php if ($t['featured']): ?>
                <span class="badge badge-gold">Flagship</span>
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

                <button type="submit" name="post_action" value="delete" class="btn btn-danger btn-sm" data-confirm="Are you sure you want to delete this tour package?" title="Delete tour">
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

