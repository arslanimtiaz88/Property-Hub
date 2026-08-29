<?php
/**
 * ajax/inquiry.php
 * Saves a visitor/user inquiry against a property.
 * POST: property_id, name, email, phone, message, csrf_token -> JSON
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$token = $_POST['csrf_token'] ?? '';
if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request. Please refresh the page and try again.']);
    exit;
}

$propertyId = (int)($_POST['property_id'] ?? 0);
$name    = cleanInput($_POST['name'] ?? '');
$email   = cleanInput($_POST['email'] ?? '');
$phone   = cleanInput($_POST['phone'] ?? '');
$message = cleanInput($_POST['message'] ?? '');

if ($propertyId <= 0 || $name === '' || $email === '' || $message === '') {
    echo json_encode(['status' => 'error', 'message' => 'Please fill in your name, email and message.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
    exit;
}

$stmt = $pdo->prepare("SELECT id, agent_id FROM properties WHERE id = ? AND status = 'approved'");
$stmt->execute([$propertyId]);
$property = $stmt->fetch();
if (!$property) {
    echo json_encode(['status' => 'error', 'message' => 'This property could not be found.']);
    exit;
}

$userId = isLoggedIn() ? $_SESSION['user_id'] : null;

$stmt = $pdo->prepare("INSERT INTO inquiries (property_id, user_id, agent_id, name, email, phone, message, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
$stmt->execute([$propertyId, $userId, $property['agent_id'], $name, $email, $phone, $message]);

echo json_encode(['status' => 'success', 'message' => 'Your inquiry has been sent! The agent will contact you soon.']);
