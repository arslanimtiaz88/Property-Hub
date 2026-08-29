$(function () {

  /* ---------------------------------------------------------
   * NAVBAR — condenses / adds shadow once the page scrolls
   * --------------------------------------------------------- */
  var $nav = $('.navbar');
  function updateNavState() {
    if ($(window).scrollTop() > 12) { $nav.addClass('is-scrolled'); }
    else { $nav.removeClass('is-scrolled'); }
  }
  updateNavState();
  $(window).on('scroll', updateNavState);

  /* ---------------------------------------------------------
   * SCROLL-REVEAL — fade + rise elements into view once
   * Add class="reveal" (single element) or class="reveal-stagger"
   * (reveals its direct children one after another) to opt in.
   * --------------------------------------------------------- */
  var revealTargets = document.querySelectorAll('.reveal, .reveal-stagger');
  if (revealTargets.length && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    revealTargets.forEach(function (el) { io.observe(el); });
  } else {
    revealTargets.forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* ---------------------------------------------------------
   * FAVORITE TOGGLE (AJAX)
   * Buttons must have: class="favorite-btn" data-property-id="X"
   * --------------------------------------------------------- */
  $(document).on('click', '.favorite-btn', function (e) {
    e.preventDefault();
    var $btn = $(this);
    var propertyId = $btn.data('property-id');

    if (!window.IS_LOGGED_IN) {
      window.location.href = BASE_URL + 'login.php';
      return;
    }

    $btn.prop('disabled', true);
    $.ajax({
      url: BASE_URL + 'ajax/favorite.php',
      method: 'POST',
      dataType: 'json',
      data: { property_id: propertyId, csrf_token: window.CSRF_TOKEN },
      success: function (res) {
        if (res.status === 'added') {
          $btn.addClass('active pulse').find('i').removeClass('bi-heart').addClass('bi-heart-fill');
          setTimeout(function () { $btn.removeClass('pulse'); }, 400);
        } else if (res.status === 'removed') {
          $btn.removeClass('active').find('i').removeClass('bi-heart-fill').addClass('bi-heart');
          if ($btn.data('remove-on-unfavorite')) {
            $btn.closest('.favorite-item').fadeOut(200, function () { $(this).remove(); });
          }
        } else {
          alert(res.message || 'Something went wrong.');
        }
      },
      error: function () { alert('Could not update favorite. Please try again.'); },
      complete: function () { $btn.prop('disabled', false); }
    });
  });

  /* ---------------------------------------------------------
   * DELETE CONFIRMATION for property/user/etc rows
   * Any element with class="confirm-delete" triggers a confirm dialog
   * before letting a normal link/form submit proceed.
   * --------------------------------------------------------- */
  $(document).on('click', '.confirm-delete', function (e) {
    var msg = $(this).data('confirm-message') || 'Are you sure you want to delete this? This action cannot be undone.';
    if (!confirm(msg)) {
      e.preventDefault();
    }
  });

  /* ---------------------------------------------------------
   * IMAGE PREVIEW for property image uploads
   * --------------------------------------------------------- */
  $(document).on('change', '.image-input', function () {
    var $preview = $($(this).data('preview-target'));
    $preview.empty();
    Array.prototype.forEach.call(this.files, function (file) {
      var reader = new FileReader();
      reader.onload = function (e) {
        $preview.append('<img src="' + e.target.result + '" class="rounded-16 me-2 mb-2" style="width:110px;height:80px;object-fit:cover;">');
      };
      reader.readAsDataURL(file);
    });
  });

  /* ---------------------------------------------------------
   * LIVE PROPERTY SEARCH / FILTER (used on properties.php)
   * Filters form must have id="filterForm"; results container id="resultsContainer"
   * --------------------------------------------------------- */
  var searchTimer;
  $(document).on('submit', '#filterForm', function (e) {
    e.preventDefault();
    runSearch(1);
  });
  $(document).on('change', '#filterForm select, #filterForm input[type=number]', function () {
    runSearch(1);
  });
  $(document).on('keyup', '#filterForm input[name=keyword]', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () { runSearch(1); }, 450);
  });
  $(document).on('click', '.ajax-page-link', function (e) {
    e.preventDefault();
    runSearch($(this).data('page'));
  });

  function runSearch(page) {
    var $container = $('#resultsContainer');
    if (!$container.length) return;
    var formData = $('#filterForm').serialize() + '&page=' + page;
    $container.html('<div class="text-center py-5"><div class="spinner-border text-brand" role="status"></div><p class="mt-2 text-muted">Loading...</p></div>');
    $.ajax({
      url: BASE_URL + 'ajax/search-properties.php',
      method: 'GET',
      data: formData,
      success: function (html) { $container.html(html); },
      error: function () { $container.html('<div class="alert alert-danger">Error loading properties. Please try again.</div>'); }
    });
  }

  /* ---------------------------------------------------------
   * INQUIRY FORM (AJAX submit with Bootstrap toast feedback)
   * --------------------------------------------------------- */
  $(document).on('submit', '.ajax-inquiry-form', function (e) {
    e.preventDefault();
    var $form = $(this);
    var $btn = $form.find('button[type=submit]');
    var originalText = $btn.text();
    $btn.prop('disabled', true).text('Sending...');

    $.ajax({
      url: BASE_URL + 'ajax/inquiry.php',
      method: 'POST',
      dataType: 'json',
      data: $form.serialize(),
      success: function (res) {
        showToast(res.status === 'success' ? 'success' : 'danger', res.message);
        if (res.status === 'success') $form[0].reset();
      },
      error: function () { showToast('danger', 'Could not send your inquiry. Please try again.'); },
      complete: function () { $btn.prop('disabled', false).text(originalText); }
    });
  });

  function showToast(type, message) {
    var id = 'toast' + Date.now();
    var html = '<div id="' + id + '" class="toast align-items-center text-white bg-' + type + ' border-0" role="alert">' +
      '<div class="d-flex"><div class="toast-body">' + message + '</div>' +
      '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div></div>';
    if (!$('#toastStack').length) {
      $('body').append('<div id="toastStack" class="toast-container position-fixed bottom-0 end-0 p-3"></div>');
    }
    $('#toastStack').append(html);
    var toastEl = new bootstrap.Toast(document.getElementById(id), { delay: 4000 });
    toastEl.show();
  }

});
