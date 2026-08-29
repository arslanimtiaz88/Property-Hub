<?php
$user = isLoggedIn() ? currentUser($pdo) : null;
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm py-3">
  <div class="container">
    <a class="navbar-brand fw-bold fs-4 text-brand" href="<?= BASE_URL ?>index.php">
      <i class="bi bi-houses-fill me-1"></i>PropertyHub
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item"><a class="nav-link <?= $currentPage=='index.php'?'active':'' ?>" href="<?= BASE_URL ?>index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage=='properties.php'?'active':'' ?>" href="<?= BASE_URL ?>properties.php">Properties</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage=='agents.php'?'active':'' ?>" href="<?= BASE_URL ?>agents.php">Agents</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage=='about.php'?'active':'' ?>" href="<?= BASE_URL ?>about.php">About</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage=='contact.php'?'active':'' ?>" href="<?= BASE_URL ?>contact.php">Contact</a></li>
      </ul>
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <?php if ($user): ?>
          <div class="dropdown">
            <button class="btn btn-outline-brand dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
              <i class="bi bi-person-circle"></i> <?= e($user['name']) ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <?php if ($user['role'] === 'admin'): ?>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>admin/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</a></li>
              <?php elseif ($user['role'] === 'agent'): ?>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>agent/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Agent Dashboard</a></li>
              <?php else: ?>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>user/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
              <?php endif; ?>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>profile.php"><i class="bi bi-person me-2"></i>Profile</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>favorites.php"><i class="bi bi-heart me-2"></i>Favorites</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
          </div>
        <?php else: ?>
          <a href="<?= BASE_URL ?>login.php" class="btn btn-outline-brand">Login</a>
          <a href="<?= BASE_URL ?>register.php" class="btn btn-brand">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
