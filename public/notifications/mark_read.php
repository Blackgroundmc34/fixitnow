<?php
// /fixitnow/public/notifications/mark_read.php
// This script is intended to be called via AJAX (fetch)

// Define BASE_PATH if not already defined
if (!defined('BASE_PATH')) {
    // Adjust path if needed, assuming public/notifications/ is two levels down
    define('BASE_PATH', dirname(dirname(__DIR__))); 
}

// Load essential files
require_once BASE_PATH . '/app/config/config.php'; // For session start
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/NotificationController.php';

// Set content type to JSON for the response
header('Content-Type: application/json');

// Basic response structure
$response = ['success' => false, 'message' => 'Invalid request.'];

// Check if user is logged in
if (!Helper::isLoggedIn()) {
    $response['message'] = 'Authentication required.';
    echo json_encode($response);
    exit;
}

// Check if notification ID is provided via GET
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $response['message'] = 'Notification ID missing or invalid.';
    echo json_encode($response);
    exit;
}

$notificationId = (int)$_GET['id'];
$userId = $_SESSION['user_id']; // Get current user ID from session

// Instantiate controller and attempt to mark as read
try {
    $notificationController = new NotificationController();
    if ($notificationController->markNotificationAsRead($notificationId)) {
        $response['success'] = true;
        $response['message'] = 'Notification marked as read.';
    } else {
        // This could happen if the notification ID doesn't exist OR doesn't belong to the user
        $response['message'] = 'Notification not found or access denied.'; 
    }
} catch (Exception $e) {
    // Log the error for server admin
    error_log("Error in mark_read.php: " . $e->getMessage());
    $response['message'] = 'An error occurred.';
}

// Output the JSON response
echo json_encode($response);
exit;
?>
