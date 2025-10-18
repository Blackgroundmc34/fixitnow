<?php
// /fixitnow/public/admin/edit_user.php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(__DIR__)));
}

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/UserController.php';

// Authorization check
if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
    Helper::flash('admin_auth_error', 'Access Denied.', 'alert alert-danger');
    Helper::redirect('auth/login');
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    Helper::flash('user_edit_fail', 'Invalid user ID specified.', 'alert alert-danger');
    Helper::redirect('admin/users');
    exit;
}
$userIdToEdit = (int)$_GET['id'];

$userController = new UserController();
$editResult = $userController->adminEditUser($userIdToEdit); // Handles GET for form display and POST for submission

$userToEdit = $editResult['user_data']; // User data for pre-filling form
$errors = $editResult['errors'];     // Errors from POST processing

// If POST was successful, redirect back to user list
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $editResult['success']) {
    Helper::redirect('admin/users');
    exit;
}

// If user not found (on GET or after failed POST if data became null)
if (!$userToEdit) {
    // Flash message should have been set by controller
    Helper::redirect('admin/users');
    exit;
}

$pageTitle = "Edit User: " . htmlspecialchars($userToEdit->Username);
require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">
            <div class="card shadow-lg">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0"><i class="fas fa-user-edit me-2"></i><?php echo $pageTitle; ?></h3>
                </div>
                <div class="card-body p-4">
                    <?php Helper::flash('admin_auth_error'); ?>
                    <?php Helper::flash('user_edit_fail'); ?>
                    <?php Helper::flash('user_edit_success'); // Should not see this here if redirecting on success ?>

                    <form action="<?php echo URL_ROOT; ?>/admin/edit_user?id=<?php echo $userIdToEdit; ?>" method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">

                        <div class="mb-3">
                            <label for="fullName" class="form-label">Full Name: <span class="text-danger">*</span></label>
                            <input type="text" name="fullName" id="fullName" 
                                   class="form-control <?php echo (!empty($errors['fullName_err'])) ? 'is-invalid' : ''; ?>" 
                                   value="<?php echo htmlspecialchars($userToEdit->FullName ?? ''); ?>" required>
                            <?php if (!empty($errors['fullName_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['fullName_err']; ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="username" class="form-label">Username: (Cannot be changed)</label>
                            <input type="text" name="username" id="username" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($userToEdit->Username ?? ''); ?>" disabled>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address: <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="email" 
                                   class="form-control <?php echo (!empty($errors['email_err'])) ? 'is-invalid' : ''; ?>" 
                                   value="<?php echo htmlspecialchars($userToEdit->Email ?? ''); ?>" required>
                            <?php if (!empty($errors['email_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['email_err']; ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="role" class="form-label">Role: <span class="text-danger">*</span></label>
                            <select name="role" id="role" class="form-select <?php echo (!empty($errors['role_err'])) ? 'is-invalid' : ''; ?>" required>
                                <?php $roles = ['student', 'technician', 'administrator']; ?>
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?php echo $r; ?>" <?php echo (isset($userToEdit->Role) && $userToEdit->Role == $r) ? 'selected' : ''; ?>><?php echo ucfirst($r); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!empty($errors['role_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['role_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                             <a href="<?php echo URL_ROOT; ?>/admin/users" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once BASE_PATH . '/app/includes/footer.php';
?>
