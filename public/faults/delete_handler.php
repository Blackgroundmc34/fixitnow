<?php
// /fixitnow/public/faults/delete_handler.php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(__DIR__)));
}

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/FaultController.php';

if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
    Helper::flash('auth_error', 'You are not authorized for this action.', 'alert alert-danger');
    Helper::redirect('faults/list'); // Clean URL
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Helper::flash('delete_fail', 'Invalid request method for deletion.', 'alert alert-danger');
    Helper::redirect('faults/list'); // Clean URL
    exit;
}

if (!isset($_POST['faultId']) || !is_numeric($_POST['faultId']) || !isset($_POST['csrf_token']) || !Helper::validateCsrfToken($_POST['csrf_token'])) {
    Helper::flash('delete_fail', 'Invalid deletion request or CSRF token mismatch.', 'alert alert-danger');
    Helper::redirect('faults/list'); // Clean URL
    exit;
}

$faultId = (int)$_POST['faultId'];
$faultController = new FaultController();
$deleteResult = $faultController->delete($faultId); // Controller sets flash messages

// The controller's delete method should set flash messages.
// We just redirect back to the list.
Helper::redirect('faults/list'); // Clean URL
exit;
?>
