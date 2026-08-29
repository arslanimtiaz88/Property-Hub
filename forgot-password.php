<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Forgot Password - PropertyHub';
$errors = [];
$sent = false;
$resetLink = null;

// NOTE: This is a self-contained academic-project demo. In production this would
// email a signed reset link via PHPMailer/SMTP instead of showing it on screen.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['new_password'])) {
    verifyCsrf();
    $email = cleanInput($_POST['email'] ?? '');
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $token = bin2hex(random_bytes(20));
        $_SESSION['reset_token'] = $token;
        $_SESSION['reset_user_id'] = $user['id'];
        $resetLink = BASE_URL . 'forgot-password.php?token=' . $token;
    }
    // Always show the same message whether or not the email exists (avoid account enumeration)
    $sent = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'])) {
    verifyCsrf();
    $token = $_POST['token'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    if (empty($_SESSION['reset_token']) || !hash_equals($_SESSION['reset_token'], $token)) {
        $errors[] = 'This reset link is invalid or has expired.';
    } elseif (strlen($newPassword) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    } else {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hash, $_SESSION['reset_user_id']]);
        unset($_SESSION['reset_token'], $_SESSION['reset_user_id']);
        setFlash('success', 'Your password has been reset. Please log in.');
        redirect('login.php');
    }
}

$tokenFromUrl = $_GET['token'] ?? '';
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5 reveal">
      <div class="auth-card dash-sidebar p-4 p-md-5 rounded-16">
        <div class="auth-badge"><i class="bi bi-key-fill"></i></div>

        <?php if ($tokenFromUrl && !empty($_SESSION['reset_token']) && hash_equals($_SESSION['reset_token'], $tokenFromUrl)): ?>
          <h2 class="fw-bold text-center mb-1">Set New Password</h2>
          <p class="text-muted text-center mb-4">Choose a new password for your account</p>
          <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
          <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="token" value="<?= e($tokenFromUrl) ?>">
            <div class="mb-3">
              <label class="form-label small fw-semibold">New Password</label>
              <input type="password" name="new_password" class="form-control" required minlength="6">
            </div>
            <button type="submit" class="btn btn-brand w-100">Reset Password</button>
          </form>

        <?php elseif ($sent): ?>
          <h2 class="fw-bold text-center mb-1">Check Your Email</h2>
          <p class="text-muted text-center mb-4">If an account exists for that address, a reset link has been generated.</p>
          <?php if ($resetLink): ?>
            <div class="alert alert-info small">
              Demo mode (no email server configured) — use this link to continue:<br>
              <a href="<?= e($resetLink) ?>"><?= e($resetLink) ?></a>
            </div>
          <?php endif; ?>
          <a href="login.php" class="btn btn-outline-brand w-100">Back to Login</a>

        <?php else: ?>
          <h2 class="fw-bold text-center mb-1">Forgot Password?</h2>
          <p class="text-muted text-center mb-4">Enter your email and we'll help you reset it</p>
          <form method="post">
            <?= csrfField() ?>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Email</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-brand w-100">Send Reset Link</button>
          </form>
          <p class="text-center small text-muted mt-3 mb-0"><a href="login.php" class="text-brand text-decoration-none">Back to Login</a></p>
        <?php endif; ?>

      </div>
    </div>
  </div>
</div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
