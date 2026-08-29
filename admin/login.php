<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn() && currentRole() === 'admin') redirect('admin/dashboard.php');

$pageTitle = 'Admin Login - PropertyHub';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = cleanInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password'])) {
        $errors[] = 'Invalid admin credentials.';
    } elseif ($admin['status'] !== 'active') {
        $errors[] = 'This admin account has been deactivated.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['role'] = 'admin';
        redirect('admin/dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body class="d-flex align-items-center" style="min-height:100vh;background:radial-gradient(ellipse 900px 500px at 15% -10%, rgba(176,138,78,.25), transparent 60%), linear-gradient(165deg,#073D34 0%,#0e453b 45%,#16211D 100%);">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
      <div class="bg-white rounded-16 p-4 shadow-lg">
        <div class="text-center mb-4">
          <i class="bi bi-shield-lock text-brand" style="font-size:2.5rem;"></i>
          <h4 class="fw-bold mt-2 mb-0" style="font-family:'Fraunces',serif;">Admin Panel</h4>
          <p class="text-muted small">PropertyHub Administration</p>
        </div>
        <?php if ($errors): ?>
          <div class="alert alert-danger small"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
        <?php endif; ?>
        <form method="post">
          <?= csrfField() ?>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Email</label>
            <input type="email" name="email" class="form-control" required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-brand w-100">Login to Admin Panel</button>
        </form>
        <hr class="my-3">
        <p class="small text-muted text-center mb-0">Demo: <code>admin@propertyhub.test</code> / <code>Admin@123</code></p>
        <p class="text-center mt-3 mb-0"><a href="<?= BASE_URL ?>index.php" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Website</a></p>
      </div>
    </div>
  </div>
</div>
</body>
</html>
