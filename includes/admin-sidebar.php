<?php
/** includes/admin-sidebar.php - Expects $admin, BASE_URL */
$currentPage = basename($_SERVER['PHP_SELF']);
$links = [
    'dashboard.php' => ['bi-speedometer2', 'Dashboard'],
    'users.php' => ['bi-people', 'Users'],
    'agents.php' => ['bi-person-badge', 'Agents'],
    'properties.php' => ['bi-houses', 'Properties'],
    'property-types.php' => ['bi-tags', 'Property Types'],
    'locations.php' => ['bi-geo-alt', 'Locations'],
    'inquiries.php' => ['bi-chat-dots', 'Inquiries'],
    'messages.php' => ['bi-envelope', 'Contact Messages'],
    'settings.php' => ['bi-gear', 'Settings'],
];
?>
<div class="dash-sidebar">
  <div class="d-flex align-items-center gap-2 mb-3">
    <img src="<?= e($admin['profile_image'] ? BASE_URL . 'uploads/profiles/' . $admin['profile_image'] : 'https://ui-avatars.com/api/?background=0B5E4F&color=fff&name=' . urlencode($admin['name'])) ?>" class="avatar-sm" alt="<?= e($admin['name']) ?>">
    <div>
      <div class="fw-semibold small"><?= e($admin['name']) ?></div>
      <div class="text-muted" style="font-size:.75rem;">Administrator</div>
    </div>
  </div>
  <ul class="nav flex-column">
    <?php foreach ($links as $file => [$icon, $label]): ?>
      <li class="nav-item"><a class="nav-link <?= $currentPage === $file ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/<?= $file ?>"><i class="bi <?= $icon ?> me-2"></i><?= $label ?></a></li>
    <?php endforeach; ?>
    <li class="nav-item"><hr class="dropdown-divider"></li>
    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>index.php" target="_blank"><i class="bi bi-box-arrow-up-right me-2"></i>View Site</a></li>
    <li class="nav-item"><a class="nav-link text-danger" href="<?= BASE_URL ?>admin/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
  </ul>
</div>
