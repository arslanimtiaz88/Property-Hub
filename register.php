<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) redirect('index.php');

$pageTitle = 'Register - PropertyHub';
$errors = [];
$name = $email = $phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name     = cleanInput($_POST['name'] ?? '');
    $email    = cleanInput($_POST['email'] ?? '');
    $phone    = cleanInput($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    // Security: role is always forced to 'user' here — never trust a role field from the client.
    // Agent privileges must be granted by an admin after registration.

    if ($name === '') $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role, status) VALUES (?,?,?,?, 'user', 'active')");
        $stmt->execute([$name, $email, $phone, $hash]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = $pdo->lastInsertId();
        $_SESSION['role'] = 'user';
        setFlash('success', 'Welcome to PropertyHub, ' . $name . '! Your account has been created.');
        redirect('user/dashboard.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-7 col-lg-6 reveal">
      <div class="auth-card dash-sidebar p-4 p-md-5 rounded-16">
        <div class="auth-badge"><i class="bi bi-person-plus-fill"></i></div>
        <h2 class="fw-bold text-center mb-1">Create Your Account</h2>
        <p class="text-muted text-center mb-4">Join PropertyHub to save favorites and contact agents</p>

        <?php if ($errors): ?>
          <div class="alert alert-danger"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
          <?= csrfField() ?>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Full Name</label>
            <input type="text" name="name" class="form-control" required value="<?= e($name) ?>">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Email</label>
            <input type="email" name="email" class="form-control" required value="<?= e($email) ?>">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= e($phone) ?>">
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Password</label>
              <input type="password" name="password" class="form-control" required minlength="6">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Confirm Password</label>
              <input type="password" name="confirm_password" class="form-control" required minlength="6">
            </div>
          </div>
          <p class="small text-muted">New accounts are registered as a standard <strong>user</strong>. To list properties, ask an admin to upgrade your account to an agent.</p>
          <button type="submit" class="btn btn-brand w-100">Create Account</button>
        </form>
        <p class="text-center small text-muted mt-3 mb-0">Already have an account? <a href="login.php" class="text-brand text-decoration-none fw-semibold">Login</a></p>
      </div>
    </div>
  </div>
</div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
