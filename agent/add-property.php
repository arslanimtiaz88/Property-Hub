<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('agent');
$user = currentUser($pdo);
$pageTitle = 'Add Property - PropertyHub';
$errors = [];
$types = $pdo->query("SELECT * FROM property_types ORDER BY name")->fetchAll();

$form = [
    'title' => '', 'property_type_id' => '', 'purpose' => 'sale', 'price' => '', 'area' => '', 'area_unit' => 'Marla',
    'country' => 'Pakistan', 'city' => '', 'area_name' => '', 'address' => '',
    'bedrooms' => 0, 'bathrooms' => 0, 'parking_spaces' => 0, 'year_built' => '',
    'short_description' => '', 'description' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach ($form as $key => $default) {
        $form[$key] = cleanInput($_POST[$key] ?? $default);
    }
    $amenities = $_POST['amenities'] ?? [];

    if ($form['title'] === '') $errors[] = 'Property title is required.';
    if ($form['property_type_id'] === '') $errors[] = 'Please select a property type.';
    if (!is_numeric($form['price']) || $form['price'] <= 0) $errors[] = 'Please enter a valid price.';
    if ($form['city'] === '') $errors[] = 'City is required.';
    if (empty($_FILES['images']['name'][0])) $errors[] = 'Please upload at least one property image.';

    $uploaded = [];
    if (!empty($_FILES['images']['name'][0])) {
        foreach ($_FILES['images']['name'] as $i => $name) {
            if ($name === '') continue;
            $file = [
                'name' => $_FILES['images']['name'][$i],
                'type' => $_FILES['images']['type'][$i],
                'tmp_name' => $_FILES['images']['tmp_name'][$i],
                'error' => $_FILES['images']['error'][$i],
                'size' => $_FILES['images']['size'][$i],
            ];
            $uploadError = '';
            if (validateImageUpload($file, $uploadError)) {
                $newName = storePropertyImage($file);
                if ($newName) $uploaded[] = $newName;
            } else {
                $errors[] = "$name: $uploadError";
            }
        }
    }

    if (!$errors) {
        $slug = generateSlug($pdo, $form['title']);
        $stmt = $pdo->prepare("INSERT INTO properties
            (agent_id, property_type_id, title, slug, purpose, price, area, area_unit, bedrooms, bathrooms, parking_spaces, year_built, country, city, area_name, address, short_description, description, amenities, status)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'pending')");
        $stmt->execute([
            $user['id'], $form['property_type_id'], $form['title'], $slug, $form['purpose'], $form['price'],
            $form['area'] ?: 0, $form['area_unit'], $form['bedrooms'] ?: 0, $form['bathrooms'] ?: 0, $form['parking_spaces'] ?: 0,
            $form['year_built'] ?: null, $form['country'], $form['city'], $form['area_name'], $form['address'],
            $form['short_description'], $form['description'], implode(',', $amenities),
        ]);
        $propertyId = $pdo->lastInsertId();
        foreach ($uploaded as $i => $img) {
            $stmt = $pdo->prepare("INSERT INTO property_images (property_id, image, is_primary) VALUES (?,?,?)");
            $stmt->execute([$propertyId, $img, $i === 0 ? 1 : 0]);
        }
        setFlash('success', 'Property submitted successfully and is pending admin approval.');
        redirect('agent/properties.php');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/agent-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-4">Add New Property</h4>
      <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>

        <div class="dash-sidebar mb-4">
          <h6 class="fw-bold mb-3">Basic Information</h6>
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label small fw-semibold">Property Title</label>
              <input type="text" name="title" class="form-control" required value="<?= e($form['title']) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Property Type</label>
              <select name="property_type_id" class="form-select" required>
                <option value="">Select Type</option>
                <?php foreach ($types as $t): ?>
                  <option value="<?= $t['id'] ?>" <?= (string)$form['property_type_id'] === (string)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Purpose</label>
              <select name="purpose" class="form-select">
                <option value="sale" <?= $form['purpose']==='sale'?'selected':'' ?>>For Sale</option>
                <option value="rent" <?= $form['purpose']==='rent'?'selected':'' ?>>For Rent</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Price (PKR)</label>
              <input type="number" name="price" class="form-control" required value="<?= e($form['price']) ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Area</label>
              <input type="number" step="0.01" name="area" class="form-control" value="<?= e($form['area']) ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Area Unit</label>
              <select name="area_unit" class="form-select">
                <?php foreach (['Marla','Kanal','Sqft'] as $u): ?>
                  <option value="<?= $u ?>" <?= $form['area_unit']===$u?'selected':'' ?>><?= $u ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>

        <div class="dash-sidebar mb-4">
          <h6 class="fw-bold mb-3">Location</h6>
          <div class="row g-3">
            <div class="col-md-4"><label class="form-label small fw-semibold">Country</label><input type="text" name="country" class="form-control" value="<?= e($form['country']) ?>"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">City</label><input type="text" name="city" class="form-control" required value="<?= e($form['city']) ?>"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Area</label><input type="text" name="area_name" class="form-control" value="<?= e($form['area_name']) ?>"></div>
            <div class="col-12"><label class="form-label small fw-semibold">Address</label><input type="text" name="address" class="form-control" value="<?= e($form['address']) ?>"></div>
          </div>
        </div>

        <div class="dash-sidebar mb-4">
          <h6 class="fw-bold mb-3">Property Details</h6>
          <div class="row g-3">
            <div class="col-md-3"><label class="form-label small fw-semibold">Bedrooms</label><input type="number" min="0" name="bedrooms" class="form-control" value="<?= e($form['bedrooms']) ?>"></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Bathrooms</label><input type="number" min="0" name="bathrooms" class="form-control" value="<?= e($form['bathrooms']) ?>"></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Parking Spaces</label><input type="number" min="0" name="parking_spaces" class="form-control" value="<?= e($form['parking_spaces']) ?>"></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Year Built</label><input type="number" name="year_built" class="form-control" value="<?= e($form['year_built']) ?>"></div>
            <div class="col-12"><label class="form-label small fw-semibold">Short Description</label><input type="text" maxlength="255" name="short_description" class="form-control" value="<?= e($form['short_description']) ?>"></div>
            <div class="col-12"><label class="form-label small fw-semibold">Full Description</label><textarea name="description" rows="4" class="form-control"><?= e($form['description']) ?></textarea></div>
          </div>
        </div>

        <div class="dash-sidebar mb-4">
          <h6 class="fw-bold mb-3">Amenities</h6>
          <div class="row g-2">
            <?php foreach (amenityList() as $a): ?>
              <div class="col-6 col-md-3">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="amenities[]" value="<?= e($a) ?>" id="am-<?= md5($a) ?>" <?= in_array($a, $_POST['amenities'] ?? []) ? 'checked' : '' ?>>
                  <label class="form-check-label small" for="am-<?= md5($a) ?>"><?= e($a) ?></label>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="dash-sidebar mb-4">
          <h6 class="fw-bold mb-3">Images</h6>
          <input type="file" name="images[]" class="form-control image-input" data-preview-target="#imgPreview" accept=".jpg,.jpeg,.png,.webp" multiple required>
          <div class="form-text">JPG, JPEG, PNG or WEBP. Max 5MB each. The first image will be used as the primary photo.</div>
          <div id="imgPreview" class="d-flex flex-wrap mt-2"></div>
        </div>

        <button type="submit" class="btn btn-brand px-4">Submit Property for Approval</button>
      </form>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
