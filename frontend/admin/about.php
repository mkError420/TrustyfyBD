<?php
require_once __DIR__ . '/_init.php';
require_admin();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);

        $current = about_page_data();
        $uploadedImage = save_product_image($_FILES['about_image'] ?? []);
        $removeImage = isset($_POST['remove_about_image']);
        $imageUrl = $uploadedImage ?: ($removeImage ? '' : $current['about_image_url']);

        $faqQuestions = $_POST['faq_q'] ?? [];
        $faqAnswers = $_POST['faq_a'] ?? [];
        if (!is_array($faqQuestions) || !is_array($faqAnswers)) {
            throw new InvalidArgumentException('FAQ entries are invalid.');
        }
        $faqs = [];
        foreach ($faqQuestions as $index => $question) {
            $q = trim((string)$question);
            $a = trim((string)($faqAnswers[$index] ?? ''));
            if ($q === '' && $a === '') {
                continue;
            }
            if ($q === '' || $a === '') {
                throw new InvalidArgumentException('Each FAQ item needs both a question and an answer.');
            }
            $faqs[] = ['q' => $q, 'a' => $a];
        }
        if (count($faqs) > 20) {
            throw new InvalidArgumentException('You can add up to 20 FAQ items.');
        }

        $ctaUrl = trim((string)($_POST['about_cta_url'] ?? 'shop.php'));
        if ($ctaUrl === '') {
            $ctaUrl = 'shop.php';
        }

        $fields = [
            'about_eyebrow' => required_string($_POST, 'about_eyebrow', 80),
            'about_hero_title' => required_string($_POST, 'about_hero_title', 200),
            'about_hero_subtitle' => required_string($_POST, 'about_hero_subtitle', 400),
            'about_story_eyebrow' => required_string($_POST, 'about_story_eyebrow', 80),
            'about_story_title' => required_string($_POST, 'about_story_title', 200),
            'about_story_body' => required_string($_POST, 'about_story_body', 3000),
            'about_cta_label' => required_string($_POST, 'about_cta_label', 80),
            'about_cta_url' => $ctaUrl,
            'about_image_url' => $imageUrl,
            'about_show_stats' => isset($_POST['about_show_stats']) ? '1' : '0',
            'about_pillar_1_title' => required_string($_POST, 'about_pillar_1_title', 100),
            'about_pillar_1_text' => required_string($_POST, 'about_pillar_1_text', 300),
            'about_pillar_2_title' => required_string($_POST, 'about_pillar_2_title', 100),
            'about_pillar_2_text' => required_string($_POST, 'about_pillar_2_text', 300),
            'about_pillar_3_title' => required_string($_POST, 'about_pillar_3_title', 100),
            'about_pillar_3_text' => required_string($_POST, 'about_pillar_3_text', 300),
            'about_faqs' => json_encode($faqs, JSON_UNESCAPED_UNICODE) ?: '[]',
            'about_support_title' => required_string($_POST, 'about_support_title', 160),
            'about_support_text' => required_string($_POST, 'about_support_text', 320),
        ];

        $statement = db()->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($fields as $key => $value) {
            $statement->execute([$key, $value]);
        }

        $_SESSION['admin_notice'] = 'About page updated.';
        admin_redirect('about.php');
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$about = about_page_data();
$faqs = $about['faqs'];
if (!$faqs) {
    $faqs = [['q' => '', 'a' => '']];
}
admin_header('About Page');
?>
<div class="admin-heading">
  <div>
    <span class="admin-kicker">Storefront content</span>
    <h1>About Page</h1>
    <p>Customize the story, highlights, live store stats, and FAQs shown on the public About page.</p>
  </div>
  <a class="admin-button button-secondary" href="<?= e(app_url('about.php')) ?>" target="_blank" rel="noopener">View About Page ↗</a>
</div>

<?php if ($error): ?><div class="admin-error"><?= e($error) ?></div><?php endif; ?>

<section class="admin-panel">
  <form class="admin-form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

    <label>Hero eyebrow<input name="about_eyebrow" required maxlength="80" value="<?= e($about['about_eyebrow']) ?>"></label>
    <label>Hero headline<textarea name="about_hero_title" rows="2" required maxlength="200"><?= e($about['about_hero_title']) ?></textarea></label>
    <label class="wide">Hero subtitle<textarea name="about_hero_subtitle" rows="2" required maxlength="400"><?= e($about['about_hero_subtitle']) ?></textarea></label>

    <label>Story eyebrow<input name="about_story_eyebrow" required maxlength="80" value="<?= e($about['about_story_eyebrow']) ?>"></label>
    <label>Story heading<input name="about_story_title" required maxlength="200" value="<?= e($about['about_story_title']) ?>"></label>
    <label class="wide">Story content<textarea name="about_story_body" rows="5" required maxlength="3000"><?= e($about['about_story_body']) ?></textarea><small>Separate paragraphs with a blank line.</small></label>

    <label>Primary button label<input name="about_cta_label" required maxlength="80" value="<?= e($about['about_cta_label']) ?>"></label>
    <label>Primary button link<input name="about_cta_url" required maxlength="200" value="<?= e($about['about_cta_url']) ?>" placeholder="shop.php"></label>

    <label class="wide">Story image (optional — JPG, PNG, WebP up to 5 MB; leave empty for brand monogram)
      <input name="about_image" type="file" accept="image/jpeg,image/png,image/webp">
      <?php if ($about['about_image_url'] !== ''): ?>
        <img class="admin-image-preview" src="<?= e(public_image_url($about['about_image_url'])) ?>" alt="About section image">
      <?php endif; ?>
    </label>
    <?php if ($about['about_image_url'] !== ''): ?>
      <label class="check wide"><input type="checkbox" name="remove_about_image"> Remove current story image (use monogram instead)</label>
    <?php endif; ?>

    <label class="check wide"><input type="checkbox" name="about_show_stats" <?= $about['about_show_stats'] === '1' ? 'checked' : '' ?>> Show live store metrics (active products, collections, fulfilled orders, delivery rates)</label>

    <label>Pillar 01 title<input name="about_pillar_1_title" required maxlength="100" value="<?= e($about['about_pillar_1_title']) ?>"></label>
    <label>Pillar 01 description<input name="about_pillar_1_text" required maxlength="300" value="<?= e($about['about_pillar_1_text']) ?>"></label>

    <label>Pillar 02 title<input name="about_pillar_2_title" required maxlength="100" value="<?= e($about['about_pillar_2_title']) ?>"></label>
    <label>Pillar 02 description<input name="about_pillar_2_text" required maxlength="300" value="<?= e($about['about_pillar_2_text']) ?>"></label>

    <label>Pillar 03 title<input name="about_pillar_3_title" required maxlength="100" value="<?= e($about['about_pillar_3_title']) ?>"></label>
    <label>Pillar 03 description<input name="about_pillar_3_text" required maxlength="300" value="<?= e($about['about_pillar_3_text']) ?>"></label>

    <div class="wide variant-admin-section">
      <div class="panel-heading">
        <div>
          <h3>Frequently Asked Questions</h3>
          <p>Shown as an interactive accordion on the About page.</p>
        </div>
        <button class="admin-button" type="button" id="add-faq">Add FAQ</button>
      </div>
      <div id="faq-rows">
        <?php foreach ($faqs as $faq): ?>
          <div class="faq-admin-row">
            <label>Question<input name="faq_q[]" maxlength="200" value="<?= e((string)($faq['q'] ?? '')) ?>" placeholder="e.g. How does Cash on Delivery work?"></label>
            <label>Answer<textarea name="faq_a[]" rows="2" maxlength="600" placeholder="Write a clear, helpful answer..."><?= e((string)($faq['a'] ?? '')) ?></textarea></label>
            <button class="variant-remove faq-remove" type="button">Remove</button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <label>Support strip heading<input name="about_support_title" required maxlength="160" value="<?= e($about['about_support_title']) ?>"></label>
    <label>Support strip subtitle<input name="about_support_text" required maxlength="320" value="<?= e($about['about_support_text']) ?>"></label>

    <div class="admin-form-actions">
      <button class="admin-button" type="submit">Save About Page</button>
    </div>
  </form>
</section>

<template id="faq-template">
  <div class="faq-admin-row">
    <label>Question<input name="faq_q[]" maxlength="200" placeholder="e.g. How does Cash on Delivery work?"></label>
    <label>Answer<textarea name="faq_a[]" rows="2" maxlength="600" placeholder="Write a clear, helpful answer..."></textarea></label>
    <button class="variant-remove faq-remove" type="button">Remove</button>
  </div>
</template>

<script>
document.addEventListener('click', function (event) {
  if (event.target.id === 'add-faq') {
    document.getElementById('faq-rows').appendChild(document.getElementById('faq-template').content.cloneNode(true));
  }
  if (event.target.classList.contains('faq-remove')) {
    var rows = document.querySelectorAll('#faq-rows .faq-admin-row');
    if (rows.length > 1) {
      event.target.closest('.faq-admin-row').remove();
    } else {
      var row = event.target.closest('.faq-admin-row');
      row.querySelector('input').value = '';
      row.querySelector('textarea').value = '';
    }
  }
});
</script>
<?php admin_footer(); ?>
