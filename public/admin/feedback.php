<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Feedback & Testimonials Moderation
 * Location: public/admin/feedback.php
 * ==============================================================================
 */

$activePage = 'feedback';
$pageTitle  = 'Feedback & Testimonials Moderation';

require_once __DIR__ . '/header.php';
$pdo = get_db();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (verify_csrf_token($csrf)) {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);

        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE feedback_testimonials SET is_approved = 1, approved_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$id]);
            set_flash('success', "Review #$id approved and published publicly.");
        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("UPDATE feedback_testimonials SET is_approved = 0 WHERE id = ?");
            $stmt->execute([$id]);
            set_flash('success', "Review #$id unapproved / hidden from public.");
        } elseif ($action === 'toggle_featured') {
            $stmt = $pdo->prepare("UPDATE feedback_testimonials SET is_featured = CASE WHEN is_featured = 1 THEN 0 ELSE 1 END WHERE id = ?");
            $stmt->execute([$id]);
            set_flash('success', "Review #$id featured status updated.");
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM feedback_testimonials WHERE id = ?");
            $stmt->execute([$id]);
            set_flash('success', "Review #$id permanently deleted.");
        }
    }
    header('Location: /admin/feedback.php' . (!empty($_GET['tab']) ? '?tab=' . urlencode($_GET['tab']) : ''));
    exit;
}

// Filter tabs
$tab = $_GET['tab'] ?? 'all';
$whereClause = '1=1';
if ($tab === 'pending') {
    $whereClause = 'is_approved = 0';
} elseif ($tab === 'approved') {
    $whereClause = 'is_approved = 1';
} elseif ($tab === 'featured') {
    $whereClause = 'is_featured = 1';
}

$stmt = $pdo->query("SELECT * FROM feedback_testimonials WHERE $whereClause ORDER BY is_featured DESC, id DESC");
$reviews = $stmt->fetchAll();

// Counts
$countAll = (int)$pdo->query("SELECT COUNT(*) FROM feedback_testimonials")->fetchColumn();
$countPending = (int)$pdo->query("SELECT COUNT(*) FROM feedback_testimonials WHERE is_approved = 0")->fetchColumn();
$countApproved = (int)$pdo->query("SELECT COUNT(*) FROM feedback_testimonials WHERE is_approved = 1")->fetchColumn();
?>

<!-- Tab Navigation -->
<div style="display: flex; gap: 0.5rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
  <a href="/admin/feedback.php?tab=all" class="btn <?= ($tab === 'all') ? 'btn-primary' : 'btn-secondary' ?>">
    All Submissions (<?= $countAll ?>)
  </a>
  <a href="/admin/feedback.php?tab=pending" class="btn <?= ($tab === 'pending') ? 'btn-primary' : 'btn-secondary' ?>">
    Pending Moderation (<?= $countPending ?>)
  </a>
  <a href="/admin/feedback.php?tab=approved" class="btn <?= ($tab === 'approved') ? 'btn-primary' : 'btn-secondary' ?>">
    Public Testimonials (<?= $countApproved ?>)
  </a>
</div>

<div class="admin-card">
  <div class="card-header-row">
    <h2>Traveler Reviews (<?= count($reviews) ?>)</h2>
    <div style="font-size: 0.85rem; color: var(--admin-text-muted);">
      ⭐ Note: 4-5 star reviews are auto-approved for public display, while 1-3 star reviews await manual approval.
    </div>
  </div>

  <div class="table-responsive">
    <table class="admin-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Reviewer</th>
          <th>Rating</th>
          <th>Trip Taken</th>
          <th style="min-width: 280px;">Review Content</th>
          <th>Status</th>
          <th>Submitted</th>
          <th style="text-align: right;">Moderation Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($reviews)): ?>
          <tr>
            <td colspan="8" style="text-align: center; color: var(--admin-text-dim); padding: 2.5rem;">
              No reviews found in this view.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($reviews as $r): ?>
            <tr>
              <td>#<?= $r['id'] ?></td>
              <td>
                <strong><?= htmlspecialchars($r['author_name']) ?></strong>
                <?php if ($r['author_email']): ?>
                  <div style="font-size: 0.78rem; color: var(--admin-text-muted);"><?= htmlspecialchars($r['author_email']) ?></div>
                <?php endif; ?>
                <div style="font-size: 0.75rem; color: var(--admin-text-dim);"><?= htmlspecialchars($r['author_location'] ?: 'Global') ?></div>
              </td>
              <td>
                <span style="color: var(--admin-gold); font-size: 0.95rem; letter-spacing: 1px;">
                  <?= str_repeat('★', (int)$r['rating']) ?>
                </span>
                <span style="font-size: 0.8rem; color: var(--admin-text-muted);">(<?= $r['rating'] ?>/5)</span>
              </td>
              <td style="max-width: 180px; font-size: 0.85rem;">
                <?= htmlspecialchars($r['trip_taken'] ?: 'General Tour') ?>
              </td>
              <td style="font-size: 0.88rem; line-height: 1.4;">
                <blockquote style="background: rgba(255,255,255,0.03); padding: 0.6rem 0.8rem; border-left: 3px solid var(--admin-gold); border-radius: 4px;">
                  <?= nl2br(htmlspecialchars($r['message'])) ?>
                </blockquote>
              </td>
              <td>
                <?php if ($r['is_approved']): ?>
                  <span class="badge badge-green">Public</span>
                <?php else: ?>
                  <span class="badge badge-gold">Pending</span>
                <?php endif; ?>
                <?php if ($r['is_featured']): ?>
                  <div style="margin-top: 0.35rem;"><span class="badge badge-gold">Featured</span></div>
                <?php endif; ?>
              </td>
              <td style="font-size: 0.8rem; color: var(--admin-text-dim); white-space: nowrap;">
                <?= date('M d, Y', strtotime($r['created_at'])) ?>
              </td>
              <td style="text-align: right; white-space: nowrap;">
                <form method="POST" action="/admin/feedback.php" style="display: inline-flex; gap: 0.35rem;">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= $r['id'] ?>">

                  <?php if (!$r['is_approved']): ?>
                    <button type="submit" name="action" value="approve" class="btn btn-green btn-sm" title="Approve & Publish">Approve</button>
                  <?php else: ?>
                    <button type="submit" name="action" value="reject" class="btn btn-secondary btn-sm" title="Unpublish / Hide">Unpublish</button>
                  <?php endif; ?>

                  <button type="submit" name="action" value="toggle_featured" class="btn btn-secondary btn-sm" title="Toggle Featured on homepage/top">
                    <?= $r['is_featured'] ? 'Unfeature' : 'Feature' ?>
                  </button>

                  <button type="submit" name="action" value="delete" class="btn btn-danger btn-sm" data-confirm="Are you sure you want to permanently delete this review?" title="Delete permanently">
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

<?php require_once __DIR__ . '/footer.php'; ?>

