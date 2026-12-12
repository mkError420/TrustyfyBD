<?php
require_once __DIR__ . '/_init.php';
$pageTitle = 'Track your order';
require dirname(__DIR__) . '/components/header.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="breadcrumbs"><a href="<?= e(app_url('index.php')) ?>">Home</a> / <span>Track order</span></div>
    <span class="eyebrow">Here for the journey</span>
    <h1>Where’s my order?</h1>
    <p>Enter your order code and phone number to check your latest parcel status.</p>
  </div>
</section>
<section class="section container narrow-section">
  <form id="track-form" class="form-card">
    <h2>Find your parcel</h2>
    <label class="form-field">Order code<input name="code" placeholder="e.g. TB260101ABC123" required></label>
    <label class="form-field">Phone number used at checkout<input name="phone" type="tel" placeholder="01XXXXXXXXX" required></label>
    <div id="track-result" class="track-result" aria-live="polite"></div>
    <button class="button button-primary button-wide" type="submit">Find my order →</button>
  </form>
</section>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
