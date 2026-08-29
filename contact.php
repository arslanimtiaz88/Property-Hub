<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Contact Us - PropertyHub';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name    = cleanInput($_POST['name'] ?? '');
    $email   = cleanInput($_POST['email'] ?? '');
    $phone   = cleanInput($_POST['phone'] ?? '');
    $subject = cleanInput($_POST['subject'] ?? '');
    $message = cleanInput($_POST['message'] ?? '');

    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if ($message === '') $errors[] = 'Message cannot be empty.';

    if (!$errors) {
        $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?,?,?,?,?)");
        $stmt->execute([$name, $email, $phone, $subject, $message]);
        setFlash('success', 'Thank you! Your message has been sent. We will get back to you soon.');
        redirect('contact.php');
    }
}

require_once __DIR__ . '/includes/header.php';

$settings = [];
foreach ($pdo->query("SELECT setting_key, setting_value FROM settings") as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<section class="hero-section text-center" style="padding:90px 0 70px;">
  <div class="container">
    <div class="hero-eyebrow hero-anim d1 justify-content-center">Get In Touch</div>
    <h1 class="mb-2 hero-anim d2">Contact Us</h1>
    <p class="lead mb-0 hero-anim d3">We'd love to hear from you — reach out with any questions.</p>
  </div>
</section>

<div class="container py-5">
  <div class="row g-4 reveal">
    <div class="col-lg-4">
      <div class="dash-sidebar h-100">
        <h6 class="fw-bold mb-3">Get in Touch</h6>
        <ul class="list-unstyled text-muted">
          <li class="mb-3"><i class="bi bi-envelope text-brand me-2"></i><?= e($settings['contact_email'] ?? 'info@propertyhub.test') ?></li>
          <li class="mb-3"><i class="bi bi-telephone text-brand me-2"></i><?= e($settings['contact_phone'] ?? '+92 300 1234567') ?></li>
          <li class="mb-3"><i class="bi bi-geo-alt text-brand me-2"></i><?= e($settings['contact_address'] ?? 'Islamabad, Pakistan') ?></li>
        </ul>
        <div class="d-flex gap-3 fs-5 mt-3">
          <a href="#" class="text-brand"><i class="bi bi-facebook"></i></a>
          <a href="#" class="text-brand"><i class="bi bi-instagram"></i></a>
          <a href="#" class="text-brand"><i class="bi bi-twitter-x"></i></a>
        </div>
      </div>
    </div>
    <div class="col-lg-8">
      <div class="dash-sidebar">
        <?php if ($errors): ?>
          <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" novalidate>
          <?= csrfField() ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Name</label>
              <input type="text" name="name" class="form-control" required value="<?= e($_POST['name'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Email</label>
              <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Phone</label>
              <input type="text" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Subject</label>
              <input type="text" name="subject" class="form-control" value="<?= e($_POST['subject'] ?? '') ?>">
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Message</label>
              <textarea name="message" rows="5" class="form-control" required><?= e($_POST['message'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-brand px-4">Send Message</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
