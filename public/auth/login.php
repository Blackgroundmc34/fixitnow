<?php
// /fixitnow/public/auth/login.php

// Define BASE_PATH if not already defined
if (!defined('BASE_PATH')) {
    // Assuming public/auth is two levels down from the project root (e.g., /fixitnow/)
    define('BASE_PATH', dirname(dirname(__DIR__))); 
}

// Load Config (this should also start the session via config.php)
require_once BASE_PATH . '/app/config/config.php';
// Load Helpers
require_once BASE_PATH . '/app/core/Helper.php';
// Load AuthController - Needed to process the login form submission
require_once BASE_PATH . '/app/controllers/AuthController.php'; 

// Redirect if already logged in
if (Helper::isLoggedIn()) {
    // Redirect to a relevant dashboard page based on role
    $dashboardUrl = ''; // Default to home page or a generic dashboard if you create one
    if (isset($_SESSION['user_role'])) {
        switch ($_SESSION['user_role']) {
            case 'administrator': $dashboardUrl = 'admin/dashboard'; break; 
            case 'technician': $dashboardUrl = 'dashboard/technician'; break; 
            case 'student': $dashboardUrl = 'dashboard/student'; break; 
        }
    }
    Helper::redirect($dashboardUrl); 
    exit;
}

$pageTitle = "Login";
$authController = new AuthController(); // Instantiate the AuthController

// Initialize variables for form repopulation and error display
$usernameOrEmail = '';
$errors = []; 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Call the login method from the AuthController
    $loginResult = $authController->login(); 

    if ($loginResult['success']) {
        // On successful login, AuthController sets session variables.
        // Redirect to a role-specific dashboard or a general one.
        $dashboardUrl = ''; // Default to home page or a generic dashboard
        if (isset($_SESSION['user_role'])) { // Session role should be set by AuthController
            switch ($_SESSION['user_role']) {
                case 'administrator': $dashboardUrl = 'admin/dashboard'; break;
                case 'technician': $dashboardUrl = 'dashboard/technician'; break;
                case 'student': $dashboardUrl = 'dashboard/student'; break; 
            }
        }
        Helper::redirect($dashboardUrl); // Redirect to the determined dashboard
        exit;
    } else {
        // If login failed, populate errors and data for form repopulation.
        $errors = $loginResult['errors'];
        $usernameOrEmail = htmlspecialchars(trim($_POST['usernameOrEmail'] ?? ''));
        // Flash message ('login_fail') is typically set by the AuthController on failure.
    }
}

// Include header
require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-lg">
            <div class="card-header bg-primary text-white text-center">
                <h3 class="mb-0"><i class="fas fa-sign-in-alt me-2"></i>User Login</h3>
            </div>
            <div class="card-body p-4">
                <?php Helper::flash('login_fail'); // Display login failure messages from AuthController ?>
                <?php Helper::flash('register_success'); // Display successful registration message if redirected from register page ?>
                <?php Helper::flash('reset_password_success'); // Display success message after password reset ?>

                <form action="<?php echo URL_ROOT; ?>/auth/login" method="POST" novalidate> <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">
                    
                    <div class="mb-3">
                        <label for="usernameOrEmail" class="form-label">Username or Email:</label>
                        <input type="text" name="usernameOrEmail" id="usernameOrEmail" 
                               class="form-control <?php echo (!empty($errors['usernameOrEmail_err']) || !empty($errors['credentials_err'])) ? 'is-invalid' : ''; ?>" 
                               value="<?php echo $usernameOrEmail; ?>" required>
                        <?php if (!empty($errors['usernameOrEmail_err'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['usernameOrEmail_err']; ?></div>
                        <?php elseif (!empty($errors['credentials_err']) && empty($errors['usernameOrEmail_err']) && empty($errors['password_err'])): /* General credentials error */ ?>
                             <div class="invalid-feedback"><?php echo $errors['credentials_err']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password:</label>
                        <input type="password" name="password" id="password" 
                               class="form-control <?php echo (!empty($errors['password_err']) || !empty($errors['credentials_err'])) ? 'is-invalid' : ''; ?>" 
                               required>
                        <?php if (!empty($errors['password_err'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['password_err']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-paper-plane me-2"></i>Login
                        </button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center bg-light">
                <p class="mb-0">Don't have an account? <a href="<?php echo URL_ROOT; ?>/auth/register">Register here</a></p>
                <p class="mb-0 mt-1"><a href="<?php echo URL_ROOT; ?>/auth/forgot_password">Forgot password?</a></p> 
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
require_once BASE_PATH . '/app/includes/footer.php';
?>
