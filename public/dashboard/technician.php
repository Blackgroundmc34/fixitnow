<?php
// /fixitnow/public/dashboard/technician.php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(__DIR__))); // Assuming public/dashboard/ is two levels down
}

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/DashboardController.php';

// Authorization check
if (!Helper::isLoggedIn() || !Helper::hasRole('technician')) {
    Helper::flash('dashboard_auth_error', 'Access Denied: You must be a technician to view this page.', 'alert alert-danger');
    Helper::redirect('auth/login'); // Clean URL
    exit;
}

$dashboardController = new DashboardController();
$data = $dashboardController->technicianDashboard(); // Fetch data for the technician dashboard

$pageTitle = $data['pageTitle'] ?? 'Technician Dashboard';

require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-hard-hat me-2"></i><?php echo htmlspecialchars($pageTitle); ?></h1>
        <div>
            <span class="text-muted me-3">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
            <a href="<?php echo URL_ROOT; ?>/auth/logout" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-sign-out-alt me-1"></i>Logout
            </a>
        </div>
    </div>

    <?php Helper::flash('dashboard_auth_error'); ?>

    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card text-white bg-info shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">Total Assigned Faults</h5>
                            <p class="card-text fs-4 fw-bold"><?php echo count($data['assignedFaults']); ?></p>
                        </div>
                        <i class="fas fa-tasks fa-3x opacity-50"></i>
                    </div>
                </div>
                 <a href="<?php echo URL_ROOT; ?>/faults/list" class="card-footer text-white text-decoration-none">
                    View All My Faults <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card text-dark bg-warning shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">Faults In Progress</h5>
                            <p class="card-text fs-4 fw-bold"><?php echo htmlspecialchars($data['faultsInProgress']); ?></p>
                        </div>
                         <i class="fas fa-spinner fa-spin fa-3x opacity-50"></i>
                    </div>
                </div>
                <a href="<?php echo URL_ROOT; ?>/faults/list" class="card-footer text-dark text-decoration-none"> 
                    View Details <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card text-white bg-success shadow"> <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">Completed Today</h5>
                            <p class="card-text fs-4 fw-bold"><?php echo htmlspecialchars($data['completedFaultsToday']); ?></p>
                        </div>
                        <i class="fas fa-check-double fa-3x opacity-50"></i>
                    </div>
                </div>
                 <a href="<?php echo URL_ROOT; ?>/faults/list" class="card-footer text-white text-decoration-none">
                    View History <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
    </div>

    <h4><i class="fas fa-clipboard-list me-2"></i>My Active Assignments</h4>
    <hr>
    <?php if (empty($data['assignedFaults'])): ?>
        <p class="text-muted">You have no faults currently assigned to you, or all assigned faults are resolved/closed.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th>Priority</th>
                        <th>Reported On</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $activeAssignments = false;
                    foreach ($data['assignedFaults'] as $fault): 
                        // Only show faults that are not Resolved or Closed on this main list
                        if (in_array($fault->Status, ['Resolved', 'Closed'])) {
                            continue; 
                        }
                        $activeAssignments = true;
                    ?>
                        <tr>
                            <td>#<?php echo htmlspecialchars($fault->FaultID); ?></td>
                            <td><?php echo htmlspecialchars($fault->Category); ?></td>
                            <td><?php echo htmlspecialchars($fault->Location); ?></td>
                            <td>
                                <?php 
                                $priorityClass = ($fault->Priority === 'High') ? 'danger' : (($fault->Priority === 'Medium') ? 'warning text-dark' : 'info');
                                ?>
                                <span class="badge bg-<?php echo $priorityClass; ?>"><?php echo htmlspecialchars($fault->Priority); ?></span>
                            </td>
                            <td><?php echo Helper::formatDate($fault->ReportDate); ?></td>
                            <td>
                                <?php 
                                $statusClass = 'secondary';
                                if ($fault->Status === 'Reported') $statusClass = 'info';
                                elseif ($fault->Status === 'Assigned') $statusClass = 'primary';
                                elseif ($fault->Status === 'In Progress') $statusClass = 'warning text-dark';
                                ?>
                                <span class="badge bg-<?php echo $statusClass; ?>">
                                    <?php echo htmlspecialchars($fault->Status); ?>
                                    <?php if (isset($fault->AssignmentStatus) && $fault->AssignmentStatus !== $fault->Status): ?>
                                        (<?php echo htmlspecialchars($fault->AssignmentStatus); ?>)
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo URL_ROOT; ?>/faults/view?id=<?php echo $fault->FaultID; ?>" class="btn btn-xs btn-outline-primary me-1">View</a>
                                <?php if (!in_array($fault->Status, ['Resolved', 'Closed'])): ?>
                                <a href="<?php echo URL_ROOT; ?>/faults/edit?id=<?php echo $fault->FaultID; ?>" class="btn btn-xs btn-outline-secondary">Update</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$activeAssignments): ?>
                         <tr><td colspan="7" class="text-muted text-center">No active (unresolved/unclosed) faults assigned.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
require_once BASE_PATH . '/app/includes/footer.php';
?>
