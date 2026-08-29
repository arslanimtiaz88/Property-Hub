<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT u.*, a.bio, a.experience_years, a.office FROM users u
    LEFT JOIN agents a ON a.user_id = u.id WHERE u.id = ? AND u.role = 'agent'");
$stmt->execute([$id]);
$agent = $stmt->fetch();

if (!$agent) {
    http_response_code(404);
    $pageTitle = 'Agent Not Found - PropertyHub';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="auth-shell"><div class="container text-center reveal"><i class="bi bi-person-x text-brand" style="font-size:3.5rem;"></i><h2 class="mt-3" style="font-family:var(--font-display);">Agent Not Found</h2><a href="agents.php" class="btn btn-brand mt-2">Back to Agents</a></div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$stmt = $pdo->prepare("SELECT p.*, pt.name AS type_name FROM properties p
    LEFT JOIN property_types pt ON pt.id = p.property_type_id
    WHERE p.agent_id = ? AND p.status = 'approved' ORDER BY p.created_at DESC");
$stmt->execute([$id]);
$listings = $stmt->fetchAll();

$favoriteIds = [];
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT property_id FROM favorites WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $favoriteIds = array_column($stmt->fetchAll(), 'property_id');
}

$pageTitle = $agent['name'] . ' - PropertyHub Agent';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
  <div class="dash-sidebar mb-5 text-center text-md-start reveal">
    <div class="row align-items-center g-4">
      <div class="col-md-2 text-center">
        <img src="<?= e($agent['profile_image'] ?: 'https://ui-avatars.com/api/?background=0B5E4F&color=fff&size=128&name=' . urlencode($agent['name'])) ?>"
             style="width:110px;height:110px;object-fit:cover;border-radius:50%;" alt="<?= e($agent['name']) ?>">
      </div>
      <div class="col-md-7">
        <h2 class="fw-bold mb-1"><?= e($agent['name']) ?></h2>
        <p class="text-muted mb-2"><?= (int)($agent['experience_years'] ?? 0) ?> years experience &middot; <?= e($agent['office'] ?: 'PropertyHub') ?></p>
        <p class="text-muted mb-0"><?= e($agent['bio']) ?></p>
      </div>
      <div class="col-md-3 text-md-end">
        <a href="tel:<?= e($agent['phone']) ?>" class="btn btn-brand w-100 mb-2"><i class="bi bi-telephone me-2"></i><?= e($agent['phone']) ?></a>
        <a href="mailto:<?= e($agent['email']) ?>" class="btn btn-outline-brand w-100"><i class="bi bi-envelope me-2"></i>Email</a>
      </div>
    </div>
  </div>

  <div class="section-kicker">Portfolio</div>
  <h4 class="fw-bold mb-4" style="font-family:var(--font-display);">Listings by <?= e($agent['name']) ?> (<?= count($listings) ?>)</h4>
  <div class="row g-4 reveal-stagger reveal">
    <?php foreach ($listings as $p): ?>
      <div class="col-md-6 col-lg-4"><?php include __DIR__ . '/includes/property-card.php'; ?></div>
    <?php endforeach; ?>
    <?php if (!$listings): ?><p class="text-muted">This agent has no active listings right now.</p><?php endif; ?>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
