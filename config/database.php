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

// Base URL of the project - update if your folder name differs
define('BASE_URL', 'http://localhost/propertyhub/');

// Absolute filesystem path to the project root (used for uploads etc.)
define('ROOT_PATH', dirname(__DIR__));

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
