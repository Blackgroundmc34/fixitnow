<?php
// /fixitnow/public/admin/dashboard.php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(__DIR__))); // Assuming public/admin/ is two levels down
}

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/DashboardController.php';

// Authorization check
if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
    Helper::flash('dashboard_auth_error', 'Access Denied: You must be an administrator to view this page.', 'alert alert-danger');
    Helper::redirect('auth/login'); // Clean URL
    exit;
}

$dashboardController = new DashboardController();
$data = $dashboardController->adminDashboard(); // Fetch data for the admin dashboard

$pageTitle = $data['pageTitle'] ?? 'Admin Dashboard';

require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-shield-alt me-2"></i><?php echo htmlspecialchars($pageTitle); ?></h1>
        </div>

    <?php Helper::flash('dashboard_auth_error'); ?>

    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card text-white bg-primary shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">Total Faults</h5>
                            <p class="card-text fs-4 fw-bold"><?php echo htmlspecialchars($data['totalFaults']); ?></p>
                        </div>
                        <i class="fas fa-tools fa-3x opacity-50"></i>
                    </div>
                </div>
                <a href="<?php echo URL_ROOT; ?>/faults/list" class="card-footer text-white text-decoration-none">
                    View Details <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-white bg-warning shadow">
                <div class="card-body">
                     <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">Open Faults</h5>
                            <p class="card-text fs-4 fw-bold"><?php echo htmlspecialchars($data['openFaults']); ?></p>
                        </div>
                        <i class="fas fa-exclamation-circle fa-3x opacity-50"></i>
                    </div>
                </div>
                 <a href="<?php echo URL_ROOT; ?>/faults/list" class="card-footer text-white text-decoration-none"> View Details <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-white bg-success shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">Resolved Faults</h5>
                            <p class="card-text fs-4 fw-bold"><?php echo htmlspecialchars($data['resolvedFaults']); ?></p>
                        </div>
                        <i class="fas fa-check-circle fa-3x opacity-50"></i>
                    </div>
                </div>
                <a href="<?php echo URL_ROOT; ?>/faults/list" class="card-footer text-white text-decoration-none"> View Details <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-dark bg-light shadow"> <div class="card-body">
                     <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">Manage Users</h5>
                            <p class="card-text fs-4 fw-bold">...</p> </div>
                        <i class="fas fa-users-cog fa-3x opacity-50"></i>
                    </div>
                </div>
                <a href="<?php echo URL_ROOT; ?>/admin/users" class="card-footer text-dark text-decoration-none"> Go to Users <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-12">
            <h4>Quick Actions</h4>
            <hr>
            <a href="<?php echo URL_ROOT; ?>/faults/list" class="btn btn-lg btn-outline-secondary me-2 mb-2"><i class="fas fa-tasks me-2"></i>View All Faults</a>
            <a href="<?php echo URL_ROOT; ?>/faults/report" class="btn btn-lg btn-outline-primary me-2 mb-2"><i class="fas fa-plus-circle me-2"></i>Report a New Fault (Admin)</a>
            <a href="<?php echo URL_ROOT; ?>/admin/users" class="btn btn-lg btn-outline-info me-2 mb-2"><i class="fas fa-users me-2"></i>Manage Users</a>
            </div>
    </div>


    <div class="row">
        <div class="col-md-12">
            <h4><i class="fas fa-history me-2"></i>Recent Fault Reports</h4>
            <hr>
            <?php if (empty($data['recentFaults'])): ?>
                <p class="text-muted">No recent fault reports.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Category</th>
                                <th>Reported By</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data['recentFaults'] as $fault): ?>
                                <tr>
                                    <td>#<?php echo htmlspecialchars($fault->FaultID); ?></td>
                                    <td><?php echo htmlspecialchars($fault->Category); ?></td>
                                    <td><?php echo htmlspecialchars($fault->ReporterFullName ?? $fault->ReporterUsername); ?></td>
                                    <td><?php echo Helper::formatDate($fault->ReportDate); ?></td>
                                    <td><span class="badge bg-info"><?php echo htmlspecialchars($fault->Status); ?></span></td>
                                    <td>
                                        <a href="<?php echo URL_ROOT; ?>/faults/view?id=<?php echo $fault->FaultID; ?>" class="btn btn-xs btn-outline-primary me-1">View</a>
                                        <a href="<?php echo URL_ROOT; ?>/faults/edit?id=<?php echo $fault->FaultID; ?>" class="btn btn-xs btn-outline-secondary">Edit</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php
require_once BASE_PATH . '/app/includes/footer.php';
?>
