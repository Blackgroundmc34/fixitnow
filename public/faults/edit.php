<?php
// /fixitnow/public/faults/edit.php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(__DIR__))); // Assuming public/faults/ is two levels down
}

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/FaultController.php';
require_once BASE_PATH . '/app/models/User.php'; // For fetching technicians list

// Authorization check (Must be logged in)
if (!Helper::isLoggedIn()) {
    Helper::flash('edit_auth_error', 'Please login to edit faults.', 'alert alert-warning');
    Helper::redirect('auth/login'); // Clean URL
    exit;
}

// Validate Fault ID from GET parameter
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    Helper::flash('fault_error', 'Invalid fault ID for editing.', 'alert alert-danger');
    Helper::redirect('faults/list'); // Clean URL
    exit;
}
$faultId = (int)$_GET['id'];

$faultController = new FaultController();
$userModel = new User(); // For fetching list of technicians if admin is editing

// Call the edit method of the controller. 
// It handles GET request (fetching data for form) and POST request (processing submission).
$editResult = $faultController->edit($faultId);

// Extract data for the view
$fault = $editResult['fault_data'] ?? null; // User data object/array for pre-filling form
$errors = $editResult['errors'] ?? [];     // Errors from POST processing

// --- Authorization & Error Handling ---
// Check if user has permission (controller should handle core logic, but view can double-check)
// Redirect if unauthorized or fault not found (controller should set flash message)
if (!$fault) { 
    // If fault data is null, assume controller already handled message/redirect or error occurred
    if (!Helper::hasActiveFlash('fault_error') && !Helper::hasActiveFlash('auth_error')) {
         Helper::flash('fault_error', 'Could not load fault data for editing.', 'alert alert-danger');
    }
    Helper::redirect('faults/list'); // Redirect back to list if fault cannot be loaded
    exit;
}
// Specific check for technicians trying to edit unassigned/resolved faults (controller also checks this)
if (Helper::hasRole('technician') && (!isset($fault->AssignedTechnicianID) || $fault->AssignedTechnicianID != $_SESSION['user_id'] || in_array($fault->Status, ['Resolved', 'Closed']))) {
     Helper::flash('auth_error', 'You are not authorized to edit this fault or it is already resolved/closed.', 'alert alert-danger');
     Helper::redirect('faults/view?id=' . $faultId); // Redirect to view page
     exit;
}
// Admins can edit any fault, so no further check needed for them here.


// If POST was successful, redirect to the view page
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $editResult['success']) {
    // Flash message ('edit_success') is set by the controller
    Helper::redirect('faults/view?id=' . $faultId);
    exit;
}

// --- Prepare data for the form ---
$pageTitle = "Edit Fault: #" . htmlspecialchars($fault->FaultID ?? $faultId);

// Fetch all users with role 'technician' for the assignment dropdown (only if admin is editing)
$technicians = [];
if (Helper::hasRole('administrator')) {
    // Assumes a method like getUsersByRole exists in UserModel
    $technicians = $userModel->getUsersByRole('technician'); 
}

// Include header
require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-9 col-lg-8">
            <div class="card shadow-lg">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0"><i class="fas fa-edit me-2"></i><?php echo $pageTitle; ?></h3>
                </div>
                <div class="card-body p-4">
                    <?php Helper::flash('edit_fail'); ?>
                    <?php Helper::flash('edit_success'); // Should not see if redirecting on success ?>
                    <?php Helper::flash('auth_error'); ?>
                    <?php Helper::flash('fault_error'); ?>
                    <?php Helper::flash('edit_auth_error'); ?>

                    <form action="<?php echo URL_ROOT; ?>/faults/edit?id=<?php echo $faultId; ?>" method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">

                        <div class="mb-3">
                            <label for="category" class="form-label">Fault Category: <span class="text-danger">*</span></label>
                            <select name="category" id="category" class="form-select <?php echo (!empty($errors['category_err'])) ? 'is-invalid' : ''; ?>" required>
                                <option value="">-- Select Category --</option>
                                <?php $categories = ['Plumbing', 'Electrical', 'Appliance', 'Furniture', 'Wi-Fi/Internet', 'Heating/Cooling', 'Pest Control', 'Structural', 'Other']; ?>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat; ?>" <?php echo (isset($fault->Category) && $fault->Category == $cat) ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!empty($errors['category_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['category_err']; ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="location" class="form-label">Location of Fault: <span class="text-danger">*</span></label>
                            <input type="text" name="location" id="location" 
                                   class="form-control <?php echo (!empty($errors['location_err'])) ? 'is-invalid' : ''; ?>" 
                                   value="<?php echo htmlspecialchars($fault->Location ?? ''); ?>" required>
                            <?php if (!empty($errors['location_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['location_err']; ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description of Fault: <span class="text-danger">*</span></label>
                            <textarea name="description" id="description" rows="5" 
                                      class="form-control <?php echo (!empty($errors['description_err'])) ? 'is-invalid' : ''; ?>" 
                                      required><?php echo htmlspecialchars($fault->Description ?? ''); ?></textarea>
                            <?php if (!empty($errors['description_err'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['description_err']; ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="priority" class="form-label">Priority: <span class="text-danger">*</span></label>
                                <select name="priority" id="priority" class="form-select <?php echo (!empty($errors['priority_err'])) ? 'is-invalid' : ''; ?>" required>
                                    <?php $priorities = ['Low', 'Medium', 'High']; ?>
                                    <?php foreach ($priorities as $prio): ?>
                                        <option value="<?php echo $prio; ?>" <?php echo (isset($fault->Priority) && $fault->Priority == $prio) ? 'selected' : ''; ?>><?php echo $prio; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (!empty($errors['priority_err'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['priority_err']; ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">Status: <span class="text-danger">*</span></label>
                                <select name="status" id="status" class="form-select <?php echo (!empty($errors['status_err'])) ? 'is-invalid' : ''; ?>" required 
                                    <?php // Students cannot change status - this page shouldn't be accessible to them anyway based on controller logic ?>
                                    <?php echo (Helper::hasRole('student')) ? 'disabled' : ''; ?>>
                                    <?php $statuses = ['Reported', 'Assigned', 'In Progress', 'Resolved', 'Closed']; ?>
                                    <?php foreach ($statuses as $stat): ?>
                                        <option value="<?php echo $stat; ?>" <?php echo (isset($fault->Status) && $fault->Status == $stat) ? 'selected' : ''; ?>><?php echo $stat; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (!empty($errors['status_err'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['status_err']; ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if (Helper::hasRole('administrator')): ?>
                        <hr>
                        <h5>Assignment (Admin)</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="assignToTechnician" class="form-label">Assign to Technician:</label>
                                <select name="assignToTechnician" id="assignToTechnician" class="form-select">
                                    <option value="">-- Unassigned / Select Technician --</option>
                                    <?php if (!empty($technicians)): ?>
                                        <?php foreach($technicians as $technician): ?>
                                            <option value="<?php echo $technician->UserID; ?>" <?php echo (isset($fault->AssignedTechnicianID) && $fault->AssignedTechnicianID == $technician->UserID) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($technician->FullName . ' (' . $technician->Username . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No technicians found</option>
                                    <?php endif; ?>
                                </select>
                                </div>
                            <div class="col-md-6 mb-3">
                                <label for="expectedCompletionDate" class="form-label">Expected Completion Date:</label>
                                <input type="date" name="expectedCompletionDate" id="expectedCompletionDate" class="form-control"
                                       value="<?php echo htmlspecialchars($fault->ExpectedCompletionDate ?? ''); ?>">
                                </div>
                        </div>
                        <?php endif; ?>

                        <?php if (Helper::hasRole(['technician', 'administrator'])): ?>
                        <hr>
                        <h5>Technician Notes:</h5>
                         <div class="mb-3">
                            <textarea name="technicianNotes" id="technicianNotes" rows="4" 
                                      class="form-control" 
                                      placeholder="Add any relevant notes about the work done or needed..."
                                      ><?php echo htmlspecialchars($fault->TechnicianNotes ?? ''); ?></textarea>
                            <small class="form-text text-muted">These notes are typically visible on the fault details page.</small>
                            <?php // Add error display if needed ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                             <a href="<?php echo URL_ROOT; ?>/faults/view?id=<?php echo $faultId; ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                    
                </div> </div> </div> </div> </div> <?php
require_once BASE_PATH . '/app/includes/footer.php';
?>