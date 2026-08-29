<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');
$admin = currentUser($pdo);
$pageTitle = 'Manage Agents - PropertyHub Admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $userId = (int)($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'revoke') {
        $pdo->prepare("UPDATE users SET role='user' WHERE id=?")->execute([$userId]);
        setFlash('success', 'Agent privileges revoked.');
    } elseif ($action === 'deactivate') {
        $pdo->prepare("UPDATE users SET status='inactive' WHERE id=?")->execute([$userId]);
        setFlash('success', 'Agent deactivated.');
    } elseif ($action === 'activate') {
        $pdo->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$userId]);
        setFlash('success', 'Agent activated.');
    }
    redirect('admin/agents.php');
}

$agents = $pdo->query("SELECT u.*, a.experience_years, a.office,
        (SELECT COUNT(*) FROM properties p WHERE p.agent_id = u.id) AS listings_count
    FROM users u LEFT JOIN agents a ON a.user_id = u.id
    WHERE u.role = 'agent' ORDER BY u.created_at DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/admin-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-4">Manage Agents</h4>
      <div class="table-responsive table-responsive-card">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr><th>Name</th><th>Email</th><th>Office</th><th>Listings</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($agents as $a): ?>
              <tr>
                <td><?= e($a['name']) ?></td>
                <td><?= e($a['email']) ?></td>
                <td><?= e($a['office'] ?: '—') ?></td>
                <td><?= (int)$a['listings_count'] ?></td>
                <td><span class="badge <?= $a['status']==='active'?'bg-success':'bg-secondary' ?>"><?= e(ucfirst($a['status'])) ?></span></td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Actions</button>
                    <ul class="dropdown-menu">
                      <li><a class="dropdown-item" href="<?= BASE_URL ?>agent-details.php?id=<?= $a['id'] ?>" target="_blank">View Profile</a></li>
                      <?php if ($a['status'] === 'active'): ?>
                        <li><form method="post"><?= csrfField() ?><input type="hidden" name="user_id" value="<?= $a['id'] ?>"><input type="hidden" name="action" value="deactivate"><button class="dropdown-item" type="submit">Deactivate</button></form></li>
                      <?php else: ?>
                        <li><form method="post"><?= csrfField() ?><input type="hidden" name="user_id" value="<?= $a['id'] ?>"><input type="hidden" name="action" value="activate"><button class="dropdown-item" type="submit">Activate</button></form></li>
                      <?php endif; ?>
                      <li><form method="post" onsubmit="return confirm('Revoke agent privileges? This user will become a regular user.');"><?= csrfField() ?><input type="hidden" name="user_id" value="<?= $a['id'] ?>"><input type="hidden" name="action" value="revoke"><button class="dropdown-item text-danger" type="submit">Revoke Agent Role</button></form></li>
                    </ul>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$agents): ?><tr><td colspan="6" class="text-center text-muted py-4">No agents found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
