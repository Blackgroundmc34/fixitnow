<?php
// /fixitnow/app/config/config.php

// ** Database Settings ** //
define('DB_HOST', 'localhost');     // Or your database host
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'fixitnow_db');   // Your database name

// ** Site Settings ** //
define('APP_ROOT', dirname(dirname(__FILE__))); // Path to your app folder
define('URL_ROOT', 'http://localhost/fixitnow/public'); // Your site's base URL
define('SITE_NAME', 'FixItNow'); // - Fault Reporting System

// ** Email Settings (if sending emails for notifications) ** //
// define('SMTP_HOST', 'your_smtp_host');
// define('SMTP_USER', 'your_smtp_username');
// define('SMTP_PASS', 'your_smtp_password');
// define('SMTP_PORT', 587); // Or 465 for SSL
// define('SMTP_FROM_EMAIL', 'no-reply@fixitnow.com');
// define('SMTP_FROM_NAME', 'FixItNow System');

// ** Other Settings ** //
define('DEBUG_MODE', true); // Set to false in production

// Timezone
date_default_timezone_set('Europe/London'); // Or your preferred timezone

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

?>