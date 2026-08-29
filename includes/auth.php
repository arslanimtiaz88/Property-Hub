<?php
/**
 * includes/auth.php
 * Session bootstrap + authentication / authorization helpers.
 * Include this AFTER config/database.php on every page that needs
 * to know who (if anyone) is logged in.
 */

if (session_status() === PHP_SESSION_NONE) {
    // Harden session cookies a little
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function isLoggedIn() {
    return !empty($_SESSION['user_id']);
}

function currentUser($pdo) {
    if (!isLoggedIn()) return null;
    static $cached = null;
    if ($cached) return $cached;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cached = $stmt->fetch();
    return $cached;
}

function currentRole() {
    return $_SESSION['role'] ?? null;
}

/** Redirect helper */
function redirect($path) {
    header('Location: ' . BASE_URL . ltrim($path, '/'));
    exit;
}

/** Require the visitor to be logged in, otherwise send to login page */
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}

/** Require a specific role (or one of several). Admin always passes agent checks is NOT assumed - explicit only. */
function requireRole($roles) {
    requireLogin();
    $roles = (array)$roles;
    if (!in_array(currentRole(), $roles, true)) {
        http_response_code(403);
        die('You are not authorized to access this page.');
    }
}

function logAction($pdo, $userId, $description) {
    // Lightweight placeholder for an activity log; extend with a real table if needed.
    error_log("[user:$userId] $description");
}
