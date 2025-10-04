<?php
// Lemonade Cashflow Game - Configuration File

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lemonade_game');

// Application Configuration
define('APP_NAME', 'Lemonade Cashflow Game');
define('APP_URL', 'http://www.z2m.org/lemonade');
define('APP_VERSION', '1.0.0');

// Session Configuration
define('SESSION_NAME', 'lemonade_session');
define('SESSION_LIFETIME', 86400); // 24 hours

// Security
define('HASH_ALGO', PASSWORD_BCRYPT);
define('HASH_COST', 10);

// Game Defaults
define('DEFAULT_INITIAL_CASH', 500.00);
define('DEFAULT_LEMON_PRICE', 1.00);
define('DEFAULT_SUGAR_PRICE', 0.50);
define('DEFAULT_BARISTA_WAGE', 50.00);
define('DEFAULT_BARISTA_CAPACITY', 300);
define('DEFAULT_FIXED_COST', 20.00);
define('DEFAULT_ROUND_DURATION', 180); // 3 minutes in seconds
define('DEFAULT_TOTAL_ROUNDS', 12);
define('DEFAULT_BASE_DEMAND', 200);

// Cash Management Rules
define('ALLOW_NEGATIVE_CASH', false); // Set to true to allow debt, false to eliminate teams
define('MINIMUM_CASH_THRESHOLD', 0); // Teams are eliminated if cash goes below this
define('ELIMINATION_WARNING_THRESHOLD', 50); // Show warning when cash is below this

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}
?>

