<?php
require_once __DIR__ . '/_init.php';
require_admin();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);
        $fields = [
            'brand_name' => required_string($_POST, 'brand_name', 100),
            'tagline' => required_string($_POST, 'tagline', 160),
            'announcement' => required_string($_POST, 'announcement', 300),
            'seo_description' => required_string($_POST, 'seo_description', 300),
            'delivery_dhaka' => (string)max(0, (int)($_POST['delivery_dhaka'] ?? 0)),
            'delivery_outside' => (string)max(0, (int)($_POST['delivery_outside'] ?? 0)),
        ];
        $statement = db()->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        foreach ($fields as $key => $value) $statement->execute([$key, $value]);
        $_SESSION['admin_notice'] = 'Store settings saved.';
        admin_redirect('settings.php');
    } catch (Throwable $exception) { $error = $exception->getMessage(); }
}
$settings = site_settings();
admin_header('Store settings');
?>
<div class="admin-heading"><div><span class="admin-kicker">Store setup</span><h1>Settings</h1><p>Update your public brand details, delivery fees and SEO description.</p></div></div>
<?php if ($error): ?><div class="admin-error"><?= e($error) ?></div><?php endif; ?>
<section class="admin-panel settings-panel"><form class="admin-form" method="post"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><label>Store name<input name="brand_name" required maxlength="100" value="<?= e($settings['brand_name']) ?>"></label><label>Tagline<input name="tagline" required maxlength="160" value="<?= e($settings['tagline']) ?>"></label><label class="wide">Announcement bar<input name="announcement" required maxlength="300" value="<?= e($settings['announcement']) ?>"></label><label>Inside Dhaka delivery (৳)<input name="delivery_dhaka" type="number" min="0" required value="<?= e((string)$settings['delivery_dhaka']) ?>"></label><label>Outside Dhaka delivery (৳)<input name="delivery_outside" type="number" min="0" required value="<?= e((string)$settings['delivery_outside']) ?>"></label><label class="wide">Default SEO description<textarea name="seo_description" rows="3" maxlength="300" required><?= e($settings['seo_description']) ?></textarea></label><button class="admin-button">Save settings</button></form></section>
<?php admin_footer(); ?>
