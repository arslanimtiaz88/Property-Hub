<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');
$admin = currentUser($pdo);
$pageTitle = 'Property Types - PropertyHub Admin';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = cleanInput($_POST['name'] ?? '');
        if ($name === '') {
            $errors[] = 'Type name is required.';
        } else {
            try {
                $pdo->prepare("INSERT INTO property_types (name) VALUES (?)")->execute([$name]);
                setFlash('success', 'Property type added.');
                redirect('admin/property-types.php');
            } catch (PDOException $e) {
                $errors[] = 'That type already exists.';
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = cleanInput($_POST['name'] ?? '');
        if ($name !== '') {
            $pdo->prepare("UPDATE property_types SET name = ? WHERE id = ?")->execute([$name, $id]);
            setFlash('success', 'Property type updated.');
        }
        redirect('admin/property-types.php');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $inUse = $pdo->prepare("SELECT COUNT(*) c FROM properties WHERE property_type_id = ?");
        $inUse->execute([$id]);
        if ($inUse->fetch()['c'] > 0) {
            setFlash('danger', 'Cannot delete: this type is used by existing properties.');
        } else {
            $pdo->prepare("DELETE FROM property_types WHERE id = ?")->execute([$id]);
            setFlash('success', 'Property type deleted.');
        }
        redirect('admin/property-types.php');
    }
}

$types = $pdo->query("SELECT pt.*, (SELECT COUNT(*) FROM properties p WHERE p.property_type_id = pt.id) AS usage_count
    FROM property_types pt ORDER BY pt.name")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/admin-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-4">Property Types</h4>
      <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>

      <div class="dash-sidebar mb-4">
        <h6 class="fw-bold mb-3">Add New Type</h6>
        <form method="post" class="row g-2">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="add">
          <div class="col-md-8"><input type="text" name="name" class="form-control" placeholder="e.g. Penthouse" required></div>
          <div class="col-md-4"><button type="submit" class="btn btn-brand w-100">Add Type</button></div>
        </form>
      </div>

      <div class="table-responsive table-responsive-card">
        <table class="table align-middle mb-0">
          <thead class="table-light"><tr><th>Name</th><th>Properties Using It</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($types as $t): ?>
              <tr>
                <td>
                  <form method="post" class="d-flex gap-2 align-items-center">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                    <input type="text" name="name" value="<?= e($t['name']) ?>" class="form-control form-control-sm" style="max-width:220px;">
                    <button type="submit" class="btn btn-sm btn-outline-brand">Save</button>
                  </form>
                </td>
                <td><?= (int)$t['usage_count'] ?></td>
                <td>
                  <form method="post" onsubmit="return confirm('Delete this property type?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" <?= $t['usage_count'] > 0 ? 'disabled title="In use"' : '' ?>>Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
