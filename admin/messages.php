<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');
$admin = currentUser($pdo);
$pageTitle = 'Contact Messages - PropertyHub Admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $id = (int)($_POST['message_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_read') {
        $pdo->prepare("UPDATE contact_messages SET status='read' WHERE id=?")->execute([$id]);
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM contact_messages WHERE id=?")->execute([$id]);
        setFlash('success', 'Message deleted.');
    }
    redirect('admin/messages.php');
}

$messages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/admin-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-4">Contact Messages</h4>
      <?php foreach ($messages as $m): ?>
        <div class="dash-sidebar mb-3 <?= $m['status']==='unread' ? 'border-start border-4 border-brand' : '' ?>">
          <div class="d-flex justify-content-between flex-wrap gap-2">
            <div>
              <h6 class="fw-bold mb-1"><?= e($m['subject'] ?: 'No Subject') ?>
                <?php if ($m['status']==='unread'): ?><span class="badge bg-brand ms-2">New</span><?php endif; ?>
              </h6>
              <p class="small text-muted mb-1"><?= e($m['name']) ?> &lt;<?= e($m['email']) ?>&gt;<?= $m['phone'] ? ' &middot; ' . e($m['phone']) : '' ?></p>
              <p class="mb-2"><?= nl2br(e($m['message'])) ?></p>
              <p class="small text-muted mb-0"><?= date('M j, Y g:i A', strtotime($m['created_at'])) ?></p>
            </div>
            <div class="d-flex flex-column gap-2">
              <?php if ($m['status']==='unread'): ?>
                <form method="post"><?= csrfField() ?><input type="hidden" name="message_id" value="<?= $m['id'] ?>"><input type="hidden" name="action" value="mark_read"><button class="btn btn-sm btn-outline-brand w-100" type="submit">Mark Read</button></form>
              <?php endif; ?>
              <form method="post" onsubmit="return confirm('Delete this message?');"><?= csrfField() ?><input type="hidden" name="message_id" value="<?= $m['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger w-100" type="submit">Delete</button></form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$messages): ?><p class="text-muted">No contact messages yet.</p><?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
