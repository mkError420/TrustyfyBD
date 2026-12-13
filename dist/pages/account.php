<?php
require_once __DIR__ . '/_init.php';
$next = (string)($_GET['next'] ?? $_POST['next'] ?? '');
$next = in_array($next, ['checkout', 'review'], true) ? $next : 'account';
$reviewSlug = $next === 'review'
    ? customer_review_return_slug((string)($_GET['slug'] ?? $_POST['review_slug'] ?? ''))
    : '';
if ($next === 'review' && $reviewSlug === '') {
    $next = 'account';
}
$error = '';
$notice = customer_take_flash();
$customer = current_customer();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'login') {
            $signedIn = authenticate_customer((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''));
            if (!$signedIn) {
                throw new InvalidArgumentException('Email or password is incorrect.');
            }
            customer_redirect_after_login((int)$signedIn['id'], $next, $reviewSlug);
        }
        if ($action === 'register') {
            customer_redirect_after_login(register_customer($_POST), $next, $reviewSlug);
        }
        if ($action === 'update-profile' && $customer) {
            update_customer_profile((int)$customer['id'], $_POST);
            if ($next === 'checkout') {
                header('Location: ' . app_url('checkout.php'));
            } else {
                header('Location: ' . app_url('account.php'));
            }
            exit;
        }
        if ($action === 'logout') {
            clear_customer_session();
            header('Location: ' . app_url('account.php'));
            exit;
        }
        throw new InvalidArgumentException('Choose a valid account action.');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $error = 'Unable to update your account right now. Please try again.';
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        $error = 'Unable to update your account right now. Please try again.';
    }
    $customer = current_customer();
}

$profileComplete = $customer ? customer_profile_complete($customer) : false;
$orders = $customer ? customer_orders((int)$customer['id']) : [];
$openOrders = count(array_filter($orders, static fn(array $order): bool => in_array($order['status'], ['Pending', 'Confirmed', 'Shipped'], true)));
$pageTitle = $customer ? 'My account' : 'Sign in or create an account';
require dirname(__DIR__) . '/components/header.php';
?>
<?php if ($customer): ?>
<section class="account-hero">
  <div class="container account-hero-inner">
    <div>
      <div class="breadcrumbs"><a href="<?= e(app_url('index.php')) ?>">Home</a> / <span>Customer account</span></div>
      <span class="eyebrow">CUSTOMER DASHBOARD</span>
      <h1>Welcome back, <?= e($customer['name']) ?></h1>
      <p>Review your orders and keep your delivery details up to date.</p>
    </div>
    <a class="button button-outline" href="<?= e(app_url('shop.php')) ?>">Continue shopping <span>→</span></a>
  </div>
</section>
<?php else: ?>
<section class="page-hero">
  <div class="container">
    <div class="breadcrumbs"><a href="<?= e(app_url('index.php')) ?>">Home</a> / <span>Customer account</span></div>
    <span class="eyebrow">Your TrustifyBD account</span>
    <h1>Your account, your orders.</h1>
    <p>Manage your delivery details and keep track of your orders in one place.</p>
  </div>
</section>
<?php endif; ?>
<section class="section container account-section<?= $customer ? ' account-section-dashboard' : '' ?>">
  <?php if ($notice !== ''): ?><div class="form-message"><?= e($notice) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="form-message error-message"><?= e($error) ?></div><?php endif; ?>
  <?php if ($next === 'checkout' && !empty($_GET['complete']) && (!$customer || !customer_profile_complete($customer))): ?>
    <div class="form-message">Sign in or create an account with your delivery details to continue to checkout.</div>
  <?php endif; ?>

  <?php if ($customer): ?>
    <div class="account-dashboard">
      <div class="account-main">
        <div class="account-stats">
          <article class="account-stat"><span>Orders placed</span><strong><?= count($orders) ?></strong><small>All your recent purchases</small></article>
          <article class="account-stat"><span>In progress</span><strong><?= $openOrders ?></strong><small>Pending, confirmed or shipping</small></article>
          <article class="account-stat"><span>Delivery profile</span><strong><?= $profileComplete ? 'Ready' : 'Needs details' ?></strong><small><?= $profileComplete ? 'Saved for checkout' : 'Add a phone and address' ?></small></article>
        </div>
        <section class="account-orders">
          <div class="account-orders-heading">
            <div><span class="eyebrow">PURCHASES</span><h2>Order history</h2></div>
            <a class="text-link" href="<?= e(app_url('shop.php')) ?>">Browse the shop →</a>
          </div>
          <?php if (!$orders): ?>
            <div class="empty-state account-empty"><span>◈</span><h3>Your first order starts here</h3><p>Your purchases and delivery updates will appear here.</p><a class="button button-primary" href="<?= e(app_url('shop.php')) ?>">Explore the shop</a></div>
          <?php else: ?>
            <?php foreach ($orders as $order): ?>
              <article class="account-order">
                <div class="account-order-heading">
                  <div><span class="account-order-date"><?= e(date('M j, Y', strtotime((string)$order['created_at']))) ?></span><h3>Order <?= e($order['order_code']) ?></h3></div>
                  <span class="account-order-status"><?= e($order['status']) ?></span>
                </div>
                <ul class="account-order-items">
                  <?php foreach ($order['items'] as $item): ?>
                    <li><span><?= e($item['product_name']) ?> <small>× <?= (int)$item['quantity'] ?></small></span><strong>৳<?= number_format((float)$item['unit_price'] * (int)$item['quantity']) ?></strong></li>
                  <?php endforeach; ?>
                </ul>
                <div class="account-order-total"><span>Order total</span><strong>৳<?= number_format((float)$order['total']) ?></strong></div>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </section>
      </div>
      <aside class="account-sidebar">
        <section class="account-profile-card">
          <div class="account-profile-identity">
            <span class="account-avatar" aria-hidden="true">T</span>
            <div><strong><?= e($customer['name']) ?></strong><small>Customer account</small></div>
          </div>
          <p class="account-email"><?= e($customer['email']) ?></p>
          <span class="account-profile-state<?= $profileComplete ? ' is-ready' : '' ?>"><?= $profileComplete ? 'Delivery profile ready' : 'Complete your delivery profile' ?></span>
          <dl class="account-contact-details">
            <div><dt>Mobile</dt><dd><?= e($customer['phone'] ?? 'Add your phone number') ?></dd></div>
            <div><dt>Address</dt><dd><?= e($customer['address'] ?? 'Add your delivery address') ?></dd></div>
          </dl>
          <details class="account-edit"<?= $profileComplete ? '' : ' open' ?>>
            <summary><?= $profileComplete ? 'Edit delivery details' : 'Add delivery details' ?></summary>
            <form class="account-profile-form" method="post">
              <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="update-profile">
              <input type="hidden" name="next" value="<?= e($next) ?>">
              <label class="form-field">Full name<input name="name" autocomplete="name" required maxlength="120" value="<?= e($customer['name']) ?>"></label>
              <label class="form-field">Mobile number<input name="phone" type="tel" autocomplete="tel" placeholder="01XXXXXXXXX" required maxlength="24" value="<?= e($customer['phone'] ?? '') ?>"></label>
              <label class="form-field">Delivery address<textarea name="address" autocomplete="street-address" rows="3" required maxlength="500"><?= e($customer['address'] ?? '') ?></textarea></label>
              <button class="button button-primary button-wide" type="submit">Save details</button>
            </form>
          </details>
          <form class="account-signout" method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="logout">
            <button class="button button-outline button-wide" type="submit">Sign out</button>
          </form>
        </section>
      </aside>
    </div>
  <?php else: ?>
    <div class="account-auth-layout">
      <section class="form-card account-panel">
        <span class="eyebrow">Already a customer?</span>
        <h2>Sign in</h2>
        <form class="account-form" method="post">
          <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="login">
          <input type="hidden" name="next" value="<?= e($next) ?>">
          <input type="hidden" name="review_slug" value="<?= e($reviewSlug) ?>">
          <label class="form-field">Email address<input name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e((string)($_POST['email'] ?? '')) ?>"></label>
          <label class="form-field">Password<input name="password" type="password" autocomplete="current-password" required></label>
          <button class="button button-primary button-wide" type="submit">Sign in</button>
        </form>
        <?php if (customer_google_is_configured()): ?>
          <a class="button button-outline button-wide google-signin" href="<?= e(app_url('backend/api/customer-auth.php?action=google-start' . ($next === 'checkout' ? '&next=checkout' : ($next === 'review' ? '&next=review&slug=' . rawurlencode($reviewSlug) : '')))) ?>">Continue with Google</a>
        <?php else: ?>
          <p class="account-hint">Google sign-in is unavailable until Google OAuth credentials are configured.</p>
        <?php endif; ?>
      </section>
      <section class="form-card account-panel">
        <span class="eyebrow">New to TrustifyBD?</span>
        <h2>Create your account</h2>
        <form class="account-form" method="post">
          <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="register">
          <input type="hidden" name="next" value="<?= e($next) ?>">
          <input type="hidden" name="review_slug" value="<?= e($reviewSlug) ?>">
          <label class="form-field">Full name<input name="name" autocomplete="name" required maxlength="120" value="<?= e((string)($_POST['name'] ?? '')) ?>"></label>
          <label class="form-field">Email address<input name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e((string)($_POST['email'] ?? '')) ?>"></label>
          <label class="form-field">Mobile number<input name="phone" type="tel" autocomplete="tel" placeholder="01XXXXXXXXX" required maxlength="24" value="<?= e((string)($_POST['phone'] ?? '')) ?>"></label>
          <label class="form-field">Delivery address<textarea name="address" autocomplete="street-address" rows="3" required maxlength="500"><?= e((string)($_POST['address'] ?? '')) ?></textarea></label>
          <label class="form-field">Password<input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
          <label class="form-field">Confirm password<input name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
          <p class="account-hint">Use at least 12 characters. Your details are used to prepare and deliver your orders.</p>
          <button class="button button-primary button-wide" type="submit">Create account</button>
        </form>
      </section>
    </div>
  <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
