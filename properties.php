<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Browse Properties - PropertyHub';
$types = $pdo->query("SELECT * FROM property_types ORDER BY name")->fetchAll();

require_once __DIR__ . '/includes/property-filter.php';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
  <div class="section-kicker">Browse</div>
  <h1 class="section-title mb-1">Browse Properties</h1>
  <p class="section-subtitle mb-4">Use the filters below to find exactly what you're looking for.</p>

  <div class="row">
    <!-- Filters sidebar -->
    <div class="col-lg-3 mb-4">
      <form id="filterForm" class="dash-sidebar">
        <h6 class="fw-bold mb-3">Filters</h6>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Keyword</label>
          <input type="text" name="keyword" class="form-control" value="<?= e($keyword) ?>" placeholder="Search title or description">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Location</label>
          <input type="text" name="location" class="form-control" value="<?= e($location) ?>" placeholder="City or area">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Property Type</label>
          <select name="type" class="form-select">
            <option value="">Any Type</option>
            <?php foreach ($types as $t): ?>
              <option value="<?= e($t['name']) ?>" <?= $type === $t['name'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Purpose</label>
          <select name="purpose" class="form-select">
            <option value="">Any</option>
            <option value="sale" <?= $purpose === 'sale' ? 'selected' : '' ?>>For Sale</option>
            <option value="rent" <?= $purpose === 'rent' ? 'selected' : '' ?>>For Rent</option>
          </select>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-semibold">Min Price</label>
            <input type="number" name="min_price" class="form-control" value="<?= e($minPrice) ?>">
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Max Price</label>
            <input type="number" name="max_price" class="form-control" value="<?= e($maxPrice) ?>">
          </div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-semibold">Bedrooms+</label>
            <input type="number" min="0" name="bedrooms" class="form-control" value="<?= e($bedrooms) ?>">
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Bathrooms+</label>
            <input type="number" min="0" name="bathrooms" class="form-control" value="<?= e($bathrooms) ?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Sort By</label>
          <select name="sort" class="form-select">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
          </select>
        </div>
        <button type="submit" class="btn btn-brand w-100">Apply Filters</button>
        <a href="properties.php" class="btn btn-outline-secondary w-100 mt-2">Reset</a>
      </form>
    </div>

    <!-- Results -->
    <div class="col-lg-9">
      <div id="resultsContainer">
        <?php include __DIR__ . '/includes/property-results.php'; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
