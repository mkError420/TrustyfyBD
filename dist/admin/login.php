<?php
require_once __DIR__ . '/_init.php';
if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . app_url('admin/index.php'));
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $query = db()->prepare('SELECT id, email, password_hash FROM admins WHERE email=? LIMIT 1');
        $query->execute([$email]);
        $admin = $query->fetch();
        if ($admin && password_verify((string)($_POST['password'] ?? ''), $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_email'] = $admin['email'];
            header('Location: ' . app_url('admin/index.php'));
            exit;
        }
        $error = 'Email or password is incorrect.';
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        $error = 'Unable to sign in. Check that the database is configured.';
    }
}
admin_header('Admin sign in');
?>
<section class="admin-login">
  <a class="admin-brand" style="padding:0;margin:0;border:0" href="<?= e(app_url('index.php')) ?>">
    <span class="brand-mark">T</span>
    <span>TrustifyBD <small>STORE ADMINISTRATION</small></span>
  </a>
  <h1>Welcome back</h1>
  <p>Sign in to manage products, orders, and store settings.</p>
  <?php if ($error): ?>
    <div class="admin-error"><?= e($error) ?></div>
  <?php endif; ?>
  <form method="post">
    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
    <label>Email address<input name="email" type="email" required autocomplete="username" placeholder="admin@trustifybd.com"></label>
    <label>Password<input name="password" type="password" required autocomplete="current-password" placeholder="••••••••••••"></label>
    <button class="admin-button" type="submit">Sign in →</button>
  </form>
  <a class="admin-back" href="<?= e(app_url('index.php')) ?>">← Back to storefront</a>
</section>
<?php admin_footer(); ?>
