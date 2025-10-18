<?php
// /fixitnow/public/faults/report.php

// Define BASE_PATH if not already defined
if (!defined('BASE_PATH')) {
    // This file is in /public/faults/, so project root BASE_PATH is TWO levels up
    define('BASE_PATH', dirname(__DIR__, 2)); 
}

// Load essential files
require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';

// Check if Controller file exists before requiring
$controllerPath = BASE_PATH . '/app/controllers/FaultController.php';
if (!file_exists($controllerPath)) {
    // It's good to log this error as well for server-side debugging
    error_log("Critical Error: FaultController file not found at " . $controllerPath);
    die("Error: The FaultController file is missing. Please check the path: " . htmlspecialchars($controllerPath));
}
require_once $controllerPath;

// Ensure user is logged in
if (!Helper::isLoggedIn()) {
    Helper::flash('report_auth_error', 'Please login to report a fault.', 'alert alert-warning');
    Helper::redirect('auth/login'); // Use clean URL
    exit; // Stop script execution
}

$pageTitle = "Report a New Fault";

// Check if Controller class exists
if (!class_exists('FaultController')) {
    error_log("Critical Error: FaultController class not found after include. Check class name and namespace in " . $controllerPath);
    die("Error: The FaultController class definition is missing. Please check the controller file.");
}
$faultController = new FaultController();

// Initialize variables for form repopulation and error display
$category = '';
$location = '';
$description = '';
$priority = 'Medium'; // Default
$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Check if report method exists in the controller
    if (!method_exists($faultController, 'report')) {
        error_log("Critical Error: report method not found in FaultController class.");
        die("Error: The report functionality is currently unavailable in the FaultController.");
    }
    $reportResult = $faultController->report();

    if (isset($reportResult['success']) && $reportResult['success']) {
        // Flash message ('report_success') is set by the controller
        Helper::redirect('faults/list'); // Redirect to the list of faults
        exit;
    } else {
        // Populate errors and data for form repopulation if reporting failed
        $errors = $reportResult['errors'] ?? []; // Ensure errors is an array
        $submittedData = $reportResult['data'] ?? []; // Ensure data is an array
        
        // Repopulate form fields with submitted data (if available) or keep previous values
        $category = htmlspecialchars($submittedData['category'] ?? $category);
        $location = htmlspecialchars($submittedData['location'] ?? $location);
        $description = htmlspecialchars($submittedData['description'] ?? $description);
        $priority = htmlspecialchars($submittedData['priority'] ?? $priority);
        
        // Flash message ('report_fail') for general failure is set by controller if message key exists
        // If not, a generic message could be set here, but controller should handle it.
    }
}

// Include header
$headerPath = BASE_PATH . '/app/includes/header.php';
if (!file_exists($headerPath)) {
    die("Error: Header file not found at " . htmlspecialchars($headerPath));
}
require_once $headerPath;
?>

<div class="container mt-4 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-9 col-lg-8">
            <div class="card shadow-lg border-0">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0 d-flex align-items-center"><i class="fas fa-file-medical-alt me-2"></i><?php echo htmlspecialchars($pageTitle); ?></h3>
                </div>
                <div class="card-body p-4">
                    <?php Helper::flash('report_fail'); ?>
                    <?php Helper::flash('report_auth_error'); ?>

                    <form action="<?php echo URL_ROOT; ?>/faults/report" method="POST" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">

                        <div class="mb-3">
                            <label for="category" class="form-label fw-bold">Fault Category: <span class="text-danger">*</span></label>
                            <select name="category" id="category" class="form-select <?php echo (!empty($errors['category_err'])) ? 'is-invalid' : ''; ?>" required>
                                <option value="" <?php echo ($category == '') ? 'selected' : ''; ?>>-- Select Category --</option>
                                <option value="Plumbing" <?php echo ($category == 'Plumbing') ? 'selected' : ''; ?>>Plumbing (e.g., leaks, clogged drains)</option>
                                <option value="Electrical" <?php echo ($category == 'Electrical') ? 'selected' : ''; ?>>Electrical (e.g., no power, faulty sockets)</option>
                                <option value="Appliance" <?php echo ($category == 'Appliance') ? 'selected' : ''; ?>>Appliance (e.g., fridge, oven, microwave)</option>
                                <option value="Furniture" <?php echo ($category == 'Furniture') ? 'selected' : ''; ?>>Furniture (e.g., broken chair, damaged desk)</option>
                                <option value="Wi-Fi/Internet" <?php echo ($category == 'Wi-Fi/Internet') ? 'selected' : ''; ?>>Wi-Fi/Internet</option>
                                <option value="Heating/Cooling" <?php echo ($category == 'Heating/Cooling') ? 'selected' : ''; ?>>Heating/Cooling (e.g., radiator not working, AC issue)</option>
                                <option value="Pest Control" <?php echo ($category == 'Pest Control') ? 'selected' : ''; ?>>Pest Control</option>
                                <option value="Structural" <?php echo ($category == 'Structural') ? 'selected' : ''; ?>>Structural (e.g., damaged walls, windows, doors)</option>
                                <option value="Other" <?php echo ($category == 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                            <?php if (!empty($errors['category_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['category_err']; ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="location" class="form-label fw-bold">Location of Fault: <span class="text-danger">*</span></label>
                            <input type="text" name="location" id="location" 
                                   class="form-control <?php echo (!empty($errors['location_err'])) ? 'is-invalid' : ''; ?>" 
                                   value="<?php echo $location; ?>" placeholder="e.g., Room 101, Kitchen Block A, Bathroom 2nd Floor" required>
                            <?php if (!empty($errors['location_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['location_err']; ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label fw-bold">Description of Fault: <span class="text-danger">*</span></label>
                            <textarea name="description" id="description" rows="5" 
                                      class="form-control <?php echo (!empty($errors['description_err'])) ? 'is-invalid' : ''; ?>" 
                                      placeholder="Please provide as much detail as possible." required><?php echo $description; ?></textarea>
                            <?php if (!empty($errors['description_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['description_err']; ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="priority" class="form-label fw-bold">Priority: <span class="text-danger">*</span></label>
                            <select name="priority" id="priority" class="form-select <?php echo (!empty($errors['priority_err'])) ? 'is-invalid' : ''; ?>" required>
                                <option value="Low" <?php echo ($priority == 'Low') ? 'selected' : ''; ?>>Low (Minor issue, not urgent)</option>
                                <option value="Medium" <?php echo ($priority == 'Medium') ? 'selected' : ''; ?>>Medium (Causes inconvenience, needs attention soon)</option>
                                <option value="High" <?php echo ($priority == 'High') ? 'selected' : ''; ?>>High (Urgent, significant impact or safety concern)</option>
                            </select>
                            <?php if (!empty($errors['priority_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['priority_err']; ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-4">
                            <label for="faultPhotos" class="form-label fw-bold">Upload Photos (Optional, Max 5MB each, JPG/PNG/GIF):</label>
                            <input type="file" name="faultPhotos[]" id="faultPhotos" class="form-control" multiple 
                                   accept=".jpg,.jpeg,.png,.gif">
                            <?php 
                            // Display photo upload errors (general or per file)
                            if (!empty($errors['photo_err'])) {
                                echo '<div class="text-danger mt-1"><small>' . htmlspecialchars($errors['photo_err']) . '</small></div>';
                            }
                            foreach ($errors as $key => $value) {
                                if (strpos($key, 'photo_err_') === 0) {
                                    echo '<div class="text-danger mt-1"><small>' . htmlspecialchars($value) . '</small></div>';
                                }
                            }
                            ?>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end border-top pt-3 mt-3">
                             <a href="<?php echo URL_ROOT; ?>/faults/list" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Submit Report
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
$footerPath = BASE_PATH . '/app/includes/footer.php';
if (!file_exists($footerPath)) {
    die("Error: Footer file not found at " . htmlspecialchars($footerPath));
}
require_once $footerPath;
?>
