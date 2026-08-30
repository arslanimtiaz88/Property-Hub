<?php
/**
 * config/database.php
 * Central PDO database connection for PropertyHub.
 * Update the credentials below to match your local XAMPP MySQL setup.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'propertyhub');
define('DB_USER', 'root');
define('DB_PASS', ''); // default XAMPP MySQL password is empty

// Absolute filesystem path to the project root (used for uploads etc.)
define('ROOT_PATH', dirname(__DIR__));

// Base URL of the project - auto-detected from the current request so
// links, assets and AJAX calls work under any host/domain or install
// subfolder, instead of being pinned to one hardcoded local address.
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/') : '';
$webRootPath = str_replace('\\', '/', ROOT_PATH);
$basePath = ($docRoot !== '' && strpos($webRootPath, $docRoot) === 0)
    ? trim(substr($webRootPath, strlen($docRoot)), '/')
    : '';
define('BASE_URL', $scheme . $host . '/' . ($basePath !== '' ? $basePath . '/' : ''));
unset($scheme, $host, $docRoot, $webRootPath, $basePath);

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Never expose raw DB errors to normal users
    error_log('Database connection failed: ' . $e->getMessage());
    die('A database connection error occurred. Please try again later.');
}
