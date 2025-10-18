<?php
// /fixitnow/app/includes/header.php

// Ensure config is loaded. Adjust path if your header is included from different directory depths.
// This assumes header.php is included from files in the public/ directory or similar depth.
// If header.php is in app/includes/ and included by, for example, public/index.php,
// then config.php (in app/config/) would be one level up from app/ then into config/
// A common practice is to define a base path constant in your entry point (e.g., public/index.php)
// and use it for includes. For simplicity here, we'll assume config.php path.

// If you haven't already, include your main config file at the beginning of your scripts that use this header.
// For example, in public/index.php:
// require_once '../app/config/config.php';
// require_once '../app/core/Helper.php';

// If session is not already started in config.php, start it here.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <link rel="stylesheet" href="<?php echo URL_ROOT; ?>/css/style.css"> 
    
    </head>
<body class="d-flex flex-column min-vh-100">

    <?php include_once 'nav.php'; // Include the navigation bar ?>

    <main class="container mt-4 mb-4 flex-grow-1">
        <?php
        // Display flash messages if any
        // Make sure Helper::flash() is available (i.e., Helper.php is included)
        if (class_exists('Helper')) {
            Helper::flash('general_error', '', 'alert alert-danger');
            Helper::flash('general_success', '', 'alert alert-success');
        }
        ?>
