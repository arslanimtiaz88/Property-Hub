<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');
$admin = currentUser($pdo);
$pageTitle = 'Inquiries - PropertyHub Admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $id = (int)($_POST['inquiry_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['pending','contacted','closed'], true)) {
        $pdo->prepare("UPDATE inquiries SET status = ? WHERE id = ?")->execute([$status, $id]);
        setFlash('success', 'Inquiry status updated.');
    }
    redirect('admin/inquiries.php');
}

$stmt = $pdo->query("SELECT i.*, p.title, p.slug, u.name AS agent_name FROM inquiries i
    JOIN properties p ON p.id = i.property_id
    LEFT JOIN users u ON u.id = i.agent_id
    ORDER BY i.created_at DESC");
$inquiries = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/admin-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-4">All Inquiries</h4>
      <div class="table-responsive table-responsive-card">
        <table class="table align-middle mb-0">
          <thead class="table-light"><tr><th>From</th><th>Property</th><th>Agent</th><th>Message</th><th>Status</th><th>Date</th></tr></thead>
          <tbody>
            <?php foreach ($inquiries as $i): ?>
              <tr>
                <td><?= e($i['name']) ?><div class="small text-muted"><?= e($i['email']) ?></div></td>
                <td><a href="<?= BASE_URL ?>property-details.php?slug=<?= e($i['slug']) ?>" target="_blank" class="text-decoration-none"><?= e($i['title']) ?></a></td>
                <td><?= e($i['agent_name'] ?: '—') ?></td>
                <td class="small" style="max-width:260px;"><?= e(mb_strimwidth($i['message'], 0, 70, '...')) ?></td>
                <td>
                  <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="inquiry_id" value="<?= $i['id'] ?>">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                      <option value="pending" <?= $i['status']==='pending'?'selected':'' ?>>Pending</option>
                      <option value="contacted" <?= $i['status']==='contacted'?'selected':'' ?>>Contacted</option>
                      <option value="closed" <?= $i['status']==='closed'?'selected':'' ?>>Closed</option>
                    </select>
                  </form>
                </td>
                <td class="small text-muted"><?= date('M j, Y', strtotime($i['created_at'])) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$inquiries): ?><tr><td colspan="6" class="text-center text-muted py-4">No inquiries yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
