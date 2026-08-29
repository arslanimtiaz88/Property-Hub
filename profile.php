<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$user = currentUser($pdo);
$pageTitle = 'My Profile - PropertyHub';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name  = cleanInput($_POST['name'] ?? '');
    $phone = cleanInput($_POST['phone'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';

    if ($name === '') $errors[] = 'Name is required.';

    if (!$errors && $newPassword !== '') {
        if (!password_verify($currentPassword, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($newPassword) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        }
    }

    $profileImage = $user['profile_image'];
    if (!empty($_FILES['profile_image']['name'])) {
        $uploadError = '';
        if (validateImageUpload($_FILES['profile_image'], $uploadError)) {
            $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            $newName = uniqid('user_', true) . '.' . preg_replace('/[^a-z0-9]/', '', $ext);
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], ROOT_PATH . '/uploads/profiles/' . $newName)) {
                $profileImage = $newName;
            }
        } else {
            $errors[] = $uploadError;
        }
    }

    if (!$errors) {
        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET name=?, phone=?, profile_image=?, password=? WHERE id=?");
            $stmt->execute([$name, $phone, $profileImage, $hash, $user['id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name=?, phone=?, profile_image=? WHERE id=?");
            $stmt->execute([$name, $phone, $profileImage, $user['id']]);
        }
        setFlash('success', 'Profile updated successfully.');
        redirect('profile.php');
    }
    $user = array_merge($user, ['name' => $name, 'phone' => $phone]);
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <div class="col-lg-3 mb-4">
      <?php include __DIR__ . '/includes/dashboard-sidebar.php'; ?>
    </div>
    <div class="col-lg-9">
      <div class="dash-sidebar">
        <h4 class="fw-bold mb-4">My Profile</h4>
        <?php if ($errors): ?>
          <div class="alert alert-danger"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
          <?= csrfField() ?>
          <div class="d-flex align-items-center gap-3 mb-4">
            <img src="<?= e($user['profile_image'] ? BASE_URL . 'uploads/profiles/' . $user['profile_image'] : 'https://ui-avatars.com/api/?background=0B5E4F&color=fff&name=' . urlencode($user['name'])) ?>"
                 style="width:80px;height:80px;object-fit:cover;border-radius:50%;" alt="Profile photo">
            <div>
              <label class="form-label small fw-semibold d-block">Update Photo</label>
              <input type="file" name="profile_image" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
            </div>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Full Name</label>
              <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Email</label>
              <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Phone</label>
              <input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Role</label>
              <input type="text" class="form-control" value="<?= e(ucfirst($user['role'])) ?>" disabled>
            </div>
          </div>
          <hr class="my-4">
          <h6 class="fw-bold mb-3">Change Password</h6>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Current Password</label>
              <input type="password" name="current_password" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">New Password</label>
              <input type="password" name="new_password" class="form-control" minlength="6">
            </div>
          </div>
          <button type="submit" class="btn btn-brand px-4">Save Changes</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
