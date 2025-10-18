<?php
// /fixitnow/public/admin/reports.php

// Define BASE_PATH relative to this file's location
if (!defined('BASE_PATH')) { 
    // This file is in /public/admin/, so project root BASE_PATH is TWO levels up
    define('BASE_PATH', dirname(__DIR__, 2)); 
}

// Use DIRECTORY_SEPARATOR for constructing paths
$configPath = BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
$helperPath = BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Helper.php';
$controllerPath = BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'controllers' . DIRECTORY_SEPARATOR . 'ReportController.php';
$headerPath = BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
$footerPath = BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';

// Basic file existence checks...
if (!file_exists($configPath)) { die("Error: Config file not found at " . htmlspecialchars($configPath)); }
require_once $configPath;
if (!file_exists($helperPath)) { die("Error: Helper file not found at " . htmlspecialchars($helperPath)); }
require_once $helperPath;
if (!file_exists($controllerPath)) { die("Error: ReportController file not found at " . htmlspecialchars($controllerPath)); }
require_once $controllerPath; 

// Authorization check
if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
    Helper::flash('report_auth_error', 'Access Denied: You must be an administrator to view this page.', 'alert alert-danger');
    Helper::redirect('auth/login'); 
    exit;
}

if (!class_exists('ReportController')) { die("Error: ReportController class not found after include. Check class name and namespace."); }
$reportController = new ReportController();
$data = $reportController->index(); // Fetch report data, including chart data

$pageTitle = $data['pageTitle'] ?? 'System Reports & Analytics';

if (!file_exists($headerPath)) { die("Error: Header file not found at " . htmlspecialchars($headerPath)); }
require_once $headerPath;
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<div class="container mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <h1 class="h2 mb-2 mb-md-0"><i class="fas fa-chart-pie me-2 text-primary"></i><?php echo htmlspecialchars($pageTitle); ?></h1>
        <div>
             <a href="<?php echo URL_ROOT; ?>/admin/export_faults_csv" class="btn btn-success" target="_blank">
                 <i class="fas fa-file-csv me-2"></i>Export All Faults (CSV)
             </a>
        </div>
    </div>

    <?php Helper::flash('report_auth_error'); ?>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>Faults by Status</h5>
                </div>
                <div class="card-body d-flex justify-content-center align-items-center" style="min-height: 350px; position: relative;">
                    <?php if (!empty($data['chartDataStatus']['labels']) && !empty($data['chartDataStatus']['data'])): ?>
                        <canvas id="statusPieChart"></canvas>
                    <?php else: ?>
                        <p class="text-muted m-0">No status data available for chart.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-tags me-2"></i>Faults by Category</h5>
                </div>
                 <div class="card-body d-flex justify-content-center align-items-center" style="min-height: 350px; position: relative;">
                     <?php if (!empty($data['chartDataCategory']['labels']) && !empty($data['chartDataCategory']['data'])): ?>
                        <canvas id="categoryBarChart"></canvas>
                    <?php else: ?>
                        <p class="text-muted m-0">No category data available for chart.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>Status Breakdown</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($data['faultsByStatus'])): ?>
                        <p class="text-muted">No status data available.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php 
                            $totalStatus = 0; 
                            if (is_array($data['faultsByStatus']) || is_object($data['faultsByStatus'])) {
                                foreach($data['faultsByStatus'] as $item) { 
                                    if(is_object($item) && isset($item->count)) { $totalStatus += $item->count; } 
                                    elseif (is_array($item) && isset($item['count'])) { $totalStatus += $item['count']; }
                                }
                            }
                            ?>
                            <?php 
                            if (is_array($data['faultsByStatus']) || is_object($data['faultsByStatus'])) {
                                foreach($data['faultsByStatus'] as $item): 
                                    $status = $item->Status ?? null; $count = $item->count ?? null;
                                    if ($status === null || $count === null) continue; 
                            ?>
                                <?php
                                $statusClass = 'secondary'; 
                                if ($status === 'Reported') $statusClass = 'info'; elseif ($status === 'Assigned') $statusClass = 'primary'; elseif ($status === 'In Progress') $statusClass = 'warning text-dark'; elseif ($status === 'Resolved') $statusClass = 'success'; elseif ($status === 'Closed') $statusClass = 'dark';
                                ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><span class="badge bg-<?php echo $statusClass; ?> me-2">&nbsp;</span><?php echo htmlspecialchars($status); ?></span>
                                    <span class="badge bg-secondary rounded-pill"><?php echo htmlspecialchars($count); ?></span>
                                </li>
                            <?php 
                                endforeach; 
                            } 
                            ?>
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
                    <h5 class="mb-0"><i class="fas fa-sitemap me-2"></i>Category Breakdown</h5>
                </div>
                 <div class="card-body">
                     <?php if (empty($data['faultsByCategory'])): ?>
                        <p class="text-muted">No category data available.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                             <?php 
                            $totalCategory = 0; 
                             if (is_array($data['faultsByCategory']) || is_object($data['faultsByCategory'])) {
                                foreach($data['faultsByCategory'] as $item) { 
                                     if(is_object($item) && isset($item->count)) { $totalCategory += $item->count; }
                                     elseif (is_array($item) && isset($item['count'])) { $totalCategory += $item['count']; }
                                }
                             }
                            ?>
                            <?php 
                            if (is_array($data['faultsByCategory']) || is_object($data['faultsByCategory'])) {
                                foreach($data['faultsByCategory'] as $item): 
                                 $category = $item->Category ?? null; $count = $item->count ?? null;
                                 if ($category === null || $count === null) continue; 
                            ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($category); ?>
                                    <span class="badge bg-primary rounded-pill"><?php echo htmlspecialchars($count); ?></span>
                                </li>
                            <?php 
                                endforeach; 
                            } 
                            ?>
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
                    <h5 class="mb-0"><i class="fas fa-sort-amount-up-alt me-2"></i>Priority Breakdown</h5>
                </div>
                 <div class="card-body">
                     <?php if (empty($data['faultsByPriority'])): ?>
                        <p class="text-muted">No priority data available.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                             <?php 
                            $totalPriority = 0; 
                            if (is_array($data['faultsByPriority']) || is_object($data['faultsByPriority'])) {
                                foreach($data['faultsByPriority'] as $item) { 
                                    if(is_object($item) && isset($item->count)) { $totalPriority += $item->count; }
                                    elseif (is_array($item) && isset($item['count'])) { $totalPriority += $item['count']; }
                                }
                            }
                            ?>
                            <?php 
                            if (is_array($data['faultsByPriority']) || is_object($data['faultsByPriority'])) {
                                foreach($data['faultsByPriority'] as $item): 
                                $priority = $item->Priority ?? null; $count = $item->count ?? null;
                                if ($priority === null || $count === null) continue; 
                            ?>
                                <?php
                                $priorityClass = 'secondary'; 
                                if ($priority === 'Low') $priorityClass = 'info';
                                elseif ($priority === 'Medium') $priorityClass = 'warning text-dark';
                                elseif ($priority === 'High') $priorityClass = 'danger';
                                ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                     <span><span class="badge bg-<?php echo $priorityClass; ?> me-2">&nbsp;</span><?php echo htmlspecialchars($priority); ?></span>
                                    <span class="badge bg-secondary rounded-pill"><?php echo htmlspecialchars($count); ?></span>
                                </li>
                            <?php 
                                endforeach; 
                            } 
                            ?>
                             <li class="list-group-item d-flex justify-content-between align-items-center fw-bold">
                                <span>Total</span>
                                <span><?php echo $totalPriority; ?></span>
                             </li>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div> </div> 
    
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Data from PHP for charts
    // Ensure these variables are correctly populated by your ReportController
    const statusLabels = <?php echo json_encode($data['chartDataStatus']['labels'] ?? []); ?>;
    const statusData = <?php echo json_encode($data['chartDataStatus']['data'] ?? []); ?>;
    const categoryLabels = <?php echo json_encode($data['chartDataCategory']['labels'] ?? []); ?>;
    const categoryData = <?php echo json_encode($data['chartDataCategory']['data'] ?? []); ?>;

    // Define some professional colors
    const chartColors = [
        '#0d6efd', // Bootstrap Primary (Blue)
        '#ffc107', // Bootstrap Warning (Yellow)
        '#198754', // Bootstrap Success (Green)
        '#dc3545', // Bootstrap Danger (Red)
        '#6c757d', // Bootstrap Secondary (Gray)
        '#0dcaf0', // Bootstrap Info (Teal)
        '#adb5bd', // Light Gray
        '#6f42c1', // Purple
        '#fd7e14', // Orange
        '#20c997', // Cyan
        '#d63384'  // Pink
    ];

    // Status Pie Chart
    const statusCtx = document.getElementById('statusPieChart');
    if (statusCtx && statusLabels.length > 0 && statusData.length > 0) {
        new Chart(statusCtx, {
            type: 'pie',
            data: {
                labels: statusLabels,
                datasets: [{
                    label: 'Faults by Status',
                    data: statusData,
                    backgroundColor: chartColors.slice(0, statusData.length),
                    hoverOffset: 8, // Make slice pop out more on hover
                    borderWidth: 1,
                    borderColor: '#fff' // Add a white border to slices
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false, 
                plugins: {
                    legend: {
                        position: 'bottom', // Better for pie charts
                        labels: {
                            padding: 15,
                            boxWidth: 12,
                            font: { size: 13 }
                        }
                    },
                    title: {
                        display: false, // Title is in card header
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed !== null) {
                                    label += context.parsed;
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });
    }

    // Category Bar Chart
    const categoryCtx = document.getElementById('categoryBarChart');
    if (categoryCtx && categoryLabels.length > 0 && categoryData.length > 0) {
        new Chart(categoryCtx, {
            type: 'bar',
            data: {
                labels: categoryLabels,
                datasets: [{
                    label: 'Faults by Category',
                    data: categoryData,
                    backgroundColor: chartColors.slice(0, categoryData.length).map(color => color + 'cc'), // Slightly more opaque
                    borderColor: chartColors.slice(0, categoryData.length),
                    borderWidth: 1,
                    borderRadius: 4 // Rounded bars
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y', // Horizontal bar chart for better label readability
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: {
                            display: true, // Keep grid lines for x-axis
                            drawBorder: false,
                        },
                        ticks: { 
                            stepSize: 1, // Ensure only whole numbers on x-axis
                            callback: function(value) {if (Number.isInteger(value)) {return value;}}
                        }
                    },
                    y: {
                         grid: {
                            display: false // Remove y-axis grid lines for cleaner look
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false, 
                    },
                    title: {
                        display: false,
                    },
                    tooltip: {
                        callbacks: {
                             label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.x !== null) { // For horizontal bar chart, value is on x-axis
                                    label += context.parsed.x;
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php
if (!file_exists($footerPath)) { die("Error: Footer file not found..."); }
require_once $footerPath;
?>
