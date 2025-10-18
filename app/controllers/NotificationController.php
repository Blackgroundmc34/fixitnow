<?php
// /fixitnow/app/controllers/NotificationController.php

class NotificationController {
    private $notificationModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(dirname(__DIR__)));
        }
        if (!class_exists('Notification')) {
            require_once BASE_PATH . '/app/models/Notification.php';
        }
        if (!class_exists('Helper')) {
            require_once BASE_PATH . '/app/core/Helper.php';
        }
        $this->notificationModel = new Notification();
    }

    /**
     * Get unread notification count for the currently logged-in user.
     * To be called likely from a shared component like the header/nav.
     * @return int
     */
    public function getUnreadCountForCurrentUser() {
        if (!Helper::isLoggedIn()) {
            return 0;
        }
        $userId = $_SESSION['user_id'];
        return $this->notificationModel->getUnreadNotificationCount($userId);
    }

    /**
     * Get recent unread notifications for the currently logged-in user.
     * To be called likely from a shared component like the header/nav for a dropdown.
     * @param int $limit Max number of notifications to fetch.
     * @return array
     */
    public function getUnreadNotificationsForCurrentUser($limit = 5) {
        if (!Helper::isLoggedIn()) {
            return [];
        }
        $userId = $_SESSION['user_id'];
        return $this->notificationModel->getUnreadNotifications($userId, $limit);
    }

    /**
     * Handle marking a notification as read (e.g., via AJAX or a dedicated script).
     * @param int $notificationId
     * @return bool
     */
    public function markNotificationAsRead($notificationId) {
         if (!Helper::isLoggedIn()) {
            return false; // Or throw exception / return error response
        }
        $userId = $_SESSION['user_id'];
        return $this->notificationModel->markAsRead($notificationId, $userId);
    }
    
     /**
     * Handle marking all notifications as read for the current user.
     * @return bool
     */
    public function markAllNotificationsAsRead() {
         if (!Helper::isLoggedIn()) {
            return false; // Or throw exception / return error response
        }
        $userId = $_SESSION['user_id'];
        return $this->notificationModel->markAllAsRead($userId);
    }

    // You might add methods here to display a dedicated "All Notifications" page
    // public function viewAllNotifications() { ... }

}
?>
