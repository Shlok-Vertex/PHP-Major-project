<?php
// ============================================================
//  config.php  —  Central Configuration (edit for each env)
// ============================================================

// ── Database ─────────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'startup_platform');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ── Site Settings ─────────────────────────────────────────────
define('SITE_NAME',    'PitchDeck');
define('SITE_TAGLINE', 'Where Ideas Meet Investors');
define('SITE_URL',     'http://localhost/major/');
define('ADMIN_EMAIL',  'shloksri11@gmail.com');

// ── Storage Paths ─────────────────────────────────────────────
// STORAGE_PATH  = absolute filesystem path (for move_uploaded_file)
// STORAGE_URL   = relative web path (for <img src="...">)
define('STORAGE_PATH',    __DIR__ . '/storage/screenshots/');
define('STORAGE_URL',     'storage/screenshots/');
define('MAX_UPLOAD_MB',   5);
define('ALLOWED_MIME_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

// ── Session ───────────────────────────────────────────────────
define('SESSION_NAME',     'pitchdeck_sess');
define('SESSION_LIFETIME', 7200);   // seconds

// ── Feature Flags ─────────────────────────────────────────────
define('FEATURE_LEADERBOARD', true);
define('FEATURE_BOOKMARKS',   false);
define('FEATURE_FOUNDER_RANK',true);

// ── Global UI ─────────────────────────────────────────────────
define('META_DESCRIPTION', 'Discover and pitch innovative startup ideas on PitchDeck — the Shark Tank–style showcase platform.');
define('FOOTER_COPYRIGHT', '&copy; ' . date('Y') . ' ' . SITE_NAME . '. Built for innovators.');

// Default startup categories (also seeded into DB)
define('DEFAULT_CATEGORIES', [
    'FinTech', 'HealthTech', 'EdTech', 'E-Commerce',
    'AgriTech', 'CleanTech', 'SaaS', 'AI/ML',
    'Logistics', 'Social Impact', 'Gaming', 'Other',
]);

// ── Error Handling ───────────────────────────────────────────
// Set to false in production → errors logged, not displayed
define('DEV_MODE', true);
if (DEV_MODE) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// ── Session Bootstrap ─────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params(SESSION_LIFETIME);
    session_start();
}
