<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) redirect('index.php');

$pageTitle = 'Login - PropertyHub';
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = cleanInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Invalid email or password.';
        } elseif ($user['status'] !== 'active') {
            $errors[] = 'Your account has been deactivated. Please contact support.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            setFlash('success', 'Welcome back, ' . $user['name'] . '!');
            if ($user['role'] === 'admin') redirect('admin/dashboard.php');
            if ($user['role'] === 'agent') redirect('agent/dashboard.php');
            redirect('user/dashboard.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5 reveal">
      <div class="auth-card dash-sidebar p-4 p-md-5 rounded-16">
        <div class="auth-badge"><i class="bi bi-houses-fill"></i></div>
        <h2 class="fw-bold text-center mb-1">Welcome Back</h2>
        <p class="text-muted text-center mb-4">Login to your PropertyHub account</p>

        <?php if ($errors): ?>
          <div class="alert alert-danger"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
          <?= csrfField() ?>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Email</label>
            <input type="email" name="email" class="form-control" required value="<?= e($email) ?>">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="forgot-password.php" class="small text-brand text-decoration-none">Forgot Password?</a>
          </div>
          <button type="submit" class="btn btn-brand w-100">Login</button>
        </form>
        <p class="text-center small text-muted mt-3 mb-0">Don't have an account? <a href="register.php" class="text-brand text-decoration-none fw-semibold">Register</a></p>

        <hr class="my-3">
        <p class="small text-muted text-center mb-0">
          Demo: <code>admin@propertyhub.test</code> / <code>Admin@123</code><br>
          Agent: <code>ahmed.raza@propertyhub.test</code> / <code>Pass@123</code><br>
          User: <code>ali.hassan@example.com</code> / <code>Pass@123</code>
        </p>
      </div>
    </div>
  </div>
</div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
