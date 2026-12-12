<?php
require_once __DIR__ . '/_init.php';
$filters = [
    'q' => trim((string)($_GET['q'] ?? '')),
    'category' => trim((string)($_GET['category'] ?? '')),
    'sort' => (string)($_GET['sort'] ?? 'newest'),
    'min' => trim((string)($_GET['min'] ?? '')),
    'max' => trim((string)($_GET['max'] ?? '')),
    'in_stock' => !empty($_GET['in_stock']) ? 1 : 0,
    'on_sale' => !empty($_GET['on_sale']) ? 1 : 0,
    'featured' => !empty($_GET['featured']) ? 1 : 0,
    'page' => max(1, (int)($_GET['page'] ?? 1)),
    'limit' => 12,
];
$products = find_products($filters);
$total = product_count($filters);
$categories = find_categories();
$allCount = array_sum(array_map(static fn($c) => (int)$c['product_count'], $categories));
$activeFilterCount = (int)($filters['q'] !== '')
    + (int)($filters['category'] !== '')
    + (int)($filters['min'] !== '' || $filters['max'] !== '')
    + $filters['in_stock']
    + $filters['on_sale']
    + $filters['featured'];
$hasActiveFilters = $activeFilterCount > 0 || $filters['sort'] !== 'newest';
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
  <div class="shop-layout">
    <aside id="shop-sidebar" class="shop-sidebar" aria-label="Product filters">
      <div class="sidebar-header">
        <div>
          <span class="eyebrow">Refine</span>
          <h2>Filters</h2>
        </div>
        <div class="sidebar-header-actions">
          <?php if ($hasActiveFilters): ?>
            <a class="text-link" href="<?= e(app_url('shop.php')) ?>">Reset</a>
          <?php endif; ?>
          <button type="button" class="sidebar-close" aria-label="Close filters">×</button>
        </div>
      </div>

      <form id="shop-filter-form" class="shop-filter-form" action="<?= e(app_url('shop.php')) ?>" method="get">
        <input type="hidden" name="sort" id="sidebar-sort-input" value="<?= e($filters['sort']) ?>">

        <div class="filter-section">
          <label class="filter-title" for="filter-q">Search</label>
          <input id="filter-q" class="filter-input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search products...">
        </div>

        <div class="filter-section">
          <span class="filter-title">Collections</span>
          <div class="filter-list">
            <label class="filter-radio <?= $filters['category'] === '' ? 'is-selected' : '' ?>">
              <input type="radio" name="category" value="" <?= $filters['category'] === '' ? 'checked' : '' ?>>
              <span>All collections</span>
              <small><?= $allCount ?></small>
            </label>
            <?php foreach ($categories as $category): ?>
              <label class="filter-radio <?= $filters['category'] === $category['slug'] ? 'is-selected' : '' ?>">
                <input type="radio" name="category" value="<?= e($category['slug']) ?>" <?= $filters['category'] === $category['slug'] ? 'checked' : '' ?>>
                <span><?= e($category['name']) ?></span>
                <small><?= (int)$category['product_count'] ?></small>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="filter-section">
          <span class="filter-title">Price range (৳)</span>
          <div class="price-inputs">
            <input aria-label="Minimum price" class="filter-input" type="number" min="0" name="min" id="filter-min" value="<?= e($filters['min']) ?>" placeholder="Min">
            <span>–</span>
            <input aria-label="Maximum price" class="filter-input" type="number" min="0" name="max" id="filter-max" value="<?= e($filters['max']) ?>" placeholder="Max">
          </div>
          <div class="price-presets">
            <button type="button" class="preset-chip" data-min="0" data-max="500">Under ৳500</button>
            <button type="button" class="preset-chip" data-min="500" data-max="1000">৳500–৳1,000</button>
            <button type="button" class="preset-chip" data-min="1000" data-max="">৳1,000+</button>
          </div>
        </div>

        <div class="filter-section">
          <span class="filter-title">Availability &amp; Offers</span>
          <div class="filter-checks">
            <label class="filter-check">
              <input type="checkbox" name="in_stock" value="1" <?= $filters['in_stock'] ? 'checked' : '' ?>>
              <span>In stock only</span>
            </label>
            <label class="filter-check">
              <input type="checkbox" name="on_sale" value="1" <?= $filters['on_sale'] ? 'checked' : '' ?>>
              <span>On sale / Discounted</span>
            </label>
            <label class="filter-check">
              <input type="checkbox" name="featured" value="1" <?= $filters['featured'] ? 'checked' : '' ?>>
              <span>Featured picks</span>
            </label>
          </div>
        </div>

        <div class="filter-actions">
          <button class="button button-primary button-wide" type="submit">Apply filters</button>
        </div>
      </form>
    </aside>

    <div class="shop-main">
      <div class="shop-topbar">
        <div class="shop-topbar-left">
          <button type="button" class="button button-ghost sidebar-toggle" aria-controls="shop-sidebar" aria-expanded="false">
            ☰ Filters<?php if ($activeFilterCount > 0): ?> <span class="filter-badge"><?= $activeFilterCount ?></span><?php endif; ?>
          </button>
          <span class="results-count"><strong><?= $total ?></strong> find<?= $total === 1 ? '' : 's' ?> available</span>
        </div>
        <div class="shop-sort-wrap">
          <label for="filter-sort">Sort by</label>
          <select id="filter-sort" class="sort-select">
            <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
            <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
            <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
          </select>
        </div>
      </div>

      <?php if ($hasActiveFilters): ?>
        <div class="active-filters">
          <?php if ($filters['q'] !== ''): ?>
            <?php $qParams = $_GET; unset($qParams['q'], $qParams['page']); ?>
            <a class="filter-chip" href="<?= e(app_url('shop.php' . ($qParams ? '?' . http_build_query($qParams) : ''))) ?>">Search: “<?= e($filters['q']) ?>” ×</a>
          <?php endif; ?>
          <?php if ($filters['category'] !== ''): ?>
            <?php $cParams = $_GET; unset($cParams['category'], $cParams['page']); ?>
            <a class="filter-chip" href="<?= e(app_url('shop.php' . ($cParams ? '?' . http_build_query($cParams) : ''))) ?>">Collection: <?= e($filters['category']) ?> ×</a>
          <?php endif; ?>
          <?php if ($filters['min'] !== '' || $filters['max'] !== ''): ?>
            <?php $pParams = $_GET; unset($pParams['min'], $pParams['max'], $pParams['page']); ?>
            <a class="filter-chip" href="<?= e(app_url('shop.php' . ($pParams ? '?' . http_build_query($pParams) : ''))) ?>">Price: ৳<?= e($filters['min'] !== '' ? $filters['min'] : '0') ?> – <?= $filters['max'] !== '' ? '৳' . e($filters['max']) : 'Any' ?> ×</a>
          <?php endif; ?>
          <?php if ($filters['in_stock']): ?>
            <?php $sParams = $_GET; unset($sParams['in_stock'], $sParams['page']); ?>
            <a class="filter-chip" href="<?= e(app_url('shop.php' . ($sParams ? '?' . http_build_query($sParams) : ''))) ?>">In stock ×</a>
          <?php endif; ?>
          <?php if ($filters['on_sale']): ?>
            <?php $oParams = $_GET; unset($oParams['on_sale'], $oParams['page']); ?>
            <a class="filter-chip" href="<?= e(app_url('shop.php' . ($oParams ? '?' . http_build_query($oParams) : ''))) ?>">On sale ×</a>
          <?php endif; ?>
          <?php if ($filters['featured']): ?>
            <?php $fParams = $_GET; unset($fParams['featured'], $fParams['page']); ?>
            <a class="filter-chip" href="<?= e(app_url('shop.php' . ($fParams ? '?' . http_build_query($fParams) : ''))) ?>">Featured ×</a>
          <?php endif; ?>
          <a class="text-link" href="<?= e(app_url('shop.php')) ?>">Clear all</a>
        </div>
      <?php endif; ?>

      <?php if ($products): ?>
        <div class="product-grid shop-grid">
          <?php foreach ($products as $cardProduct) { require dirname(__DIR__) . '/components/product-card.php'; } ?>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <span>✦</span>
          <h2>No finds match your filter</h2>
          <p>Try adjusting your sidebar filters or browse all of our collections.</p>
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
    </div>
  </div>
</section>
<div id="shop-sidebar-backdrop" class="sidebar-backdrop" hidden></div>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
