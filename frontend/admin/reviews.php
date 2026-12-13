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
        if ($action === 'hide') {
            db()->prepare("UPDATE product_reviews SET status='hidden' WHERE id=?")->execute([$reviewId]);
            $_SESSION['admin_notice'] = 'Review hidden from the storefront.';
        } elseif ($action === 'show') {
            db()->prepare("UPDATE product_reviews SET status='approved' WHERE id=?")->execute([$reviewId]);
            $_SESSION['admin_notice'] = 'Review is visible on the storefront.';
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

$filter = (string)($_GET['status'] ?? 'published');
if (!in_array($filter, ['hidden', 'published', 'all'], true)) {
    $filter = 'published';
}
$hiddenCount = (int)db()->query("SELECT COUNT(*) FROM product_reviews WHERE status='hidden'")->fetchColumn();
$querySql = 'SELECT r.*, p.name AS product_name, p.slug AS product_slug FROM product_reviews r INNER JOIN products p ON p.id=r.product_id';
if ($filter !== 'all') {
    $querySql .= ' WHERE r.status=?';
}
$querySql .= " ORDER BY CASE WHEN r.status='approved' THEN 0 ELSE 1 END, r.created_at DESC LIMIT 200";
$query = db()->prepare($querySql);
$statusFilter = ['hidden' => 'hidden', 'published' => 'approved'];
$query->execute($filter === 'all' ? [] : [$statusFilter[$filter]]);
$reviews = $query->fetchAll();
admin_header('Reviews');
?>
<div class="admin-heading">
  <div><span class="admin-kicker">Customer feedback</span><h1>Reviews</h1><p>Customer reviews publish immediately. Hide or delete reviews here; <?= $hiddenCount ?> are currently hidden.</p></div>
</div>
<?php if ($error): ?><div class="admin-error"><?= e($error) ?></div><?php endif; ?>
<section class="admin-panel">
  <div class="panel-heading">
    <h2>Product reviews</h2>
    <nav class="review-admin-filters" aria-label="Review status filter">
      <a class="<?= $filter === 'published' ? 'is-active' : '' ?>" href="<?= e(app_url('admin/reviews.php?status=published')) ?>">Published</a>
      <a class="<?= $filter === 'hidden' ? 'is-active' : '' ?>" href="<?= e(app_url('admin/reviews.php?status=hidden')) ?>">Hidden (<?= $hiddenCount ?>)</a>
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
          <td><span class="status <?= $review['status'] === 'approved' ? 'status-delivered' : '' ?>"><?= $review['status'] === 'approved' ? 'Published' : 'Hidden' ?></span></td>
          <td class="table-actions review-admin-actions">
            <?php if ($review['status'] === 'approved'): ?>
              <form method="post"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$review['id'] ?>"><input type="hidden" name="action" value="hide"><button type="submit">Hide</button></form>
            <?php else: ?>
              <form method="post"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$review['id'] ?>"><input type="hidden" name="action" value="show"><button type="submit">Show</button></form>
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
