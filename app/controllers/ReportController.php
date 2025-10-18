<?php
// /fixitnow/app/controllers/ReportController.php
// Add this line inside ReportController::__construct() after loading other classes
if (!class_exists('FaultController')) { require_once BASE_PATH . '/app/controllers/FaultController.php'; }


class ReportController {
    private $faultModel;

    public function __construct() {
        if (!defined('BASE_PATH')) { define('BASE_PATH', dirname(dirname(__DIR__))); }
        if (!class_exists('Fault')) { require_once BASE_PATH . '/app/models/Fault.php'; }
        if (!class_exists('Helper')) { require_once BASE_PATH . '/app/core/Helper.php'; }

        
        $this->faultModel = new Fault();
    }

    /**
     * Prepare data for the main reports page, including data formatted for charts.
     * @return array Data for the reports view.
     */
    public function index() {
        // Authorization Check: Only Admins should see reports
        if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
            Helper::flash('report_auth_error', 'You are not authorized to view reports.', 'alert alert-danger');
            Helper::redirect('auth/login'); // Or admin dashboard
            return []; // Should not reach here
        }

        $data = [
            'pageTitle' => 'System Reports & Analytics', // Updated title
            'faultsByStatus' => [],
            'faultsByCategory' => [],
            'faultsByPriority' => [],
            'chartDataStatus' => ['labels' => [], 'data' => []], // For Status Pie Chart
            'chartDataCategory' => ['labels' => [], 'data' => []] // For Category Bar Chart
        ];

        // Fetch raw data from model
        $faultsByStatusRaw = $this->faultModel->getFaultCountsByStatus();
        $faultsByCategoryRaw = $this->faultModel->getFaultCountsByCategory();
        $data['faultsByPriority'] = $this->faultModel->getFaultCountsByPriority(); // For list display

        // Prepare data for Status Pie Chart
        if (!empty($faultsByStatusRaw)) {
            foreach ($faultsByStatusRaw as $item) {
                $data['chartDataStatus']['labels'][] = $item->Status;
                $data['chartDataStatus']['data'][] = $item->count;
            }
        }
        $data['faultsByStatus'] = $faultsByStatusRaw; // Keep raw data for list display if needed

        // Prepare data for Category Bar Chart
        if (!empty($faultsByCategoryRaw)) {
            foreach ($faultsByCategoryRaw as $item) {
                $data['chartDataCategory']['labels'][] = $item->Category;
                $data['chartDataCategory']['data'][] = $item->count;
            }
        }
        $data['faultsByCategory'] = $faultsByCategoryRaw; // Keep raw data for list display

        return $data;
    }

    // Add this method inside the ReportController class
public function autoAssign()
{
    // Auth check (admins only; adjust if technicians should also be allowed)
    if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
        Helper::flash('auth_error', 'You are not authorized to perform auto-assign.', 'alert alert-danger');
        Helper::redirect('auth/login');
        return;
    }

    // Accept FaultID from POST or GET
    $faultId = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Optional CSRF
        if (method_exists('Helper', 'validateCsrf') && !Helper::validateCsrf($_POST['csrf'] ?? '')) {
            Helper::flash('csrf_error', 'Session expired. Please try again.', 'alert alert-danger');
            Helper::redirect('faults/list');
            return;
        }
        $faultId = (int)($_POST['FaultID'] ?? 0);
    } else {
        $faultId = (int)($_GET['id'] ?? 0);
    }

    if ($faultId <= 0) {
        Helper::flash('assign_error', 'Invalid fault ID.', 'alert alert-danger');
        Helper::redirect('faults/list');
        return;
    }

    try {
        $fc = new FaultController();
        $ok = $fc->autoAssignTechnician($faultId);

        if ($ok) {
            Helper::flash('assign_success', "Auto-assign successful for fault #{$faultId}.", 'alert alert-success');
        } else {
            Helper::flash('assign_info', "No technician available right now for fault #{$faultId}.", 'alert alert-info');
        }
    } catch (Throwable $e) {
        Helper::flash('assign_error', 'Unexpected error while assigning. Please try again.', 'alert alert-danger');
    }

    // Redirect back to list (or use HTTP_REFERER if you prefer)
    Helper::redirect('faults/list');
}


}
?>
