<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');
$admin = currentUser($pdo);
$pageTitle = 'Admin Dashboard - PropertyHub';

$stats = [
    'users'     => $pdo->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch()['c'],
    'agents'    => $pdo->query("SELECT COUNT(*) c FROM users WHERE role='agent'")->fetch()['c'],
    'properties'=> $pdo->query("SELECT COUNT(*) c FROM properties")->fetch()['c'],
    'approved'  => $pdo->query("SELECT COUNT(*) c FROM properties WHERE status='approved'")->fetch()['c'],
    'pending'   => $pdo->query("SELECT COUNT(*) c FROM properties WHERE status='pending'")->fetch()['c'],
    'sold'      => $pdo->query("SELECT COUNT(*) c FROM properties WHERE status='sold'")->fetch()['c'],
    'rented'    => $pdo->query("SELECT COUNT(*) c FROM properties WHERE status='rented'")->fetch()['c'],
    'inquiries' => $pdo->query("SELECT COUNT(*) c FROM inquiries")->fetch()['c'],
];

$recentUsers = $pdo->query("SELECT * FROM users WHERE role='user' ORDER BY created_at DESC LIMIT 5")->fetchAll();
$recentProperties = $pdo->query("SELECT p.*, pt.name AS type_name FROM properties p LEFT JOIN property_types pt ON pt.id=p.property_type_id ORDER BY p.created_at DESC LIMIT 5")->fetchAll();
$recentInquiries = $pdo->query("SELECT i.*, p.title FROM inquiries i JOIN properties p ON p.id=i.property_id ORDER BY i.created_at DESC LIMIT 5")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/admin-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-1">Admin Dashboard</h4>
      <p class="text-muted mb-4">Overview of the PropertyHub platform.</p>

      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="stat-card p-3 text-center"><i class="bi bi-people text-brand fs-4"></i><h4 class="fw-bold mb-0 mt-1"><?= (int)$stats['users'] ?></h4><p class="small text-muted mb-0">Total Users</p></div></div>
        <div class="col-6 col-md-3"><div class="stat-card p-3 text-center"><i class="bi bi-person-badge text-brand fs-4"></i><h4 class="fw-bold mb-0 mt-1"><?= (int)$stats['agents'] ?></h4><p class="small text-muted mb-0">Total Agents</p></div></div>
        <div class="col-6 col-md-3"><div class="stat-card p-3 text-center"><i class="bi bi-houses text-brand fs-4"></i><h4 class="fw-bold mb-0 mt-1"><?= (int)$stats['properties'] ?></h4><p class="small text-muted mb-0">Total Properties</p></div></div>
        <div class="col-6 col-md-3"><div class="stat-card p-3 text-center"><i class="bi bi-chat-dots text-brand fs-4"></i><h4 class="fw-bold mb-0 mt-1"><?= (int)$stats['inquiries'] ?></h4><p class="small text-muted mb-0">Total Inquiries</p></div></div>
        <div class="col-6 col-md-3"><div class="stat-card p-3 text-center"><i class="bi bi-check-circle text-success fs-4"></i><h4 class="fw-bold mb-0 mt-1"><?= (int)$stats['approved'] ?></h4><p class="small text-muted mb-0">Approved</p></div></div>
        <div class="col-6 col-md-3"><div class="stat-card p-3 text-center"><i class="bi bi-hourglass-split text-warning fs-4"></i><h4 class="fw-bold mb-0 mt-1"><?= (int)$stats['pending'] ?></h4><p class="small text-muted mb-0">Pending</p></div></div>
        <div class="col-6 col-md-3"><div class="stat-card p-3 text-center"><i class="bi bi-cash-coin text-secondary fs-4"></i><h4 class="fw-bold mb-0 mt-1"><?= (int)$stats['sold'] ?></h4><p class="small text-muted mb-0">Sold</p></div></div>
        <div class="col-6 col-md-3"><div class="stat-card p-3 text-center"><i class="bi bi-key text-info fs-4"></i><h4 class="fw-bold mb-0 mt-1"><?= (int)$stats['rented'] ?></h4><p class="small text-muted mb-0">Rented</p></div></div>
      </div>

      <div class="row g-4">
        <div class="col-lg-6">
          <div class="dash-sidebar">
            <h6 class="fw-bold mb-3">Recent Users</h6>
            <?php foreach ($recentUsers as $u): ?>
              <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <div>
                  <div class="fw-semibold small"><?= e($u['name']) ?></div>
                  <div class="text-muted" style="font-size:.75rem;"><?= e($u['email']) ?></div>
                </div>
                <span class="text-muted small"><?= date('M j', strtotime($u['created_at'])) ?></span>
              </div>
            <?php endforeach; ?>
            <?php if (!$recentUsers): ?><p class="text-muted small mb-0">No users yet.</p><?php endif; ?>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="dash-sidebar">
            <h6 class="fw-bold mb-3">Recent Properties</h6>
            <?php foreach ($recentProperties as $p): $b = statusBadge($p['status']); ?>
              <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <div>
                  <div class="fw-semibold small"><?= e($p['title']) ?></div>
                  <div class="text-muted" style="font-size:.75rem;"><?= e($p['city']) ?></div>
                </div>
                <span class="badge <?= $b[0] ?>"><?= $b[1] ?></span>
              </div>
            <?php endforeach; ?>
            <?php if (!$recentProperties): ?><p class="text-muted small mb-0">No properties yet.</p><?php endif; ?>
          </div>
        </div>
        <div class="col-12">
          <div class="dash-sidebar">
            <h6 class="fw-bold mb-3">Recent Inquiries</h6>
            <?php foreach ($recentInquiries as $i): ?>
              <div class="d-flex justify-content-between align-items-center py-2 border-bottom flex-wrap">
                <div>
                  <span class="fw-semibold small"><?= e($i['name']) ?></span>
                  <span class="text-muted small"> asked about </span>
                  <span class="small"><?= e($i['title']) ?></span>
                </div>
                <span class="badge <?= $i['status']==='pending'?'bg-warning text-dark':($i['status']==='contacted'?'bg-info text-dark':'bg-success') ?>"><?= ucfirst($i['status']) ?></span>
              </div>
            <?php endforeach; ?>
            <?php if (!$recentInquiries): ?><p class="text-muted small mb-0">No inquiries yet.</p><?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
