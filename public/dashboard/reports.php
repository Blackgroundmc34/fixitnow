<?php
// /fixitnow/public/admin/reports.php

if (!defined('BASE_PATH')) { define('BASE_PATH', dirname(dirname(__DIR__))); }

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/ReportController.php';

// Authorization check
if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
    Helper::flash('report_auth_error', 'Access Denied.', 'alert alert-danger');
    Helper::redirect('auth/login'); 
    exit;
}

$reportController = new ReportController();
$data = $reportController->index(); // Fetch report data

$pageTitle = $data['pageTitle'] ?? 'System Reports';

require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="container mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1><i class="fas fa-chart-bar me-2 text-primary"></i><?php echo htmlspecialchars($pageTitle); ?></h1>
        </div>

    <?php Helper::flash('report_auth_error'); ?>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>Faults by Status</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($data['faultsByStatus'])): ?>
                        <p class="text-muted">No status data available.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php 
                            $totalStatus = 0; 
                            foreach($data['faultsByStatus'] as $item) { $totalStatus += $item->count; }
                            ?>
                            <?php foreach($data['faultsByStatus'] as $item): ?>
                                <?php
                                $statusClass = 'secondary'; // Default
                                if ($item->Status === 'Reported') $statusClass = 'info';
                                elseif ($item->Status === 'Assigned') $statusClass = 'primary';
                                elseif ($item->Status === 'In Progress') $statusClass = 'warning text-dark';
                                elseif ($item->Status === 'Resolved') $statusClass = 'success';
                                elseif ($item->Status === 'Closed') $statusClass = 'dark';
                                $percentage = ($totalStatus > 0) ? round(($item->count / $totalStatus) * 100) : 0;
                                ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><span class="badge bg-<?php echo $statusClass; ?> me-2">&nbsp;</span><?php echo htmlspecialchars($item->Status); ?></span>
                                    <span class="badge bg-secondary rounded-pill"><?php echo htmlspecialchars($item->count); ?></span>
                                </li>
                                <?php endforeach; ?>
                             <li class="list-group-item d-flex justify-content-between align-items-center fw-bold">
                                <span>Total</span>
                                <span><?php echo $totalStatus; ?></span>
                             </li>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-tags me-2"></i>Faults by Category</h5>
                </div>
                 <div class="card-body">
                     <?php if (empty($data['faultsByCategory'])): ?>
                        <p class="text-muted">No category data available.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                             <?php 
                            $totalCategory = 0; 
                            foreach($data['faultsByCategory'] as $item) { $totalCategory += $item->count; }
                            ?>
                            <?php foreach($data['faultsByCategory'] as $item): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($item->Category); ?>
                                    <span class="badge bg-primary rounded-pill"><?php echo htmlspecialchars($item->count); ?></span>
                                </li>
                            <?php endforeach; ?>
                             <li class="list-group-item d-flex justify-content-between align-items-center fw-bold">
                                <span>Total</span>
                                <span><?php echo $totalCategory; ?></span>
                             </li>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
             <div class="card shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-exclamation-circle me-2"></i>Faults by Priority</h5>
                </div>
                 <div class="card-body">
                     <?php if (empty($data['faultsByPriority'])): ?>
                        <p class="text-muted">No priority data available.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                             <?php 
                            $totalPriority = 0; 
                            foreach($data['faultsByPriority'] as $item) { $totalPriority += $item->count; }
                            ?>
                            <?php foreach($data['faultsByPriority'] as $item): ?>
                                <?php
                                $priorityClass = 'secondary'; // Default
                                if ($item->Priority === 'Low') $priorityClass = 'info';
                                elseif ($item->Priority === 'Medium') $priorityClass = 'warning text-dark';
                                elseif ($item->Priority === 'High') $priorityClass = 'danger';
                                ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                     <span><span class="badge bg-<?php echo $priorityClass; ?> me-2">&nbsp;</span><?php echo htmlspecialchars($item->Priority); ?></span>
                                    <span class="badge bg-secondary rounded-pill"><?php echo htmlspecialchars($item->count); ?></span>
                                </li>
                            <?php endforeach; ?>
                             <li class="list-group-item d-flex justify-content-between align-items-center fw-bold">
                                <span>Total</span>
                                <span><?php echo $totalPriority; ?></span>
                             </li>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div> </div> <?php
require_once BASE_PATH . '/app/includes/footer.php';
?>
