<?php
require_once __DIR__ . '/_init.php';
require_admin();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);
        $action = (string)($_POST['action'] ?? '');
        $reviewId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($reviewId === false || !$reviewId) {
            throw new InvalidArgumentException('Choose a valid review.');
        }
        $exists = db()->prepare('SELECT id FROM product_reviews WHERE id=?');
        $exists->execute([$reviewId]);
        if (!$exists->fetch()) {
            throw new InvalidArgumentException('Review not found.');
        }
        if ($action === 'approve') {
            db()->prepare("UPDATE product_reviews SET status='approved' WHERE id=?")->execute([$reviewId]);
            $verifyApproval = db()->prepare('SELECT status FROM product_reviews WHERE id=?');
            $verifyApproval->execute([$reviewId]);
            if ($verifyApproval->fetchColumn() !== 'approved') {
                throw new RuntimeException('The review approval could not be verified. Please refresh and try again.');
            }
            $_SESSION['admin_notice'] = 'Review approved and published.';
        } elseif ($action === 'hide') {
            db()->prepare("UPDATE product_reviews SET status='pending' WHERE id=?")->execute([$reviewId]);
            $_SESSION['admin_notice'] = 'Review hidden from the storefront.';
        } elseif ($action === 'delete') {
            db()->prepare('DELETE FROM product_reviews WHERE id=?')->execute([$reviewId]);
            $_SESSION['admin_notice'] = 'Review deleted.';
        } else {
            throw new InvalidArgumentException('Choose a valid review action.');
        }
        admin_redirect('reviews.php');
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$filter = (string)($_GET['status'] ?? 'pending');
if (!in_array($filter, ['pending', 'approved', 'all'], true)) {
    $filter = 'pending';
}
$pendingCount = (int)db()->query("SELECT COUNT(*) FROM product_reviews WHERE status='pending'")->fetchColumn();
$querySql = 'SELECT r.*, p.name AS product_name, p.slug AS product_slug FROM product_reviews r INNER JOIN products p ON p.id=r.product_id';
if ($filter !== 'all') {
    $querySql .= ' WHERE r.status=?';
}
$querySql .= " ORDER BY CASE WHEN r.status='pending' THEN 0 ELSE 1 END, r.created_at DESC LIMIT 200";
$query = db()->prepare($querySql);
$query->execute($filter === 'all' ? [] : [$filter]);
$reviews = $query->fetchAll();
admin_header('Reviews');
?>
<div class="admin-heading">
  <div><span class="admin-kicker">Customer feedback</span><h1>Reviews</h1><p><?= $pendingCount ?> awaiting approval. Only approved reviews appear in the storefront.</p></div>
</div>
<?php if ($error): ?><div class="admin-error"><?= e($error) ?></div><?php endif; ?>
<section class="admin-panel">
  <div class="panel-heading">
    <h2>Product reviews</h2>
    <nav class="review-admin-filters" aria-label="Review status filter">
      <a class="<?= $filter === 'pending' ? 'is-active' : '' ?>" href="<?= e(app_url('admin/reviews.php?status=pending')) ?>">Pending</a>
      <a class="<?= $filter === 'approved' ? 'is-active' : '' ?>" href="<?= e(app_url('admin/reviews.php?status=approved')) ?>">Approved</a>
      <a class="<?= $filter === 'all' ? 'is-active' : '' ?>" href="<?= e(app_url('admin/reviews.php?status=all')) ?>">All</a>
    </nav>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Product / reviewer</th><th>Rating</th><th>Review</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($reviews as $review): ?>
        <tr>
          <td><a href="<?= e(app_url('product.php?slug=' . rawurlencode($review['product_slug']))) ?>" target="_blank" rel="noopener"><?= e($review['product_name']) ?></a><span class="table-sub"><?= e($review['reviewer_name']) ?> · <?= e(date('M j, Y', strtotime($review['created_at']))) ?></span></td>
          <td><span class="admin-review-stars" aria-label="<?= (int)$review['rating'] ?> out of 5 stars"><?= str_repeat('★', (int)$review['rating']) . str_repeat('☆', 5 - (int)$review['rating']) ?></span></td>
          <td class="review-admin-text"><?= nl2br(e($review['review_text'])) ?></td>
          <td><span class="status <?= $review['status'] === 'approved' ? 'status-delivered' : '' ?>"><?= e(ucfirst($review['status'])) ?></span></td>
          <td class="table-actions review-admin-actions">
            <?php if ($review['status'] === 'pending'): ?>
              <form method="post"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$review['id'] ?>"><input type="hidden" name="action" value="approve"><button class="review-approve" type="submit">Approve</button></form>
            <?php else: ?>
              <form method="post"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$review['id'] ?>"><input type="hidden" name="action" value="hide"><button type="submit">Hide</button></form>
            <?php endif; ?>
            <form method="post" onsubmit="return confirm('Delete this review permanently?')"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$review['id'] ?>"><input type="hidden" name="action" value="delete"><button type="submit">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$reviews): ?><tr><td colspan="5">No reviews in this view.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php admin_footer(); ?>
