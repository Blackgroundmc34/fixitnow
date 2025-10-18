<?php
// /fixitnow/public/auth/logout.php

// Define BASE_PATH if not already defined by an included file
if (!defined('BASE_PATH')) {
    // Assuming public/auth/ is two levels down from the project root (e.g., /fixitnow/)
    define('BASE_PATH', dirname(dirname(__DIR__))); 
}

// Load Config (this should also start the session via config.php)
require_once BASE_PATH . '/app/config/config.php';

// Load Helpers (specifically for Helper::redirect, though AuthController also uses it)
require_once BASE_PATH . '/app/core/Helper.php';

// Load AuthController
require_once BASE_PATH . '/app/controllers/AuthController.php';

// Instantiate the AuthController
$authController = new AuthController();

// Call the logout method
$authController->logout();

// The logout() method in AuthController handles unsetting session variables,
// destroying the session, and then redirecting the user (usually to the homepage).
// No further output or HTML is needed in this script.
exit;
?>
