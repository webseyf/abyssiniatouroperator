<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Blog & Field Dispatch Management
 * Location: public/admin/blog.php
 * ==============================================================================
 */

$activePage = 'blog';
$pageTitle  = 'Blog & Field Dispatch Management';

require_once __DIR__ . '/header.php';
$pdo = get_db();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        set_flash('error', 'Security session expired. Please try again.');
        header('Location: /admin/blog.php');
        exit;
    }

    $postAction = $_POST['post_action'] ?? '';

    // Quick toggle publish
    if ($postAction === 'toggle_publish') {
        $postId = (int)($_POST['post_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE blog_posts SET is_published = CASE WHEN is_published = 1 THEN 0 ELSE 1 END WHERE id = ?");
        $stmt->execute([$postId]);
        set_flash('success', 'Blog article publication status toggled.');
        header('Location: /admin/blog.php');
        exit;
    }

    // Delete post
    if ($postAction === 'delete') {
        $postId = (int)($_POST['post_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM blog_posts WHERE id = ?");
        $stmt->execute([$postId]);
        set_flash('success', 'Article permanently deleted.');
        header('Location: /admin/blog.php');
        exit;
    }

    // Save post (Create or Update)
    if ($postAction === 'save') {
        $postId        = (int)($_POST['id'] ?? 0);
        $title         = trim($_POST['title'] ?? '');
        $slug          = trim($_POST['slug'] ?? '');
        $author        = trim($_POST['author'] ?? 'Dessiew Abunie Dejenie');
        $excerpt       = trim($_POST['excerpt'] ?? '');
        $content       = trim($_POST['content'] ?? '');
        $featuredImage = trim($_POST['featured_image'] ?? '/images/home/hero-lalibela.jpg');
        $metaTitle     = trim($_POST['meta_title'] ?? '');
        $metaDesc      = trim($_POST['meta_description'] ?? '');
        $keywords      = trim($_POST['keywords'] ?? '');
        $isPublished   = isset($_POST['is_published']) ? 1 : 0;

        // Image file upload
        if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $filename = 'blog-' . time() . '-' . mt_rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['image_file']['tmp_name'], $uploadDir . $filename)) {
                    $featuredImage = '/uploads/' . $filename;
                }
            }
        }

        if (empty($title)) {
            set_flash('error', 'Article title is required.');
            header('Location: /admin/blog.php?action=' . ($postId ? 'edit&id=' . $postId : 'create'));
            exit;
        }

        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
        }

        if (empty($metaTitle)) {
            $metaTitle = $title . ' | Abyssinian Tour Operator';
        }

        if ($postId > 0) {
            $stmt = $pdo->prepare("
                UPDATE blog_posts SET
                    title = ?, slug = ?, author = ?, excerpt = ?, content = ?,
                    featured_image = ?, meta_title = ?, meta_description = ?,
                    keywords = ?, is_published = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([
                $title, $slug, $author, $excerpt, $content,
                $featuredImage, $metaTitle, $metaDesc, $keywords,
                $isPublished, $postId
            ]);
            set_flash('success', "Article '{$title}' updated successfully.");
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO blog_posts (
                    title, slug, author, excerpt, content,
                    featured_image, meta_title, meta_description,
                    keywords, is_published, published_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([
                $title, $slug, $author, $excerpt, $content,
                $featuredImage, $metaTitle, $metaDesc,
                $keywords, $isPublished
            ]);
            set_flash('success', "New article '{$title}' published successfully.");
        }

        header('Location: /admin/blog.php');
        exit;
    }
}

// CREATE / EDIT VIEW
if ($action === 'create' || $action === 'edit'):
    $post = [
        'id' => 0,
        'title' => '',
        'slug' => '',
        'author' => 'Dessiew Abunie Dejenie',
        'excerpt' => '',
        'content' => '',
        'featured_image' => '/images/home/hero-lalibela.jpg',
        'meta_title' => '',
        'meta_description' => '',
        'keywords' => '',
        'is_published' => 1
    ];

    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ?");
        $stmt->execute([$id]);
        $fetched = $stmt->fetch();
        if ($fetched) {
            $post = $fetched;
        } else {
            set_flash('error', 'Blog post not found.');
            header('Location: /admin/blog.php');
            exit;
        }
    }
?>

<div class="admin-card">
  <div class="card-header-row">
    <h2><?= ($action === 'edit') ? 'Edit Field Dispatch Article' : 'Write New Field Dispatch Article' ?></h2>
    <a href="/admin/blog.php" class="btn btn-secondary btn-sm">&larr; Back to Articles</a>
  </div>

  <form method="POST" action="/admin/blog.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
    <input type="hidden" name="post_action" value="save">
    <input type="hidden" name="id" value="<?= $post['id'] ?>">

    <div class="form-grid">
      <div class="form-group full-width">
        <label for="title">Article Title *</label>
        <input type="text" id="title" name="title" class="form-control" value="<?= htmlspecialchars($post['title']) ?>" required placeholder="e.g. Navigating Danakil Depression: Extreme Desert Logistics & Safety">
      </div>

      <div class="form-group">
        <label for="slug">URL Slug *</label>
        <input type="text" id="slug" name="slug" class="form-control" value="<?= htmlspecialchars($post['slug']) ?>" required placeholder="danakil-extreme-desert-logistics">
      </div>

      <div class="form-group">
        <label for="author">Author / Dispatch Lead</label>
        <input type="text" id="author" name="author" class="form-control" value="<?= htmlspecialchars($post['author']) ?>">
      </div>

      <div class="form-group full-width">
        <label for="excerpt">Short Summary / Excerpt</label>
        <textarea id="excerpt" name="excerpt" class="form-control" rows="2" placeholder="Brief 1-2 sentence executive summary for social and listing cards..."><?= htmlspecialchars($post['excerpt']) ?></textarea>
      </div>

      <div class="form-group full-width">
        <label for="content">Article Body Content (HTML supported) *</label>
        <textarea id="content" name="content" class="form-control" rows="12" required placeholder="Write your full expedition insight or article content here. Use <p>, <h3>, <ul>, etc."><?= htmlspecialchars($post['content']) ?></textarea>
      </div>

      <div class="form-group full-width">
        <label for="featured_image">Featured Image Path or URL</label>
        <input type="text" id="featured_image" name="featured_image" class="form-control" value="<?= htmlspecialchars($post['featured_image']) ?>" placeholder="/images/destinations/danakil-dallol.jpg">
      </div>

      <div class="form-group full-width">
        <label for="image_file">Or Upload Image File</label>
        <input type="file" id="image_file" name="image_file" class="form-control" accept="image/jpeg,image/png,image/webp">
      </div>

      <!-- SEO Meta Fields -->
      <div class="form-group full-width" style="margin-top: 1rem; border-top: 1px solid var(--admin-card-border); padding-top: 1.5rem;">
        <h3 style="font-size: 1rem; color: var(--admin-gold); margin-bottom: 1rem;">Targeted Search Engine Optimization (SEO)</h3>
      </div>

      <div class="form-group full-width">
        <label for="meta_title">Custom Meta Title</label>
        <input type="text" id="meta_title" name="meta_title" class="form-control" value="<?= htmlspecialchars($post['meta_title']) ?>" placeholder="Leave blank to use Article Title | Abyssinian Tour Operator">
      </div>

      <div class="form-group full-width">
        <label for="meta_description">Meta Description</label>
        <textarea id="meta_description" name="meta_description" class="form-control" rows="2" placeholder="Search snippet description under 160 characters..."><?= htmlspecialchars($post['meta_description']) ?></textarea>
      </div>

      <div class="form-group full-width">
        <label for="keywords">Target Focus Keywords (comma-separated)</label>
        <input type="text" id="keywords" name="keywords" class="form-control" value="<?= htmlspecialchars($post['keywords']) ?>" placeholder="Danakil tours, Erta Ale volcano trek, Ethiopia expedition">
      </div>

      <div class="form-group full-width">
        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; color: #FFFFFF;">
          <input type="checkbox" name="is_published" value="1" <?= $post['is_published'] ? 'checked' : '' ?> style="width: 18px; height: 18px;">
          <span>Publish immediately to public website</span>
        </label>
      </div>
    </div>

    <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
      <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem;">
        <?= ($action === 'edit') ? 'Update Article' : 'Publish Article' ?>
      </button>
      <a href="/admin/blog.php" class="btn btn-secondary" style="padding: 0.75rem 1.5rem;">Cancel</a>
    </div>
  </form>
</div>

<?php
// LIST VIEW
else:
    $postsStmt = $pdo->query("SELECT * FROM blog_posts ORDER BY id DESC");
    $allPosts = $postsStmt->fetchAll();
?>

<div class="admin-card">
  <div class="card-header-row">
    <h2>All Field Dispatch Articles (<?= count($allPosts) ?>)</h2>
    <a href="/admin/blog.php?action=create" class="btn btn-primary">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Write New Article</span>
    </a>
  </div>

  <div class="table-responsive">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Article</th>
          <th>Author</th>
          <th>Keywords</th>
          <th>Published Date</th>
          <th>Status</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($allPosts)): ?>
          <tr>
            <td colspan="6" style="text-align: center; color: var(--admin-text-dim); padding: 2.5rem;">No blog posts created yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($allPosts as $p): ?>
            <tr>
              <td>
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                  <?php if ($p['featured_image']): ?>
                    <img src="<?= htmlspecialchars($p['featured_image']) ?>" alt="" style="width: 50px; height: 35px; object-fit: cover; border-radius: 4px; border: 1px solid var(--admin-card-border);">
                  <?php endif; ?>
                  <div>
                    <strong style="color: #FFFFFF; font-size: 0.95rem;"><?= htmlspecialchars($p['title']) ?></strong>
                    <div style="font-size: 0.78rem; color: var(--admin-text-muted);">/blog/<?= htmlspecialchars($p['slug']) ?></div>
                  </div>
                </div>
              </td>
              <td style="font-size: 0.85rem; color: var(--admin-text-muted);">
                <?= htmlspecialchars($p['author']) ?>
              </td>
              <td style="font-size: 0.8rem; color: var(--admin-text-dim); max-width: 180px;">
                <?= htmlspecialchars($p['keywords'] ?: '—') ?>
              </td>
              <td style="font-size: 0.8rem; color: var(--admin-text-dim);">
                <?= date('M d, Y', strtotime($p['published_at'])) ?>
              </td>
              <td>
                <?php if ($p['is_published']): ?>
                  <span class="badge badge-green">Published</span>
                <?php else: ?>
                  <span class="badge badge-dim">Draft</span>
                <?php endif; ?>
              </td>
              <td style="text-align: right; white-space: nowrap;">
                <form method="POST" action="/admin/blog.php" style="display: inline-flex; gap: 0.35rem;">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
                  <input type="hidden" name="post_id" value="<?= $p['id'] ?>">

                  <button type="submit" name="post_action" value="toggle_publish" class="btn btn-secondary btn-sm" title="Toggle Publish Status">
                    <?= $p['is_published'] ? 'Unpublish' : 'Publish' ?>
                  </button>

                  <a href="/admin/blog.php?action=edit&id=<?= $p['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>

                  <button type="submit" name="post_action" value="delete" class="btn btn-danger btn-sm" data-confirm="Are you sure you want to delete this article?" title="Delete article">
                    Delete
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
endif;
require_once __DIR__ . '/footer.php';
?>

