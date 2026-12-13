<?php
require_once __DIR__ . '/_init.php';
$next = (string)($_GET['next'] ?? $_POST['next'] ?? '');
$next = $next === 'checkout' ? 'checkout' : 'account';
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
            customer_redirect_after_login((int)$signedIn['id'], $next);
        }
        if ($action === 'register') {
            customer_redirect_after_login(register_customer($_POST), $next);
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

$pageTitle = $customer ? 'My account' : 'Sign in or create an account';
require dirname(__DIR__) . '/components/header.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="breadcrumbs"><a href="<?= e(app_url('index.php')) ?>">Home</a> / <span>Customer account</span></div>
    <span class="eyebrow">Your TrustifyBD account</span>
    <h1><?= $customer ? 'Welcome, ' . e($customer['name']) : 'Your account, your orders.' ?></h1>
    <p>Manage your delivery details and keep track of your orders in one place.</p>
  </div>
</section>
<section class="section container account-section">
  <?php if ($notice !== ''): ?><div class="form-message"><?= e($notice) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="form-message error-message"><?= e($error) ?></div><?php endif; ?>
  <?php if ($next === 'checkout' && !empty($_GET['complete']) && (!$customer || !customer_profile_complete($customer))): ?>
    <div class="form-message">Sign in or create an account with your delivery details to continue to checkout.</div>
  <?php endif; ?>

  <?php if ($customer): ?>
    <div class="account-dashboard">
      <section class="form-card account-panel">
        <div class="account-panel-heading">
          <div><span class="eyebrow">Profile</span><h2>Delivery details</h2></div>
          <form method="post">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="logout">
            <button class="button button-outline" type="submit">Sign out</button>
          </form>
        </div>
        <p class="account-email"><strong>Email</strong><span><?= e($customer['email']) ?></span></p>
        <form class="account-profile-form" method="post">
          <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="update-profile">
          <input type="hidden" name="next" value="<?= e($next) ?>">
          <label class="form-field">Full name<input name="name" autocomplete="name" required maxlength="120" value="<?= e($customer['name']) ?>"></label>
          <label class="form-field">Mobile number<input name="phone" type="tel" autocomplete="tel" placeholder="01XXXXXXXXX" required maxlength="24" value="<?= e($customer['phone'] ?? '') ?>"></label>
          <label class="form-field">Delivery address<textarea name="address" autocomplete="street-address" rows="3" required maxlength="500"><?= e($customer['address'] ?? '') ?></textarea></label>
          <button class="button button-primary" type="submit">Save details</button>
        </form>
      </section>
      <section class="account-orders">
        <div class="account-panel-heading"><div><span class="eyebrow">Order history</span><h2>Your orders</h2></div></div>
        <?php $orders = customer_orders((int)$customer['id']); ?>
        <?php if (!$orders): ?>
          <div class="empty-state"><p>You have not placed an order yet.</p><a class="button button-primary" href="<?= e(app_url('shop.php')) ?>">Explore the shop</a></div>
        <?php else: ?>
          <?php foreach ($orders as $order): ?>
            <article class="account-order">
              <div class="account-order-heading">
                <strong><?= e($order['order_code']) ?></strong>
                <span class="account-order-status"><?= e($order['status']) ?></span>
              </div>
              <p><?= e(date('M j, Y', strtotime((string)$order['created_at']))) ?> · Total <strong>৳<?= number_format((float)$order['total']) ?></strong></p>
              <ul>
                <?php foreach ($order['items'] as $item): ?>
                  <li><?= e($item['product_name']) ?> × <?= (int)$item['quantity'] ?></li>
                <?php endforeach; ?>
              </ul>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>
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
          <label class="form-field">Email address<input name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e((string)($_POST['email'] ?? '')) ?>"></label>
          <label class="form-field">Password<input name="password" type="password" autocomplete="current-password" required></label>
          <button class="button button-primary button-wide" type="submit">Sign in</button>
        </form>
        <?php if (customer_google_is_configured()): ?>
          <a class="button button-outline button-wide google-signin" href="<?= e(app_url('backend/api/customer-auth.php?action=google-start' . ($next === 'checkout' ? '&next=checkout' : ''))) ?>">Continue with Google</a>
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
