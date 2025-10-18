<?php
// /fixitnow/app/controllers/SettingController.php

class SettingController {
    private $settingModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(dirname(__DIR__)));
        }
        if (!class_exists('Setting')) {
            require_once BASE_PATH . '/app/models/Setting.php';
        }
        if (!class_exists('Helper')) {
            require_once BASE_PATH . '/app/core/Helper.php';
        }
        $this->settingModel = new Setting();
    }

    /**
     * Handles displaying the admin settings page and processing updates.
     * @return array Data for the view, including current settings and any errors/messages.
     */
    public function adminSettings() {
        $response = [
            'success' => null, // null initially, true/false after POST
            'errors' => [],
            'message' => '',
            'settings' => []
        ];

        if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
            Helper::flash('settings_auth_error', 'You are not authorized to manage settings.', 'alert alert-danger');
            Helper::redirect('auth/login'); // Or admin dashboard
            // This return is mostly for completeness as redirect should exit.
            $response['message'] = 'Unauthorized access.'; 
            return $response;
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!isset($_POST['csrf_token']) || !Helper::validateCsrfToken($_POST['csrf_token'])) {
                $response['message'] = 'CSRF token validation failed. Please try again.';
                Helper::flash('settings_update_fail', $response['message'], 'alert alert-danger');
            } else {
                // Sanitize and prepare data for update
                $settingsToUpdate = [];
                
                // Site Name (Note: This is tricky if it's a define() in config.php. 
                // For now, we'll update the DB value, but config.php define will still take precedence unless app is architected to read from DB at bootstrap)
                if (isset($_POST['site_name'])) {
                    $settingsToUpdate['site_name'] = filter_input(INPUT_POST, 'site_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                }

                // Maintenance Mode
                $settingsToUpdate['maintenance_mode'] = isset($_POST['maintenance_mode']) ? '1' : '0';

                // Default Items Per Page
                if (isset($_POST['default_items_per_page'])) {
                    $itemsPerPage = filter_input(INPUT_POST, 'default_items_per_page', FILTER_VALIDATE_INT);
                    if ($itemsPerPage !== false && $itemsPerPage > 0) {
                        $settingsToUpdate['default_items_per_page'] = (string)$itemsPerPage;
                    } else {
                        $response['errors']['default_items_per_page_err'] = 'Items per page must be a positive number.';
                    }
                }

                // Default New User Role
                if (isset($_POST['default_new_user_role'])) {
                    $newUserRole = filter_input(INPUT_POST, 'default_new_user_role', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                    if (in_array($newUserRole, ['student', 'technician'])) { // Admin role should not be a default
                        $settingsToUpdate['default_new_user_role'] = $newUserRole;
                    } else {
                        $response['errors']['default_new_user_role_err'] = 'Invalid default new user role selected.';
                    }
                }
                
                if (empty($response['errors'])) {
                    if ($this->settingModel->updateSettings($settingsToUpdate)) {
                        $response['success'] = true;
                        $response['message'] = 'Settings updated successfully.';
                        Helper::flash('settings_update_success', $response['message'], 'alert alert-success');
                    } else {
                        $response['success'] = false;
                        $response['message'] = 'Failed to update settings. Please try again.';
                        Helper::flash('settings_update_fail', $response['message'], 'alert alert-danger');
                    }
                } else {
                    $response['success'] = false;
                    $response['message'] = 'Please correct the errors in the form.';
                    Helper::flash('settings_update_fail', $response['message'], 'alert alert-danger');
                }
            }
        }

        // Always fetch current settings to display
        $response['settings'] = $this->settingModel->getAllSettings();
        // Override site_name from config for display if it's a define, as DB change won't reflect immediately on SITE_NAME constant
        if (defined('SITE_NAME') && isset($response['settings']['site_name'])) {
             // $response['settings']['site_name_db'] = $response['settings']['site_name']; // Keep DB value if needed
             // $response['settings']['site_name'] = SITE_NAME; // Display the one from config
        }


        return $response;
    }
}
?>
