<?php
/**
 * includes/functions.php
 * Reusable helper functions used across the whole site.
 */

/** Escape output to prevent XSS. Always wrap dynamic values with this before echoing. */
function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Format a price in PKR, e.g. 25000000 -> "PKR 25,000,000" */
function formatPrice($price) {
    return 'PKR ' . number_format((float)$price);
}

/** Turn "Modern Family House" into a unique url-friendly slug, checked against the DB. */
function generateSlug($pdo, $title, $excludeId = null) {
    $base = strtolower(trim($title));
    $base = preg_replace('/[^a-z0-9]+/', '-', $base);
    $base = trim($base, '-');
    $slug = $base;
    $i = 1;
    while (true) {
        $sql = "SELECT id FROM properties WHERE slug = ?" . ($excludeId ? " AND id != ?" : "");
        $stmt = $pdo->prepare($sql);
        $params = $excludeId ? [$slug, $excludeId] : [$slug];
        $stmt->execute($params);
        if (!$stmt->fetch()) break;
        $i++;
        $slug = $base . '-' . $i;
    }
    return $slug;
}

/** Flash message helpers (stored in session, shown once, then cleared) */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function getFlash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/** CSRF token helpers */
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}
function verifyCsrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Invalid or expired form submission (CSRF check failed). Please go back and try again.');
    }
}

/** Basic input sanitizer for plain text fields */
function cleanInput($value) {
    return trim(strip_tags($value ?? ''));
}

/** Validate an uploaded image (type + size). Returns true/false, sets $error by reference. */
function validateImageUpload($file, &$error) {
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload failed. Please try again.';
        return false;
    }
    if ($file['size'] > $maxSize) {
        $error = 'Image is too large. Maximum size is 5MB.';
        return false;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowed, true)) {
        $error = 'Only JPG, PNG and WEBP images are allowed.';
        return false;
    }
    return true;
}

/** Move an uploaded image to /uploads/properties with a unique, safe filename. Returns new filename or false. */
function storePropertyImage($file) {
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $ext = preg_replace('/[^a-z0-9]/', '', $ext);
    $newName = uniqid('prop_', true) . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = ROOT_PATH . '/uploads/properties/' . $newName;
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $newName;
    }
    return false;
}

/** Pagination helper: returns [offset, currentPage, totalPages] */
function paginate($totalRows, $perPage = 9) {
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;
    return [$offset, $page, $totalPages];
}

/** Build a query-string preserving URL for pagination / filter links */
function buildQuery($overrides = []) {
    $params = array_merge($_GET, $overrides);
    return '?' . http_build_query($params);
}

/** List of amenities available site-wide (used in forms and display) */
function amenityList() {
    return [
        'Parking', 'Swimming Pool', 'Garden', 'Security', 'Electricity Backup',
        'Gas', 'Water Supply', 'Central Heating', 'Air Conditioning',
        'Elevator', 'Gym', 'Internet', 'Balcony',
    ];
}

/** Bootstrap icon name for a given amenity */
function amenityIcon($amenity) {
    $map = [
        'Parking' => 'bi-p-square', 'Swimming Pool' => 'bi-water', 'Garden' => 'bi-tree',
        'Security' => 'bi-shield-check', 'Electricity Backup' => 'bi-lightning-charge',
        'Gas' => 'bi-fire', 'Water Supply' => 'bi-droplet', 'Central Heating' => 'bi-thermometer-sun',
        'Air Conditioning' => 'bi-snow', 'Elevator' => 'bi-arrow-down-up', 'Gym' => 'bi-heart-pulse',
        'Internet' => 'bi-wifi', 'Balcony' => 'bi-building',
    ];
    return $map[$amenity] ?? 'bi-check-circle';
}

/** Badge class + label for a property status */
function statusBadge($status) {
    $map = [
        'pending'  => ['bg-warning text-dark', 'Pending'],
        'approved' => ['bg-success', 'Approved'],
        'rejected' => ['bg-danger', 'Rejected'],
        'sold'     => ['bg-secondary', 'Sold'],
        'rented'   => ['bg-info text-dark', 'Rented'],
        'inactive' => ['bg-dark', 'Inactive'],
    ];
    return $map[$status] ?? ['bg-secondary', ucfirst($status)];
}

/** Resolve a property image value into a displayable URL.
 *  Seed/demo data stores full https:// URLs; real uploads via the Add/Edit
 *  Property forms store just the unique filename saved in /uploads/properties/. */
function resolveImageUrl($image) {
    if (!$image) return 'https://placehold.co/900x600?text=No+Image';
    if (preg_match('#^https?://#i', $image)) return $image;
    return BASE_URL . 'uploads/properties/' . $image;
}

/** Get the primary (or first) image for a property */
function primaryImage($pdo, $propertyId) {
    $stmt = $pdo->prepare("SELECT image FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1");
    $stmt->execute([$propertyId]);
    $row = $stmt->fetch();
    return resolveImageUrl($row ? $row['image'] : null);
}
