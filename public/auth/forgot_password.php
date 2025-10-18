<?php
// /fixitnow/public/auth/forgot_password.php

if (!defined('BASE_PATH')) { define('BASE_PATH', dirname(dirname(__DIR__))); }

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/AuthController.php';

// Redirect if already logged in
if (Helper::isLoggedIn()) { Helper::redirect(''); exit; }

$pageTitle = "Forgot Password";
$authController = new AuthController();
$resetLink = null; // To store the simulated reset link

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $requestResult = $authController->forgotPasswordRequest();
    // If successful (even if email not found), the controller sets a flash message.
    // We capture the simulated link if generated.
    if ($requestResult['success'] && isset($requestResult['reset_link'])) {
        $resetLink = $requestResult['reset_link'];
    }
    // No redirect here, let the page display the flash message and link if applicable
}

require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-lg">
            <div class="card-header bg-warning text-dark text-center">
                <h3 class="mb-0"><i class="fas fa-question-circle me-2"></i>Forgot Your Password?</h3>
            </div>
            <div class="card-body p-4">
                <p class="text-muted mb-3">Enter your email address below, and we'll send you instructions to reset your password (if an account exists).</p>

                <?php Helper::flash('forgot_password_fail'); ?>
                <?php Helper::flash('forgot_password_success'); ?>

                <?php if ($resetLink): // Display the simulated link if generated ?>
                    <div class="alert alert-info mt-3">
                        <strong>Password Reset Link (For Testing Only):</strong><br>
                        <a href="<?php echo htmlspecialchars($resetLink); ?>" class="text-break"><?php echo htmlspecialchars($resetLink); ?></a>
                        <br><small>In a real application, this link would be sent via email.</small>
                    </div>
                <?php else: // Show the form only if link hasn't been generated ?>
                    <form action="<?php echo URL_ROOT; ?>/auth/forgot_password" method="POST" novalidate> <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Your Email Address:</label>
                            <input type="email" name="email" id="email" class="form-control" required>
                            <?php // Add specific error display if needed from $requestResult['errors'] ?>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-paper-plane me-2"></i>Send Reset Instructions
                            </button>
                        </div>
                    </form>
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
