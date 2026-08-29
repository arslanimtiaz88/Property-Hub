<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('agent');
$user = currentUser($pdo);
$pageTitle = 'Inquiries - PropertyHub';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $inqId = (int)($_POST['inquiry_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['pending','contacted','closed'], true)) {
        $stmt = $pdo->prepare("UPDATE inquiries SET status = ? WHERE id = ? AND agent_id = ?");
        $stmt->execute([$status, $inqId, $user['id']]);
        setFlash('success', 'Inquiry status updated.');
    }
    redirect('agent/inquiries.php');
}

$stmt = $pdo->prepare("SELECT i.*, p.title, p.slug FROM inquiries i
    JOIN properties p ON p.id = i.property_id
    WHERE i.agent_id = ? ORDER BY i.created_at DESC");
$stmt->execute([$user['id']]);
$inquiries = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/agent-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-4">Inquiries</h4>
      <?php if (!$inquiries): ?>
        <p class="text-muted">No inquiries received yet.</p>
      <?php endif; ?>
      <?php foreach ($inquiries as $i): ?>
        <div class="dash-sidebar mb-3">
          <div class="d-flex justify-content-between flex-wrap gap-2">
            <div>
              <h6 class="fw-bold mb-1"><?= e($i['name']) ?> <span class="text-muted fw-normal small">&mdash; <?= e($i['email']) ?><?= $i['phone'] ? ' &middot; ' . e($i['phone']) : '' ?></span></h6>
              <p class="small text-muted mb-1">On: <a href="<?= BASE_URL ?>property-details.php?slug=<?= e($i['slug']) ?>" class="text-decoration-none"><?= e($i['title']) ?></a></p>
              <p class="mb-2"><?= nl2br(e($i['message'])) ?></p>
              <p class="small text-muted mb-0"><?= date('M j, Y g:i A', strtotime($i['created_at'])) ?></p>
            </div>
            <form method="post" class="d-flex align-items-start gap-2">
              <?= csrfField() ?>
              <input type="hidden" name="inquiry_id" value="<?= $i['id'] ?>">
              <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="pending" <?= $i['status']==='pending'?'selected':'' ?>>Pending</option>
                <option value="contacted" <?= $i['status']==='contacted'?'selected':'' ?>>Contacted</option>
                <option value="closed" <?= $i['status']==='closed'?'selected':'' ?>>Closed</option>
              </select>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
