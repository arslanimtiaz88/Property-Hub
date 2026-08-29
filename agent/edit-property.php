<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('agent');
$user = currentUser($pdo);
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ? AND agent_id = ?");
$stmt->execute([$id, $user['id']]);
$property = $stmt->fetch();
if (!$property) { setFlash('danger', 'Property not found or you do not have access to it.'); redirect('agent/properties.php'); }

$pageTitle = 'Edit Property - PropertyHub';
$errors = [];
$types = $pdo->query("SELECT * FROM property_types ORDER BY name")->fetchAll();
$selectedAmenities = array_filter(array_map('trim', explode(',', $property['amenities'] ?? '')));

// Handle image delete (separate small form per thumbnail)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_image_id'])) {
    verifyCsrf();
    $imgId = (int)$_POST['delete_image_id'];
    $stmt = $pdo->prepare("SELECT * FROM property_images WHERE id = ? AND property_id = ?");
    $stmt->execute([$imgId, $id]);
    if ($img = $stmt->fetch()) {
        @unlink(ROOT_PATH . '/uploads/properties/' . $img['image']);
        $pdo->prepare("DELETE FROM property_images WHERE id = ?")->execute([$imgId]);
        setFlash('success', 'Image removed.');
    }
    redirect('agent/edit-property.php?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'])) {
    verifyCsrf();
    $form = [
        'title' => cleanInput($_POST['title'] ?? ''),
        'property_type_id' => cleanInput($_POST['property_type_id'] ?? ''),
        'purpose' => cleanInput($_POST['purpose'] ?? 'sale'),
        'price' => cleanInput($_POST['price'] ?? ''),
        'area' => cleanInput($_POST['area'] ?? ''),
        'area_unit' => cleanInput($_POST['area_unit'] ?? 'Marla'),
        'country' => cleanInput($_POST['country'] ?? 'Pakistan'),
        'city' => cleanInput($_POST['city'] ?? ''),
        'area_name' => cleanInput($_POST['area_name'] ?? ''),
        'address' => cleanInput($_POST['address'] ?? ''),
        'bedrooms' => cleanInput($_POST['bedrooms'] ?? 0),
        'bathrooms' => cleanInput($_POST['bathrooms'] ?? 0),
        'parking_spaces' => cleanInput($_POST['parking_spaces'] ?? 0),
        'year_built' => cleanInput($_POST['year_built'] ?? ''),
        'short_description' => cleanInput($_POST['short_description'] ?? ''),
        'description' => cleanInput($_POST['description'] ?? ''),
    ];
    $amenities = $_POST['amenities'] ?? [];

    if ($form['title'] === '') $errors[] = 'Property title is required.';
    if (!is_numeric($form['price']) || $form['price'] <= 0) $errors[] = 'Please enter a valid price.';
    if ($form['city'] === '') $errors[] = 'City is required.';

    $uploaded = [];
    if (!empty($_FILES['images']['name'][0])) {
        foreach ($_FILES['images']['name'] as $i => $name) {
            if ($name === '') continue;
            $file = ['name'=>$_FILES['images']['name'][$i],'type'=>$_FILES['images']['type'][$i],'tmp_name'=>$_FILES['images']['tmp_name'][$i],'error'=>$_FILES['images']['error'][$i],'size'=>$_FILES['images']['size'][$i]];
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
        $slug = generateSlug($pdo, $form['title'], $id);
        // Editing resets an approved listing back to pending so admin can re-review changes
        $newStatus = $property['status'] === 'approved' ? 'pending' : $property['status'];
        $stmt = $pdo->prepare("UPDATE properties SET property_type_id=?, title=?, slug=?, purpose=?, price=?, area=?, area_unit=?,
            bedrooms=?, bathrooms=?, parking_spaces=?, year_built=?, country=?, city=?, area_name=?, address=?,
            short_description=?, description=?, amenities=?, status=? WHERE id=?");
        $stmt->execute([
            $form['property_type_id'], $form['title'], $slug, $form['purpose'], $form['price'], $form['area'] ?: 0, $form['area_unit'],
            $form['bedrooms'] ?: 0, $form['bathrooms'] ?: 0, $form['parking_spaces'] ?: 0, $form['year_built'] ?: null,
            $form['country'], $form['city'], $form['area_name'], $form['address'],
            $form['short_description'], $form['description'], implode(',', $amenities), $newStatus, $id,
        ]);
        $hasPrimary = (bool)$pdo->query("SELECT id FROM property_images WHERE property_id = $id AND is_primary = 1")->fetch();
        foreach ($uploaded as $i => $img) {
            $stmt = $pdo->prepare("INSERT INTO property_images (property_id, image, is_primary) VALUES (?,?,?)");
            $stmt->execute([$id, $img, (!$hasPrimary && $i === 0) ? 1 : 0]);
        }
        setFlash('success', 'Property updated successfully.' . ($newStatus === 'pending' ? ' It will be re-reviewed by an admin.' : ''));
        redirect('agent/properties.php');
    } else {
        $property = array_merge($property, $form);
        $property['amenities'] = implode(',', $amenities);
        $selectedAmenities = $amenities;
    }
}

$images = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, id ASC");
$images->execute([$id]);
$images = $images->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4"><?php include __DIR__ . '/../includes/agent-sidebar.php'; ?></div>
    <div class="col-lg-9">
      <h4 class="fw-bold mb-4">Edit Property</h4>
      <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>

      <div class="dash-sidebar mb-4">
        <h6 class="fw-bold mb-3">Current Images</h6>
        <div class="d-flex flex-wrap gap-3">
          <?php foreach ($images as $img): ?>
            <div class="text-center">
              <img src="<?= e(resolveImageUrl($img['image'])) ?>" style="width:120px;height:90px;object-fit:cover;" class="rounded-16 mb-1" alt="">
              <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="delete_image_id" value="<?= $img['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger confirm-delete" data-confirm-message="Remove this image?">Remove</button>
              </form>
            </div>
          <?php endforeach; ?>
          <?php if (!$images): ?><p class="text-muted small">No images uploaded yet.</p><?php endif; ?>
        </div>
      </div>

      <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>

        <div class="dash-sidebar mb-4">
          <h6 class="fw-bold mb-3">Basic Information</h6>
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label small fw-semibold">Property Title</label>
              <input type="text" name="title" class="form-control" required value="<?= e($property['title']) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Property Type</label>
              <select name="property_type_id" class="form-select" required>
                <?php foreach ($types as $t): ?>
                  <option value="<?= $t['id'] ?>" <?= (string)$property['property_type_id'] === (string)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Purpose</label>
              <select name="purpose" class="form-select">
                <option value="sale" <?= $property['purpose']==='sale'?'selected':'' ?>>For Sale</option>
                <option value="rent" <?= $property['purpose']==='rent'?'selected':'' ?>>For Rent</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Price (PKR)</label>
              <input type="number" name="price" class="form-control" required value="<?= e($property['price']) ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Area</label>
              <input type="number" step="0.01" name="area" class="form-control" value="<?= e($property['area']) ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Area Unit</label>
              <select name="area_unit" class="form-select">
                <?php foreach (['Marla','Kanal','Sqft'] as $u): ?>
                  <option value="<?= $u ?>" <?= $property['area_unit']===$u?'selected':'' ?>><?= $u ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>

        <div class="dash-sidebar mb-4">
          <h6 class="fw-bold mb-3">Location</h6>
          <div class="row g-3">
            <div class="col-md-4"><label class="form-label small fw-semibold">Country</label><input type="text" name="country" class="form-control" value="<?= e($property['country']) ?>"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">City</label><input type="text" name="city" class="form-control" required value="<?= e($property['city']) ?>"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Area</label><input type="text" name="area_name" class="form-control" value="<?= e($property['area_name']) ?>"></div>
            <div class="col-12"><label class="form-label small fw-semibold">Address</label><input type="text" name="address" class="form-control" value="<?= e($property['address']) ?>"></div>
          </div>
        </div>

        <div class="dash-sidebar mb-4">
          <h6 class="fw-bold mb-3">Property Details</h6>
          <div class="row g-3">
            <div class="col-md-3"><label class="form-label small fw-semibold">Bedrooms</label><input type="number" min="0" name="bedrooms" class="form-control" value="<?= e($property['bedrooms']) ?>"></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Bathrooms</label><input type="number" min="0" name="bathrooms" class="form-control" value="<?= e($property['bathrooms']) ?>"></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Parking Spaces</label><input type="number" min="0" name="parking_spaces" class="form-control" value="<?= e($property['parking_spaces']) ?>"></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Year Built</label><input type="number" name="year_built" class="form-control" value="<?= e($property['year_built']) ?>"></div>
            <div class="col-12"><label class="form-label small fw-semibold">Short Description</label><input type="text" maxlength="255" name="short_description" class="form-control" value="<?= e($property['short_description']) ?>"></div>
            <div class="col-12"><label class="form-label small fw-semibold">Full Description</label><textarea name="description" rows="4" class="form-control"><?= e($property['description']) ?></textarea></div>
          </div>
        </div>

        <div class="dash-sidebar mb-4">
          <h6 class="fw-bold mb-3">Amenities</h6>
          <div class="row g-2">
            <?php foreach (amenityList() as $a): ?>
              <div class="col-6 col-md-3">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="amenities[]" value="<?= e($a) ?>" id="am-<?= md5($a) ?>" <?= in_array($a, $selectedAmenities) ? 'checked' : '' ?>>
                  <label class="form-check-label small" for="am-<?= md5($a) ?>"><?= e($a) ?></label>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="dash-sidebar mb-4">
          <h6 class="fw-bold mb-3">Add More Images</h6>
          <input type="file" name="images[]" class="form-control image-input" data-preview-target="#imgPreview" accept=".jpg,.jpeg,.png,.webp" multiple>
          <div class="form-text">JPG, JPEG, PNG or WEBP. Max 5MB each.</div>
          <div id="imgPreview" class="d-flex flex-wrap mt-2"></div>
        </div>

        <button type="submit" class="btn btn-brand px-4">Save Changes</button>
      </form>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
