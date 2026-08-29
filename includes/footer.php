<footer class="footer-section text-light pt-5 pb-4 mt-5">
  <div class="container">
    <div class="row gy-4">
      <div class="col-lg-4 col-md-6">
        <h5 class="fw-bold mb-3"><i class="bi bi-houses-fill me-1"></i>PropertyHub</h5>
        <p class="text-secondary small">Pakistan's modern platform for finding houses, apartments, offices and commercial properties in the best locations.</p>
        <div class="d-flex gap-3 fs-5 mt-3">
          <a href="#" class="text-light"><i class="bi bi-facebook"></i></a>
          <a href="#" class="text-light"><i class="bi bi-instagram"></i></a>
          <a href="#" class="text-light"><i class="bi bi-twitter-x"></i></a>
          <a href="#" class="text-light"><i class="bi bi-linkedin"></i></a>
        </div>
      </div>
      <div class="col-lg-2 col-md-6">
        <h6 class="fw-bold mb-3">Quick Links</h6>
        <ul class="list-unstyled small">
          <li class="mb-2"><a href="<?= BASE_URL ?>index.php" class="footer-link">Home</a></li>
          <li class="mb-2"><a href="<?= BASE_URL ?>properties.php" class="footer-link">Properties</a></li>
          <li class="mb-2"><a href="<?= BASE_URL ?>about.php" class="footer-link">About</a></li>
          <li class="mb-2"><a href="<?= BASE_URL ?>contact.php" class="footer-link">Contact</a></li>
        </ul>
      </div>
      <div class="col-lg-3 col-md-6">
        <h6 class="fw-bold mb-3">Property Types</h6>
        <ul class="list-unstyled small">
          <li class="mb-2"><a href="<?= BASE_URL ?>properties.php?type=House" class="footer-link">House</a></li>
          <li class="mb-2"><a href="<?= BASE_URL ?>properties.php?type=Apartment" class="footer-link">Apartment</a></li>
          <li class="mb-2"><a href="<?= BASE_URL ?>properties.php?type=Villa" class="footer-link">Villa</a></li>
          <li class="mb-2"><a href="<?= BASE_URL ?>properties.php?type=Commercial" class="footer-link">Commercial</a></li>
        </ul>
      </div>
      <div class="col-lg-3 col-md-6">
        <h6 class="fw-bold mb-3">Contact</h6>
        <ul class="list-unstyled small text-secondary">
          <li class="mb-2"><i class="bi bi-envelope me-2"></i>info@propertyhub.test</li>
          <li class="mb-2"><i class="bi bi-telephone me-2"></i>+92 300 1234567</li>
          <li class="mb-2"><i class="bi bi-geo-alt me-2"></i>Blue Area, Islamabad, Pakistan</li>
        </ul>
      </div>
    </div>
    <hr class="border-secondary mt-4">
    <p class="text-center small text-secondary mb-0">&copy; <?= date('Y') ?> PropertyHub. All rights reserved.</p>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
  window.BASE_URL = <?= json_encode(BASE_URL) ?>;
  window.CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;
  window.IS_LOGGED_IN = <?= isLoggedIn() ? 'true' : 'false' ?>;
</script>
<script src="<?= BASE_URL ?>assets/js/script.js"></script>
</body>
</html>
