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
<section class="section container tracking-section">
  <div class="tracking-layout">
    <div class="tracking-copy">
      <span class="tracking-mark" aria-hidden="true">↗</span>
      <span class="eyebrow">A CLEAR VIEW OF WHAT’S NEXT</span>
      <h2>From our store to your door.</h2>
      <p>Use the order code from your confirmation and the phone number attached to your order to see its latest status.</p>
      <ol class="tracking-steps">
        <li><span>01</span><div><strong>Enter your order code</strong><small>Find it in your order confirmation.</small></div></li>
        <li><span>02</span><div><strong>Confirm your phone number</strong><small>Use the number provided at checkout.</small></div></li>
        <li><span>03</span><div><strong>See your latest update</strong><small>We’ll show the current order status.</small></div></li>
      </ol>
      <a class="text-link" href="<?= e(app_url('account.php')) ?>">Have an account? View your orders →</a>
    </div>
    <form id="track-form" class="form-card tracking-form">
      <span class="eyebrow">ORDER LOOKUP</span>
      <h2>Find your parcel</h2>
      <p class="tracking-form-intro">Enter the details exactly as they appeared when you placed the order.</p>
      <label class="form-field">Order code<input name="code" autocomplete="off" autocapitalize="characters" placeholder="e.g. TB260101ABC123" required></label>
      <label class="form-field">Phone number<input name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="01XXXXXXXXX" required></label>
      <button class="button button-primary button-wide" type="submit">Track my order <span>→</span></button>
      <div id="track-result" class="track-result" aria-live="polite" aria-atomic="true"></div>
      <small class="tracking-privacy">Your phone number is only used to verify this order lookup.</small>
    </form>
  </div>
</section>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
