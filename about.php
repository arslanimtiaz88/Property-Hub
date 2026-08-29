<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'About Us - PropertyHub';
require_once __DIR__ . '/includes/header.php';

$stats = [
    'properties' => $pdo->query("SELECT COUNT(*) c FROM properties WHERE status='approved'")->fetch()['c'],
    'agents'     => $pdo->query("SELECT COUNT(*) c FROM users WHERE role='agent'")->fetch()['c'],
    'cities'     => $pdo->query("SELECT COUNT(DISTINCT city) c FROM properties")->fetch()['c'],
];
?>
<section class="hero-section text-center" style="padding:90px 0 70px;">
  <div class="container">
    <div class="hero-eyebrow hero-anim d1 justify-content-center">Our Story</div>
    <h1 class="mb-2 hero-anim d2">About PropertyHub</h1>
    <p class="lead mb-0 hero-anim d3">Pakistan's modern platform for finding your perfect property.</p>
  </div>
</section>

<div class="container py-5">
  <div class="row g-5 align-items-center mb-5 reveal">
    <div class="col-lg-6">
      <img src="https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=900&q=80" class="rounded-16 w-100" style="object-fit:cover;max-height:380px;" alt="About PropertyHub">
    </div>
    <div class="col-lg-6">
      <div class="section-kicker">Who We Are</div>
      <h2 class="section-title mb-3">Our Story</h2>
      <p class="text-muted">PropertyHub was built to make finding, listing and managing property in Pakistan simple and transparent. We connect buyers, renters, and verified agents on one clean, modern platform — from a first search to signing the deal.</p>
      <p class="text-muted">Every listing on PropertyHub is reviewed by our team before it goes live, so you can browse with confidence. Whether you're searching for a family home, a rental apartment, or commercial space, our search and filtering tools help you narrow things down fast.</p>
    </div>
  </div>

  <div class="row g-3 text-center mb-5 reveal-stagger reveal">
    <div class="col-md-4"><div class="stat-card p-4"><h3 class="text-brand fw-bold" style="font-family:var(--font-display);"><?= (int)$stats['properties'] ?>+</h3><p class="text-muted small mb-0">Active Listings</p></div></div>
    <div class="col-md-4"><div class="stat-card p-4"><h3 class="text-brand fw-bold" style="font-family:var(--font-display);"><?= (int)$stats['agents'] ?>+</h3><p class="text-muted small mb-0">Verified Agents</p></div></div>
    <div class="col-md-4"><div class="stat-card p-4"><h3 class="text-brand fw-bold" style="font-family:var(--font-display);"><?= (int)$stats['cities'] ?>+</h3><p class="text-muted small mb-0">Cities Covered</p></div></div>
  </div>

  <div class="row g-4 reveal-stagger reveal">
    <div class="col-md-4">
      <div class="p-4 text-center">
        <div class="icon-tile"><i class="bi bi-eye"></i></div>
        <h5 class="fw-bold mt-1" style="font-family:var(--font-display);">Our Mission</h5>
        <p class="text-muted small">Make property search and management transparent, fast, and accessible for everyone.</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-4 text-center">
        <div class="icon-tile"><i class="bi bi-award"></i></div>
        <h5 class="fw-bold mt-1" style="font-family:var(--font-display);">Our Standards</h5>
        <p class="text-muted small">Every property is reviewed by our admin team before it becomes publicly visible.</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-4 text-center">
        <div class="icon-tile"><i class="bi bi-heart"></i></div>
        <h5 class="fw-bold mt-1" style="font-family:var(--font-display);">Our Promise</h5>
        <p class="text-muted small">A clean, honest platform with no hidden fees and no fake listings.</p>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
