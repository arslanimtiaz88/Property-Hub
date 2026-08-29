<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$user = currentUser($pdo);
$pageTitle = 'My Favorites - PropertyHub';

$stmt = $pdo->prepare("SELECT p.*, pt.name AS type_name FROM favorites f
    JOIN properties p ON p.id = f.property_id
    LEFT JOIN property_types pt ON pt.id = p.property_type_id
    WHERE f.user_id = ? ORDER BY f.created_at DESC");
$stmt->execute([$user['id']]);
$favorites = $stmt->fetchAll();
$favoriteIds = array_column($favorites, 'id');

require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4">
      <?php include __DIR__ . '/includes/dashboard-sidebar.php'; ?>
    </div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-4">My Favorite Properties</h4>
      <div class="row g-4">
        <?php if (!$favorites): ?>
          <div class="col-12 text-center py-5">
            <i class="bi bi-heart display-4 text-muted"></i>
            <p class="mt-3 text-muted">You haven't saved any properties yet.</p>
            <a href="properties.php" class="btn btn-brand">Browse Properties</a>
          </div>
        <?php endif; ?>
        <?php foreach ($favorites as $p): ?>
          <div class="col-md-6 col-xl-4 favorite-item">
            <?php $favBtnRemove = true; include __DIR__ . '/includes/property-card.php'; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<script>
  // Mark favorite buttons on this page to remove their card on unfavorite
  document.querySelectorAll('.favorite-item .favorite-btn').forEach(function (btn) {
    btn.setAttribute('data-remove-on-unfavorite', '1');
  });
  // jQuery reads data() attrs on click time, so also set via jQuery data cache
  $(function(){ $('.favorite-item .favorite-btn').data('remove-on-unfavorite', true); });
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
