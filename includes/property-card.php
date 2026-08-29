<?php
/**
 * includes/property-card.php
 * Reusable Bootstrap property card.
 * Expects: $p (property row, optionally with type_name), $pdo, $favoriteIds (array, optional)
 */
$img = primaryImage($pdo, $p['id']);
$isFav = isset($favoriteIds) && in_array($p['id'], $favoriteIds);
?>
<div class="property-card position-relative">
  <div class="property-thumb-wrap">
    <span class="badge badge-purpose <?= $p['purpose'] === 'sale' ? 'bg-brand' : 'bg-brass' ?>">
      <?= $p['purpose'] === 'sale' ? 'For Sale' : 'For Rent' ?>
    </span>
    <button class="favorite-btn <?= $isFav ? 'active' : '' ?>" data-property-id="<?= (int)$p['id'] ?>" title="Save to favorites">
      <i class="bi <?= $isFav ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
    </button>
    <a href="<?= BASE_URL ?>property-details.php?slug=<?= e($p['slug']) ?>">
      <img src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
    </a>
  </div>
  <div class="card-body">
    <?php if (!empty($p['type_name'])): ?><span class="badge bg-light text-dark border mb-2"><?= e($p['type_name']) ?></span><?php endif; ?>
    <h5 class="mb-1"><a href="<?= BASE_URL ?>property-details.php?slug=<?= e($p['slug']) ?>" class="text-decoration-none text-dark stretched-link-title"><?= e($p['title']) ?></a></h5>
    <p class="text-muted small mb-2"><i class="bi bi-geo-alt me-1"></i><?= e($p['area_name'] ? $p['area_name'] . ', ' : '') ?><?= e($p['city']) ?></p>
    <p class="property-price mb-2"><?= formatPrice($p['price']) ?><?= $p['purpose'] === 'rent' ? '<span class="text-muted small"> /month</span>' : '' ?></p>
    <p class="small text-muted mb-3">
      <?php if ($p['bedrooms'] > 0): ?><i class="bi bi-door-closed me-1"></i><?= (int)$p['bedrooms'] ?> Beds &nbsp;<?php endif; ?>
      <?php if ($p['bathrooms'] > 0): ?><i class="bi bi-droplet me-1"></i><?= (int)$p['bathrooms'] ?> Baths &nbsp;<?php endif; ?>
      <i class="bi bi-arrows-angle-expand me-1"></i><?= number_format($p['area'], 0) ?> <?= e($p['area_unit']) ?>
    </p>
    <a href="<?= BASE_URL ?>property-details.php?slug=<?= e($p['slug']) ?>" class="btn btn-outline-brand w-100">View Details</a>
  </div>
</div>
