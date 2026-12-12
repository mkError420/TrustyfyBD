<?php
require_once __DIR__ . '/_init.php';
$pageTitle = 'Contact us';
require dirname(__DIR__) . '/components/header.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="breadcrumbs"><a href="<?= e(app_url('index.php')) ?>">Home</a> / <span>Contact</span></div>
    <span class="eyebrow">We’re listening</span>
    <h1>How can we help?</h1>
    <p>Questions about an order or a product? Send us a note and our team will be in touch.</p>
  </div>
</section>
<section class="section container contact-layout">
  <div>
    <span class="eyebrow">A real person, right here</span>
    <h2>Good service is part of a good find.</h2>
    <p>Share as much detail as you can, and we’ll get back to you as soon as possible.</p>
    <div class="contact-note">
      <strong>Need an order update?</strong>
      <a href="<?= e(app_url('track-order.php')) ?>">Track your order online →</a>
    </div>
  </div>
  <form id="contact-form" class="form-card">
    <h2>Send a message</h2>
    <label class="form-field">Your name<input name="name" required maxlength="120" autocomplete="name" placeholder="Full name"></label>
    <label class="form-field">Email address<input name="email" type="email" required maxlength="190" autocomplete="email" placeholder="you@example.com"></label>
    <label class="form-field">How can we help?<textarea name="message" rows="5" required maxlength="3000" placeholder="Tell us about your question or order code..."></textarea></label>
    <div id="contact-message" class="form-message" role="status"></div>
    <button class="button button-primary button-wide" type="submit">Send message →</button>
  </form>
</section>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
