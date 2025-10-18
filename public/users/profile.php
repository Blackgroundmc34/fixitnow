<?php
// /fixitnow/public/users/profile.php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(__DIR__))); // Assuming public/users/ is two levels down
}

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/UserController.php';

$userController = new UserController();

// Handle form submissions if any
$updateDetailsResult = ['success' => null, 'errors' => [], 'message' => ''];
$changePasswordResult = ['success' => null, 'errors' => [], 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['updateDetails'])) {
        $updateDetailsResult = $userController->updateDetails();
    } elseif (isset($_POST['changePassword'])) {
        $changePasswordResult = $userController->changePassword();
    }
}

// Fetch user data for display (must happen after potential updates for fresh data)
$user = $userController->profile(); // This also handles !isLoggedIn redirection

if (!$user) {
    // If user is null, it means the controller already handled redirection (e.g., to login)
    // or there was a critical error. The script should have exited in UserController::profile().
    // This is a fallback.
    if (!Helper::hasActiveFlash('profile_auth_error') && !Helper::hasActiveFlash('profile_error')) {
        Helper::flash('profile_error', 'Could not load profile.', 'alert alert-danger');
    }
    if(!Helper::isLoggedIn()){ // Double check if redirect didn't happen
         Helper::redirect('auth/login');
    } else {
         Helper::redirect(''); // Redirect to home if profile can't be loaded for a logged in user
    }
    exit;
}

$pageTitle = "My Profile - " . htmlspecialchars($user->FullName);
require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="container mt-4">
    <h2><?php echo $pageTitle; ?></h2>
    <hr>

    <?php Helper::flash('profile_auth_error'); ?>
    <?php Helper::flash('profile_error'); ?>

    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-user-circle me-2"></i>Profile Overview</h5>
                </div>
                <div class="card-body">
                    <p><strong>Full Name:</strong> <?php echo htmlspecialchars($user->FullName); ?></p>
                    <p><strong>Username:</strong> <?php echo htmlspecialchars($user->Username); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user->Email); ?></p>
                    <p><strong>Role:</strong> <?php echo htmlspecialchars(ucfirst($user->Role)); ?></p>
                    <p><strong>Member Since:</strong> <?php echo Helper::formatDate($user->CreatedAt, 'd M Y'); ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-8 mb-4">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Profile Details</h5>
                </div>
                <div class="card-body">
                    <?php Helper::flash('profile_update_success'); ?>
                    <?php Helper::flash('profile_update_fail'); ?>
                    <form action="<?php echo URL_ROOT; ?>/users/profile" method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">
                        <div class="mb-3">
                            <label for="fullName" class="form-label">Full Name:</label>
                            <input type="text" name="fullName" id="fullName" class="form-control <?php echo (!empty($updateDetailsResult['errors']['fullName_err'])) ? 'is-invalid' : ''; ?>" 
                                   value="<?php echo htmlspecialchars($user->FullName); ?>" required>
                            <?php if (!empty($updateDetailsResult['errors']['fullName_err'])): ?>
                                <div class="invalid-feedback"><?php echo $updateDetailsResult['errors']['fullName_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address:</label>
                            <input type="email" name="email" id="email" class="form-control <?php echo (!empty($updateDetailsResult['errors']['email_err'])) ? 'is-invalid' : ''; ?>" 
                                   value="<?php echo htmlspecialchars($user->Email); ?>" required>
                            <?php if (!empty($updateDetailsResult['errors']['email_err'])): ?>
                                <div class="invalid-feedback"><?php echo $updateDetailsResult['errors']['email_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        <button type="submit" name="updateDetails" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Details
                        </button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-key me-2"></i>Change Password</h5>
                </div>
                <div class="card-body">
                    <?php Helper::flash('password_change_success'); ?>
                    <?php Helper::flash('password_change_fail'); ?>
                    <form action="<?php echo URL_ROOT; ?>/users/profile" method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">
                        <div class="mb-3">
                            <label for="currentPassword" class="form-label">Current Password:</label>
                            <input type="password" name="currentPassword" id="currentPassword" class="form-control <?php echo (!empty($changePasswordResult['errors']['currentPassword_err'])) ? 'is-invalid' : ''; ?>" required>
                            <?php if (!empty($changePasswordResult['errors']['currentPassword_err'])): ?>
                                <div class="invalid-feedback"><?php echo $changePasswordResult['errors']['currentPassword_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="newPassword" class="form-label">New Password:</label>
                            <input type="password" name="newPassword" id="newPassword" class="form-control <?php echo (!empty($changePasswordResult['errors']['newPassword_err'])) ? 'is-invalid' : ''; ?>" required>
                            <?php if (!empty($changePasswordResult['errors']['newPassword_err'])): ?>
                                <div class="invalid-feedback"><?php echo $changePasswordResult['errors']['newPassword_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="confirmNewPassword" class="form-label">Confirm New Password:</label>
                            <input type="password" name="confirmNewPassword" id="confirmNewPassword" class="form-control <?php echo (!empty($changePasswordResult['errors']['confirmNewPassword_err'])) ? 'is-invalid' : ''; ?>" required>
                            <?php if (!empty($changePasswordResult['errors']['confirmNewPassword_err'])): ?>
                                <div class="invalid-feedback"><?php echo $changePasswordResult['errors']['confirmNewPassword_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        <button type="submit" name="changePassword" class="btn btn-warning">
                            <i class="fas fa-lock me-2"></i>Change Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once BASE_PATH . '/app/includes/footer.php';
?>
