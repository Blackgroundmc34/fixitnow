<?php
// /fixitnow/public/faults/list.php

// Define BASE_PATH if not already defined
if (!defined('BASE_PATH')) {
    // Assuming public/faults/ is two levels down from project root
    define('BASE_PATH', dirname(__DIR__, 2)); 
}

// Load essential files
require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/FaultController.php'; // Needs the listFaults method with filter/pagination logic

// Ensure user is logged in
if (!Helper::isLoggedIn()) {
    Helper::flash('list_auth_error', 'Please login to view this page.', 'alert alert-warning');
    Helper::redirect('auth/login'); // Use clean URL
    exit; 
}

// Handle Auto-Assign / Reassign
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['action']) && $_POST['action'] === 'auto_assign') {

    // Only admins can trigger (adjust if technicians may also trigger)
    if (!Helper::hasRole('administrator')) {
        Helper::flash('auth_error', 'You are not authorized to auto-assign.', 'alert alert-danger');
        Helper::redirect('faults/list');
        exit;
    }

    // CSRF (uses your existing helper names)
    if (method_exists('Helper', 'validateCsrfToken')) {
        if (empty($_POST['csrf_token']) || !Helper::validateCsrfToken($_POST['csrf_token'])) {
            Helper::flash('auth_error', 'Session expired. Please try again.', 'alert alert-danger');
            Helper::redirect('faults/list');
            exit;
        }
    }

    $faultId = (int)($_POST['faultId'] ?? 0);
    if ($faultId <= 0) {
        Helper::flash('auth_error', 'Invalid fault ID.', 'alert alert-danger');
        Helper::redirect('faults/list');
        exit;
    }

    try {
        $fc = new FaultController();
        $ok = $fc->autoAssignTechnician($faultId);
        if ($ok) {
            Helper::flash('edit_success', "Auto-assign successful for fault #{$faultId}.", 'alert alert-success');
        } else {
            Helper::flash('edit_success', "No available technician for fault #{$faultId} right now.", 'alert alert-info');
        }
    } catch (Throwable $e) {
        Helper::flash('auth_error', 'Unexpected error while assigning. Please try again.', 'alert alert-danger');
    }

    Helper::redirect('faults/list');
    exit;
}

// Determine Page Title and Description based on Role
$pageTitle = "My Reported Faults"; 
$listDescription = "A list of faults you have reported."; 
if (isset($_SESSION['user_role'])) {
    if ($_SESSION['user_role'] === 'administrator') {
        $pageTitle = "Manage All Faults";
        $listDescription = "Overview of all reported faults in the system.";
    } elseif ($_SESSION['user_role'] === 'technician') {
        $pageTitle = "My Assigned Faults";
        $listDescription = "Faults currently assigned to you for resolution.";
    }
}

// Instantiate controller and fetch data (including filters and pagination)
$faultController = new FaultController();
// listFaults now returns an array with 'faults', 'filters', and 'pagination' keys
$listData = $faultController->listFaults(); 
$faults = $listData['faults'];
$currentFilters = $listData['filters']; // Get active filters for form repopulation
$pagination = $listData['pagination']; // Get pagination data

// Include header
require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="container mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
             <h1 class="h2"><i class="fas fa-list-check me-2 text-primary"></i><?php echo htmlspecialchars($pageTitle); ?></h1>
             <p class="text-muted"><?php echo htmlspecialchars($listDescription); ?></p>
        </div>
        <a href="<?php echo URL_ROOT; ?>/faults/report" class="btn btn-primary"> 
            <i class="fas fa-plus-circle me-2"></i>Report New Fault
        </a>
    </div>

    <?php Helper::flash('fault_error'); ?>
    <?php Helper::flash('auth_error'); ?>
    <?php Helper::flash('role_error'); ?>
    <?php Helper::flash('list_auth_error'); ?>
    <?php Helper::flash('report_success'); ?>
    <?php Helper::flash('edit_success'); ?>
    <?php Helper::flash('delete_success'); ?>
    <?php Helper::flash('delete_fail'); ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filter Faults</h5>
        </div>
        <div class="card-body">
            <form action="<?php echo URL_ROOT; ?>/faults/list" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="filter_search" class="form-label">Search Term</label>
                    <input type="text" name="search" id="filter_search" class="form-control form-control-sm" placeholder="ID, Desc, Location, User..." value="<?php echo htmlspecialchars($currentFilters['search'] ?? ''); ?>">
                </div>
                 <div class="col-md-2">
                    <label for="filter_category" class="form-label">Category</label>
                    <select name="category" id="filter_category" class="form-select form-select-sm">
                         <option value="">-- Any --</option>
                         <?php $categories = ['Plumbing', 'Electrical', 'Appliance', 'Furniture', 'Wi-Fi/Internet', 'Heating/Cooling', 'Pest Control', 'Structural', 'Other']; ?>
                         <?php foreach ($categories as $cat): ?>
                             <option value="<?php echo $cat; ?>" <?php echo (isset($currentFilters['category']) && $currentFilters['category'] == $cat) ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                         <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="filter_status" class="form-label">Status</label>
                    <select name="status" id="filter_status" class="form-select form-select-sm">
                        <option value="">-- Any --</option>
                        <?php $statuses = ['Reported', 'Assigned', 'In Progress', 'Resolved', 'Closed']; ?>
                        <?php foreach ($statuses as $stat): ?>
                            <option value="<?php echo $stat; ?>" <?php echo (isset($currentFilters['status']) && $currentFilters['status'] == $stat) ? 'selected' : ''; ?>><?php echo $stat; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                 <div class="col-md-2">
                    <label for="filter_priority" class="form-label">Priority</label>
                    <select name="priority" id="filter_priority" class="form-select form-select-sm">
                        <option value="">-- Any --</option>
                        <?php $priorities = ['Low', 'Medium', 'High']; ?>
                        <?php foreach ($priorities as $prio): ?>
                            <option value="<?php echo $prio; ?>" <?php echo (isset($currentFilters['priority']) && $currentFilters['priority'] == $prio) ? 'selected' : ''; ?>><?php echo $prio; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary btn-sm me-2"><i class="fas fa-search me-1"></i>Filter</button>
                    <a href="<?php echo URL_ROOT; ?>/faults/list" class="btn btn-secondary btn-sm"><i class="fas fa-times me-1"></i>Clear</a>
                </div>
            </form>
        </div>
    </div>


    <div class="card shadow-sm">
        <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap">
             <h5 class="mb-0 me-2">Fault List <?php echo !empty($currentFilters) ? '<small class="text-muted">(Filtered)</small>' : ''; ?></h5>
             <small class="text-muted">
                <?php 
                // Displaying item counts based on pagination data
                if ($pagination['totalResults'] > 0) {
                    $startItem = (($pagination['currentPage'] - 1) * $pagination['resultsPerPage']) + 1;
                    $endItem = min($startItem + $pagination['resultsPerPage'] - 1, $pagination['totalResults']);
                    echo "Showing {$startItem}-{$endItem} of {$pagination['totalResults']} results";
                } else {
                    echo "Showing 0 results";
                }
                ?>
             </small>
        </div>
        <div class="card-body p-0"> 
            <?php if (empty($faults)): ?>
                <div class="alert alert-warning mb-0 p-4 text-center" role="alert"> <?php // Adjusted styling ?>
                    <i class="fas fa-info-circle fa-2x mb-3 d-block text-warning"></i>
                    No faults found matching your current filter criteria. <br>
                    <a href="<?php echo URL_ROOT; ?>/faults/list" class="btn btn-sm btn-secondary mt-2">Clear filters</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped table-bordered align-middle mb-0"> 
                        <thead class="table-light">
                           <tr>
                                <th class="text-center">ID</th>
                                <th>Category</th>
                                <th style="min-width: 200px;">Description</th>
                                <th>Location</th>
                                <th>Reported On</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Priority</th>
                                <?php if (isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'administrator' || $_SESSION['user_role'] === 'technician')): ?>
                                    <th>Reported By</th>
                                <?php endif; ?>
                                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'administrator'): ?>
                                    <th>Assigned To</th>
                                <?php endif; ?>
                                <th style="min-width: 190px;" class="text-center">Actions</th> 
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($faults as $fault): ?>
                                <tr>
                                    <td class="text-center fw-bold">#<?php echo htmlspecialchars($fault->FaultID); ?></td>
                                    <td><?php echo htmlspecialchars($fault->Category); ?></td>
                                    <td><?php echo nl2br(htmlspecialchars(substr($fault->Description, 0, 100) . (strlen($fault->Description) > 100 ? '...' : ''))); ?></td>
                                    <td><?php echo htmlspecialchars($fault->Location); ?></td>
                                    <td><?php echo Helper::formatDate($fault->ReportDate, 'd M Y, H:i'); ?></td>
                                    <td class="text-center">
                                        <?php /* Status Badge Logic */ 
                                        $statusClass = 'secondary'; 
                                        if ($fault->Status === 'Reported') $statusClass = 'info'; elseif ($fault->Status === 'Assigned') $statusClass = 'primary'; elseif ($fault->Status === 'In Progress') $statusClass = 'warning text-dark'; elseif ($fault->Status === 'Resolved') $statusClass = 'success'; elseif ($fault->Status === 'Closed') $statusClass = 'dark';
                                        ?>
                                        <span class="badge bg-<?php echo $statusClass; ?> p-2 fs-6"><?php echo htmlspecialchars($fault->Status); ?></span>
                                        <?php if (isset($fault->AssignmentStatus) && $fault->AssignmentStatus !== $fault->Status && isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'administrator' || $_SESSION['user_role'] === 'technician') ): ?>
                                            <br><small class="text-muted">(Assignment: <?php echo htmlspecialchars($fault->AssignmentStatus); ?>)</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                         <?php /* Priority Badge Logic */ 
                                         $priorityClass = 'secondary'; 
                                         if ($fault->Priority === 'Low') $priorityClass = 'info'; elseif ($fault->Priority === 'Medium') $priorityClass = 'warning text-dark'; elseif ($fault->Priority === 'High') $priorityClass = 'danger';
                                         ?>
                                        <span class="badge bg-<?php echo $priorityClass; ?> p-2 fs-6"><?php echo htmlspecialchars($fault->Priority); ?></span>
                                    </td>
                                    <?php if (isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'administrator' || $_SESSION['user_role'] === 'technician')): ?>
                                        <td><?php echo htmlspecialchars($fault->ReporterFullName ?? $fault->ReporterUsername ?? 'N/A'); ?></td>
                                    <?php endif; ?>
                                     <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'administrator'): ?>
                                        <td><?php echo htmlspecialchars($fault->AssignedTechnicianName ?? 'Not Assigned'); ?></td>
                                    <?php endif; ?>
<td class="text-center">
    <?php /* Action Buttons Logic */ ?>
    <a href="<?php echo URL_ROOT; ?>/faults/view?id=<?php echo $fault->FaultID; ?>" class="btn btn-sm btn-outline-info mb-1 me-1" title="View Details">
        <i class="fas fa-eye"></i> <span class="d-none d-md-inline">View</span>
    </a>

    <?php
    $canEdit = false;
    if (Helper::hasRole('administrator')) {
        $canEdit = true;
    } elseif (Helper::hasRole('technician')) {
        if (isset($fault->AssignedTechnicianID)
            && $fault->AssignedTechnicianID == $_SESSION['user_id']
            && !in_array($fault->Status, ['Resolved', 'Closed'])) {
            $canEdit = true;
        }
    }
    if ($canEdit): ?>
        <a href="<?php echo URL_ROOT; ?>/faults/edit?id=<?php echo $fault->FaultID; ?>" class="btn btn-sm btn-outline-primary mb-1 me-1" title="Edit Fault">
            <i class="fas fa-edit"></i> <span class="d-none d-md-inline">Edit</span>
        </a>
    <?php endif; ?>

    <?php // ⬇️ NEW: Auto-Assign (admins only) ?>
    <?php if (Helper::hasRole('administrator') && in_array($fault->Status, ['Reported','Assigned'])): ?>
        <form action="<?php echo URL_ROOT; ?>/faults/list" method="POST" class="d-inline"
              onsubmit="return confirm('Run auto-assign for fault #<?php echo (int)$fault->FaultID; ?>?');">
            <input type="hidden" name="action" value="auto_assign">
            <input type="hidden" name="faultId" value="<?php echo (int)$fault->FaultID; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">
            <button type="submit" class="btn btn-sm btn-outline-success mb-1 me-1">
                <i class="fas fa-user-cog"></i> Auto-Assign
            </button>
        </form>
    <?php endif; ?>

    <?php if (Helper::hasRole('administrator')): ?>
        <form action="<?php echo URL_ROOT; ?>/faults/delete_handler" method="POST" class="d-inline"
              onsubmit="return confirm('Are you sure you want to delete fault #<?php echo $fault->FaultID; ?>?');">
            <input type="hidden" name="faultId" value="<?php echo $fault->FaultID; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger mb-1">
                <i class="fas fa-trash-alt"></i> <span class="d-none d-md-inline">Delete</span>
            </button>
        </form>
    <?php endif; ?>
</td>

                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div> 
            <?php endif; ?>
        </div> <?php if (isset($pagination) && $pagination['totalPages'] > 1): ?>
            <div class="card-footer bg-light">
                <nav aria-label="Faults navigation">
                    <ul class="pagination justify-content-center mb-0">
                        <?php 
                        // Build base URL for pagination links, including current filters
                        $queryParams = $currentFilters; // Start with current filters
                        unset($queryParams['page']); // Remove existing page param
                        $queryString = http_build_query($queryParams);
                        $baseUrl = URL_ROOT . '/faults/list?' . $queryString . (empty($queryString) ? '' : '&'); 
                        ?>

                        <li class="page-item <?php echo ($pagination['currentPage'] <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo $baseUrl . 'page=' . ($pagination['currentPage'] - 1); ?>" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>

                        <?php 
                        $linkRange = 2; 
                        $startPage = max(1, $pagination['currentPage'] - $linkRange);
                        $endPage = min($pagination['totalPages'], $pagination['currentPage'] + $linkRange);

                        if ($startPage > 1) {
                            echo '<li class="page-item"><a class="page-link" href="' . $baseUrl . 'page=1">1</a></li>';
                            if ($startPage > 2) { echo '<li class="page-item disabled"><span class="page-link">...</span></li>'; }
                        }

                        for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <li class="page-item <?php echo ($i == $pagination['currentPage']) ? 'active' : ''; ?>">
                                <a class="page-link" href="<?php echo $baseUrl . 'page=' . $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; 

                        if ($endPage < $pagination['totalPages']) {
                             if ($endPage < $pagination['totalPages'] - 1) { echo '<li class="page-item disabled"><span class="page-link">...</span></li>'; }
                            echo '<li class="page-item"><a class="page-link" href="' . $baseUrl . 'page=' . $pagination['totalPages'] . '">' . $pagination['totalPages'] . '</a></li>';
                        }
                        ?>
                        
                        <li class="page-item <?php echo ($pagination['currentPage'] >= $pagination['totalPages']) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo $baseUrl . 'page=' . ($pagination['currentPage'] + 1); ?>" aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
        
    </div> </div> <?php
require_once BASE_PATH . '/app/includes/footer.php';
?>
