<?php
// /fixitnow/app/controllers/AuthController.php

class AuthController {
    private $userModel;

    public function __construct() {
        // Ensure BASE_PATH is defined. Should be defined by the calling script.
        if (!defined('BASE_PATH')) { 
            // Fallback, points one level up from 'app' directory
            define('BASE_PATH', dirname(dirname(__DIR__))); 
        }
        // Ensure User model is loaded
        if (!class_exists('User')) { 
            require_once BASE_PATH . '/app/models/User.php'; 
        }
        // Ensure Helper class is loaded
        if (!class_exists('Helper')) { 
            require_once BASE_PATH . '/app/core/Helper.php'; 
        }
        $this->userModel = new User();
    }

    /**
     * Handles user registration.
     * @return array ['success' => bool, 'errors' => array, 'message' => string, 'data_submitted' => array, 'model_response' => mixed]
     */
    public function register() { 
        $response = ['success' => false, 'errors' => [], 'message' => '', 'data_submitted' => [], 'model_response' => null];
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!isset($_POST['csrf_token']) || !Helper::validateCsrfToken($_POST['csrf_token'])) {
                $response['message'] = 'CSRF token validation failed.'; $response['errors']['csrf'] = 'Invalid request.'; Helper::flash('register_fail', $response['message'], 'alert alert-danger'); return $response;
            }
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $data = [ 'fullName' => trim($_POST['fullName'] ?? ''), 'username' => trim($_POST['username'] ?? ''), 'email' => trim($_POST['email'] ?? ''), 'password' => trim($_POST['password'] ?? ''), 'confirmPassword' => trim($_POST['confirmPassword'] ?? ''), 'role' => $_POST['role'] ?? 'student', ];
            $response['data_submitted'] = $data;
            // Validation logic...
            if (empty($data['fullName'])) $response['errors']['fullName_err'] = 'Please enter your full name.';
            if (empty($data['username'])) $response['errors']['username_err'] = 'Please enter a username.';
            elseif (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $data['username'])) $response['errors']['username_err'] = 'Username must be 3-20 chars (letters, numbers, _).';
            elseif ($this->userModel->findUserByUsername($data['username'])) $response['errors']['username_err'] = 'Username is already taken.';
            if (empty($data['email'])) $response['errors']['email_err'] = 'Please enter your email.';
            elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $response['errors']['email_err'] = 'Please enter a valid email.';
            elseif ($this->userModel->findUserByEmail($data['email'])) $response['errors']['email_err'] = 'Email is already registered.';
            if (empty($data['password'])) $response['errors']['password_err'] = 'Please enter a password.';
            elseif (strlen($data['password']) < 6) $response['errors']['password_err'] = 'Password must be at least 6 characters.';
            if (empty($data['confirmPassword'])) $response['errors']['confirmPassword_err'] = 'Please confirm password.';
            elseif ($data['password'] != $data['confirmPassword']) $response['errors']['confirmPassword_err'] = 'Passwords do not match.';
            // Allow admin registration for now (remove 'administrator' for production)
            if (!in_array($data['role'], ['student', 'technician', 'administrator'])) $response['errors']['role_err'] = 'Invalid role selected.';
            
            if (empty($response['errors'])) {
                $data['passwordHash'] = password_hash($data['password'], PASSWORD_DEFAULT);
                $modelRegisterResponse = $this->userModel->register($data);
                $response['model_response'] = $modelRegisterResponse; 
                if ($modelRegisterResponse) {
                    $response['success'] = true; $response['message'] = 'User registered successfully! Please login.'; Helper::flash('register_success', $response['message'], 'alert alert-success');
                } else {
                    $response['message'] = 'Registration failed (database step).'; Helper::flash('register_fail', $response['message'], 'alert alert-danger');
                }
            } else {
                $response['message'] = 'Please correct form errors.'; Helper::flash('register_fail', $response['message'], 'alert alert-danger');
            }
        } else { $response['message'] = 'Invalid request method.'; }
        return $response;
     }

    /**
     * Handles user login.
     * @return array ['success' => bool, 'errors' => array, 'message' => string]
     */
    public function login() { 
        $response = ['success' => false, 'errors' => [], 'message' => ''];
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!isset($_POST['csrf_token']) || !Helper::validateCsrfToken($_POST['csrf_token'])) {
                $response['message'] = 'CSRF token validation failed.'; $response['errors']['csrf'] = 'Invalid request.'; Helper::flash('login_fail', $response['message'], 'alert alert-danger'); return $response;
            }
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $data = [ 'usernameOrEmail' => trim($_POST['usernameOrEmail'] ?? ''), 'password' => trim($_POST['password'] ?? ''), ];
            if (empty($data['usernameOrEmail'])) $response['errors']['usernameOrEmail_err'] = 'Enter username or email.';
            if (empty($data['password'])) $response['errors']['password_err'] = 'Enter password.';
            if (empty($response['errors'])) {
                $loggedInUser = $this->userModel->login($data['usernameOrEmail']);
                if ($loggedInUser && password_verify($data['password'], $loggedInUser->PasswordHash)) {
                    $this->createUserSession($loggedInUser);
                    $response['success'] = true; $response['message'] = 'Login successful!';
                } else {
                    $response['message'] = 'Invalid credentials.'; $response['errors']['credentials_err'] = $response['message']; Helper::flash('login_fail', $response['message'], 'alert alert-danger');
                }
            } else {
                $response['message'] = 'Please correct form errors.'; Helper::flash('login_fail', $response['message'], 'alert alert-danger');
            }
        } else { $response['message'] = 'Invalid request method.'; }
        return $response;
     }

    /**
     * Creates user session variables after successful login.
     * @param object $user The user data object from the database.
     */
    private function createUserSession($user) { 
        // Regenerate session ID on login for security
        if (session_status() == PHP_SESSION_ACTIVE) {
             session_regenerate_id(true);
        }
        $_SESSION['user_id'] = $user->UserID;
        $_SESSION['user_username'] = $user->Username;
        $_SESSION['user_email'] = $user->Email;
        $_SESSION['user_name'] = $user->FullName;
        $_SESSION['user_role'] = $user->Role;
     }

    /**
     * Handles user logout.
     */
    public function logout() { 
        // Ensure session is started before trying to destroy
         if (session_status() == PHP_SESSION_NONE) {
            session_start();
         }
        unset($_SESSION['user_id'], $_SESSION['user_username'], $_SESSION['user_email'], $_SESSION['user_name'], $_SESSION['user_role']);
        session_destroy();
        Helper::redirect(''); // Redirect to homepage
     }

    // --- Forgot Password Request Method ---
    /**
     * Handles the "Forgot Password" request.
     * Validates email, generates token, stores it, and simulates email sending.
     * @return array ['success' => bool, 'message' => string, 'reset_link' => string|null]
     */
    public function forgotPasswordRequest() {
        $response = ['success' => false, 'message' => '', 'reset_link' => null];

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!isset($_POST['csrf_token']) || !Helper::validateCsrfToken($_POST['csrf_token'])) {
                $response['message'] = 'CSRF token validation failed.'; Helper::flash('forgot_password_fail', $response['message'], 'alert alert-danger'); return $response;
            }

            $email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));

            if (empty($email)) {
                $response['message'] = 'Please enter email.'; Helper::flash('forgot_password_fail', $response['message'], 'alert alert-warning');
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $response['message'] = 'Invalid email format.'; Helper::flash('forgot_password_fail', $response['message'], 'alert alert-warning');
            } else {
                $user = $this->userModel->findUserByEmail($email);
                if ($user) {
                    try {
                        $token = bin2hex(random_bytes(32)); 
                        $expiry = time() + 3600; // 1 hour expiry

                        if ($this->userModel->storePasswordResetToken($user->UserID, $token, $expiry)) {
                            // ** SIMULATED EMAIL **
                            $response['reset_link'] = URL_ROOT . '/auth/reset_password?token=' . $token; // Use clean URL
                            $response['success'] = true;
                            $response['message'] = 'Password reset link generated (for testing).';
                            Helper::flash('forgot_password_success', $response['message'], 'alert alert-info');
                        } else {
                            $response['message'] = 'Could not generate reset token.'; Helper::flash('forgot_password_fail', $response['message'], 'alert alert-danger');
                        }
                    } catch (Exception $e) {
                         error_log("Error generating reset token: " . $e->getMessage());
                         $response['message'] = 'Error generating reset token.'; Helper::flash('forgot_password_fail', $response['message'], 'alert alert-danger');
                    }
                } else {
                    // Generic success message for security
                    $response['success'] = true; 
                    $response['message'] = 'If account exists, instructions sent.'; Helper::flash('forgot_password_success', $response['message'], 'alert alert-info');
                }
            }
        } else { $response['message'] = 'Invalid request method.'; }
        return $response;
    }


    // --- Reset Password Method ---
    /**
     * Handles the actual password reset using a token.
     * Validates token, new passwords, updates password, deletes token.
     * @param string $token The reset token from the URL.
     * @return array ['success' => bool, 'errors' => array, 'message' => string, 'token_invalid' => bool]
     */
    public function resetPassword($token) {
        $response = ['success' => false, 'errors' => [], 'message' => '', 'token_invalid' => false];

        // Validate token existence and expiry first
        $userId = $this->userModel->findUserByValidResetToken($token);
        if (!$userId) {
            $response['message'] = 'Invalid or expired password reset token.';
            // Don't set flash here if called via GET, let the view handle it
            if ($_SERVER['REQUEST_METHOD'] == 'POST') { 
                 Helper::flash('reset_password_fail', $response['message'], 'alert alert-danger');
            }
            $response['token_invalid'] = true; 
            return $response; // Return immediately if token invalid
        }

        // Handle form submission if token was initially valid
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
             if (!isset($_POST['csrf_token']) || !Helper::validateCsrfToken($_POST['csrf_token'])) {
                $response['message'] = 'CSRF token validation failed.'; Helper::flash('reset_password_fail', $response['message'], 'alert alert-danger'); return $response;
            }

            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $newPassword = trim($_POST['newPassword'] ?? '');
            $confirmNewPassword = trim($_POST['confirmNewPassword'] ?? '');

            // Validation
            if (empty($newPassword)) $response['errors']['newPassword_err'] = 'Enter new password.';
            elseif (strlen($newPassword) < 6) $response['errors']['newPassword_err'] = 'Min 6 characters.';
            if (empty($confirmNewPassword)) $response['errors']['confirmNewPassword_err'] = 'Confirm new password.';
            elseif ($newPassword !== $confirmNewPassword) $response['errors']['confirmNewPassword_err'] = 'Passwords do not match.';

            if (empty($response['errors'])) {
                $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                if ($this->userModel->changePassword($userId, $newPasswordHash)) {
                    $this->userModel->deletePasswordResetToken($token); 
                    $response['success'] = true;
                    $response['message'] = 'Password reset successfully. Please log in.';
                    Helper::flash('reset_password_success', $response['message'], 'alert alert-success');
                } else {
                    $response['message'] = 'Failed to update password.'; Helper::flash('reset_password_fail', $response['message'], 'alert alert-danger');
                }
            } else {
                $response['message'] = 'Please correct form errors.'; Helper::flash('reset_password_fail', $response['message'], 'alert alert-danger');
            }
        }
        // If GET request or failed POST, just return the response (view will handle display)
        return $response;
    }
}
?>
