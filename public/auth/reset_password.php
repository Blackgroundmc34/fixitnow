<?php
// /fixitnow/public/auth/reset_password.php

if (!defined('BASE_PATH')) { define('BASE_PATH', dirname(dirname(__DIR__))); }

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/AuthController.php';

// Redirect if already logged in
if (Helper::isLoggedIn()) { Helper::redirect(''); exit; }

$pageTitle = "Reset Password";
$authController = new AuthController();
$token = filter_input(INPUT_GET, 'token', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$errors = [];
$tokenIsValid = false; // Flag to control form display
$resetSuccessful = false; // Flag to hide form after success
$resetResult = null; // To store controller response

if (empty($token)) {
    Helper::flash('reset_password_fail', 'No reset token provided.', 'alert alert-danger');
    // $tokenIsValid remains false
} else {
    // Call the controller method for BOTH GET and POST requests.
    // It handles token validation internally.
    $resetResult = $authController->resetPassword($token); 
    
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Process POST result
        $errors = $resetResult['errors'];
        if ($resetResult['success']) {
             $resetSuccessful = true; // Hide form on success
             // Flash message ('reset_password_success') is set by controller
        } else {
             // Check if the failure was due to the token itself (e.g., re-check after failed POST)
             $tokenIsValid = !$resetResult['token_invalid']; 
             // Flash message ('reset_password_fail') is set by controller
        }
    } else { // GET request
        // Check if the token was deemed invalid by the controller call during GET
         $tokenIsValid = !$resetResult['token_invalid']; 
         // If token is invalid on GET, the controller already set the flash message
    }
}


require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-lg">
            <div class="card-header bg-primary text-white text-center">
                <h3 class="mb-0"><i class="fas fa-key me-2"></i>Reset Your Password</h3>
            </div>
            <div class="card-body p-4">
                
                <?php Helper::flash('reset_password_fail'); ?>
                <?php Helper::flash('reset_password_success'); ?>

                <?php if ($tokenIsValid && !$resetSuccessful): // Show form only if token is valid and reset not yet successful ?>
                    <form action="<?php echo URL_ROOT; ?>/auth/reset_password?token=<?php echo htmlspecialchars($token ?? ''); ?>" method="POST" novalidate> <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">
                        
                        <div class="mb-3">
                            <label for="newPassword" class="form-label">New Password:</label>
                            <input type="password" name="newPassword" id="newPassword" class="form-control <?php echo (!empty($errors['newPassword_err'])) ? 'is-invalid' : ''; ?>" required>
                            <?php if (!empty($errors['newPassword_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['newPassword_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="confirmNewPassword" class="form-label">Confirm New Password:</label>
                            <input type="password" name="confirmNewPassword" id="confirmNewPassword" class="form-control <?php echo (!empty($errors['confirmNewPassword_err'])) ? 'is-invalid' : ''; ?>" required>
                            <?php if (!empty($errors['confirmNewPassword_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['confirmNewPassword_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-check-circle me-2"></i>Set New Password
                            </button>
                        </div>
                    </form>
                <?php elseif ($resetSuccessful): ?>
                     <div class="text-center">
                         <p>Your password has been reset successfully.</p>
                         <a href="<?php echo URL_ROOT; ?>/auth/login" class="btn btn-success">Proceed to Login</a>
                     </div>
                <?php else: // Token was invalid or missing ?>
                     <div class="alert alert-danger">
                         The password reset link is invalid, has expired, or was not provided. Please request a new one if needed.
                     </div>
                      <div class="text-center">
                         <a href="<?php echo URL_ROOT; ?>/auth/forgot_password" class="btn btn-warning">Request New Link</a>
                     </div>
                <?php endif; ?>
            </div>
             <div class="card-footer text-center bg-light">
                <p class="mb-0"><a href="<?php echo URL_ROOT; ?>/auth/login">Back to Login</a></p> 
            </div>
        </div>
    </div>
</div>

<?php
require_once BASE_PATH . '/app/includes/footer.php';
?>
