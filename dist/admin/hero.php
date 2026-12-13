<?php
require_once __DIR__ . '/_init.php';
require_admin();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);

        $autoplayRaw = filter_var($_POST['hero_autoplay_ms'] ?? 4500, FILTER_VALIDATE_INT);
        if ($autoplayRaw === false || $autoplayRaw < 1500 || $autoplayRaw > 20000) {
            throw new InvalidArgumentException('Autoplay interval must be between 1500 and 20000 ms.');
        }

        $existingImages = $_POST['slide_existing_image'] ?? [];
        $badges = $_POST['slide_badge'] ?? [];
        $kickers = $_POST['slide_kicker'] ?? [];
        $titles = $_POST['slide_title'] ?? [];
        $linkLabels = $_POST['slide_link_label'] ?? [];
        $linkUrls = $_POST['slide_link_url'] ?? [];
        $uploadedFiles = $_FILES['slide_image'] ?? [];

        if (!is_array($existingImages) || !is_array($titles)) {
            throw new InvalidArgumentException('Hero slides payload is invalid.');
        }

        $slides = [];
        foreach ($existingImages as $index => $existingImage) {
            $imageUrl = trim((string)$existingImage);
            $fileError = $uploadedFiles['error'][$index] ?? UPLOAD_ERR_NO_FILE;
            if ($fileError !== UPLOAD_ERR_NO_FILE) {
                $savedPath = save_product_image([
                    'name' => $uploadedFiles['name'][$index] ?? '',
                    'type' => $uploadedFiles['type'][$index] ?? '',
                    'tmp_name' => $uploadedFiles['tmp_name'][$index] ?? '',
                    'error' => $fileError,
                    'size' => $uploadedFiles['size'][$index] ?? 0,
                ]);
                if ($savedPath) {
                    $imageUrl = $savedPath;
                }
            }

            $badge = trim((string)($badges[$index] ?? ''));
            $kicker = trim((string)($kickers[$index] ?? ''));
            $title = trim((string)($titles[$index] ?? ''));
            $linkLabel = trim((string)($linkLabels[$index] ?? ''));
            $linkUrl = trim((string)($linkUrls[$index] ?? ''));

            if ($imageUrl === '' && $title === '' && $badge === '') {
                continue;
            }
            if ($imageUrl === '') {
                throw new InvalidArgumentException('Each hero slide must have an image (upload one or pick a product).');
            }
            $slides[] = [
                'image_url' => $imageUrl,
                'badge' => $badge !== '' ? $badge : ('A find worth keeping · No. ' . str_pad((string)(count($slides) + 1), 2, '0', STR_PAD_LEFT)),
                'kicker' => $kicker !== '' ? $kicker : 'ON OUR SHELF',
                'title' => $title,
                'link_label' => $linkLabel !== '' ? $linkLabel : 'Take a closer look ↗',
                'link_url' => $linkUrl !== '' ? $linkUrl : 'shop.php',
            ];
        }

        if (count($slides) > 12) {
            throw new InvalidArgumentException('You can add up to 12 hero slides.');
        }

        $fields = [
            'hero_eyebrow' => required_string($_POST, 'hero_eyebrow', 120),
            'hero_title' => required_string($_POST, 'hero_title', 200),
            'hero_subtitle' => required_string($_POST, 'hero_subtitle', 500),
            'hero_cta_label' => required_string($_POST, 'hero_cta_label', 80),
            'hero_cta_url' => required_string($_POST, 'hero_cta_url', 200),
            'hero_secondary_label' => required_string($_POST, 'hero_secondary_label', 80),
            'hero_secondary_url' => required_string($_POST, 'hero_secondary_url', 200),
            'hero_meta_1_num' => required_string($_POST, 'hero_meta_1_num', 16),
            'hero_meta_1_text' => required_string($_POST, 'hero_meta_1_text', 80),
            'hero_meta_2_num' => required_string($_POST, 'hero_meta_2_num', 16),
            'hero_meta_2_text' => required_string($_POST, 'hero_meta_2_text', 80),
            'hero_autoplay_ms' => (string)$autoplayRaw,
            'hero_slides' => json_encode($slides, JSON_UNESCAPED_UNICODE) ?: '[]',
        ];

        $statement = db()->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($fields as $key => $value) {
            $statement->execute([$key, $value]);
        }

        $_SESSION['admin_notice'] = 'Home hero section updated.';
        admin_redirect('hero.php');
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$hero = hero_section_data();
$slides = $hero['slides'];
if (!$slides) {
    $slides = [['image_url' => '', 'badge' => 'A find worth keeping · No. 01', 'kicker' => 'ON OUR SHELF', 'title' => '', 'link_label' => 'Take a closer look ↗', 'link_url' => 'shop.php']];
}
$catalogProducts = db()->query('SELECT id, name, slug, image_url FROM products WHERE is_active = 1 ORDER BY is_featured DESC, created_at DESC LIMIT 100')->fetchAll();

admin_header('Home Hero');
?>
<div class="admin-heading">
  <div>
    <span class="admin-kicker">Storefront content</span>
    <h1>Home Hero</h1>
    <p>Manage the homepage hero headline, buttons, highlights, and infinite-loop image carousel.</p>
  </div>
  <a class="admin-button button-secondary" href="<?= e(app_url('index.php')) ?>" target="_blank" rel="noopener">View Home Page ↗</a>
</div>

<?php if ($error): ?><div class="admin-error"><?= e($error) ?></div><?php endif; ?>

<section class="admin-panel">
  <form class="admin-form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

    <label>Eyebrow text<input name="hero_eyebrow" required maxlength="120" value="<?= e($hero['hero_eyebrow']) ?>"></label>
    <label>Autoplay speed (ms)<input name="hero_autoplay_ms" type="number" min="1500" max="20000" step="500" required value="<?= e($hero['hero_autoplay_ms']) ?>"><small>e.g. 4500 = 4.5 seconds per slide.</small></label>

    <label class="wide">Hero headline<textarea name="hero_title" rows="2" required maxlength="200"><?= e($hero['hero_title']) ?></textarea><small>Use a new line for a line break. The last line is emphasized automatically.</small></label>
    <label class="wide">Hero subtitle<textarea name="hero_subtitle" rows="3" required maxlength="500"><?= e($hero['hero_subtitle']) ?></textarea></label>

    <label>Primary button label<input name="hero_cta_label" required maxlength="80" value="<?= e($hero['hero_cta_label']) ?>"></label>
    <label>Primary button link<input name="hero_cta_url" required maxlength="200" value="<?= e($hero['hero_cta_url']) ?>" placeholder="shop.php"></label>

    <label>Secondary link label<input name="hero_secondary_label" required maxlength="80" value="<?= e($hero['hero_secondary_label']) ?>"></label>
    <label>Secondary link URL<input name="hero_secondary_url" required maxlength="200" value="<?= e($hero['hero_secondary_url']) ?>" placeholder="about.php"></label>

    <label>Highlight 1 number<input name="hero_meta_1_num" required maxlength="16" value="<?= e($hero['hero_meta_1_num']) ?>"></label>
    <label>Highlight 1 label<input name="hero_meta_1_text" required maxlength="80" value="<?= e($hero['hero_meta_1_text']) ?>"></label>

    <label>Highlight 2 number<input name="hero_meta_2_num" required maxlength="16" value="<?= e($hero['hero_meta_2_num']) ?>"></label>
    <label>Highlight 2 label<input name="hero_meta_2_text" required maxlength="80" value="<?= e($hero['hero_meta_2_text']) ?>"></label>

    <div class="wide variant-admin-section">
      <div class="panel-heading">
        <div>
          <h3>Hero carousel slides</h3>
          <p>Add 2 or more slides for an automatic infinite-loop carousel. Leave slides empty to auto-feature your latest products.</p>
        </div>
        <button class="admin-button" type="button" id="add-hero-slide">Add slide</button>
      </div>
      <div id="hero-slide-rows">
        <?php foreach ($slides as $slide): ?>
          <div class="hero-slide-admin-row">
            <div class="hero-slide-admin-top">
              <?php if (!empty($slide['image_url'])): ?>
                <img class="admin-image-preview" src="<?= e(public_image_url($slide['image_url'])) ?>" alt="">
              <?php endif; ?>
              <label>Quick-fill from product (optional)
                <select class="hero-product-picker">
                  <option value="">Choose a product...</option>
                  <?php foreach ($catalogProducts as $prod): ?>
                    <option
                      value="<?= e($prod['slug']) ?>"
                      data-image="<?= e($prod['image_url']) ?>"
                      data-title="<?= e($prod['name']) ?>"
                      data-url="product.php?slug=<?= e(rawurlencode($prod['slug'])) ?>"
                    ><?= e($prod['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>Upload slide image (JPG, PNG, WebP)
                <input name="slide_image[]" type="file" accept="image/jpeg,image/png,image/webp">
                <input type="hidden" name="slide_existing_image[]" class="hero-slide-image-val" value="<?= e((string)($slide['image_url'] ?? '')) ?>">
              </label>
            </div>
            <div class="hero-slide-admin-fields">
              <label>Top badge<input name="slide_badge[]" maxlength="100" value="<?= e((string)($slide['badge'] ?? '')) ?>" placeholder="A find worth keeping · No. 01"></label>
              <label>Card kicker<input name="slide_kicker[]" maxlength="60" value="<?= e((string)($slide['kicker'] ?? 'ON OUR SHELF')) ?>" placeholder="ON OUR SHELF"></label>
              <label>Card title<input name="slide_title[]" class="hero-slide-title-val" maxlength="160" value="<?= e((string)($slide['title'] ?? '')) ?>" placeholder="Product or highlight title"></label>
              <label>Link label<input name="slide_link_label[]" maxlength="60" value="<?= e((string)($slide['link_label'] ?? 'Take a closer look ↗')) ?>"></label>
              <label>Link URL<input name="slide_link_url[]" class="hero-slide-url-val" maxlength="220" value="<?= e((string)($slide['link_url'] ?? 'shop.php')) ?>" placeholder="shop.php"></label>
              <button class="variant-remove hero-slide-remove" type="button">Remove</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="admin-form-actions">
      <button class="admin-button" type="submit">Save Home Hero</button>
    </div>
  </form>
</section>

<template id="hero-slide-template">
  <div class="hero-slide-admin-row">
    <div class="hero-slide-admin-top">
      <label>Quick-fill from product (optional)
        <select class="hero-product-picker">
          <option value="">Choose a product...</option>
          <?php foreach ($catalogProducts as $prod): ?>
            <option
              value="<?= e($prod['slug']) ?>"
              data-image="<?= e($prod['image_url']) ?>"
              data-title="<?= e($prod['name']) ?>"
              data-url="product.php?slug=<?= e(rawurlencode($prod['slug'])) ?>"
            ><?= e($prod['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Upload slide image (JPG, PNG, WebP)
        <input name="slide_image[]" type="file" accept="image/jpeg,image/png,image/webp">
        <input type="hidden" name="slide_existing_image[]" class="hero-slide-image-val" value="">
      </label>
    </div>
    <div class="hero-slide-admin-fields">
      <label>Top badge<input name="slide_badge[]" maxlength="100" value="" placeholder="A find worth keeping"></label>
      <label>Card kicker<input name="slide_kicker[]" maxlength="60" value="ON OUR SHELF"></label>
      <label>Card title<input name="slide_title[]" class="hero-slide-title-val" maxlength="160" value="" placeholder="Product or highlight title"></label>
      <label>Link label<input name="slide_link_label[]" maxlength="60" value="Take a closer look ↗"></label>
      <label>Link URL<input name="slide_link_url[]" class="hero-slide-url-val" maxlength="220" value="shop.php"></label>
      <button class="variant-remove hero-slide-remove" type="button">Remove</button>
    </div>
  </div>
</template>

<script>
document.addEventListener('click', function (event) {
  if (event.target.id === 'add-hero-slide') {
    document.getElementById('hero-slide-rows').appendChild(document.getElementById('hero-slide-template').content.cloneNode(true));
  }
  if (event.target.classList.contains('hero-slide-remove')) {
    var rows = document.querySelectorAll('#hero-slide-rows .hero-slide-admin-row');
    if (rows.length > 1) {
      event.target.closest('.hero-slide-admin-row').remove();
    } else {
      var row = event.target.closest('.hero-slide-admin-row');
      row.querySelectorAll('input[type="text"], input:not([type])').forEach(function (inp) { inp.value = ''; });
      var hiddenImg = row.querySelector('.hero-slide-image-val');
      if (hiddenImg) hiddenImg.value = '';
    }
  }
});

document.addEventListener('change', function (event) {
  if (event.target.classList.contains('hero-product-picker')) {
    var opt = event.target.options[event.target.selectedIndex];
    if (!opt || !opt.value) return;
    var row = event.target.closest('.hero-slide-admin-row');
    if (opt.dataset.image) row.querySelector('.hero-slide-image-val').value = opt.dataset.image;
    if (opt.dataset.title) row.querySelector('.hero-slide-title-val').value = opt.dataset.title;
    if (opt.dataset.url) row.querySelector('.hero-slide-url-val').value = opt.dataset.url;
  }
});
</script>
<?php admin_footer(); ?>
