<?php
// /fixitnow/app/models/User.php

class User {
    private $db;

    public function __construct() {
        // Ensure BASE_PATH is defined. It should be defined by the script that includes this model.
        if (!defined('BASE_PATH')) {
            // Fallback if not defined. Ideally, BASE_PATH is set once in a bootstrap file or main entry script.
            define('BASE_PATH', dirname(dirname(__DIR__))); // Assumes app/models/ is two levels from project root
        }

        // Ensure Database class is available.
        if (!class_exists('Database')) {
            require_once BASE_PATH . '/app/core/Database.php';
        }
        $this->db = new Database;
    }

    /**
     * Find user by email.
     * @param string $email The email to search for.
     * @return mixed User object if found, false otherwise.
     */
    public function findUserByEmail($email) {
        $this->db->query('SELECT * FROM Users WHERE Email = :email');
        $this->db->bind(':email', $email);
        $row = $this->db->single();
        return ($this->db->rowCount() > 0) ? $row : false;
    }

    /**
     * Find user by username.
     * @param string $username The username to search for.
     * @return mixed User object if found, false otherwise.
     */
    public function findUserByUsername($username) {
        $this->db->query('SELECT * FROM Users WHERE Username = :username');
        $this->db->bind(':username', $username);
        $row = $this->db->single();
        return ($this->db->rowCount() > 0) ? $row : false;
    }

    /**
     * Register a new user.
     * @param array $data User data (FullName, Username, Email, PasswordHash, Role).
     * @return bool True on success, false on failure.
     */
    public function register($data) {
        $this->db->query('INSERT INTO Users (FullName, Username, Email, PasswordHash, Role) VALUES (:fullName, :username, :email, :passwordHash, :role)');
        $this->db->bind(':fullName', $data['fullName']);
        $this->db->bind(':username', $data['username']);
        $this->db->bind(':email', $data['email']);
        $this->db->bind(':passwordHash', $data['passwordHash']);
        $this->db->bind(':role', $data['role']);
        if ($this->db->execute()) {
            // Optional: Add to Technicians table if role is technician
            // if ($data['role'] === 'technician') { ... }
            return true;
        }
        return false;
    }

    /**
     * Login user (fetches user data for verification).
     * @param string $usernameOrEmail User's username or email.
     * @return mixed User object if found, false otherwise.
     */
    public function login($usernameOrEmail) {
        if (filter_var($usernameOrEmail, FILTER_VALIDATE_EMAIL)) {
            $this->db->query('SELECT * FROM Users WHERE Email = :identifier');
        } else {
            $this->db->query('SELECT * FROM Users WHERE Username = :identifier');
        }
        $this->db->bind(':identifier', $usernameOrEmail);
        $row = $this->db->single();
        return ($this->db->rowCount() > 0) ? $row : false;
    }
    
    /**
     * Get user by ID.
     * @param int $id User ID.
     * @return mixed User object (UserID, Username, Email, FullName, Role, CreatedAt) if found, false otherwise.
     */
    public function getUserById($id) {
        $this->db->query('SELECT UserID, Username, Email, FullName, Role, CreatedAt FROM Users WHERE UserID = :id');
        $this->db->bind(':id', $id);
        $row = $this->db->single();
        return ($this->db->rowCount() > 0) ? $row : false;
    }

    /**
     * Update user profile details (FullName, Email) by the user themselves.
     * @param int $userId The ID of the user to update.
     * @param array $data Associative array with 'fullName' and/or 'email'.
     * @return bool|string True on success, 'email_exists' if email conflict, false on general failure.
     */
    public function updateProfileDetails($userId, $data) {
        // Check if email is being changed and if the new email is already taken by another user
        if (isset($data['email'])) {
            $currentUser = $this->getUserById($userId); // Get current user data
            if ($currentUser && $currentUser->Email !== $data['email']) { // Email is actually changing
                $this->db->query('SELECT UserID FROM Users WHERE Email = :email AND UserID != :userId');
                $this->db->bind(':email', $data['email']);
                $this->db->bind(':userId', $userId); // Exclude current user from check
                $this->db->single();
                if ($this->db->rowCount() > 0) {
                    return 'email_exists'; // New email is taken by someone else
                }
            }
        }
        
        $setClauses = [];
        if (isset($data['fullName'])) {
            $setClauses[] = 'FullName = :fullName';
        }
        if (isset($data['email'])) {
            // Only add to setClauses if email is actually different or not checked above for existence
            // This logic is simplified; the check above handles the main conflict.
            $setClauses[] = 'Email = :email';
        }

        if (empty($setClauses)) {
            return false; // Nothing to update
        }

        $sql = 'UPDATE Users SET ' . implode(', ', $setClauses) . ' WHERE UserID = :userId';
        $this->db->query($sql);

        if (isset($data['fullName'])) {
            $this->db->bind(':fullName', $data['fullName']);
        }
        if (isset($data['email'])) {
            $this->db->bind(':email', $data['email']);
        }
        $this->db->bind(':userId', $userId);

        return $this->db->execute();
    }

    /**
     * Change user password.
     * @param int $userId The ID of the user.
     * @param string $newPasswordHash The new hashed password.
     * @return bool True on success, false on failure.
     */
    public function changePassword($userId, $newPasswordHash) {
        $this->db->query('UPDATE Users SET PasswordHash = :passwordHash WHERE UserID = :userId');
        $this->db->bind(':passwordHash', $newPasswordHash);
        $this->db->bind(':userId', $userId);
        return $this->db->execute();
    }

    /**
     * Get current password hash for a user (for verification before changing password).
     * @param int $userId
     * @return string|false Password hash or false if user not found.
     */
    public function getCurrentPasswordHash($userId) {
        $this->db->query('SELECT PasswordHash FROM Users WHERE UserID = :userId');
        $this->db->bind(':userId', $userId);
        $row = $this->db->single();
        return $row ? $row->PasswordHash : false;
    }
    
    /**
     * Get users by role (useful for admin panels or assigning tasks).
     * @param string $role The role to filter by.
     * @return array Array of user objects (UserID, FullName, Username, Email, Role, CreatedAt).
     */
    public function getUsersByRole($role) {
        $this->db->query('SELECT UserID, FullName, Username, Email, Role, CreatedAt FROM Users WHERE Role = :role ORDER BY FullName ASC');
        $this->db->bind(':role', $role);
        return $this->db->resultSet();
    }

    /**
     * Update user details by an administrator (e.g., role, can also include name/email).
     * @param int $userId The ID of the user to update.
     * @param array $data Associative array with fields to update (e.g., 'fullName', 'email', 'role').
     * @return bool|string True on success, 'email_exists' if email conflict, false on general failure.
     */
    public function updateUserByAdmin($userId, $data) {
        // Check if email is being changed and if the new email is already taken by another user
        if (isset($data['email'])) {
            $currentUser = $this->getUserById($userId);
            if ($currentUser && $currentUser->Email !== $data['email']) { 
                if ($this->findUserByEmail($data['email'])) {
                    return 'email_exists'; 
                }
            }
        }
        
        $setClauses = [];
        if (isset($data['fullName'])) $setClauses[] = 'FullName = :fullName';
        if (isset($data['email'])) $setClauses[] = 'Email = :email'; 
        if (isset($data['role'])) $setClauses[] = 'Role = :role';
        // Add other fields admin can update, e.g., 'IsActive' BOOLEAN status

        if (empty($setClauses)) {
            return false; // Nothing to update
        }

        $sql = 'UPDATE Users SET ' . implode(', ', $setClauses) . ' WHERE UserID = :userId';
        $this->db->query($sql);

        if (isset($data['fullName'])) $this->db->bind(':fullName', $data['fullName']);
        if (isset($data['email'])) $this->db->bind(':email', $data['email']);
        if (isset($data['role'])) $this->db->bind(':role', $data['role']);
        $this->db->bind(':userId', $userId);

        return $this->db->execute();
    }

    /**
     * Delete a user by an administrator.
     * @param int $userId The ID of the user to delete.
     * @return bool True on success, false on failure.
     */
    public function deleteUserByAdmin($userId) {
        // IMPORTANT: Consider implications of deleting a user.
        // Add pre-deletion checks/updates for related data if needed (e.g., reassign faults, anonymize comments)
        // before attempting the final delete.
        
        $this->db->query('DELETE FROM Users WHERE UserID = :userId');
        $this->db->bind(':userId', $userId);
        
        return $this->db->execute();
    }

    /**
     * Count all users (potentially add filters later).
     * @param array $filters Optional filters (not implemented in WHERE clause yet).
     * @return int Total count of users.
     */
    public function countAllUsers(array $filters = []) {
        $whereClause = "1"; 
        $bindings = [];
        $sql = "SELECT COUNT(*) as totalCount FROM Users WHERE {$whereClause}";
        $this->db->query($sql);
        // Bind filter parameters here if implemented
        $row = $this->db->single();
        return $row ? (int)$row->totalCount : 0;
    }


    /**
     * Get all users with pagination (potentially add filters later).
     * @param array $filters Optional filters (not implemented in WHERE clause yet).
     * @param int $limit Number of records per page.
     * @param int $offset Starting record number.
     * @return array Array of user objects.
     */
    public function getAllUsers(array $filters = [], $limit = 15, $offset = 0) {
        $whereClause = "1"; 
        $bindings = [];
        $sql = "SELECT UserID, FullName, Username, Email, Role, CreatedAt 
                FROM Users 
                WHERE {$whereClause}
                ORDER BY UserID ASC
                LIMIT :limit OFFSET :offset"; 
        $this->db->query($sql);
        // Bind filter parameters here if implemented
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        return $this->db->resultSet();
    }

    // --- PASSWORD RESET METHODS ---

    /**
     * Stores a password reset token for a user.
     * Deletes any existing tokens for the same user first.
     * @param int $userId The user's ID.
     * @param string $token The unique reset token.
     * @param int $expiryTimestamp Unix timestamp for when the token expires.
     * @return bool True on success, false on failure.
     */
    public function storePasswordResetToken($userId, $token, $expiryTimestamp) {
        // Delete existing tokens for this user
        $this->db->query('DELETE FROM password_resets WHERE UserID = :userId');
        $this->db->bind(':userId', $userId);
        $this->db->execute(); // Proceed even if delete fails or affects 0 rows

        // Insert the new token
        $this->db->query('INSERT INTO password_resets (UserID, Token, ExpiresAt) VALUES (:userId, :token, :expiresAt)');
        $this->db->bind(':userId', $userId);
        $this->db->bind(':token', $token);
        // Convert timestamp to MySQL DATETIME format
        $expiresAtFormatted = date('Y-m-d H:i:s', $expiryTimestamp);
        $this->db->bind(':expiresAt', $expiresAtFormatted);

        return $this->db->execute();
    }

    /**
     * Finds a user ID associated with a valid (non-expired) password reset token.
     * @param string $token The password reset token.
     * @return int|false The UserID if a valid token is found, false otherwise.
     */
    public function findUserByValidResetToken($token) {
        // --- DEBUGGING START ---
        // error_log("DEBUG: findUserByValidResetToken called with token: " . $token);
        // --- DEBUGGING END ---

        // Original query checks expiry
        $this->db->query('SELECT UserID, ExpiresAt FROM password_resets WHERE Token = :token AND ExpiresAt > NOW()');
        $this->db->bind(':token', $token);
        $row = $this->db->single();

        // --- DEBUGGING START ---
        // if ($row) {
        //     error_log("DEBUG: Found valid token for UserID: " . $row->UserID . ", ExpiresAt: " . $row->ExpiresAt);
        // } else {
        //     // Check if token exists at all, even if expired
        //     $this->db->query('SELECT UserID, ExpiresAt FROM password_resets WHERE Token = :token');
        //      $this->db->bind(':token', $token);
        //      $expiredRow = $this->db->single();
        //      if ($expiredRow) {
        //          error_log("DEBUG: Token found but EXPIRED or invalid. ExpiresAt: " . $expiredRow->ExpiresAt . " (Current time check depends on DB NOW())");
        //      } else {
        //          error_log("DEBUG: Token NOT FOUND in database.");
        //      }
        // }
        // --- DEBUGGING END ---

        return $row ? (int)$row->UserID : false;
    }

    /**
     * Deletes a password reset token after it has been used or expired.
     * @param string $token The token to delete.
     * @return bool True on success, false on failure.
     */
    public function deletePasswordResetToken($token) {
        $this->db->query('DELETE FROM password_resets WHERE Token = :token');
        $this->db->bind(':token', $token);
        return $this->db->execute();
    }
}
?>
