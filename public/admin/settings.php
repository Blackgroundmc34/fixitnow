<?php
// /fixitnow/public/admin/settings.php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(__DIR__)));
}

require_once BASE_PATH . '/app/config/config.php'; // For URL_ROOT and potentially SITE_NAME
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/SettingController.php';

// Authorization check
if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
    Helper::flash('settings_auth_error', 'Access Denied: You must be an administrator to view this page.', 'alert alert-danger');
    Helper::redirect('auth/login'); // Clean URL
    exit;
}

$settingController = new SettingController();
$pageData = $settingController->adminSettings(); // Handles GET for display and POST for submission

$settings = $pageData['settings'];
$errors = $pageData['errors'];

$pageTitle = "Application Settings";
require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <div class="card shadow-lg">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0"><i class="fas fa-cogs me-2"></i><?php echo htmlspecialchars($pageTitle); ?></h3>
                </div>
                <div class="card-body p-4">
                    <?php Helper::flash('settings_auth_error'); ?>
                    <?php Helper::flash('settings_update_success'); ?>
                    <?php Helper::flash('settings_update_fail'); ?>

                    <form action="<?php echo URL_ROOT; ?>/admin/settings" method="POST" novalidate> <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">

                        <div class="mb-3">
                            <label for="site_name" class="form-label">Site Name:</label>
                            <input type="text" name="site_name" id="site_name" 
                                   class="form-control <?php echo (!empty($errors['site_name_err'])) ? 'is-invalid' : ''; ?>" 
                                   value="<?php echo htmlspecialchars($settings['site_name'] ?? SITE_NAME ?? 'FixItNow'); ?>">
                            <small class="form-text text-muted">
                                Note: If <code>SITE_NAME</code> is defined as a constant in <code>config.php</code>, that value will override this setting for display purposes until the application is architected to load it from the database at startup.
                            </small>
                            <?php if (!empty($errors['site_name_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['site_name_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        <hr>

                        <div class="mb-3 form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="maintenance_mode" name="maintenance_mode" value="1" 
                                   <?php echo (isset($settings['maintenance_mode']) && $settings['maintenance_mode'] == '1') ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="maintenance_mode">Enable Maintenance Mode</label>
                            <small class="form-text text-muted d-block">
                                If enabled, non-administrator users might be shown a maintenance page. (Full implementation of this requires checks in your main router/bootstrap file).
                            </small>
                        </div>
                        <hr>

                        <div class="mb-3">
                            <label for="default_items_per_page" class="form-label">Default Items Per Page (for pagination):</label>
                            <input type="number" name="default_items_per_page" id="default_items_per_page" min="1" max="100"
                                   class="form-control <?php echo (!empty($errors['default_items_per_page_err'])) ? 'is-invalid' : ''; ?>" 
                                   value="<?php echo htmlspecialchars($settings['default_items_per_page'] ?? '10'); ?>">
                            <?php if (!empty($errors['default_items_per_page_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['default_items_per_page_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        <hr>
                        
                        <div class="mb-3">
                            <label for="default_new_user_role" class="form-label">Default Role for New User Registrations:</label>
                            <select name="default_new_user_role" id="default_new_user_role" class="form-select <?php echo (!empty($errors['default_new_user_role_err'])) ? 'is-invalid' : ''; ?>">
                                <option value="student" <?php echo (isset($settings['default_new_user_role']) && $settings['default_new_user_role'] == 'student') ? 'selected' : ''; ?>>Student</option>
                                <option value="technician" <?php echo (isset($settings['default_new_user_role']) && $settings['default_new_user_role'] == 'technician') ? 'selected' : ''; ?>>Technician</option>
                                </select>
                             <?php if (!empty($errors['default_new_user_role_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['default_new_user_role_err']; ?></div>
                            <?php endif; ?>
                        </div>
                        <hr>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                             <a href="<?php echo URL_ROOT; ?>/admin/dashboard" class="btn btn-outline-secondary"> <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Settings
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
