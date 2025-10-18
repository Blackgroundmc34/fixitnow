<?php
// /fixitnow/public/admin/export_faults_csv.php

// Define BASE_PATH relative to this file's location
if (!defined('BASE_PATH')) { 
    define('BASE_PATH', dirname(dirname(__DIR__))); // Go up 2 levels: admin -> public -> fixitnow
}

// Use DIRECTORY_SEPARATOR for constructing paths
$configPath = BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
$helperPath = BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Helper.php';
$faultModelPath = BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'Fault.php';

// Basic file existence checks
if (!file_exists($configPath)) { die("Error: Config file not found."); }
if (!file_exists($helperPath)) { die("Error: Helper file not found."); }
if (!file_exists($faultModelPath)) { die("Error: Fault model not found."); }

require_once $configPath;
require_once $helperPath;
require_once $faultModelPath;

// Authorization check: Only Admins can export
if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
    // Redirect or show error - redirecting might be confusing for a download link
    header('HTTP/1.1 403 Forbidden');
    die("Access Denied: You must be an administrator to export data.");
}

// Instantiate the model
if (!class_exists('Fault')) { die("Error: Fault class not found."); }
$faultModel = new Fault();

// Fetch ALL faults (without pagination or filters for a full export)
// Use the getAllFaults method, but ensure it fetches all necessary details
// We might need a dedicated export method in the model if getAllFaults is paginated by default
// For now, assuming getAllFaults (without limit/offset) gets everything needed.
// Let's use the existing getAllFaults but fetch potentially more records by setting a high limit
// Ideally, create a dedicated `getAllFaultsForExport` method in the model.
$allFaults = $faultModel->getAllFaults([], 99999, 0); // Fetch up to 99999 faults

// --- Generate CSV ---

// 1. Set Headers for CSV download
$filename = "fixitnow_faults_export_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// 2. Create output stream (stdout)
$output = fopen('php://output', 'w');

// 3. Output CSV Header Row (adjust columns as needed)
fputcsv($output, [
    'Fault ID',
    'Category',
    'Status',
    'Priority',
    'Location',
    'Description',
    'Reported Date',
    'Last Updated',
    'Reporter Username',
    'Reporter Name',
    'Assigned Technician',
    'Assignment Status',
    'Expected Completion',
    'Actual Completion',
    'Technician Notes' 
]);

// 4. Loop through data and output rows
if (!empty($allFaults)) {
    foreach ($allFaults as $fault) {
        // Ensure all expected properties exist, provide defaults if not
        $row = [
            $fault->FaultID ?? 'N/A',
            $fault->Category ?? 'N/A',
            $fault->Status ?? 'N/A',
            $fault->Priority ?? 'N/A',
            $fault->Location ?? 'N/A',
            $fault->Description ?? '', // Description might be long
            $fault->ReportDate ?? 'N/A',
            $fault->LastUpdatedAt ?? 'N/A',
            $fault->ReporterUsername ?? 'N/A',
            $fault->ReporterFullName ?? 'N/A',
            $fault->AssignedTechnicianName ?? 'N/A',
            $fault->AssignmentStatus ?? 'N/A',
            $fault->ExpectedCompletionDate ?? '',
            $fault->ActualCompletionDate ?? '', // Assuming this exists from getFaultById logic (might need adding to getAllFaults query)
            $fault->TechnicianNotes ?? '' // Assuming this exists from getFaultById logic (might need adding to getAllFaults query)
        ];
        fputcsv($output, $row);
    }
}

// 5. Close output stream
fclose($output);
exit; // Terminate script after sending file

?>
