<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('agent');
$user = currentUser($pdo);
$pageTitle = 'My Properties - PropertyHub';

$statusFilter = $_GET['status'] ?? '';
$where = "agent_id = ?";
$params = [$user['id']];
if ($statusFilter) { $where .= " AND status = ?"; $params[] = $statusFilter; }

$stmt = $pdo->prepare("SELECT p.*, pt.name AS type_name, (SELECT image FROM property_images pi WHERE pi.property_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS thumb
    FROM properties p LEFT JOIN property_types pt ON pt.id = p.property_type_id
    WHERE $where ORDER BY p.created_at DESC");
$stmt->execute($params);
$properties = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/agent-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h4 class="fw-bold mb-0">My Properties</h4>
        <a href="<?= BASE_URL ?>agent/add-property.php" class="btn btn-brand"><i class="bi bi-plus-circle me-2"></i>Add Property</a>
      </div>

      <div class="mb-3 d-flex gap-2 flex-wrap">
        <a href="properties.php" class="btn btn-sm <?= !$statusFilter ? 'btn-brand' : 'btn-outline-secondary' ?>">All</a>
        <?php foreach (['pending','approved','rejected','sold','rented','inactive'] as $s): ?>
          <a href="properties.php?status=<?= $s ?>" class="btn btn-sm <?= $statusFilter===$s ? 'btn-brand' : 'btn-outline-secondary' ?>"><?= ucfirst($s) ?></a>
        <?php endforeach; ?>
      </div>

      <div class="table-responsive table-responsive-card">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr><th>Image</th><th>Title</th><th>Type</th><th>Price</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($properties as $p): $b = statusBadge($p['status']); ?>
              <tr id="prop-row-<?= $p['id'] ?>">
                <td><img src="<?= e(resolveImageUrl($p['thumb'])) ?>" style="width:70px;height:50px;object-fit:cover;" class="rounded" alt=""></td>
                <td><a href="<?= BASE_URL ?>property-details.php?slug=<?= e($p['slug']) ?>" class="text-decoration-none fw-semibold"><?= e($p['title']) ?></a><div class="small text-muted"><?= e($p['city']) ?></div></td>
                <td><?= e($p['type_name']) ?></td>
                <td><?= formatPrice($p['price']) ?></td>
                <td><span class="badge <?= $b[0] ?>"><?= $b[1] ?></span></td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Actions</button>
                    <ul class="dropdown-menu">
                      <li><a class="dropdown-item" href="<?= BASE_URL ?>agent/edit-property.php?id=<?= $p['id'] ?>"><i class="bi bi-pencil me-2"></i>Edit</a></li>
                      <li><a class="dropdown-item property-action" data-id="<?= $p['id'] ?>" data-action="sold" href="#"><i class="bi bi-check2-circle me-2"></i>Mark Sold</a></li>
                      <li><a class="dropdown-item property-action" data-id="<?= $p['id'] ?>" data-action="rented" href="#"><i class="bi bi-key me-2"></i>Mark Rented</a></li>
                      <li><a class="dropdown-item property-action" data-id="<?= $p['id'] ?>" data-action="inactive" href="#"><i class="bi bi-eye-slash me-2"></i>Deactivate</a></li>
                      <li><hr class="dropdown-divider"></li>
                      <li><a class="dropdown-item text-danger confirm-delete property-action" data-confirm-message="Delete this property permanently?" data-id="<?= $p['id'] ?>" data-action="delete" href="#"><i class="bi bi-trash me-2"></i>Delete</a></li>
                    </ul>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$properties): ?><tr><td colspan="6" class="text-center text-muted py-4">No properties found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>
$(function(){
  $('.property-action').on('click', function(e){
    e.preventDefault();
    if ($(this).hasClass('confirm-delete') && !confirm($(this).data('confirm-message'))) return;
    var id = $(this).data('id'), action = $(this).data('action');
    $.post(BASE_URL + 'ajax/property-status.php', { property_id: id, action: action, csrf_token: CSRF_TOKEN }, function(res){
      if (res.status === 'success') { location.reload(); } else { alert(res.message); }
    }, 'json');
  });
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
