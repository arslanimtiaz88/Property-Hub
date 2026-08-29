<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('agent');
$user = currentUser($pdo);
$pageTitle = 'Agent Dashboard - PropertyHub';

$total = $pdo->prepare("SELECT COUNT(*) c FROM properties WHERE agent_id = ?");
$total->execute([$user['id']]); $total = $total->fetch()['c'];

$approved = $pdo->prepare("SELECT COUNT(*) c FROM properties WHERE agent_id = ? AND status = 'approved'");
$approved->execute([$user['id']]); $approved = $approved->fetch()['c'];

$pending = $pdo->prepare("SELECT COUNT(*) c FROM properties WHERE agent_id = ? AND status = 'pending'");
$pending->execute([$user['id']]); $pending = $pending->fetch()['c'];

$inquiries = $pdo->prepare("SELECT COUNT(*) c FROM inquiries WHERE agent_id = ?");
$inquiries->execute([$user['id']]); $inquiries = $inquiries->fetch()['c'];

$recent = $pdo->prepare("SELECT p.*, pt.name AS type_name FROM properties p
    LEFT JOIN property_types pt ON pt.id = p.property_type_id
    WHERE p.agent_id = ? ORDER BY p.created_at DESC LIMIT 5");
$recent->execute([$user['id']]);
$recent = $recent->fetchAll();

$recentInquiries = $pdo->prepare("SELECT i.*, p.title FROM inquiries i JOIN properties p ON p.id = i.property_id
    WHERE i.agent_id = ? ORDER BY i.created_at DESC LIMIT 5");
$recentInquiries->execute([$user['id']]);
$recentInquiries = $recentInquiries->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/agent-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <div class="d-flex justify-content-between align-items-center mb-1">
        <h4 class="fw-bold mb-0">Welcome, <?= e($user['name']) ?></h4>
        <a href="<?= BASE_URL ?>agent/add-property.php" class="btn btn-brand"><i class="bi bi-plus-circle me-2"></i>Add Property</a>
      </div>
      <p class="text-muted mb-4">Manage your listings and respond to inquiries.</p>

      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="stat-card p-3 text-center"><i class="bi bi-houses text-brand fs-4"></i><h4 class="fw-bold mb-0 mt-1"><?= (int)$total ?></h4><p class="small text-muted mb-0">Total Properties</p></div></div>
        <div class="col-6 col-md-3"><div class="stat-card p-3 text-center"><i class="bi bi-check-circle text-brand fs-4"></i><h4 class="fw-bold mb-0 mt-1"><?= (int)$approved ?></h4><p class="small text-muted mb-0">Approved</p></div></div>
        <div class="col-6 col-md-3"><div class="stat-card p-3 text-center"><i class="bi bi-hourglass-split text-brand fs-4"></i><h4 class="fw-bold mb-0 mt-1"><?= (int)$pending ?></h4><p class="small text-muted mb-0">Pending</p></div></div>
        <div class="col-6 col-md-3"><div class="stat-card p-3 text-center"><i class="bi bi-chat-dots text-brand fs-4"></i><h4 class="fw-bold mb-0 mt-1"><?= (int)$inquiries ?></h4><p class="small text-muted mb-0">Inquiries</p></div></div>
      </div>

      <div class="row g-4">
        <div class="col-lg-7">
          <div class="dash-sidebar">
            <h6 class="fw-bold mb-3">Recent Properties</h6>
            <?php if (!$recent): ?><p class="text-muted small">You haven't added any properties yet.</p><?php endif; ?>
            <?php foreach ($recent as $p): $b = statusBadge($p['status']); ?>
              <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <div>
                  <a href="<?= BASE_URL ?>property-details.php?slug=<?= e($p['slug']) ?>" class="text-decoration-none fw-semibold small"><?= e($p['title']) ?></a>
                  <div class="text-muted" style="font-size:.75rem;"><?= e($p['city']) ?> &middot; <?= formatPrice($p['price']) ?></div>
                </div>
                <span class="badge <?= $b[0] ?>"><?= $b[1] ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="dash-sidebar">
            <h6 class="fw-bold mb-3">Recent Inquiries</h6>
            <?php if (!$recentInquiries): ?><p class="text-muted small">No inquiries yet.</p><?php endif; ?>
            <?php foreach ($recentInquiries as $i): ?>
              <div class="py-2 border-bottom">
                <div class="fw-semibold small"><?= e($i['name']) ?> <span class="text-muted fw-normal">on</span> <?= e($i['title']) ?></div>
                <div class="text-muted small"><?= e(mb_strimwidth($i['message'], 0, 60, '...')) ?></div>
              </div>
            <?php endforeach; ?>
            <a href="<?= BASE_URL ?>agent/inquiries.php" class="small text-brand text-decoration-none d-inline-block mt-2">View All Inquiries</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
