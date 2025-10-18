<?php
// /fixitnow/app/models/Notification.php

class Notification {
    private $db;

    public function __construct() {
        if (!defined('BASE_PATH')) { define('BASE_PATH', dirname(dirname(__DIR__))); }
        if (!class_exists('Database')) { require_once BASE_PATH . '/app/core/Database.php'; }
        $this->db = new Database;
    }

    /**
     * Create a new notification.
     * @param int $userId The ID of the user receiving the notification.
     * @param string $message The notification message text.
     * @param int|null $faultId Optional ID of the related fault.
     * @return bool True on success, false on failure.
     */
    public function createNotification($userId, $message, $faultId = null) {
        $this->db->query('INSERT INTO Notifications (UserID, Message, FaultID, IsRead) 
                          VALUES (:userId, :message, :faultId, FALSE)');
        $this->db->bind(':userId', $userId);
        $this->db->bind(':message', $message);
        $this->db->bind(':faultId', $faultId, $faultId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        return $this->db->execute();
    }

    /**
     * Get unread notifications for a specific user.
     * @param int $userId The ID of the user.
     * @param int $limit Maximum number of notifications to fetch.
     * @return array Array of notification objects.
     */
    public function getUnreadNotifications($userId, $limit = 10) {
        $this->db->query('SELECT NotificationID, UserID, FaultID, Message, IsRead, CreatedAt 
                          FROM Notifications 
                          WHERE UserID = :userId AND IsRead = FALSE 
                          ORDER BY CreatedAt DESC
                          LIMIT :limit');
        $this->db->bind(':userId', $userId);
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        return $this->db->resultSet();
    }

    /**
     * Get the count of unread notifications for a user.
     * @param int $userId The ID of the user.
     * @return int Count of unread notifications.
     */
    public function getUnreadNotificationCount($userId) {
        $this->db->query('SELECT COUNT(*) as unreadCount FROM Notifications WHERE UserID = :userId AND IsRead = FALSE');
        $this->db->bind(':userId', $userId);
        $row = $this->db->single();
        return $row ? (int)$row->unreadCount : 0;
    }

    /**
     * Mark a specific notification as read.
     * @param int $notificationId The ID of the notification.
     * @param int $userId The ID of the user (for security, ensure notification belongs to user).
     * @return bool True on success, false on failure or if notification doesn't belong to user.
     */
    public function markAsRead($notificationId, $userId) {
        $this->db->query('UPDATE Notifications SET IsRead = TRUE WHERE NotificationID = :notificationId AND UserID = :userId');
        $this->db->bind(':notificationId', $notificationId);
        $this->db->bind(':userId', $userId);
        if ($this->db->execute()) { return $this->db->rowCount() > 0; }
        return false;
    }

    /**
     * Mark all unread notifications for a user as read.
     * @param int $userId The ID of the user.
     * @return bool True on success (even if no rows updated), false on failure.
     */
    public function markAllAsRead($userId) {
        $this->db->query('UPDATE Notifications SET IsRead = TRUE WHERE UserID = :userId AND IsRead = FALSE');
        $this->db->bind(':userId', $userId);
        return $this->db->execute(); 
    }
    
    /**
     * Get all notifications for a user (read and unread), with pagination.
     * @param int $userId The ID of the user.
     * @param int $limit Limit number of results.
     * @param int $offset Offset for pagination.
     * @return array Array of notification objects.
     */
    public function getAllNotificationsForUser($userId, $limit = 20, $offset = 0) {
         $this->db->query('SELECT NotificationID, UserID, FaultID, Message, IsRead, CreatedAt 
                          FROM Notifications 
                          WHERE UserID = :userId
                          ORDER BY CreatedAt DESC
                          LIMIT :limit OFFSET :offset');
        $this->db->bind(':userId', $userId);
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        return $this->db->resultSet();
    }
    
    /**
     * Count all notifications for a user (for pagination).
     * @param int $userId The ID of the user.
     * @return int Total count.
     */
     public function countAllNotificationsForUser($userId) {
        $this->db->query('SELECT COUNT(*) as totalCount FROM Notifications WHERE UserID = :userId');
        $this->db->bind(':userId', $userId);
        $row = $this->db->single();
        return $row ? (int)$row->totalCount : 0;
    }

}
?>
