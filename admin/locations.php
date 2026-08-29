<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');
$admin = currentUser($pdo);
$pageTitle = 'Locations - PropertyHub Admin';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $country = cleanInput($_POST['country'] ?? 'Pakistan');
        $city = cleanInput($_POST['city'] ?? '');
        $area = cleanInput($_POST['area_name'] ?? '');
        if ($city === '' || $area === '') {
            $errors[] = 'City and area are required.';
        } else {
            $pdo->prepare("INSERT INTO locations (country, city, area_name) VALUES (?,?,?)")->execute([$country, $city, $area]);
            setFlash('success', 'Location added.');
            redirect('admin/locations.php');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM locations WHERE id = ?")->execute([$id]);
        setFlash('success', 'Location deleted.');
        redirect('admin/locations.php');
    }
}

$locations = $pdo->query("SELECT * FROM locations ORDER BY country, city, area_name")->fetchAll();
$grouped = [];
foreach ($locations as $l) { $grouped[$l['city']][] = $l; }

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/admin-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-4">Locations</h4>
      <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>

      <div class="dash-sidebar mb-4">
        <h6 class="fw-bold mb-3">Add New Location</h6>
        <form method="post" class="row g-2">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="add">
          <div class="col-md-3"><input type="text" name="country" class="form-control" value="Pakistan" placeholder="Country" required></div>
          <div class="col-md-4"><input type="text" name="city" class="form-control" placeholder="City e.g. Multan" required></div>
          <div class="col-md-3"><input type="text" name="area_name" class="form-control" placeholder="Area e.g. Cantt" required></div>
          <div class="col-md-2"><button type="submit" class="btn btn-brand w-100">Add</button></div>
        </form>
      </div>

      <?php foreach ($grouped as $city => $areas): ?>
        <div class="dash-sidebar mb-3">
          <h6 class="fw-bold mb-3"><i class="bi bi-geo-alt text-brand me-1"></i><?= e($city) ?></h6>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($areas as $a): ?>
              <form method="post" class="d-inline-flex align-items-center gap-1 border rounded-pill px-3 py-1" onsubmit="return confirm('Remove this area?');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                <span class="small"><?= e($a['area_name']) ?></span>
                <button type="submit" class="btn btn-sm btn-link text-danger p-0 ms-1" title="Remove"><i class="bi bi-x-circle"></i></button>
              </form>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$locations): ?><p class="text-muted">No locations added yet.</p><?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
