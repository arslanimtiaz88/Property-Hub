<?php
/**
 * ajax/favorite.php
 * Toggles a property in/out of the logged-in user's favorites.
 * POST: property_id, csrf_token  ->  JSON { status: 'added'|'removed'|'error', message }
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['status' => 'error', 'message' => 'Please log in to save favorites.']);
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request. Please refresh the page.']);
    exit;
}

$propertyId = (int)($_POST['property_id'] ?? 0);
if ($propertyId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid property.']);
    exit;
}

$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND property_id = ?");
$stmt->execute([$userId, $propertyId]);
$existing = $stmt->fetch();

if ($existing) {
    $stmt = $pdo->prepare("DELETE FROM favorites WHERE id = ?");
    $stmt->execute([$existing['id']]);
    echo json_encode(['status' => 'removed', 'message' => 'Removed from favorites.']);
} else {
    try {
        $stmt = $pdo->prepare("INSERT INTO favorites (user_id, property_id) VALUES (?, ?)");
        $stmt->execute([$userId, $propertyId]);
        echo json_encode(['status' => 'added', 'message' => 'Added to favorites.']);
    } catch (PDOException $e) {
        // Unique constraint (duplicate) or FK failure
        echo json_encode(['status' => 'error', 'message' => 'Could not add to favorites.']);
    }
}
