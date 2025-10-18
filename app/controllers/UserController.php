<?php
// /fixitnow/app/controllers/UserController.php

class UserController {
    private $userModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(dirname(__DIR__)));
        }
        if (!class_exists('User')) {
            require_once BASE_PATH . '/app/models/User.php';
        }
        if (!class_exists('Helper')) {
            require_once BASE_PATH . '/app/core/Helper.php';
        }
        $this->userModel = new User();
    }

    // --- Existing Methods (profile, updateDetails, changePassword) ---
    public function profile() {
        if (!Helper::isLoggedIn()) {
            Helper::flash('profile_auth_error', 'You must be logged in to view your profile.', 'alert alert-danger');
            Helper::redirect('auth/login');
            return null;
        }
        $userId = $_SESSION['user_id'];
        $userData = $this->userModel->getUserById($userId);
        if (!$userData) {
            Helper::flash('profile_error', 'Could not retrieve user profile.', 'alert alert-danger');
            unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_role']);
            Helper::redirect('auth/login');
            return null;
        }
        return $userData;
    }

    public function updateDetails() {
        $response = ['success' => false, 'errors' => [], 'message' => ''];
        if (!Helper::isLoggedIn()) {
            $response['message'] = 'Not authorized.'; Helper::flash('profile_update_fail', $response['message'], 'alert alert-danger'); return $response;
        }
        $userId = $_SESSION['user_id'];
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!isset($_POST['csrf_token']) || !Helper::validateCsrfToken($_POST['csrf_token'])) {
                $response['message'] = 'CSRF token validation failed.'; Helper::flash('profile_update_fail', $response['message'], 'alert alert-danger'); return $response;
            }
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $data = ['fullName' => trim($_POST['fullName'] ?? ''), 'email' => trim($_POST['email'] ?? '')];
            if (empty($data['fullName'])) $response['errors']['fullName_err'] = 'Full name cannot be empty.';
            if (empty($data['email'])) $response['errors']['email_err'] = 'Email cannot be empty.';
            elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $response['errors']['email_err'] = 'Invalid email format.';
            if (empty($response['errors'])) {
                $updateResult = $this->userModel->updateProfileDetails($userId, $data);
                if ($updateResult === true) {
                    $response['success'] = true; $response['message'] = 'Profile details updated.'; Helper::flash('profile_update_success', $response['message'], 'alert alert-success');
                    $_SESSION['user_name'] = $data['fullName']; $_SESSION['user_email'] = $data['email'];
                } elseif ($updateResult === 'email_exists') {
                    $response['errors']['email_err'] = 'Email already in use.'; $response['message'] = 'Email update failed.'; Helper::flash('profile_update_fail', $response['errors']['email_err'], 'alert alert-danger');
                } else {
                    $response['message'] = 'Failed to update profile.'; Helper::flash('profile_update_fail', $response['message'], 'alert alert-danger');
                }
            } else {
                $response['message'] = 'Please correct form errors.'; Helper::flash('profile_update_fail', $response['message'], 'alert alert-danger');
            }
        }
        return $response;
    }

    public function changePassword() {
        $response = ['success' => false, 'errors' => [], 'message' => ''];
        if (!Helper::isLoggedIn()) {
             $response['message'] = 'Not authorized.'; Helper::flash('password_change_fail', $response['message'], 'alert alert-danger'); return $response;
        }
        $userId = $_SESSION['user_id'];
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
             if (!isset($_POST['csrf_token']) || !Helper::validateCsrfToken($_POST['csrf_token'])) {
                $response['message'] = 'CSRF token validation failed.'; Helper::flash('password_change_fail', $response['message'], 'alert alert-danger'); return $response;
            }
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $currentPassword = trim($_POST['currentPassword'] ?? ''); $newPassword = trim($_POST['newPassword'] ?? ''); $confirmNewPassword = trim($_POST['confirmNewPassword'] ?? '');
            if (empty($currentPassword)) $response['errors']['currentPassword_err'] = 'Enter current password.';
            if (empty($newPassword)) $response['errors']['newPassword_err'] = 'Enter new password.';
            elseif (strlen($newPassword) < 6) $response['errors']['newPassword_err'] = 'Min 6 characters.';
            if (empty($confirmNewPassword)) $response['errors']['confirmNewPassword_err'] = 'Confirm new password.';
            elseif ($newPassword !== $confirmNewPassword) $response['errors']['confirmNewPassword_err'] = 'Passwords do not match.';
            if (empty($response['errors'])) {
                $currentPasswordHash = $this->userModel->getCurrentPasswordHash($userId);
                if ($currentPasswordHash && password_verify($currentPassword, $currentPasswordHash)) {
                    $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    if ($this->userModel->changePassword($userId, $newPasswordHash)) {
                        $response['success'] = true; $response['message'] = 'Password changed.'; Helper::flash('password_change_success', $response['message'], 'alert alert-success');
                    } else {
                        $response['message'] = 'Failed to change password.'; Helper::flash('password_change_fail', $response['message'], 'alert alert-danger');
                    }
                } else {
                    $response['errors']['currentPassword_err'] = 'Incorrect current password.'; $response['message'] = 'Incorrect current password.'; Helper::flash('password_change_fail', $response['errors']['currentPassword_err'], 'alert alert-danger');
                }
            } else {
                $response['message'] = 'Please correct form errors.'; Helper::flash('password_change_fail', $response['message'], 'alert alert-danger');
            }
        }
        return $response;
    }

    // --- NEW METHODS FOR ADMIN USER MANAGEMENT ---

    /**
     * List all users for the admin panel.
     * @return array Array of user objects.
     */
    public function listAllUsers() {
        if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
            Helper::flash('admin_auth_error', 'You are not authorized to manage users.', 'alert alert-danger');
            Helper::redirect('auth/login'); // Or admin dashboard
            return [];
        }
        return $this->userModel->getAllUsers();
    }

    /**
     * Handle editing a user's details by an admin (e.g., role).
     * @param int $userId The ID of the user to edit.
     * @return array Response array.
     */
    public function adminEditUser($userId) {
        $response = ['success' => false, 'errors' => [], 'message' => '', 'user_data' => null];

        if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
            $response['message'] = 'Unauthorized.';
            Helper::flash('user_edit_fail', $response['message'], 'alert alert-danger');
            return $response;
        }

        $user = $this->userModel->getUserById($userId);
        if (!$user) {
            $response['message'] = 'User not found.';
            Helper::flash('user_edit_fail', $response['message'], 'alert alert-danger');
            return $response;
        }
        $response['user_data'] = $user; // For pre-filling form

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!isset($_POST['csrf_token']) || !Helper::validateCsrfToken($_POST['csrf_token'])) {
                $response['message'] = 'CSRF token validation failed.';
                Helper::flash('user_edit_fail', $response['message'], 'alert alert-danger');
                return $response;
            }

            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $updateData = [
                'fullName' => trim($_POST['fullName'] ?? $user->FullName),
                'email' => trim($_POST['email'] ?? $user->Email),
                'role' => trim($_POST['role'] ?? $user->Role),
            ];
            $response['user_data'] = (object) array_merge((array)$user, $updateData); // Update for repopulation

            // Validation
            if (empty($updateData['fullName'])) $response['errors']['fullName_err'] = 'Full name is required.';
            if (empty($updateData['email'])) $response['errors']['email_err'] = 'Email is required.';
            elseif (!filter_var($updateData['email'], FILTER_VALIDATE_EMAIL)) $response['errors']['email_err'] = 'Invalid email format.';
            if (!in_array($updateData['role'], ['student', 'technician', 'administrator'])) $response['errors']['role_err'] = 'Invalid role selected.';
            
            // Prevent admin from accidentally demoting the last admin or self if only one admin
            if ($user->Role === 'administrator' && $updateData['role'] !== 'administrator') {
                $admins = $this->userModel->getUsersByRole('administrator');
                if (count($admins) <= 1 && $user->UserID == $_SESSION['user_id']) { // Check if it's the current admin and the only one
                     $response['errors']['role_err'] = 'Cannot change role: You are the only administrator.';
                }
            }


            if (empty($response['errors'])) {
                $updateResult = $this->userModel->updateUserByAdmin($userId, $updateData);
                if ($updateResult === true) {
                    $response['success'] = true;
                    $response['message'] = 'User details updated successfully.';
                    Helper::flash('user_edit_success', $response['message'], 'alert alert-success');
                } elseif ($updateResult === 'email_exists') {
                    $response['errors']['email_err'] = 'This email address is already in use by another account.';
                    $response['message'] = 'Email update failed: Address already taken.';
                    Helper::flash('user_edit_fail', $response['errors']['email_err'], 'alert alert-danger');
                } else {
                    $response['message'] = 'Failed to update user details.';
                    Helper::flash('user_edit_fail', $response['message'], 'alert alert-danger');
                }
            } else {
                $response['message'] = 'Please correct the errors.';
                Helper::flash('user_edit_fail', $response['message'], 'alert alert-danger');
            }
        }
        return $response;
    }

    /**
     * Handle deleting a user by an admin.
     * @param int $userId The ID of the user to delete.
     * @return array Response array.
     */
    public function adminDeleteUser($userId) {
        $response = ['success' => false, 'message' => ''];

        if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
            $response['message'] = 'Unauthorized.';
            Helper::flash('user_delete_fail', $response['message'], 'alert alert-danger');
            return $response;
        }
        
        // Prevent admin from deleting themselves
        if ($userId == $_SESSION['user_id']) {
            $response['message'] = 'You cannot delete your own account.';
            Helper::flash('user_delete_fail', $response['message'], 'alert alert-danger');
            return $response;
        }

        // Prevent deleting the last administrator
        $userToDelete = $this->userModel->getUserById($userId);
        if ($userToDelete && $userToDelete->Role === 'administrator') {
            $admins = $this->userModel->getUsersByRole('administrator');
            if (count($admins) <= 1) {
                 $response['message'] = 'Cannot delete the only administrator account.';
                 Helper::flash('user_delete_fail', $response['message'], 'alert alert-danger');
                 return $response;
            }
        }


        if ($this->userModel->deleteUserByAdmin($userId)) {
            $response['success'] = true;
            $response['message'] = 'User deleted successfully.';
            Helper::flash('user_delete_success', $response['message'], 'alert alert-success');
        } else {
            $response['message'] = 'Failed to delete user. The user might have associated records (faults, assignments) that prevent deletion, or an error occurred.';
            Helper::flash('user_delete_fail', $response['message'], 'alert alert-danger');
        }
        return $response;
    }
}
?>
