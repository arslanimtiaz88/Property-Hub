<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');
$admin = currentUser($pdo);
$pageTitle = 'Manage Users - PropertyHub Admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $userId = (int)($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($userId === (int)$admin['id'] && in_array($action, ['deactivate', 'delete'], true)) {
        setFlash('danger', 'You cannot deactivate or delete your own admin account.');
    } else {
        if ($action === 'activate') {
            $pdo->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$userId]);
            setFlash('success', 'User activated.');
        } elseif ($action === 'deactivate') {
            $pdo->prepare("UPDATE users SET status='inactive' WHERE id=?")->execute([$userId]);
            setFlash('success', 'User deactivated.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$userId]);
            setFlash('success', 'User deleted.');
        } elseif ($action === 'make_agent') {
            $pdo->prepare("UPDATE users SET role='agent' WHERE id=?")->execute([$userId]);
            $exists = $pdo->prepare("SELECT id FROM agents WHERE user_id=?");
            $exists->execute([$userId]);
            if (!$exists->fetch()) {
                $pdo->prepare("INSERT INTO agents (user_id, experience_years) VALUES (?, 0)")->execute([$userId]);
            }
            setFlash('success', 'User upgraded to agent.');
        }
    }
    redirect('admin/users.php');
}

$search = trim($_GET['search'] ?? '');
$roleFilter = $_GET['role'] ?? '';
$where = ["role != 'admin'"];
$params = [];
if ($search !== '') { $where[] = "(name LIKE ? OR email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($roleFilter) { $where[] = "role = ?"; $params[] = $roleFilter; }
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT * FROM users WHERE $whereSql ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/admin-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-4">Manage Users</h4>

      <form class="row g-2 mb-3">
        <div class="col-md-6"><input type="text" name="search" class="form-control" placeholder="Search by name or email" value="<?= e($search) ?>"></div>
        <div class="col-md-3">
          <select name="role" class="form-select">
            <option value="">All Roles</option>
            <option value="user" <?= $roleFilter==='user'?'selected':'' ?>>User</option>
            <option value="agent" <?= $roleFilter==='agent'?'selected':'' ?>>Agent</option>
          </select>
        </div>
        <div class="col-md-3"><button class="btn btn-brand w-100" type="submit">Search</button></div>
      </form>

      <div class="table-responsive table-responsive-card">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Registered</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td>#<?= $u['id'] ?></td>
                <td><?= e($u['name']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['phone']) ?></td>
                <td><span class="badge bg-light text-dark border"><?= e(ucfirst($u['role'])) ?></span></td>
                <td><span class="badge <?= $u['status']==='active'?'bg-success':'bg-secondary' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                <td class="small text-muted"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Actions</button>
                    <ul class="dropdown-menu">
                      <?php if ($u['role'] === 'user'): ?>
                        <li><form method="post"><?= csrfField() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><input type="hidden" name="action" value="make_agent"><button class="dropdown-item" type="submit">Make Agent</button></form></li>
                      <?php endif; ?>
                      <?php if ($u['status'] === 'active'): ?>
                        <li><form method="post"><?= csrfField() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><input type="hidden" name="action" value="deactivate"><button class="dropdown-item" type="submit">Deactivate</button></form></li>
                      <?php else: ?>
                        <li><form method="post"><?= csrfField() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><input type="hidden" name="action" value="activate"><button class="dropdown-item" type="submit">Activate</button></form></li>
                      <?php endif; ?>
                      <li><hr class="dropdown-divider"></li>
                      <li>
                        <form method="post" onsubmit="return confirm('Delete this user permanently? This cannot be undone.');">
                          <?= csrfField() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><input type="hidden" name="action" value="delete">
                          <button class="dropdown-item text-danger" type="submit">Delete</button>
                        </form>
                      </li>
                    </ul>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?><tr><td colspan="8" class="text-center text-muted py-4">No users found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
