<?php
/**
 * includes/property-results.php
 * Renders the property grid + pagination. Expects $properties, $total, $page,
 * $totalPages, $favoriteIds, $pdo to already be set (see property-filter.php).
 * Used both for a normal page load and as the AJAX response fragment.
 */
?>
<p class="text-muted mb-3"><?= (int)$total ?> propert<?= $total === 1 ? 'y' : 'ies' ?> found</p>
<div class="row g-4">
  <?php if (!$properties): ?>
    <div class="col-12">
      <div class="text-center py-5">
        <i class="bi bi-search display-4 text-muted"></i>
        <p class="mt-3 text-muted">No properties matched your search. Try adjusting your filters.</p>
      </div>
    </div>
  <?php endif; ?>
  <?php foreach ($properties as $p): ?>
    <div class="col-md-6 col-lg-4">
      <?php include __DIR__ . '/property-card.php'; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($totalPages > 1): ?>
<nav class="mt-4">
  <ul class="pagination justify-content-center flex-wrap">
    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
      <a class="page-link ajax-page-link" href="<?= buildQuery(['page' => $page - 1]) ?>" data-page="<?= $page - 1 ?>">Previous</a>
    </li>
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
      <li class="page-item <?= $i === $page ? 'active' : '' ?>">
        <a class="page-link ajax-page-link" href="<?= buildQuery(['page' => $i]) ?>" data-page="<?= $i ?>"><?= $i ?></a>
      </li>
    <?php endfor; ?>
    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
      <a class="page-link ajax-page-link" href="<?= buildQuery(['page' => $page + 1]) ?>" data-page="<?= $page + 1 ?>">Next</a>
    </li>
  </ul>
</nav>
<?php endif; ?>
