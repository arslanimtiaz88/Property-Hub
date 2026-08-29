<?php
/**
 * includes/dashboard-sidebar.php
 * Reusable sidebar for user/profile/favorites/inquiries pages.
 * Expects $user (current user array) and BASE_URL to be available.
 * Role-specific dashboards (admin/, agent/) have their own separate sidebar.
 */
$currentPage = basename($_SERVER['PHP_SELF']);
$dashboardUrl = $user['role'] === 'admin' ? 'admin/dashboard.php' : ($user['role'] === 'agent' ? 'agent/dashboard.php' : 'user/dashboard.php');
?>
<div class="dash-sidebar">
  <div class="d-flex align-items-center gap-2 mb-3">
    <img src="<?= e($user['profile_image'] ? BASE_URL . 'uploads/profiles/' . $user['profile_image'] : 'https://ui-avatars.com/api/?background=0B5E4F&color=fff&name=' . urlencode($user['name'])) ?>" class="avatar-sm" alt="<?= e($user['name']) ?>">
    <div>
      <div class="fw-semibold small"><?= e($user['name']) ?></div>
      <div class="text-muted" style="font-size:.75rem;"><?= e(ucfirst($user['role'])) ?></div>
    </div>
  </div>
  <ul class="nav flex-column">
    <li class="nav-item"><a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="<?= BASE_URL . $dashboardUrl ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>profile.php"><i class="bi bi-person me-2"></i>My Profile</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage === 'favorites.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>favorites.php"><i class="bi bi-heart me-2"></i>Favorites</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage === 'my-inquiries.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>my-inquiries.php"><i class="bi bi-chat-dots me-2"></i>My Inquiries</a></li>
    <?php if ($user['role'] === 'agent'): ?>
      <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>agent/properties.php"><i class="bi bi-houses me-2"></i>My Properties</a></li>
      <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>agent/add-property.php"><i class="bi bi-plus-circle me-2"></i>Add Property</a></li>
    <?php endif; ?>
    <li class="nav-item"><hr class="dropdown-divider"></li>
    <li class="nav-item"><a class="nav-link text-danger" href="<?= BASE_URL ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
  </ul>
</div>
