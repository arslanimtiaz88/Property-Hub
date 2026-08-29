<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser($pdo);
$pageTitle = 'Dashboard - PropertyHub';

$favCount = $pdo->prepare("SELECT COUNT(*) c FROM favorites WHERE user_id = ?");
$favCount->execute([$user['id']]);
$favCount = $favCount->fetch()['c'];

$inqTotal = $pdo->prepare("SELECT COUNT(*) c FROM inquiries WHERE user_id = ?");
$inqTotal->execute([$user['id']]);
$inqTotal = $inqTotal->fetch()['c'];

$inqPending = $pdo->prepare("SELECT COUNT(*) c FROM inquiries WHERE user_id = ? AND status = 'pending'");
$inqPending->execute([$user['id']]);
$inqPending = $inqPending->fetch()['c'];

$recentFavorites = $pdo->prepare("SELECT p.*, pt.name AS type_name FROM favorites f
    JOIN properties p ON p.id = f.property_id
    LEFT JOIN property_types pt ON pt.id = p.property_type_id
    WHERE f.user_id = ? ORDER BY f.created_at DESC LIMIT 3");
$recentFavorites->execute([$user['id']]);
$recentFavorites = $recentFavorites->fetchAll();
$favoriteIds = array_column($recentFavorites, 'id');

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4">
      <?php include __DIR__ . '/../includes/dashboard-sidebar.php'; ?>
    </div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-1">Welcome, <?= e($user['name']) ?></h4>
      <p class="text-muted mb-4">Here's a quick overview of your PropertyHub account.</p>

      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
          <div class="stat-card p-3 text-center">
            <i class="bi bi-heart text-brand fs-4"></i>
            <h4 class="fw-bold mb-0 mt-1"><?= (int)$favCount ?></h4>
            <p class="small text-muted mb-0">Favorites</p>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stat-card p-3 text-center">
            <i class="bi bi-chat-dots text-brand fs-4"></i>
            <h4 class="fw-bold mb-0 mt-1"><?= (int)$inqTotal ?></h4>
            <p class="small text-muted mb-0">Total Inquiries</p>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stat-card p-3 text-center">
            <i class="bi bi-hourglass-split text-brand fs-4"></i>
            <h4 class="fw-bold mb-0 mt-1"><?= (int)$inqPending ?></h4>
            <p class="small text-muted mb-0">Pending Inquiries</p>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stat-card p-3 text-center">
            <i class="bi bi-patch-check text-brand fs-4"></i>
            <h4 class="fw-bold mb-0 mt-1"><?= $user['status'] === 'active' ? 'Active' : 'Inactive' ?></h4>
            <p class="small text-muted mb-0">Profile Status</p>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Recently Saved</h5>
        <a href="<?= BASE_URL ?>favorites.php" class="small text-brand text-decoration-none">View All</a>
      </div>
      <div class="row g-4">
        <?php foreach ($recentFavorites as $p): ?>
          <div class="col-md-4"><?php include __DIR__ . '/../includes/property-card.php'; ?></div>
        <?php endforeach; ?>
        <?php if (!$recentFavorites): ?>
          <p class="text-muted">No favorites yet — <a href="<?= BASE_URL ?>properties.php">browse properties</a> to save some.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
