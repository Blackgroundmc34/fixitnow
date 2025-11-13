<?php
// /fixitnow/public/faults/view.php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(__DIR__))); // Assuming public/faults/ is two levels down
}

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/FaultController.php';

// Ensure user is logged in
if (!Helper::isLoggedIn()) {
    Helper::flash('view_auth_error', 'Please login to view fault details.', 'alert alert-warning');
    Helper::redirect('auth/login'); // Clean URL
    exit;
}


$faultController = new FaultController();
$faultData = null;
$errors = []; // For comment form errors

// Mark notification as read if notif_id is present in GET
if (isset($_GET['notif_id']) && is_numeric($_GET['notif_id'])) {
    require_once BASE_PATH . '/app/controllers/NotificationController.php';
    $notificationController = new NotificationController();
    $notificationController->markNotificationAsRead((int)$_GET['notif_id']);
}

// Validate Fault ID from GET parameter
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    Helper::flash('fault_error', 'Invalid fault ID specified.', 'alert alert-danger');
    Helper::redirect('faults/list'); // Clean URL
    exit;
}
$faultId = (int)$_GET['id'];

// Handle comment submission POST request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['addComment'])) {
    // The addComment method in controller handles CSRF, validation, DB interaction, and sets flash messages
    $commentResult = $faultController->addComment($faultId);
    // Redirect back to the same page using GET to prevent form resubmission on refresh
    // Flash messages set by the controller will be displayed after redirect.
    Helper::redirect('faults/view?id=' . $faultId);
    exit;
}

// Fetch fault details, comments, and photos using the controller method
$pageData = $faultController->view($faultId); 

// Handle cases where fault is not found or user lacks permission (controller should set flash message)
if (!$pageData || !$pageData['fault']) {
    // If controller didn't redirect, redirect now. Flash message should already be set.
    Helper::redirect('faults/list'); // Clean URL
    exit;
}

$fault = $pageData['fault'];
$comments = $pageData['comments'];
$photos = $pageData['photos'];
$pageTitle = "Fault Details: #" . htmlspecialchars($fault->FaultID);

// Include header
require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <h2 class="mb-2 mb-md-0"><?php echo $pageTitle; ?></h2>
        <div>
            <a href="<?php echo URL_ROOT; ?>/faults/list" class="btn btn-outline-secondary mb-1">
                <i class="fas fa-arrow-left me-1"></i>Back to List
            </a>
            <?php 
            // Determine if the current user can edit this fault
            $canEdit = false;
            if (Helper::hasRole('administrator')) {
                $canEdit = true;
            } elseif (Helper::hasRole('technician') && isset($fault->AssignedTechnicianID) && $fault->AssignedTechnicianID == $_SESSION['user_id']) {
                // Technicians can edit if assigned AND status is appropriate
                if (!in_array($fault->Status, ['Resolved', 'Closed'])) {
                    $canEdit = true;
                }
            }
            if ($canEdit):
            ?>
            <a href="<?php echo URL_ROOT; ?>/faults/edit?id=<?php echo $fault->FaultID; ?>" class="btn btn-primary ms-md-2 mb-1">
                <i class="fas fa-edit me-1"></i>Edit Fault
            </a>
            <?php endif; ?>
        </div>
    </div>

    <?php Helper::flash('view_auth_error'); ?>
    <?php Helper::flash('fault_error'); ?>
    <?php Helper::flash('auth_error'); ?>
    <?php Helper::flash('edit_success'); // Shown if redirected from edit page ?>
    <?php Helper::flash('delete_success'); // Shown if redirected after delete ?>
    <?php Helper::flash('delete_fail'); ?>
    <?php Helper::flash('comment_success'); ?>
    <?php Helper::flash('comment_fail'); ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light">
            <h4 class="mb-0"><i class="fas fa-info-circle me-2"></i>Fault Information</h4>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-lg-6">
                    <p><strong>Fault ID:</strong> #<?php echo htmlspecialchars($fault->FaultID); ?></p>
                    <p><strong>Category:</strong> <?php echo htmlspecialchars($fault->Category); ?></p>
                    <p><strong>Location:</strong> <?php echo htmlspecialchars($fault->Location); ?></p>
                    <p><strong>Priority:</strong> 
                        <?php 
                        $priorityClass = 'secondary'; 
                        if ($fault->Priority === 'Low') $priorityClass = 'info';
                        elseif ($fault->Priority === 'Medium') $priorityClass = 'warning text-dark';
                        elseif ($fault->Priority === 'High') $priorityClass = 'danger';
                        ?>
                        <span class="badge bg-<?php echo $priorityClass; ?> p-2 fs-6"><?php echo htmlspecialchars($fault->Priority); ?></span>
                    </p>
                </div>
                <div class="col-lg-6">
                    <p><strong>Status:</strong> 
                        <?php 
                        $statusClass = 'secondary';
                        if ($fault->Status === 'Reported') $statusClass = 'info';
                        elseif ($fault->Status === 'Assigned') $statusClass = 'primary';
                        elseif ($fault->Status === 'In Progress') $statusClass = 'warning text-dark';
                        elseif ($fault->Status === 'Resolved') $statusClass = 'success';
                        elseif ($fault->Status === 'Closed') $statusClass = 'dark';
                        ?>
                        <span class="badge bg-<?php echo $statusClass; ?> p-2 fs-6"><?php echo htmlspecialchars($fault->Status); ?></span>
                    </p>
                    <p><strong>Reported By:</strong> <?php echo htmlspecialchars($fault->ReporterFullName ?? $fault->ReporterUsername); ?></p>
                    <p><strong>Reported On:</strong> <?php echo Helper::formatDate($fault->ReportDate, 'd M Y, H:i:s'); ?></p>
                    <p><strong>Last Updated:</strong> <?php echo Helper::formatDate($fault->LastUpdatedAt, 'd M Y, H:i:s'); ?></p>
                </div>
            </div>
            <hr>
            <h5>Description:</h5>
            <p class="bg-light p-3 rounded"><?php echo nl2br(htmlspecialchars($fault->Description)); ?></p>

            <?php // Show assignment details only if assigned and user is admin/technician ?>
            <?php if (isset($fault->AssignedTechnicianID) && Helper::hasRole(['administrator', 'technician'])): ?>
                <hr>
                <h5>Assignment Details:</h5>
                <p><strong>Assigned To:</strong> <?php echo htmlspecialchars($fault->AssignedTechnicianName ?? 'N/A'); ?></p>
                <p><strong>Assignment Status:</strong> <?php echo htmlspecialchars($fault->AssignmentStatus ?? 'N/A'); ?></p>
                <p><strong>Assigned Date:</strong> <?php echo $fault->AssignedDate ? Helper::formatDate($fault->AssignedDate, 'd M Y, H:i:s') : 'N/A'; ?></p>
                <p><strong>Expected Completion:</strong> <?php echo $fault->ExpectedCompletionDate ? Helper::formatDate($fault->ExpectedCompletionDate, 'd M Y') : 'N/A'; ?></p>
                <?php if (!empty($fault->TechnicianNotes)): ?>
                    <h6>Technician Notes:</h6>
                    <p class="bg-light p-3 rounded"><?php echo nl2br(htmlspecialchars($fault->TechnicianNotes)); ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($photos)): ?>
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light">
            <h4 class="mb-0"><i class="fas fa-images me-2"></i>Attached Photos</h4>
        </div>
        <div class="card-body">
            <div class="row g-2">
                <?php foreach ($photos as $photo): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 col-6 mb-2">
                        <a href="<?php echo URL_ROOT . htmlspecialchars($photo->ImagePath); ?>" data-bs-toggle="modal" data-bs-target="#photoModal_<?php echo $photo->PhotoID; ?>" title="Click to enlarge. Uploaded: <?php echo Helper::formatDate($photo->UploadedAt); ?>">
                            <img src="<?php echo URL_ROOT . htmlspecialchars($photo->ImagePath); ?>" alt="Fault Photo <?php echo $photo->PhotoID; ?>" class="img-thumbnail" style="width: 100%; height: 150px; object-fit: cover;">
                        </a>
                    </div>
                    <div class="modal fade" id="photoModal_<?php echo $photo->PhotoID; ?>" tabindex="-1" aria-labelledby="photoModalLabel_<?php echo $photo->PhotoID; ?>" aria-hidden="true">
                      <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content">
                          <div class="modal-header">
                            <h5 class="modal-title" id="photoModalLabel_<?php echo $photo->PhotoID; ?>">Fault Photo (Uploaded: <?php echo Helper::formatDate($photo->UploadedAt); ?>)</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                          </div>
                          <div class="modal-body text-center">
                            <img src="<?php echo URL_ROOT . htmlspecialchars($photo->ImagePath); ?>" alt="Fault Photo <?php echo $photo->PhotoID; ?>" class="img-fluid">
                          </div>
                        </div>
                      </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light">
            <h4 class="mb-0"><i class="fas fa-comments me-2"></i>Comments & Updates</h4>
        </div>
        <div class="card-body">
            <?php if (empty($comments)): ?>
                <p>No comments or updates yet.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush mb-3">
                    <?php foreach ($comments as $comment): ?>
                        <li class="list-group-item px-0 py-3">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">
                                    <i class="fas fa-user-circle me-1 text-secondary"></i><?php echo htmlspecialchars($comment->CommenterFullName ?? $comment->CommenterUsername); ?> 
                                    <?php // Ideally fetch commenter's role if needed, for now assume based on name/context ?>
                                </h6>
                                <small class="text-muted"><?php echo Helper::formatDate($comment->CreatedAt); ?></small>
                            </div>
                            <p class="mb-1 ms-4"><?php echo nl2br(htmlspecialchars($comment->CommentText)); ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            
            <hr class="my-3">
            <h5>Add a Comment:</h5>
            <form action="<?php echo URL_ROOT; ?>/faults/view?id=<?php echo $faultId; ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">
                <div class="mb-3">
                    <textarea name="commentText" class="form-control <?php echo (!empty($errors['commentText_err'])) ? 'is-invalid' : ''; ?>" rows="3" placeholder="Type your comment or update here..."></textarea>
                    <?php if (!empty($errors['commentText_err'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['commentText_err']; ?></div>
                    <?php endif; ?>
                </div>
                <button type="submit" name="addComment" class="btn btn-success">
                    <i class="fas fa-plus me-2"></i>Add Comment
                </button>
            </form>
        </div>
    </div>

    <?php if (Helper::hasRole('administrator')): ?>
    <div class="mt-4 text-end border-top pt-3">
        <form action="<?php echo URL_ROOT; ?>/faults/delete_handler" method="POST" onsubmit="return confirm('Are you sure you want to delete this fault and all its associated data? This action cannot be undone.');">
            <input type="hidden" name="faultId" value="<?php echo $fault->FaultID; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">
            <button type="submit" class="btn btn-danger">
                <i class="fas fa-trash-alt me-2"></i>Delete Fault Permanently
            </button>
        </form>
    </div>
    <?php endif; ?>

</div>

<?php
require_once BASE_PATH . '/app/includes/footer.php';
?>
