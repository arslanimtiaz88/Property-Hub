<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$user = currentUser($pdo);
$pageTitle = 'My Inquiries - PropertyHub';

$stmt = $pdo->prepare("SELECT i.*, p.title, p.slug FROM inquiries i
    JOIN properties p ON p.id = i.property_id
    WHERE i.user_id = ? ORDER BY i.created_at DESC");
$stmt->execute([$user['id']]);
$inquiries = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4">
      <?php include __DIR__ . '/includes/dashboard-sidebar.php'; ?>
    </div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-4">My Inquiries</h4>
      <?php if (!$inquiries): ?>
        <div class="text-center py-5">
          <i class="bi bi-chat-dots display-4 text-muted"></i>
          <p class="mt-3 text-muted">You haven't sent any inquiries yet.</p>
          <a href="properties.php" class="btn btn-brand">Browse Properties</a>
        </div>
      <?php else: ?>
        <div class="table-responsive table-responsive-card">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr><th>Property</th><th>Message</th><th>Status</th><th>Date</th></tr>
            </thead>
            <tbody>
              <?php foreach ($inquiries as $inq): ?>
                <tr>
                  <td><a href="property-details.php?slug=<?= e($inq['slug']) ?>" class="text-decoration-none fw-semibold"><?= e($inq['title']) ?></a></td>
                  <td class="small text-muted" style="max-width:280px;"><?= e(mb_strimwidth($inq['message'], 0, 80, '...')) ?></td>
                  <td><span class="badge <?= $inq['status']==='pending'?'bg-warning text-dark':($inq['status']==='contacted'?'bg-info text-dark':'bg-success') ?>"><?= e(ucfirst($inq['status'])) ?></span></td>
                  <td class="small text-muted"><?= date('M j, Y', strtotime($inq['created_at'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
