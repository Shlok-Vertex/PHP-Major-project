<?php
// config.sample.php — copy to config.php and fill in real values
define('DB_HOST',    'localhost');
define('DB_NAME',    'your_database_name');
define('DB_USER',    'your_db_user');
define('DB_PASS',    'your_db_password');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME',    'PitchDeck');
define('SITE_TAGLINE', 'Where Ideas Meet Investors');
define('SITE_URL',     'http://localhost/major/');
define('ADMIN_EMAIL',  'admin@example.com');

define('STORAGE_PATH',    __DIR__ . '/storage/screenshots/');
define('STORAGE_URL',     'storage/screenshots/');
define('MAX_UPLOAD_MB',   5);
define('ALLOWED_MIME_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

define('SESSION_NAME',     'pitchdeck_sess');
define('SESSION_LIFETIME', 7200);

define('FEATURE_LEADERBOARD', true);
define('FEATURE_BOOKMARKS',   false);
define('FEATURE_FOUNDER_RANK',true);

define('META_DESCRIPTION', 'Discover and pitch innovative startup ideas on PitchDeck.');
define('FOOTER_COPYRIGHT', '&copy; ' . date('Y') . ' ' . SITE_NAME . '.');

define('DEFAULT_CATEGORIES', [
    'FinTech', 'HealthTech', 'EdTech', 'E-Commerce',
    'AgriTech', 'CleanTech', 'SaaS', 'AI/ML',
    'Logistics', 'Social Impact', 'Gaming', 'Other',
]);

define('DEV_MODE', false);
if (DEV_MODE) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params(SESSION_LIFETIME);
    session_start();
}
