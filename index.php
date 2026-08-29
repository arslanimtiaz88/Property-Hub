<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'PropertyHub - Find Your Perfect Property';

// Featured properties
$featured = $pdo->query("SELECT p.*, pt.name AS type_name FROM properties p
    LEFT JOIN property_types pt ON pt.id = p.property_type_id
    WHERE p.status = 'approved' AND p.featured = 1
    ORDER BY p.created_at DESC LIMIT 6")->fetchAll();

// If not enough featured, top up with latest approved
if (count($featured) < 6) {
    $need = 6 - count($featured);
    $excludeIds = array_column($featured, 'id');
    $placeholders = $excludeIds ? implode(',', array_fill(0, count($excludeIds), '?')) : '0';
    $sql = "SELECT p.*, pt.name AS type_name FROM properties p
            LEFT JOIN property_types pt ON pt.id = p.property_type_id
            WHERE p.status = 'approved' AND p.id NOT IN ($placeholders)
            ORDER BY p.created_at DESC LIMIT " . (int)$need;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($excludeIds ?: [0]);
    $featured = array_merge($featured, $stmt->fetchAll());
}

$types = $pdo->query("SELECT * FROM property_types ORDER BY name")->fetchAll();
$favoriteIds = [];
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT property_id FROM favorites WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $favoriteIds = array_column($stmt->fetchAll(), 'property_id');
}

$stats = [
    'properties' => $pdo->query("SELECT COUNT(*) c FROM properties WHERE status='approved'")->fetch()['c'],
    'agents'     => $pdo->query("SELECT COUNT(*) c FROM users WHERE role='agent' AND status='active'")->fetch()['c'],
    'cities'     => $pdo->query("SELECT COUNT(DISTINCT city) c FROM properties WHERE status='approved'")->fetch()['c'],
    'clients'    => $pdo->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch()['c'],
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- HERO -->
<section class="hero-section text-center">
  <div class="container">
    <div class="hero-eyebrow hero-anim d1 justify-content-center">Pakistan's Property Marketplace</div>
    <h1 class="mb-3 hero-anim d2">Find Your <em>Perfect</em> Property</h1>
    <p class="lead mb-0 mx-auto hero-anim d3" style="max-width:640px;">Discover homes, apartments, offices and commercial properties in the best locations.</p>
  </div>
</section>

<div class="container">
  <div class="search-card hero-anim d3">
    <form action="properties.php" method="get" class="row g-3 align-items-end">
      <div class="col-lg-3 col-md-6">
        <label class="form-label small fw-semibold">Keyword</label>
        <input type="text" name="keyword" class="form-control" placeholder="e.g. Modern House">
      </div>
      <div class="col-lg-3 col-md-6">
        <label class="form-label small fw-semibold">Location</label>
        <input type="text" name="location" class="form-control" placeholder="City or area">
      </div>
      <div class="col-lg-2 col-md-4">
        <label class="form-label small fw-semibold">Property Type</label>
        <select name="type" class="form-select">
          <option value="">Any Type</option>
          <?php foreach ($types as $t): ?>
            <option value="<?= e($t['name']) ?>"><?= e($t['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-lg-2 col-md-4">
        <label class="form-label small fw-semibold">Min Price</label>
        <input type="number" name="min_price" class="form-control" placeholder="PKR">
      </div>
      <div class="col-lg-2 col-md-4">
        <label class="form-label small fw-semibold">Max Price</label>
        <input type="number" name="max_price" class="form-control" placeholder="PKR">
      </div>
      <div class="col-12 text-center mt-4">
        <button type="submit" class="btn btn-brand px-5 py-2 fw-semibold"><i class="bi bi-search me-2"></i>Search Property</button>
      </div>
    </form>
  </div>
</div>

<!-- STATS -->
<div class="container mt-5 reveal-stagger reveal">
  <div class="row g-3 text-center">
    <div class="col-6 col-md-3">
      <div class="stat-card p-4"><h3 class="text-brand fw-bold mb-0" style="font-family:var(--font-display);"><?= (int)$stats['properties'] ?>+</h3><p class="text-muted small mb-0">Properties Listed</p></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card p-4"><h3 class="text-brand fw-bold mb-0" style="font-family:var(--font-display);"><?= (int)$stats['agents'] ?>+</h3><p class="text-muted small mb-0">Verified Agents</p></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card p-4"><h3 class="text-brand fw-bold mb-0" style="font-family:var(--font-display);"><?= (int)$stats['cities'] ?>+</h3><p class="text-muted small mb-0">Cities Covered</p></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card p-4"><h3 class="text-brand fw-bold mb-0" style="font-family:var(--font-display);"><?= (int)$stats['clients'] ?>+</h3><p class="text-muted small mb-0">Happy Clients</p></div>
    </div>
  </div>
</div>

<!-- FEATURED PROPERTIES -->
<div class="container mt-5 pt-3">
  <div class="d-flex justify-content-between align-items-end mb-4 reveal">
    <div>
      <div class="section-kicker">Hand-picked</div>
      <h2 class="section-title mb-1">Featured Properties</h2>
      <p class="section-subtitle mb-0">Listings our agents recommend this week.</p>
    </div>
    <a href="properties.php" class="btn btn-outline-brand d-none d-md-inline-block">View All <i class="bi bi-arrow-right ms-1"></i></a>
  </div>
  <div class="row g-4 reveal-stagger reveal">
    <?php if (!$featured): ?>
      <p class="text-muted">No properties available yet. Please check back soon.</p>
    <?php endif; ?>
    <?php foreach ($featured as $p): ?>
      <div class="col-md-6 col-lg-4">
        <?php include __DIR__ . '/includes/property-card.php'; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="text-center mt-4 d-md-none">
    <a href="properties.php" class="btn btn-outline-brand">View All Properties</a>
  </div>
</div>

<!-- WHY CHOOSE US -->
<div class="container mt-5 pt-3">
  <div class="text-center mb-2 reveal">
    <div class="section-kicker justify-content-center">Why PropertyHub</div>
    <h2 class="section-title">Built On Trust</h2>
  </div>
  <div class="row g-4 text-center reveal-stagger reveal">
    <div class="col-md-4">
      <div class="p-4">
        <div class="icon-tile"><i class="bi bi-shield-check"></i></div>
        <h5 class="fw-bold mt-1" style="font-family:var(--font-display);">Verified Listings</h5>
        <p class="text-muted small">Every property is reviewed and approved by our admin team before going live.</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-4">
        <div class="icon-tile"><i class="bi bi-people"></i></div>
        <h5 class="fw-bold mt-1" style="font-family:var(--font-display);">Trusted Agents</h5>
        <p class="text-muted small">Work with experienced, licensed agents who know the local market inside out.</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-4">
        <div class="icon-tile"><i class="bi bi-lightning-charge"></i></div>
        <h5 class="fw-bold mt-1" style="font-family:var(--font-display);">Fast Inquiries</h5>
        <p class="text-muted small">Message an agent directly and get a response quickly through your dashboard.</p>
      </div>
    </div>
  </div>
</div>

<div class="mb-5"></div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
