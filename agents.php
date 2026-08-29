<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Our Agents - PropertyHub';

$agents = $pdo->query("SELECT u.*, a.bio, a.experience_years, a.office,
        (SELECT COUNT(*) FROM properties pr WHERE pr.agent_id = u.id AND pr.status='approved') AS listings_count
    FROM users u LEFT JOIN agents a ON a.user_id = u.id
    WHERE u.role = 'agent' AND u.status = 'active'
    ORDER BY u.name")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="hero-section text-center" style="padding:90px 0 70px;">
  <div class="container">
    <div class="hero-eyebrow hero-anim d1 justify-content-center">Our Team</div>
    <h1 class="mb-2 hero-anim d2">Meet Our Agents</h1>
    <p class="lead mb-0 hero-anim d3">Experienced, verified professionals ready to help you find the right property.</p>
  </div>
</section>

<div class="container py-5">
  <div class="row g-4 reveal-stagger reveal">
    <?php foreach ($agents as $a): ?>
      <div class="col-md-6 col-lg-4">
        <div class="property-card p-4 text-center h-100">
          <img src="<?= e($a['profile_image'] ?: 'https://ui-avatars.com/api/?background=0B5E4F&color=fff&size=128&name=' . urlencode($a['name'])) ?>"
               style="width:96px;height:96px;object-fit:cover;border-radius:50%;" class="mb-3" alt="<?= e($a['name']) ?>">
          <h5 class="fw-bold mb-1"><?= e($a['name']) ?></h5>
          <p class="text-muted small mb-2"><?= (int)($a['experience_years'] ?? 0) ?> years experience &middot; <?= (int)$a['listings_count'] ?> listings</p>
          <p class="text-muted small mb-3"><?= e(mb_strimwidth($a['bio'] ?? '', 0, 100, '...')) ?></p>
          <a href="agent-details.php?id=<?= (int)$a['id'] ?>" class="btn btn-outline-brand w-100">View Profile</a>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$agents): ?>
      <p class="text-muted text-center">No agents to show right now.</p>
    <?php endif; ?>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
