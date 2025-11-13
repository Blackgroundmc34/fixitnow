<?php
// /fixitnow/app/controllers/FaultController.php

class FaultController {
    private $faultModel;
    private $userModel; 
    private $notificationModel; 

    public function __construct() {
        // Ensure BASE_PATH is defined. Should be defined by the calling script.
        if (!defined('BASE_PATH')) { 
            // Fallback, points one level up from 'app' directory
            define('BASE_PATH', dirname(dirname(__DIR__))); 
        }
        // Ensure models are loaded
        if (!class_exists('Fault')) { require_once BASE_PATH . '/app/models/Fault.php'; }
        if (!class_exists('User')) { require_once BASE_PATH . '/app/models/User.php'; }
        if (!class_exists('Helper')) { require_once BASE_PATH . '/app/core/Helper.php'; }
        if (!class_exists('Notification')) { require_once BASE_PATH . '/app/models/Notification.php'; }
        
        // Check if classes exist before instantiating
        if (!class_exists('Fault') || !class_exists('User') || !class_exists('Notification')) {
             error_log("Error in FaultController: Required model class not found.");
             // Handle appropriately - maybe throw an exception or die
             die("Critical Error: Application models could not be loaded.");
        }
        
        $this->faultModel = new Fault();
        $this->userModel = new User(); 
        $this->notificationModel = new Notification(); 
    }

    /**
     * Get faults based on user role and ID, applying filters and pagination from $_GET.
     * Ensures a valid array structure is always returned.
     * @return array Contains faults, filters, and pagination data.
     */
    public function listFaults() {
        // Initialize the return structure with defaults
        $returnData = [
            'faults' => [],
            'filters' => [],
            'pagination' => ['currentPage' => 1, 'totalPages' => 0, 'totalResults' => 0, 'resultsPerPage' => 10] // Default pagination
        ];

        if (!Helper::isLoggedIn()) {
            Helper::flash('auth_error', 'You must be logged in.', 'alert alert-danger');
             Helper::redirect('auth/login'); 
             return $returnData; 
        }

        try { // Wrap logic in try-catch for unexpected errors
            // --- Filter Handling ---
            $filters = [];
            $filters['status'] = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $filters['category'] = filter_input(INPUT_GET, 'category', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $filters['priority'] = filter_input(INPUT_GET, 'priority', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $filters['search'] = trim(filter_input(INPUT_GET, 'search', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
            $filters = array_filter($filters, function($value) { return $value !== null && $value !== ''; });
            $returnData['filters'] = $filters; // Store filters being used

            // --- Pagination Handling ---
            $resultsPerPage = 10; 
            $currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
            if ($currentPage === false) { $currentPage = 1; } 

            $userId = $_SESSION['user_id'];
            $userRole = $_SESSION['user_role'];
            $totalResults = 0;
            $faults = [];

            // Get total count based on role and filters
            switch ($userRole) {
                case 'student':
                    $totalResults = $this->faultModel->countFaultsByUserId($userId, $filters);
                    break;
                case 'technician':
                    $totalResults = $this->faultModel->countFaultsByTechnicianId($userId, $filters);
                    break;
                case 'administrator':
                    $totalResults = $this->faultModel->countAllFaults($filters);
                    break;
                default:
                     Helper::flash('role_error', 'Invalid user role.', 'alert alert-danger');
                     $totalResults = 0;
                     break;
            }
             $totalResults = is_numeric($totalResults) ? (int)$totalResults : 0;

            // Calculate pagination details
            $totalPages = ($resultsPerPage > 0) ? ceil($totalResults / $resultsPerPage) : 0;
            if ($currentPage > $totalPages && $totalResults > 0) { 
                $currentPage = $totalPages;
            }
            $offset = ($currentPage - 1) * $resultsPerPage;

            // Get the paginated results based on role and filters only if there are results
            if ($totalResults > 0) {
                 switch ($userRole) {
                    case 'student':
                        $faults = $this->faultModel->getFaultsByUserId($userId, $filters, $resultsPerPage, $offset);
                        break;
                    case 'technician':
                        $faults = $this->faultModel->getFaultsByTechnicianId($userId, $filters, $resultsPerPage, $offset);
                        break;
                    case 'administrator':
                        $faults = $this->faultModel->getAllFaults($filters, $resultsPerPage, $offset);
                        break;
                }
                 $faults = is_array($faults) ? $faults : [];
            } else {
                $faults = []; 
            }
            
            $pagination = [
                'currentPage' => $currentPage,
                'totalPages' => $totalPages,
                'totalResults' => $totalResults,
                'resultsPerPage' => $resultsPerPage
            ];

            $returnData['faults'] = $faults;
            $returnData['pagination'] = $pagination;

        } catch (Exception $e) {
            error_log("Error in FaultController::listFaults: " . $e->getMessage());
            Helper::flash('list_error', 'An unexpected error occurred while fetching data.', 'alert alert-danger');
            return $returnData; 
        }
        return $returnData; 
    }

    /**
     * Fetches data for viewing a single fault, including comments and photos.
     * @param int $faultId
     * @return array|null ['fault' => object, 'comments' => array, 'photos' => array] or null
     */
    public function view($faultId) {
        if (!Helper::isLoggedIn()) {
            Helper::flash('auth_error', 'You must be logged in to view fault details.', 'alert alert-danger');
            Helper::redirect('auth/login'); 
            return null;
        }

        $fault = $this->faultModel->getFaultById($faultId);

        if (!$fault) {
            Helper::flash('fault_error', 'Fault not found.', 'alert alert-danger');
            Helper::redirect('faults/list'); 
            return null;
        }

        // Access control
        $userRole = $_SESSION['user_role'];
        $userId = $_SESSION['user_id'];

        if ($userRole === 'student' && $fault->ReportedByUserID != $userId) {
            Helper::flash('auth_error', 'You are not authorized to view this fault.', 'alert alert-danger');
            Helper::redirect('faults/list'); 
            return null;
        }
        
        $comments = $this->faultModel->getCommentsForFault($faultId);
        $photos = $this->faultModel->getFaultPhotos($faultId);

        return ['fault' => $fault, 'comments' => $comments, 'photos' => $photos];
    }
    
    /**
     * Handles the submission of a new fault report.
     * @return array ['success' => bool, 'errors' => array, 'message' => string, 'data' => array]
     */
    public function report() {
        $response = ['success' => false, 'errors' => [], 'message' => '', 'data' => []];

        if (!Helper::isLoggedIn()) {
            Helper::flash('report_auth_error', 'You must be logged in to report a fault.', 'alert alert-danger');
            $response['message'] = 'User not logged in.';
            // The calling script (report.php) should handle redirection if user not logged in.
            return $response;
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !Helper::validateCsrfToken($_POST['csrf_token'])) {
        $response['message'] = 'CSRF token validation failed. Please try again.';
        $response['errors']['csrf'] = 'Invalid request.';
        Helper::flash('report_fail', $response['message'], 'alert alert-danger');
        return $response;
    }

    // Sanitize POST data
    $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    // ✅ Build payload exactly how Fault::reportFault expects it
    $reportedBy = (int)($_SESSION['user_id'] ?? 0);
    $cat  = trim($_POST['category'] ?? '');
    $loc  = trim($_POST['location'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $prio = in_array(($_POST['priority'] ?? 'Medium'), ['Low','Medium','High'], true) ? $_POST['priority'] : 'Medium';

    $data = [
        // lowercase keys (for your model)
        'reportedByUserID' => $reportedBy,
        'category'         => $cat,
        'location'         => $loc,
        'description'      => $desc,
        'priority'         => $prio,

        // Optional duplicates (if model uses TitleCase)
        'ReportedByUserID' => $reportedBy,
        'Category'         => $cat,
        'Location'         => $loc,
        'Description'      => $desc,
        'Priority'         => $prio,

        'Status'           => 'Reported',
    ];

    $response['data'] = $data; // for form repopulation


    // Validate
    if ($data['Category'] === '')   { $response['errors']['category_err']    = 'Please select a fault category.'; }
    if ($data['Location'] === '')   { $response['errors']['location_err']    = 'Please specify the location of the fault.'; }
    if ($data['Description'] === ''){ $response['errors']['description_err'] = 'Please describe the fault.'; }
    if (!in_array($data['Priority'], ['Low','Medium','High'], true)) {
        $response['errors']['priority_err'] = 'Invalid priority selected.';
    }

    // Photo Upload Validation & Handling (unchanged)
    $uploadedPhotosPaths = [];
    if (isset($_FILES['faultPhotos']) && !empty($_FILES['faultPhotos']['name'][0])) {
        $photoFiles  = $_FILES['faultPhotos'];
        $allowedTypes = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif'];
        $maxFileSize  = 5 * 1024 * 1024; // 5 MB
        $uploadDir    = BASE_PATH . '/public/uploads/fault_images/';

        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0775, true)) {
                $response['errors']['photo_err'] = 'Failed to create upload directory. Please check permissions.';
            }
        }

        if (is_dir($uploadDir) && is_writable($uploadDir)) {
            foreach ($photoFiles['name'] as $key => $name) {
                if ($photoFiles['error'][$key] === UPLOAD_ERR_OK) {
                    $fileName   = uniqid('fault_', true) . '_' . preg_replace("/[^a-zA-Z0-9\-\._]/", "", basename($name));
                    $fileTmp    = $photoFiles['tmp_name'][$key];
                    $fileSize   = $photoFiles['size'][$key];
                    $fileType   = mime_content_type($fileTmp);
                    $ext        = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                    if (!array_key_exists($ext, $allowedTypes) || !in_array($fileType, $allowedTypes, true)) {
                        $response['errors']['photo_err_' . $key] = "Invalid file type for '{$name}'. Allowed: JPG, PNG, GIF."; continue;
                    }
                    if ($fileSize > $maxFileSize) {
                        $response['errors']['photo_err_' . $key] = "File '{$name}' is too large (max 5MB)."; continue;
                    }
                    $dest = $uploadDir . $fileName;
                    if (move_uploaded_file($fileTmp, $dest)) {
                        $uploadedPhotosPaths[] = '/uploads/fault_images/' . $fileName;
                    } else {
                        $response['errors']['photo_err_' . $key] = "Failed to upload '{$name}'. Check server logs.";
                    }
                } elseif ($photoFiles['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    $response['errors']['photo_err_' . $key] = "Error uploading '{$name}': Code " . $photoFiles['error'][$key];
                }
            }
        } else {
            if (!isset($response['errors']['photo_err'])) {
                $response['errors']['photo_err'] = 'Upload directory is not writable or does not exist.';
            }
        }
    }




            // Check if errors array is empty
if (empty($response['errors'])) {
    $newFaultId = $this->faultModel->reportFault($data);

    if ($newFaultId) {
        // Add photos if any were successfully uploaded
        foreach ($uploadedPhotosPaths as $path) {
            $this->faultModel->addFaultPhoto($newFaultId, $path);
        }

        // 🔧 AUTO-ASSIGN immediately after creating the fault
        $assigned = false;
        if (method_exists($this, 'autoAssignTechnician')) {
            $assigned = (bool)$this->autoAssignTechnician((int)$newFaultId);
        }

        // Notify Admins about new fault (keep your existing notifications)
        $adminUsers = $this->userModel->getUsersByRole('administrator');
        $faultDetailsMsg = "New fault (#{$newFaultId}: {$data['category']}) reported by {$_SESSION['user_name']}.";
        foreach ($adminUsers as $admin) {
            $this->notificationModel->createNotification($admin->UserID, $faultDetailsMsg, $newFaultId);
        }

        // User feedback
        $response['success'] = true;
        if ($assigned) {
            $response['message'] = 'Fault reported and assigned to a technician! Your fault ID is #' . $newFaultId;
            Helper::flash('report_success', $response['message'], 'alert alert-success');
        } else {
            $response['message'] = 'Fault reported. No technician available right now—an admin will assign shortly. Your fault ID is #' . $newFaultId;
            Helper::flash('report_success', $response['message'], 'alert alert-info');
        }

    } else {
        $response['message'] = 'Something went wrong while reporting the fault. Please try again.';
        Helper::flash('report_fail', $response['message'], 'alert alert-danger');
    }
} else {
    $response['message'] = 'Please correct the errors in the form.';
    Helper::flash('report_fail', $response['message'], 'alert alert-danger');
}

        }
        return $response;
    }

    /**
     * Handles displaying the edit fault form and processing its submission.
     * Includes handling for technician assignment updates.
     * @param int $faultId
     * @return array ['success' => bool, 'errors' => array, 'message' => string, 'fault_data' => object|array]
     */
    public function edit($faultId) {
        $response = ['success' => false, 'errors' => [], 'message' => '', 'fault_data' => null];
        if (!Helper::isLoggedIn()) {
            Helper::flash('edit_auth_error', 'Please login to edit faults.', 'alert alert-warning');
            Helper::redirect('auth/login');
            return $response;
        }
        $userId = $_SESSION['user_id'];
        $userRole = $_SESSION['user_role'];
        $fault = $this->faultModel->getFaultById($faultId);
        if (!$fault) {
            Helper::flash('fault_error', 'Fault not found.', 'alert alert-danger');
            Helper::redirect('faults/list');
            return $response;
        }
        // Permission checks
        if ($userRole === 'technician') {
            if (!isset($fault->AssignedTechnicianID) || $fault->AssignedTechnicianID != $userId || in_array($fault->Status, ['Resolved', 'Closed'])) {
                Helper::flash('auth_error', 'You are not authorized to edit this fault or it is already resolved/closed.', 'alert alert-danger');
                Helper::redirect('faults/view?id=' . $faultId);
                return $response;
            }
        }
        // Admins can edit any fault
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // CSRF check
            if (!isset($_POST['csrf_token']) || !Helper::validateCsrfToken($_POST['csrf_token'])) {
                $response['message'] = 'CSRF token validation failed.';
                $response['errors']['csrf'] = 'Invalid request.';
                Helper::flash('edit_fail', $response['message'], 'alert alert-danger');
                $response['fault_data'] = $fault;
                return $response;
            }
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $category = trim($_POST['category'] ?? $fault->Category);
            $location = trim($_POST['location'] ?? $fault->Location);
            $description = trim($_POST['description'] ?? $fault->Description);
            $priority = in_array(($_POST['priority'] ?? $fault->Priority), ['Low','Medium','High'], true) ? $_POST['priority'] : $fault->Priority;
            $status = in_array(($_POST['status'] ?? $fault->Status), ['Reported','Assigned','In Progress','Resolved','Closed'], true) ? $_POST['status'] : $fault->Status;
            $technicianNotes = trim($_POST['technicianNotes'] ?? $fault->TechnicianNotes);
            $expectedCompletionDate = $_POST['expectedCompletionDate'] ?? $fault->ExpectedCompletionDate;
            $assignToTechnician = $_POST['assignToTechnician'] ?? $fault->AssignedTechnicianID;
            // Validate
            if ($category === '') $response['errors']['category_err'] = 'Please select a fault category.';
            if ($location === '') $response['errors']['location_err'] = 'Please specify the location.';
            if ($description === '') $response['errors']['description_err'] = 'Please describe the fault.';
            if (!in_array($priority, ['Low','Medium','High'], true)) $response['errors']['priority_err'] = 'Invalid priority.';
            if (!in_array($status, ['Reported','Assigned','In Progress','Resolved','Closed'], true)) $response['errors']['status_err'] = 'Invalid status.';
            if (empty($response['errors'])) {
                // Update details
                $updateData = [
                    'category' => $category,
                    'location' => $location,
                    'description' => $description,
                    'priority' => $priority
                ];
                $this->faultModel->updateFaultDetails($faultId, $updateData);
                // Update status
                $this->faultModel->updateFaultStatus($faultId, $status);
                // Update technician notes if allowed
                if ($userRole === 'technician' || $userRole === 'administrator') {
                    $this->faultModel->updateTechnicianNotes($faultId, $technicianNotes);
                }
                // Admin assignment
                if ($userRole === 'administrator') {
                    $this->faultModel->assignFaultToTechnician($faultId, $assignToTechnician, $expectedCompletionDate);
                }
                $response['success'] = true;
                Helper::flash('edit_success', 'Fault updated successfully.', 'alert alert-success');
                $fault = $this->faultModel->getFaultById($faultId); // Reload updated
            } else {
                $response['message'] = 'Please correct the errors.';
                Helper::flash('edit_fail', $response['message'], 'alert alert-danger');
            }
        }
        $response['fault_data'] = $fault;
        return $response;
    }
    /**
     * Handles fault deletion.
     * @param int $faultId
     * @return array ['success' => bool, 'message' => string]
     */
    public function delete($faultId) { /* ... as before ... */ }
    /**
     * Handles adding a comment to a fault.
     * Includes notification creation.
     * @param int $faultId
     * @return array ['success' => bool, 'message' => string, 'errors' => array]
     */
    public function addComment($faultId) { /* ... as before ... */ }
    /**
     * Handles specific status updates for an assignment by the assigned technician.
     * Expected to be called via POST from the fault view page.
     * @param int $faultId The ID of the fault whose assignment is being updated.
     * @return array ['success' => bool, 'message' => string] (Used internally, redirects occur)
     */
    public function updateAssignmentStatusByTechnician($faultId) { /* ... as before ... */ }
    /**
 * Auto-assigns a fault to an available technician.
 * - Prefers specialization == fault category, and campus/location match
 * - Then least open workload
 * - Tie-breaker: lowest TechnicianUserID
 * Returns true if assigned, false otherwise.
 */
public function autoAssignTechnician(int $faultId): bool
{
    // DIRECT PDO connection (replace with your DB credentials)
    $host = '127.0.0.1';
    $db   = 'fixitnow_db';
    $user = 'root';
    $pass = '';
    $charset = 'utf8mb4';

    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (Throwable $e) {
        error_log("DB connection failed in autoAssignTechnician: " . $e->getMessage());
        return false;
    }

    try {
        $pdo->beginTransaction();
        // ... (keep the rest of your method exactly as I gave before)

        // Lock fault to avoid concurrent assignments
        $qFault = $pdo->prepare("
            SELECT FaultID, ReportedByUserID, Category, Location, Status
            FROM faults
            WHERE FaultID = ? FOR UPDATE
        ");
        $qFault->execute([$faultId]);
        $fault = $qFault->fetch(PDO::FETCH_ASSOC);
        if (!$fault) { $pdo->rollBack(); return false; }

        // If already beyond assignable states, stop
        if (!in_array($fault['Status'], ['Reported','Assigned'], true)) {
            $pdo->commit(); return false;
        }

        // If already has an open assignment, treat as assigned
        $qExisting = $pdo->prepare("
            SELECT TechnicianUserID, Status
            FROM assignments
            WHERE FaultID = ? FOR UPDATE
        ");
        $qExisting->execute([$faultId]);
        $existing = $qExisting->fetch(PDO::FETCH_ASSOC);
        if ($existing && in_array($existing['Status'], ['Pending','Accepted','In Progress'], true)) {
            $pdo->commit(); return true;
        }

        // Candidate technicians (available) with workload + preference flags
        $qCand = $pdo->prepare("
            SELECT 
                t.TechnicianUserID,
                COALESCE(open_counts.open_count, 0) AS OpenCount,
                CASE WHEN t.Specialization = :cat THEN 1 ELSE 0 END AS spec_match,
                CASE WHEN t.CampusLocation = :loc THEN 1 ELSE 0 END AS loc_match
            FROM technicians t
            LEFT JOIN (
                SELECT TechnicianUserID, COUNT(*) AS open_count
                FROM assignments
                WHERE Status IN ('Pending','Accepted','In Progress')
                GROUP BY TechnicianUserID
            ) open_counts ON open_counts.TechnicianUserID = t.TechnicianUserID
            WHERE t.IsAvailable = 1
            ORDER BY spec_match DESC,     -- specialization first
                     loc_match  DESC,     -- then location
                     OpenCount  ASC,      -- least workload
                     t.TechnicianUserID ASC
            LIMIT 1
        ");
        $qCand->execute([
            ':cat' => (string)$fault['Category'],
            ':loc' => (string)$fault['Location'],
        ]);
        $tech = $qCand->fetch(PDO::FETCH_ASSOC);

        // Fallback: any available (least workload)
        if (!$tech) {
            $qAny = $pdo->query("
                SELECT 
                    t.TechnicianUserID,
                    COALESCE(open_counts.open_count, 0) AS OpenCount
                FROM technicians t
                LEFT JOIN (
                    SELECT TechnicianUserID, COUNT(*) AS open_count
                    FROM assignments
                    WHERE Status IN ('Pending','Accepted','In Progress')
                    GROUP BY TechnicianUserID
                ) open_counts ON open_counts.TechnicianUserID = t.TechnicianUserID
                WHERE t.IsAvailable = 1
                ORDER BY OpenCount ASC, t.TechnicianUserID ASC
                LIMIT 1
            ");
            $tech = $qAny->fetch(PDO::FETCH_ASSOC);
        }

        if (!$tech) {
            // No technician available -> notify admins (best-effort) and finish
            $pdo->commit();
            try {
                $admins = $this->userModel->getUsersByRole('administrator');
                $msg = "No technician available for fault #{$faultId}. Please assign manually.";
                foreach ($admins as $admin) {
                    $this->notificationModel->createNotification($admin->UserID, $msg, $faultId);
                }
            } catch (Throwable $e) { /* ignore */ }
            return false;
        }

        $techId = (int)$tech['TechnicianUserID'];

        // Upsert assignment for this fault
        $qIns = $pdo->prepare("
            INSERT INTO assignments (FaultID, TechnicianUserID, AssignedDate, Status)
            VALUES (?, ?, NOW(), 'Accepted')
            ON DUPLICATE KEY UPDATE
                TechnicianUserID = VALUES(TechnicianUserID),
                AssignedDate      = VALUES(AssignedDate),
                Status            = 'Accepted'
        ");
        $qIns->execute([$faultId, $techId]);

        // Update fault status
        $qUpd = $pdo->prepare("UPDATE faults SET Status = 'Assigned' WHERE FaultID = ?");
        $qUpd->execute([$faultId]);

        // Notify reporter & technician (best-effort, same txn)
        try {
            $this->notificationModel->createNotification(
                (int)$fault['ReportedByUserID'],
                "Your fault #{$faultId} has been assigned to a technician.",
                $faultId
            );
            $this->notificationModel->createNotification(
                $techId,
                "You have been assigned fault #{$faultId}.",
                $faultId
            );
        } catch (Throwable $e) { /* ignore */ }

        $pdo->commit();
        return true;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        return false;
    }
}

    
}
?>
