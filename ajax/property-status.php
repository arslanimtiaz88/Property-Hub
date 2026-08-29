<?php
/**
 * ajax/property-status.php
 * Quick status change for a property (approve/reject/sold/rented/inactive/delete).
 * Agents may only change their own properties to a limited set of statuses;
 * Admins may change any property to any status, and may also delete.
 * POST: property_id, action, csrf_token -> JSON
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !in_array(currentRole(), ['agent', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Not authorized.']);
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request. Please refresh and try again.']);
    exit;
}

$propertyId = (int)($_POST['property_id'] ?? 0);
$action = $_POST['action'] ?? '';
$role = currentRole();
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ?");
$stmt->execute([$propertyId]);
$property = $stmt->fetch();
if (!$property) {
    echo json_encode(['status' => 'error', 'message' => 'Property not found.']);
    exit;
}

if ($role === 'agent' && (int)$property['agent_id'] !== (int)$userId) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'You can only manage your own properties.']);
    exit;
}

$agentAllowed = ['sold', 'rented', 'inactive', 'approved', 'delete'];
$adminAllowed = ['approved', 'rejected', 'sold', 'rented', 'inactive', 'delete'];

$allowed = $role === 'admin' ? $adminAllowed : $agentAllowed;
if (!in_array($action, $allowed, true)) {
    echo json_encode(['status' => 'error', 'message' => 'That action is not allowed.']);
    exit;
}

if ($action === 'delete') {
    $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ?");
    $stmt->execute([$propertyId]);
    echo json_encode(['status' => 'success', 'message' => 'Property deleted.']);
    exit;
}

$stmt = $pdo->prepare("UPDATE properties SET status = ? WHERE id = ?");
$stmt->execute([$action, $propertyId]);
echo json_encode(['status' => 'success', 'message' => 'Property status updated to ' . ucfirst($action) . '.']);
