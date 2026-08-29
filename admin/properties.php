<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');
$admin = currentUser($pdo);
$pageTitle = 'Manage Properties - PropertyHub Admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $id = (int)($_POST['property_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $allowed = ['approved','rejected','sold','rented','inactive','pending'];
    if ($action === 'delete') {
        $imgs = $pdo->prepare("SELECT image FROM property_images WHERE property_id = ?");
        $imgs->execute([$id]);
        foreach ($imgs->fetchAll() as $img) {
            @unlink(ROOT_PATH . '/uploads/properties/' . $img['image']);
        }
        $pdo->prepare("DELETE FROM properties WHERE id = ?")->execute([$id]);
        setFlash('success', 'Property deleted.');
    } elseif (in_array($action, $allowed, true)) {
        $pdo->prepare("UPDATE properties SET status = ? WHERE id = ?")->execute([$action, $id]);
        setFlash('success', 'Property status updated to ' . ucfirst($action) . '.');
    }
    redirect('admin/properties.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$where = ['1=1'];
$params = [];
if ($search !== '') { $where[] = "(p.title LIKE ? OR p.city LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($statusFilter) { $where[] = "p.status = ?"; $params[] = $statusFilter; }
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT p.*, pt.name AS type_name, u.name AS agent_name,
        (SELECT image FROM property_images pi WHERE pi.property_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS thumb
    FROM properties p
    LEFT JOIN property_types pt ON pt.id = p.property_type_id
    LEFT JOIN users u ON u.id = p.agent_id
    WHERE $whereSql ORDER BY p.created_at DESC");
$stmt->execute($params);
$properties = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/admin-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-4">Manage Properties</h4>

      <form class="row g-2 mb-3">
        <div class="col-md-6"><input type="text" name="search" class="form-control" placeholder="Search by title or city" value="<?= e($search) ?>"></div>
        <div class="col-md-3">
          <select name="status" class="form-select">
            <option value="">All Statuses</option>
            <?php foreach (['pending','approved','rejected','sold','rented','inactive'] as $s): ?>
              <option value="<?= $s ?>" <?= $statusFilter===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3"><button class="btn btn-brand w-100" type="submit">Filter</button></div>
      </form>

      <div class="table-responsive table-responsive-card">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr><th>Image</th><th>Title</th><th>Agent</th><th>Type</th><th>Location</th><th>Price</th><th>Status</th><th>Date</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($properties as $p): $b = statusBadge($p['status']); ?>
              <tr>
                <td><img src="<?= e(resolveImageUrl($p['thumb'])) ?>" style="width:70px;height:50px;object-fit:cover;" class="rounded" alt=""></td>
                <td><a href="<?= BASE_URL ?>property-details.php?slug=<?= e($p['slug']) ?>" target="_blank" class="text-decoration-none fw-semibold"><?= e($p['title']) ?></a></td>
                <td><?= e($p['agent_name'] ?: '—') ?></td>
                <td><?= e($p['type_name']) ?></td>
                <td><?= e($p['city']) ?></td>
                <td><?= formatPrice($p['price']) ?></td>
                <td><span class="badge <?= $b[0] ?>"><?= $b[1] ?></span></td>
                <td class="small text-muted"><?= date('M j, Y', strtotime($p['created_at'])) ?></td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Actions</button>
                    <ul class="dropdown-menu">
                      <?php if ($p['status'] === 'pending'): ?>
                        <li><form method="post"><?= csrfField() ?><input type="hidden" name="property_id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="approved"><button class="dropdown-item text-success" type="submit"><i class="bi bi-check-circle me-2"></i>Approve</button></form></li>
                        <li><form method="post"><?= csrfField() ?><input type="hidden" name="property_id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="rejected"><button class="dropdown-item text-danger" type="submit"><i class="bi bi-x-circle me-2"></i>Reject</button></form></li>
                      <?php endif; ?>
                      <li><form method="post"><?= csrfField() ?><input type="hidden" name="property_id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="sold"><button class="dropdown-item" type="submit">Mark Sold</button></form></li>
                      <li><form method="post"><?= csrfField() ?><input type="hidden" name="property_id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="rented"><button class="dropdown-item" type="submit">Mark Rented</button></form></li>
                      <li><form method="post"><?= csrfField() ?><input type="hidden" name="property_id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="inactive"><button class="dropdown-item" type="submit">Deactivate</button></form></li>
                      <li><hr class="dropdown-divider"></li>
                      <li><form method="post" onsubmit="return confirm('Delete this property permanently?');"><?= csrfField() ?><input type="hidden" name="property_id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="delete"><button class="dropdown-item text-danger" type="submit"><i class="bi bi-trash me-2"></i>Delete</button></form></li>
                    </ul>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$properties): ?><tr><td colspan="9" class="text-center text-muted py-4">No properties found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
