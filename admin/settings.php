<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');
$admin = currentUser($pdo);
$pageTitle = 'Settings - PropertyHub Admin';

$fields = [
    'site_name' => 'Site Name',
    'site_tagline' => 'Tagline',
    'contact_email' => 'Contact Email',
    'contact_phone' => 'Contact Phone',
    'contact_address' => 'Contact Address',
    'currency' => 'Currency Code',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach ($fields as $key => $label) {
        $value = cleanInput($_POST[$key] ?? '');
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute([$key, $value]);
    }
    setFlash('success', 'Settings updated successfully.');
    redirect('admin/settings.php');
}

$settings = [];
foreach ($pdo->query("SELECT setting_key, setting_value FROM settings") as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/admin-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <div class="dash-sidebar">
        <h4 class="fw-bold mb-4">Website Settings</h4>
        <form method="post">
          <?= csrfField() ?>
          <div class="row g-3">
            <?php foreach ($fields as $key => $label): ?>
              <div class="col-md-6">
                <label class="form-label small fw-semibold"><?= e($label) ?></label>
                <input type="text" name="<?= e($key) ?>" class="form-control" value="<?= e($settings[$key] ?? '') ?>">
              </div>
            <?php endforeach; ?>
          </div>
          <button type="submit" class="btn btn-brand px-4 mt-4">Save Settings</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
