<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
http_response_code(404);
$pageTitle = 'Page Not Found - PropertyHub';
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
<div class="container text-center reveal">
  <div class="error-code mb-2">404</div>
  <i class="bi bi-signpost-split text-brand fs-1"></i>
  <h1 class="mt-3 fw-bold" style="font-family:var(--font-display);">Page Not Found</h1>
  <p class="text-muted mb-4">Sorry, the page you're looking for doesn't exist or has been moved.</p>
  <a href="index.php" class="btn btn-brand px-4">Back to Home</a>
</div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
