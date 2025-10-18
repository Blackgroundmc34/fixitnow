<?php
// /fixitnow/public/auth/register.php

// Define BASE_PATH if not already defined
if (!defined('BASE_PATH')) {
    // Assuming public/auth is two levels down from the project root (e.g., /fixitnow/)
    define('BASE_PATH', dirname(dirname(__DIR__))); 
}

// Load Config (this should also start the session via config.php)
require_once BASE_PATH . '/app/config/config.php';
// Load Helpers
require_once BASE_PATH . '/app/core/Helper.php';
// Load AuthController
require_once BASE_PATH . '/app/controllers/AuthController.php'; // Ensures the correct AuthController is loaded

// Redirect if already logged in
if (Helper::isLoggedIn()) {
    // Redirect to a relevant dashboard page
    $dashboardUrl = 'dashboard/index.php'; // A generic default
    if (isset($_SESSION['user_role'])) {
        switch ($_SESSION['user_role']) {
            case 'administrator': $dashboardUrl = 'admin/dashboard.php'; break;
            case 'technician': $dashboardUrl = 'dashboard/technician.php'; break;
            case 'student': $dashboardUrl = 'faults/list.php'; break; // Or other student-specific page
        }
    }
    Helper::redirect($dashboardUrl);
}

$pageTitle = "Register Account";
$authController = new AuthController(); // Instantiate the controller

// Initialize variables for form repopulation
$fullName = '';
$username = '';
$email = '';
$role = 'student'; // Default role
$errors = []; // To store errors for displaying in the form

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Call the register method from the AuthController
    $registrationResult = $authController->register(); 

    if ($registrationResult['success']) {
        // Flash message ('register_success') is set by the AuthController.
        // Redirect to login page after successful registration.
        Helper::redirect('auth/login.php'); 
    } else {
        // Populate errors and data for form repopulation if registration failed.
        $errors = $registrationResult['errors'];
        $fullName = htmlspecialchars(trim($_POST['fullName'] ?? ''));
        $username = htmlspecialchars(trim($_POST['username'] ?? ''));
        $email = htmlspecialchars(trim($_POST['email'] ?? ''));
        $role = htmlspecialchars(trim($_POST['role'] ?? 'student'));
        // Flash message ('register_fail') is set by the AuthController.
    }
}

// Include header
require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-8 col-lg-7">
        <div class="card shadow-lg">
            <div class="card-header bg-success text-white text-center">
                <h3 class="mb-0"><i class="fas fa-user-plus me-2"></i>Create Account</h3>
            </div>
            <div class="card-body p-4">
                <?php Helper::flash('register_fail'); // Display registration failure messages from AuthController ?>
                <form action="<?php echo URL_ROOT; ?>/auth/register.php" method="POST" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">

                    <div class="mb-3">
                        <label for="fullName" class="form-label">Full Name:</label>
                        <input type="text" name="fullName" id="fullName"
                               class="form-control <?php echo (!empty($errors['fullName_err'])) ? 'is-invalid' : ''; ?>"
                               value="<?php echo $fullName; ?>" required>
                        <?php if (!empty($errors['fullName_err'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['fullName_err']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Username:</label>
                            <input type="text" name="username" id="username"
                                   class="form-control <?php echo (!empty($errors['username_err'])) ? 'is-invalid' : ''; ?>"
                                   value="<?php echo $username; ?>" required>
                            <?php if (!empty($errors['username_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['username_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email Address:</label>
                            <input type="email" name="email" id="email"
                                   class="form-control <?php echo (!empty($errors['email_err'])) ? 'is-invalid' : ''; ?>"
                                   value="<?php echo $email; ?>" required>
                            <?php if (!empty($errors['email_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['email_err']; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password:</label>
                            <input type="password" name="password" id="password"
                                   class="form-control <?php echo (!empty($errors['password_err'])) ? 'is-invalid' : ''; ?>" required>
                            <?php if (!empty($errors['password_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['password_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="confirmPassword" class="form-label">Confirm Password:</label>
                            <input type="password" name="confirmPassword" id="confirmPassword"
                                   class="form-control <?php echo (!empty($errors['confirmPassword_err'])) ? 'is-invalid' : ''; ?>" required>
                            <?php if (!empty($errors['confirmPassword_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['confirmPassword_err']; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label">Register as:</label>
                        <select name="role" id="role" class="form-select <?php echo (!empty($errors['role_err'])) ? 'is-invalid' : ''; ?>">
                            <option value="student" <?php echo ($role == 'student') ? 'selected' : ''; ?>>Student</option>
                            <option value="technician" <?php echo ($role == 'technician') ? 'selected' : ''; ?>>Technician</option>

                        </select>
                        <?php if (!empty($errors['role_err'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['role_err']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-user-check me-2"></i>Register
                        </button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center bg-light">
                <p class="mb-0">Already have an account? <a href="<?php echo URL_ROOT; ?>/auth/login.php">Login here</a></p>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
require_once BASE_PATH . '/app/includes/footer.php';
?>
