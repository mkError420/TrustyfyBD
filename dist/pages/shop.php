<?php
require_once __DIR__ . '/_init.php';
$filters = [
    'q' => trim((string)($_GET['q'] ?? '')),
    'category' => trim((string)($_GET['category'] ?? '')),
    'sort' => (string)($_GET['sort'] ?? 'newest'),
    'min' => trim((string)($_GET['min'] ?? '')),
    'max' => trim((string)($_GET['max'] ?? '')),
    'page' => max(1, (int)($_GET['page'] ?? 1)),
    'limit' => 12,
];
$products = find_products($filters);
$total = product_count($filters);
$categories = find_categories();
$hasActiveFilters = $filters['q'] !== '' || $filters['category'] !== '' || $filters['min'] !== '' || $filters['max'] !== '' || $filters['sort'] !== 'newest';
$pageTitle = 'Shop useful finds';
require dirname(__DIR__) . '/components/header.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="breadcrumbs"><a href="<?= e(app_url('index.php')) ?>">Home</a> / <span>Shop</span></div>
    <span class="eyebrow">The TrustifyBD edit</span>
    <h1>Find something useful.</h1>
    <p>Smart little finds, considered essentials, and gifts that feel just right.</p>
  </div>
</section>

<section class="section container">
  <form class="shop-toolbar" action="<?= e(app_url('shop.php')) ?>" method="get">
    <div class="filter-group">
      <label for="filter-q">Search</label>
      <input id="filter-q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="What are you looking for?">
    </div>
    <div class="filter-group">
      <label for="filter-category">Collection</label>
      <select id="filter-category" name="category">
        <option value="">All collections</option>
        <?php foreach ($categories as $category): ?>
          <option value="<?= e($category['slug']) ?>" <?= $filters['category'] === $category['slug'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group price-filter">
      <label>Price range (৳)</label>
      <div>
        <input aria-label="Minimum price" type="number" min="0" name="min" value="<?= e($filters['min']) ?>" placeholder="Min">
        <input aria-label="Maximum price" type="number" min="0" name="max" value="<?= e($filters['max']) ?>" placeholder="Max">
      </div>
    </div>
    <div class="filter-group">
      <label for="filter-sort">Sort by</label>
      <select id="filter-sort" name="sort">
        <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
        <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
        <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
      </select>
    </div>
    <button class="button button-primary" type="submit">Apply filters</button>
  </form>

  <div class="results-line">
    <span><?= $total ?> find<?= $total === 1 ? '' : 's' ?> available</span>
    <?php if ($hasActiveFilters): ?>
      <a class="text-link" href="<?= e(app_url('shop.php')) ?>">Clear filters ×</a>
    <?php endif; ?>
  </div>

  <?php if ($products): ?>
    <div class="product-grid">
      <?php foreach ($products as $cardProduct) { require dirname(__DIR__) . '/components/product-card.php'; } ?>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <span>✦</span>
      <h2>No finds match your filter</h2>
      <p>Try a different search term or browse all of our collections.</p>
      <a class="button button-primary" href="<?= e(app_url('shop.php')) ?>">Browse everything</a>
    </div>
  <?php endif; ?>

  <?php $pages = (int)ceil($total / $filters['limit']); if ($pages > 1): ?>
    <nav class="pagination" aria-label="Product pages">
      <?php for ($i = 1; $i <= $pages; $i++): $query = $_GET; $query['page'] = $i; ?>
        <a class="<?= $i === $filters['page'] ? 'active' : '' ?>" href="<?= e(app_url('shop.php?' . http_build_query($query))) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
