<?php
require_once __DIR__ . '/_init.php';
require_admin();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);
        $current = site_settings();
        $uploadedLogo = save_product_image($_FILES['site_logo'] ?? []);
        $removeLogo = isset($_POST['remove_site_logo']);
        $logoUrl = $uploadedLogo ?: ($removeLogo ? '' : (string)$current['site_logo_url']);

        $socialKeys = ['social_facebook' => 'Facebook', 'social_instagram' => 'Instagram', 'social_youtube' => 'YouTube'];
        $socialValues = [];
        foreach ($socialKeys as $key => $label) {
            $url = trim((string)($_POST[$key] ?? ''));
            if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url))) {
                throw new InvalidArgumentException($label . ' link must be a valid http:// or https:// URL.');
            }
            $socialValues[$key] = $url;
        }

        $contactWhatsapp = trim((string)($_POST['contact_whatsapp'] ?? ''));
        $contactMessenger = trim((string)($_POST['contact_messenger'] ?? ''));
        $contactEmail = trim((string)($_POST['contact_email'] ?? ''));
        if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Support email must be a valid email address.');
        }

        $fields = [
            'brand_name' => required_string($_POST, 'brand_name', 100),
            'tagline' => required_string($_POST, 'tagline', 160),
            'announcement' => required_string($_POST, 'announcement', 300),
            'seo_description' => required_string($_POST, 'seo_description', 300),
            'delivery_dhaka' => (string)max(0, (int)($_POST['delivery_dhaka'] ?? 0)),
            'delivery_outside' => (string)max(0, (int)($_POST['delivery_outside'] ?? 0)),
            'site_logo_url' => $logoUrl,
            'contact_whatsapp' => $contactWhatsapp,
            'contact_messenger' => $contactMessenger,
            'contact_email' => $contactEmail,
        ] + $socialValues;

        $statement = db()->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        foreach ($fields as $key => $value) {
            $statement->execute([$key, $value]);
        }
        $_SESSION['admin_notice'] = 'Store settings saved.';
        admin_redirect('settings.php');
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$settings = site_settings();
admin_header('Store settings');
?>
<div class="admin-heading"><div><span class="admin-kicker">Store setup</span><h1>Settings</h1><p>Update your brand logo, public details, social links, delivery fees and SEO description.</p></div></div>
<?php if ($error): ?><div class="admin-error"><?= e($error) ?></div><?php endif; ?>
<section class="admin-panel settings-panel">
  <form class="admin-form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
    <label>Store name<input name="brand_name" required maxlength="100" value="<?= e($settings['brand_name']) ?>"></label>
    <label>Tagline<input name="tagline" required maxlength="160" value="<?= e($settings['tagline']) ?>"></label>

    <label class="wide">Site logo (JPG, PNG, WebP; up to 5 MB)
      <input name="site_logo" type="file" accept="image/jpeg,image/png,image/webp">
      <?php if ($settings['site_logo_url'] !== ''): ?>
        <img class="admin-image-preview" src="<?= e(public_image_url($settings['site_logo_url'])) ?>" alt="Current site logo">
      <?php endif; ?>
    </label>
    <?php if ($settings['site_logo_url'] !== ''): ?>
      <label class="check wide"><input type="checkbox" name="remove_site_logo"> Remove current logo (use default monogram)</label>
    <?php endif; ?>

    <label class="wide">Announcement bar<input name="announcement" required maxlength="300" value="<?= e($settings['announcement']) ?>"></label>
    <label>Inside Dhaka delivery (৳)<input name="delivery_dhaka" type="number" min="0" required value="<?= e((string)$settings['delivery_dhaka']) ?>"></label>
    <label>Outside Dhaka delivery (৳)<input name="delivery_outside" type="number" min="0" required value="<?= e((string)$settings['delivery_outside']) ?>"></label>

    <label>Facebook URL<input name="social_facebook" type="url" maxlength="300" placeholder="https://facebook.com/yourpage" value="<?= e($settings['social_facebook']) ?>"></label>
    <label>Instagram URL<input name="social_instagram" type="url" maxlength="300" placeholder="https://instagram.com/yourhandle" value="<?= e($settings['social_instagram']) ?>"></label>
    <label class="wide">YouTube URL<input name="social_youtube" type="url" maxlength="300" placeholder="https://youtube.com/@yourchannel" value="<?= e($settings['social_youtube']) ?>"></label>

    <label>WhatsApp (number or wa.me link)<input name="contact_whatsapp" maxlength="200" placeholder="017XXXXXXXX or https://wa.me/88017..." value="<?= e($settings['contact_whatsapp']) ?>"></label>
    <label>Messenger (username or m.me link)<input name="contact_messenger" maxlength="200" placeholder="yourpage or https://m.me/yourpage" value="<?= e($settings['contact_messenger']) ?>"></label>
    <label class="wide">Support email (floating mail icon)<input name="contact_email" type="email" maxlength="190" placeholder="support@trustifybd.com" value="<?= e($settings['contact_email']) ?>"></label>

    <label class="wide">Default SEO description<textarea name="seo_description" rows="3" maxlength="300" required><?= e($settings['seo_description']) ?></textarea></label>
    <div class="admin-form-actions"><button class="admin-button">Save settings</button></div>
  </form>
</section>
<?php admin_footer(); ?>
