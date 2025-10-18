<?php
// /fixitnow/public/dashboard/student.php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(__DIR__))); // Assuming public/dashboard/ is two levels down
}

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/DashboardController.php';

// Authorization check - Ensure only students access this specific dashboard
if (!Helper::isLoggedIn() || !Helper::hasRole('student')) {
    // Redirect non-students to their appropriate dashboards or login
    if (Helper::isLoggedIn()) {
        if (Helper::hasRole('administrator')) { Helper::redirect('admin/dashboard'); } 
        elseif (Helper::hasRole('technician')) { Helper::redirect('dashboard/technician'); } 
        else { Helper::redirect('users/profile'); } // Unknown role, redirect to profile or home
    } else {
        Helper::flash('dashboard_auth_error', 'Please log in to view your dashboard.', 'alert alert-warning');
        Helper::redirect('auth/login'); // Clean URL
    }
    exit;
}

$dashboardController = new DashboardController();
$data = $dashboardController->studentDashboard(); // Fetch data for the student dashboard

$pageTitle = $data['pageTitle'] ?? 'Student Dashboard';

require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="container mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <h1 class="h2"><i class="fas fa-tachometer-alt me-2 text-primary"></i><?php echo htmlspecialchars($pageTitle); ?></h1>
        <span class="text-muted">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
    </div>

    <?php Helper::flash('dashboard_auth_error'); ?>
    <?php Helper::flash('report_success'); // Show success message if redirected from report page ?>

    <div class="row mb-4 g-3">
        <div class="col-md-6">
            <div class="card h-100 shadow-sm border-start border-primary border-4">
                <div class="card-body d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <i class="fas fa-exclamation-triangle fa-3x text-primary opacity-75"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="text-muted text-uppercase small mb-1">My Open Faults</div>
                        <div class="h3 fw-bold mb-0"><?php echo htmlspecialchars($data['myOpenFaultsCount']); ?></div>
                    </div>
                    <a href="<?php echo URL_ROOT; ?>/faults/list" class="stretched-link" title="View My Faults"></a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100 shadow-sm border-start border-secondary border-4">
                 <div class="card-body d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                         <i class="fas fa-history fa-3x text-secondary opacity-75"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="text-muted text-uppercase small mb-1">Total Reported</div>
                        <div class="h3 fw-bold mb-0"><?php echo htmlspecialchars($data['myTotalFaultsCount']); ?></div>
                    </div>
                     <a href="<?php echo URL_ROOT; ?>/faults/list" class="stretched-link" title="View History"></a>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4 text-center g-3">
        <h4 class="mb-3 text-start">Quick Actions</h4>
        <div class="col-md-4">
             <a href="<?php echo URL_ROOT; ?>/faults/report" class="d-block p-3 bg-success text-white rounded shadow-sm text-decoration-none h-100 d-flex flex-column justify-content-center">
                <i class="fas fa-plus-circle fa-2x mb-2"></i>
                <span class="fw-bold">Report a New Fault</span>
            </a>
        </div>
        <div class="col-md-4">
             <a href="<?php echo URL_ROOT; ?>/faults/list" class="d-block p-3 bg-secondary text-white rounded shadow-sm text-decoration-none h-100 d-flex flex-column justify-content-center">
                <i class="fas fa-list-check fa-2x mb-2"></i>
                <span class="fw-bold">View My Reported Faults</span>
            </a>
        </div>
         <div class="col-md-4">
             <a href="<?php echo URL_ROOT; ?>/users/profile" class="d-block p-3 bg-info text-white rounded shadow-sm text-decoration-none h-100 d-flex flex-column justify-content-center">
                 <i class="fas fa-user-edit fa-2x mb-2"></i>
                 <span class="fw-bold">My Profile</span>
            </a>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-light">
            <h4 class="mb-0"><i class="fas fa-clock me-2 text-muted"></i>My Recently Reported Open Faults</h4>
        </div>
        <div class="card-body p-0"> <?php // Remove padding for table to fill ?>
            <?php if (empty($data['myOpenFaults'])): ?>
                <p class="text-muted p-3">You have no open fault reports. Great!</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0"> <?php // Removed table-sm, added mb-0 ?>
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">ID</th> <?php // Added padding start ?>
                                <th>Category</th>
                                <th>Location</th>
                                <th>Reported On</th>
                                <th>Status</th>
                                <th class="text-end pe-3">Action</th> <?php // Added padding end ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Optionally limit the display, e.g., show only the 5 most recent open ones
                            $displayFaults = array_slice($data['myOpenFaults'], 0, 5); 
                            foreach ($displayFaults as $fault): 
                            ?>
                                <tr>
                                    <td class="ps-3">#<?php echo htmlspecialchars($fault->FaultID); ?></td>
                                    <td><?php echo htmlspecialchars($fault->Category); ?></td>
                                    <td><?php echo htmlspecialchars($fault->Location); ?></td>
                                    <td><?php echo Helper::formatDate($fault->ReportDate, 'd M Y'); ?></td> <?php // Simplified date ?>
                                    <td>
                                        <?php 
                                        $statusClass = 'secondary';
                                        if ($fault->Status === 'Reported') $statusClass = 'info';
                                        elseif ($fault->Status === 'Assigned') $statusClass = 'primary';
                                        elseif ($fault->Status === 'In Progress') $statusClass = 'warning text-dark';
                                        ?>
                                        <span class="badge bg-<?php echo $statusClass; ?> p-2"><?php echo htmlspecialchars($fault->Status); ?></span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="<?php echo URL_ROOT; ?>/faults/view?id=<?php echo $fault->FaultID; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye me-1"></i>Details
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                 <?php if ($data['myOpenFaultsCount'] > 5): ?>
                    <div class="card-footer text-center">
                        <a href="<?php echo URL_ROOT; ?>/faults/list">View all <?php echo $data['myOpenFaultsCount']; ?> open faults...</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div> <?php // End card-body ?>
    </div> <?php // End card ?>

</div> <?php // End container ?>

<?php
require_once BASE_PATH . '/app/includes/footer.php';
?>