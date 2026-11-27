<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Master Admin Dashboard Overview
 * Location: public/admin/index.php
 * ==============================================================================
 */

$activePage = 'dashboard';
$pageTitle  = 'Operations Dashboard';

require_once __DIR__ . '/header.php';
$pdo = get_db();

// Handle quick actions from dashboard (Approve / Reject review)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (verify_csrf_token($csrf)) {
        if ($action === 'approve_review') {
            $reviewId = (int)($_POST['review_id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE feedback_testimonials SET is_approved = 1, approved_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$reviewId]);
            set_flash('success', 'Review #' . $reviewId . ' successfully approved for public display.');
            header('Location: /admin/index.php');
            exit;
        } elseif ($action === 'reject_review') {
            $reviewId = (int)($_POST['review_id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE feedback_testimonials SET is_approved = 0 WHERE id = ?");
            $stmt->execute([$reviewId]);
            set_flash('success', 'Review #' . $reviewId . ' has been unpublished.');
            header('Location: /admin/index.php');
            exit;
        }
    }
}

// Fetch metrics
$totalTours = (int)$pdo->query("SELECT COUNT(*) FROM tours")->fetchColumn();
$publishedTours = (int)$pdo->query("SELECT COUNT(*) FROM tours WHERE is_published = 1")->fetchColumn();

$totalBlog = (int)$pdo->query("SELECT COUNT(*) FROM blog_posts")->fetchColumn();
$publishedBlog = (int)$pdo->query("SELECT COUNT(*) FROM blog_posts WHERE is_published = 1")->fetchColumn();

$totalReviews = (int)$pdo->query("SELECT COUNT(*) FROM feedback_testimonials")->fetchColumn();
$pendingReviews = (int)$pdo->query("SELECT COUNT(*) FROM feedback_testimonials WHERE is_approved = 0")->fetchColumn();

$avgRating = $pdo->query("SELECT AVG(rating) FROM feedback_testimonials WHERE is_approved = 1")->fetchColumn();
$avgRatingFormatted = $avgRating ? number_format((float)$avgRating, 1) : '5.0';

// Fetch recent 5 reviews
$recentReviewsStmt = $pdo->query("
    SELECT id, author_name, author_location, trip_taken, rating, message, is_approved, created_at 
    FROM feedback_testimonials 
    ORDER BY id DESC 
    LIMIT 6
");
$recentReviews = $recentReviewsStmt->fetchAll();
?>

<!-- Metric Stat Cards -->
<div class="stat-cards-grid">
  <div class="stat-card">
    <div class="stat-icon gold">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
    </div>
    <div class="stat-info">
      <h3>Tour Packages</h3>
      <div class="stat-number"><?= $publishedTours ?> <span style="font-size: 0.9rem; font-weight: normal; color: var(--admin-text-muted);">/ <?= $totalTours ?></span></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon green">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
    </div>
    <div class="stat-info">
      <h3>Customer Rating</h3>
      <div class="stat-number"><?= $avgRatingFormatted ?> <span style="font-size: 0.9rem; font-weight: normal; color: var(--admin-gold);">★</span></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon <?= ($pendingReviews > 0) ? 'red' : 'blue' ?>">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
    </div>
    <div class="stat-info">
      <h3>Pending Feedback</h3>
      <div class="stat-number"><?= $pendingReviews ?> <span style="font-size: 0.9rem; font-weight: normal; color: var(--admin-text-muted);">awaiting</span></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon blue">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
    </div>
    <div class="stat-info">
      <h3>Blog Articles</h3>
      <div class="stat-number"><?= $publishedBlog ?> <span style="font-size: 0.9rem; font-weight: normal; color: var(--admin-text-muted);">published</span></div>
    </div>
  </div>
</div>

<!-- Quick Action Shortcuts -->
<div class="admin-card" style="margin-bottom: 2rem;">
  <div class="card-header-row">
    <h2>Direct Management Quick Actions</h2>
  </div>
  <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
    <a href="/admin/tours.php?action=create" class="btn btn-primary">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Create Tour Package</span>
    </a>
    <a href="/admin/blog.php?action=create" class="btn btn-secondary">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Write Blog Article</span>
    </a>
    <a href="/admin/feedback.php" class="btn btn-secondary">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
      <span>Moderate Feedback (<?= $pendingReviews ?>)</span>
    </a>
    <a href="/admin/settings.php" class="btn btn-secondary">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
      <span>Edit Site Settings</span>
    </a>
  </div>
</div>

<!-- Recent Feedback Submissions -->
<div class="admin-card">
  <div class="card-header-row">
    <h2>Recent Traveler Feedback &amp; Reviews</h2>
    <a href="/admin/feedback.php" class="btn btn-secondary btn-sm">View All (<?= $totalReviews ?>)</a>
  </div>

  <div class="table-responsive">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Reviewer</th>
          <th>Rating</th>
          <th>Itinerary / Scope</th>
          <th>Excerpt</th>
          <th>Status</th>
          <th>Date</th>
          <th style="text-align: right;">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($recentReviews)): ?>
          <tr>
            <td colspan="7" style="text-align: center; color: var(--admin-text-dim); padding: 2rem;">No feedback submissions recorded yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($recentReviews as $rev): ?>
            <tr>
              <td>
                <strong><?= htmlspecialchars($rev['author_name']) ?></strong>
                <div style="font-size: 0.78rem; color: var(--admin-text-muted);"><?= htmlspecialchars($rev['author_location']) ?></div>
              </td>
              <td>
                <span style="color: var(--admin-gold); font-weight: bold; letter-spacing: 1px;">
                  <?= str_repeat('★', (int)$rev['rating']) ?>
                </span>
                <span style="font-size: 0.8rem; color: var(--admin-text-dim);">(<?= $rev['rating'] ?>/5)</span>
              </td>
              <td style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                <?= htmlspecialchars($rev['trip_taken']) ?>
              </td>
              <td style="max-width: 280px; font-size: 0.85rem; color: var(--admin-text-muted);">
                <?= htmlspecialchars(mb_strimwidth($rev['message'], 0, 75, '...')) ?>
              </td>
              <td>
                <?php if ($rev['is_approved']): ?>
                  <span class="badge badge-green">Public</span>
                <?php else: ?>
                  <span class="badge badge-gold">Pending</span>
                <?php endif; ?>
              </td>
              <td style="font-size: 0.8rem; color: var(--admin-text-dim);">
                <?= date('M d, Y', strtotime($rev['created_at'])) ?>
              </td>
              <td style="text-align: right; white-space: nowrap;">
                <form method="POST" action="/admin/index.php" style="display: inline-block;">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
                  <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                  <?php if (!$rev['is_approved']): ?>
                    <input type="hidden" name="action" value="approve_review">
                    <button type="submit" class="btn btn-green btn-sm" title="Approve for public testimonial display">Approve</button>
                  <?php else: ?>
                    <input type="hidden" name="action" value="reject_review">
                    <button type="submit" class="btn btn-secondary btn-sm" title="Unpublish review">Unpublish</button>
                  <?php endif; ?>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

