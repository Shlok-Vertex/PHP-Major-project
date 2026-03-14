<?php
// includes/db.php — PDO connection factory
// Returns a reusable $pdo instance. Called by every page.

require_once __DIR__ . '/../config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    if (DEV_MODE) {
        die('<div style="font-family:monospace;padding:20px;background:#fef2f2;color:#991b1b;border:1px solid #fca5a5;margin:20px;border-radius:8px;">
            <strong>Database Connection Error:</strong><br>' . htmlspecialchars($e->getMessage()) . '</div>');
    } else {
        die('A database error occurred. Please try again later.');
    }
}
