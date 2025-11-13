
<?php
// /fixitnow/app/models/Fault.php

class Fault {
    /**
     * Update technician notes for a fault (for admin/technician).
     * @param int $faultId
     * @param string $notes
     * @return bool
     */
    public function updateTechnicianNotes($faultId, $notes) {
        $this->db->query('UPDATE Faults SET TechnicianNotes = :notes, LastUpdatedAt = CURRENT_TIMESTAMP WHERE FaultID = :faultId');
        $this->db->bind(':notes', $notes);
        $this->db->bind(':faultId', $faultId);
        return $this->db->execute();
    }
    private $db;

    public function __construct() {
        // Ensure BASE_PATH is defined. Should be defined by the script that includes this model.
        if (!defined('BASE_PATH')) {
            // Fallback if not defined. Ideally, BASE_PATH is set once in a bootstrap file or main entry script.
            define('BASE_PATH', dirname(dirname(__DIR__))); // Assumes app/models/ is two levels from project root
        }

        // Ensure Database class is available.
        if (!class_exists('Database')) {
            require_once BASE_PATH . '/app/core/Database.php';
        }
        $this->db = new Database;
    }

    /**
     * Build WHERE clause and bind parameters dynamically based on filters.
     * @param array $filters Associative array of filters.
     * @param array $bindings Reference to the array where PDO bindings will be stored.
     * @param string $tableAlias Alias for the main Faults table (e.g., 'f').
     * @return string The generated WHERE clause string. Returns "1" if no filters.
     */
    private function buildWhereClause(array $filters, array &$bindings, string $tableAlias = 'f'): string {
        $whereClauses = [];

        if (!empty($filters['status'])) {
            $whereClauses[] = "{$tableAlias}.Status = :status";
            $bindings[':status'] = $filters['status'];
        }
        if (!empty($filters['category'])) {
            $whereClauses[] = "{$tableAlias}.Category = :category";
            $bindings[':category'] = $filters['category'];
        }
        if (!empty($filters['priority'])) {
            $whereClauses[] = "{$tableAlias}.Priority = :priority";
            $bindings[':priority'] = $filters['priority'];
        }
        if (!empty($filters['search'])) {
            // Search across multiple relevant fields
            $searchCondition = "( {$tableAlias}.Description LIKE :search OR {$tableAlias}.Location LIKE :search";
            
            // Only add ID search if the term looks like a number
            if (ctype_digit($filters['search'])) {
                 $searchCondition .= " OR {$tableAlias}.FaultID = :search_int";
                 $bindings[':search_int'] = (int)$filters['search'];
            }

            // Add user/tech name search if applicable (determined by calling method)
            if (isset($filters['include_reporter_search']) && $filters['include_reporter_search']) {
                 $searchCondition .= " OR u.FullName LIKE :search OR u.Username LIKE :search";
            }
             if (isset($filters['include_assigned_search']) && $filters['include_assigned_search']) {
                 $searchCondition .= " OR tech_user.FullName LIKE :search";
            }
            
            $searchCondition .= ")"; // Close the parenthesis for the OR group
            $whereClauses[] = $searchCondition;
            $bindings[':search'] = '%' . $filters['search'] . '%';
        }

        // Add more filters as needed (e.g., date range)

        if (empty($whereClauses)) {
            return "1"; // No specific filters, return true condition
        } else {
            return implode(' AND ', $whereClauses);
        }
    }

    /**
     * Count faults reported by a specific user, with filtering.
     * @param int $userId The ID of the user.
     * @param array $filters Associative array of filters.
     * @return int Total count of matching faults.
     */
    public function countFaultsByUserId($userId, array $filters = []) {
        $bindings = [':userId' => $userId];
        // Add flag for search to include reporter details (needed for JOIN in WHERE clause)
        if (!empty($filters['search'])) $filters['include_reporter_search'] = true; 
        $whereClause = $this->buildWhereClause($filters, $bindings, 'f');

        $sql = "SELECT COUNT(f.FaultID) as totalCount
                FROM Faults f
                JOIN Users u ON f.ReportedByUserID = u.UserID 
                WHERE f.ReportedByUserID = :userId AND ({$whereClause})";
        
        $this->db->query($sql);
        foreach ($bindings as $param => $value) {
            // Skip binding search_int if it wasn't added in buildWhereClause
            if ($param === ':search_int' && !str_contains($whereClause, ':search_int')) continue;
            $this->db->bind($param, $value);
        }
        $row = $this->db->single();
        return $row ? (int)$row->totalCount : 0;
    }

    /**
     * Get faults reported by a specific user, with filtering and pagination.
     * @param int $userId The ID of the user.
     * @param array $filters Associative array of filters.
     * @param int $limit Number of records per page.
     * @param int $offset Starting record number.
     * @return array Array of fault objects.
     */
    public function getFaultsByUserId($userId, array $filters = [], $limit = 10, $offset = 0) {
        $bindings = [':userId' => $userId];
        if (!empty($filters['search'])) $filters['include_reporter_search'] = true; 
        $whereClause = $this->buildWhereClause($filters, $bindings, 'f');

        $sql = "SELECT f.*, u.Username AS ReporterUsername, u.FullName AS ReporterFullName 
                FROM Faults f
                JOIN Users u ON f.ReportedByUserID = u.UserID
                WHERE f.ReportedByUserID = :userId AND ({$whereClause})
                ORDER BY f.ReportDate DESC
                LIMIT :limit OFFSET :offset"; // Added LIMIT and OFFSET
        
        $this->db->query($sql);
        foreach ($bindings as $param => $value) {
             if ($param === ':search_int' && !str_contains($whereClause, ':search_int')) continue;
             $this->db->bind($param, $value);
        }
        // Bind LIMIT and OFFSET
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);

        return $this->db->resultSet();
    }

     /**
     * Count faults assigned to a specific technician, with filtering.
     * @param int $technicianUserId The ID of the technician.
     * @param array $filters Associative array of filters.
     * @return int Total count of matching faults.
     */
    public function countFaultsByTechnicianId($technicianUserId, array $filters = []) {
        $bindings = [':technicianUserId' => $technicianUserId];
        if (!empty($filters['search'])) $filters['include_reporter_search'] = true; 
        $whereClause = $this->buildWhereClause($filters, $bindings, 'f');

        $sql = "SELECT COUNT(f.FaultID) as totalCount
                FROM Faults f
                JOIN Users u ON f.ReportedByUserID = u.UserID
                JOIN Assignments a ON f.FaultID = a.FaultID
                WHERE a.TechnicianUserID = :technicianUserId AND ({$whereClause})";

        $this->db->query($sql);
        foreach ($bindings as $param => $value) {
            if ($param === ':search_int' && !str_contains($whereClause, ':search_int')) continue;
            $this->db->bind($param, $value);
        }
        $row = $this->db->single();
        return $row ? (int)$row->totalCount : 0;
    }


    /**
     * Get faults assigned to a specific technician, with filtering and pagination.
     * @param int $technicianUserId The ID of the technician.
     * @param array $filters Associative array of filters.
     * @param int $limit Number of records per page.
     * @param int $offset Starting record number.
     * @return array Array of fault objects.
     */
    public function getFaultsByTechnicianId($technicianUserId, array $filters = [], $limit = 10, $offset = 0) {
        $bindings = [':technicianUserId' => $technicianUserId];
        if (!empty($filters['search'])) $filters['include_reporter_search'] = true; 
        $whereClause = $this->buildWhereClause($filters, $bindings, 'f');

        $sql = "SELECT f.*, u.Username AS ReporterUsername, u.FullName AS ReporterFullName, 
                       a.Status AS AssignmentStatus, a.AssignedDate, a.ExpectedCompletionDate,
                       a.TechnicianUserID AS AssignedTechnicianID 
                FROM Faults f
                JOIN Users u ON f.ReportedByUserID = u.UserID
                JOIN Assignments a ON f.FaultID = a.FaultID
                WHERE a.TechnicianUserID = :technicianUserId AND ({$whereClause})
                ORDER BY a.AssignedDate DESC, f.ReportDate DESC
                LIMIT :limit OFFSET :offset"; // Added LIMIT and OFFSET

        $this->db->query($sql);
        foreach ($bindings as $param => $value) {
            if ($param === ':search_int' && !str_contains($whereClause, ':search_int')) continue;
            $this->db->bind($param, $value);
        }
        // Bind LIMIT and OFFSET
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);

        return $this->db->resultSet();
    }

    /**
     * Count all faults (typically for administrators), with filtering.
     * @param array $filters Associative array of filters.
     * @return int Total count of matching faults.
     */
    public function countAllFaults(array $filters = []) {
        $bindings = [];
        if (!empty($filters['search'])) {
             $filters['include_reporter_search'] = true; 
             $filters['include_assigned_search'] = true; 
        }
        $whereClause = $this->buildWhereClause($filters, $bindings, 'f');

        // Need joins for filtering by user/tech names
        $sql = "SELECT COUNT(f.FaultID) as totalCount
                FROM Faults f
                JOIN Users u ON f.ReportedByUserID = u.UserID
                LEFT JOIN Assignments a ON f.FaultID = a.FaultID
                LEFT JOIN Users tech_user ON a.TechnicianUserID = tech_user.UserID
                WHERE {$whereClause}";

        $this->db->query($sql);
        foreach ($bindings as $param => $value) {
             if ($param === ':search_int' && !str_contains($whereClause, ':search_int')) continue;
             $this->db->bind($param, $value);
        }
        $row = $this->db->single();
        return $row ? (int)$row->totalCount : 0;
    }

    /**
     * Get all faults (typically for administrators), with filtering and pagination.
     * @param array $filters Associative array of filters.
     * @param int $limit Number of records per page.
     * @param int $offset Starting record number.
     * @return array Array of fault objects.
     */
    public function getAllFaults(array $filters = [], $limit = 10, $offset = 0) {
        $bindings = [];
        if (!empty($filters['search'])) {
             $filters['include_reporter_search'] = true; 
             $filters['include_assigned_search'] = true; 
        }
        $whereClause = $this->buildWhereClause($filters, $bindings, 'f');

        $sql = "SELECT f.*, u.Username AS ReporterUsername, u.FullName AS ReporterFullName,
                       tech_user.FullName AS AssignedTechnicianName,
                       a.Status AS AssignmentStatus,
                       a.TechnicianUserID AS AssignedTechnicianID 
                FROM Faults f
                JOIN Users u ON f.ReportedByUserID = u.UserID
                LEFT JOIN Assignments a ON f.FaultID = a.FaultID
                LEFT JOIN Users tech_user ON a.TechnicianUserID = tech_user.UserID
                WHERE {$whereClause}
                ORDER BY f.ReportDate DESC
                LIMIT :limit OFFSET :offset"; // Added LIMIT and OFFSET

        $this->db->query($sql);
        foreach ($bindings as $param => $value) {
             if ($param === ':search_int' && !str_contains($whereClause, ':search_int')) continue;
             $this->db->bind($param, $value);
        }
        // Bind LIMIT and OFFSET
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);

        return $this->db->resultSet();
    }

    /**
     * Get a single fault by its ID.
     * Includes details from Users and Assignments tables.
     * @param int $faultId The ID of the fault.
     * @return object|false Fault object if found, false otherwise.
     */
    public function getFaultById($faultId) {
        $this->db->query('SELECT f.*, 
                                 u.Username AS ReporterUsername, u.FullName AS ReporterFullName, u.Email AS ReporterEmail,
                                 tech_user.FullName AS AssignedTechnicianName, tech_user.UserID AS AssignedTechnicianID,
                                 a.Status AS AssignmentStatus, a.AssignedDate, a.ExpectedCompletionDate, a.ActualCompletionDate, a.TechnicianNotes
                          FROM Faults f
                          JOIN Users u ON f.ReportedByUserID = u.UserID
                          LEFT JOIN Assignments a ON f.FaultID = a.FaultID
                          LEFT JOIN Users tech_user ON a.TechnicianUserID = tech_user.UserID
                          WHERE f.FaultID = :faultId');
        $this->db->bind(':faultId', $faultId);
        return $this->db->single();
    }
    
    /**
     * Create a new fault report.
     * @param array $data Associative array containing fault details.
     * Required keys: 'reportedByUserID', 'description', 'category', 'location'. Optional: 'priority'.
     * @return int|false The ID of the newly created fault on success, false on failure.
     */
    public function reportFault($data) {
        $this->db->query('INSERT INTO Faults (ReportedByUserID, Description, Category, Location, Priority, Status) 
                          VALUES (:reportedByUserID, :description, :category, :location, :priority, :status)');
        
        $this->db->bind(':reportedByUserID', $data['reportedByUserID']);
        $this->db->bind(':description', $data['description']);
        $this->db->bind(':category', $data['category']);
        $this->db->bind(':location', $data['location']);
        $this->db->bind(':priority', $data['priority'] ?? 'Medium'); 
        $this->db->bind(':status', 'Reported'); 

        if ($this->db->execute()) {
            return $this->db->lastInsertId(); 
        } 
        return false;
    }

    /**
     * Update the status of a fault.
     * @param int $faultId The ID of the fault to update.
     * @param string $newStatus The new status.
     * @return bool True on success, false on failure.
     */
    public function updateFaultStatus($faultId, $newStatus) {
        $this->db->query('UPDATE Faults SET Status = :status, LastUpdatedAt = CURRENT_TIMESTAMP WHERE FaultID = :faultId');
        $this->db->bind(':status', $newStatus);
        $this->db->bind(':faultId', $faultId);
        return $this->db->execute();
    }

    /**
     * Update details of an existing fault.
     * @param int $faultId The ID of the fault to update.
     * @param array $data Associative array with fields to update (e.g., 'description', 'category', 'location', 'priority').
     * @return bool True on success, false on failure or if no fields to update.
     */
    public function updateFaultDetails($faultId, $data) {
        $setClauses = [];
        if (isset($data['description'])) $setClauses[] = 'Description = :description';
        if (isset($data['category'])) $setClauses[] = 'Category = :category';
        if (isset($data['location'])) $setClauses[] = 'Location = :location';
        if (isset($data['priority'])) $setClauses[] = 'Priority = :priority';
        
        if (empty($setClauses)) return false; // Nothing to update

        $sql = 'UPDATE Faults SET ' . implode(', ', $setClauses) . ', LastUpdatedAt = CURRENT_TIMESTAMP WHERE FaultID = :faultId';
        $this->db->query($sql);

        if (isset($data['description'])) $this->db->bind(':description', $data['description']);
        if (isset($data['category'])) $this->db->bind(':category', $data['category']);
        if (isset($data['location'])) $this->db->bind(':location', $data['location']);
        if (isset($data['priority'])) $this->db->bind(':priority', $data['priority']);
        $this->db->bind(':faultId', $faultId);

        return $this->db->execute();
    }

    /**
     * Assign a fault to a technician or update an existing assignment (Admin action).
     * @param int $faultId The ID of the fault.
     * @param int|null $technicianUserId The ID of the technician (null to unassign).
     * @param string|null $expectedCompletionDate Optional expected completion date.
     * @param string $assignmentStatus Initial status of the assignment (e.g., 'Pending', 'Accepted').
     * @param string|null $notes Optional initial notes.
     * @return bool True on success, false on failure.
     */
    public function assignFaultToTechnician($faultId, $technicianUserId, $expectedCompletionDate = null, $assignmentStatus = 'Pending', $notes = null) {
        // If technicianUserId is null, we might want to delete the assignment record instead of updating/inserting
        if ($technicianUserId === null) {
            $this->db->query('DELETE FROM Assignments WHERE FaultID = :faultId');
            $this->db->bind(':faultId', $faultId);
            // Also potentially set main fault status back to 'Reported'
            // $this->updateFaultStatus($faultId, 'Reported'); 
            return $this->db->execute();
        }

        $this->db->query('SELECT AssignmentID FROM Assignments WHERE FaultID = :faultId');
        $this->db->bind(':faultId', $faultId);
        $existingAssignment = $this->db->single();

        if ($existingAssignment) {
            // Update existing assignment
            $this->db->query('UPDATE Assignments 
                              SET TechnicianUserID = :technicianUserId, 
                                  ExpectedCompletionDate = :expectedCompletionDate, 
                                  Status = :status, 
                                  TechnicianNotes = :notes, 
                                  AssignedDate = CURRENT_TIMESTAMP 
                              WHERE FaultID = :faultId');
        } else {
            // Create new assignment
            $this->db->query('INSERT INTO Assignments (FaultID, TechnicianUserID, ExpectedCompletionDate, Status, TechnicianNotes) 
                              VALUES (:faultId, :technicianUserId, :expectedCompletionDate, :status, :notes)');
        }
        
        $this->db->bind(':faultId', $faultId);
        $this->db->bind(':technicianUserId', $technicianUserId, PDO::PARAM_INT);
        $this->db->bind(':expectedCompletionDate', $expectedCompletionDate); 
        $this->db->bind(':status', $assignmentStatus);
        $this->db->bind(':notes', $notes); 

        return $this->db->execute();
    }

    /**
     * Update assignment details by the assigned technician.
     * @param int $faultId The ID of the fault.
     * @param int $technicianId The ID of the technician performing the update.
     * @param array $data Associative array containing 'assignmentStatus', 'actualCompletionDate', 'technicianNotes'.
     * @return bool True if update successful and row affected, false otherwise.
     */
    public function updateAssignmentByTechnician($faultId, $technicianId, array $data) {
        $setClauses = [];
        $bindings = [':faultId' => $faultId, ':technicianId' => $technicianId];

        if (isset($data['assignmentStatus'])) {
            $setClauses[] = 'Status = :assignmentStatus';
            $bindings[':assignmentStatus'] = $data['assignmentStatus'];
        }
        if (array_key_exists('actualCompletionDate', $data)) { // Use array_key_exists to allow setting NULL
            $setClauses[] = 'ActualCompletionDate = :actualCompletionDate';
            $bindings[':actualCompletionDate'] = !empty($data['actualCompletionDate']) ? $data['actualCompletionDate'] : null;
        }
         if (isset($data['technicianNotes'])) {
            $setClauses[] = 'TechnicianNotes = :technicianNotes';
            $bindings[':technicianNotes'] = $data['technicianNotes'];
        }

        if (empty($setClauses)) {
            return true; // Nothing to update, consider it success? Or false? Let's say true.
        }

        // Update the assignment ONLY if it belongs to the specified technician
        $sql = 'UPDATE Assignments SET ' . implode(', ', $setClauses) . ' 
                WHERE FaultID = :faultId AND TechnicianUserID = :technicianId';
        
        $this->db->query($sql);
        foreach ($bindings as $param => $value) {
             $this->db->bind($param, $value);
        }

        if ($this->db->execute()) {
            // Check if any row was actually updated (means the tech was assigned and data changed)
            return $this->db->rowCount() > 0;
        }
        return false;
    }
    
    /**
     * Add a comment or update to a fault ticket.
     * @param int $faultId The ID of the fault.
     * @param int $userId The ID of the user making the comment.
     * @param string $commentText The text of the comment.
     * @return bool True on success, false on failure.
     */
    public function addCommentToFault($faultId, $userId, $commentText) {
        $this->db->query('INSERT INTO Comments_Updates (FaultID, UserID, CommentText) 
                          VALUES (:faultId, :userId, :commentText)');
        $this->db->bind(':faultId', $faultId);
        $this->db->bind(':userId', $userId);
        $this->db->bind(':commentText', $commentText);
        return $this->db->execute();
    }

    /**
     * Get all comments/updates for a specific fault.
     * @param int $faultId The ID of the fault.
     * @return array Array of comment objects, including user information.
     */
    public function getCommentsForFault($faultId) {
        $this->db->query('SELECT cu.*, u.Username AS CommenterUsername, u.FullName AS CommenterFullName 
                          FROM Comments_Updates cu
                          JOIN Users u ON cu.UserID = u.UserID
                          WHERE cu.FaultID = :faultId
                          ORDER BY cu.CreatedAt ASC');
        $this->db->bind(':faultId', $faultId);
        return $this->db->resultSet();
    }

    /**
     * Get all photos associated with a specific fault.
     * @param int $faultId The ID of the fault.
     * @return array Array of photo objects (or paths).
     */
    public function getFaultPhotos($faultId) {
        $this->db->query('SELECT PhotoID, ImagePath, UploadedAt FROM FaultPhotos WHERE FaultID = :faultId ORDER BY UploadedAt DESC');
        $this->db->bind(':faultId', $faultId);
        return $this->db->resultSet();
    }

    /**
     * Add a photo to a fault.
     * @param int $faultId The ID of the fault.
     * @param string $imagePath The path or URL to the image.
     * @return bool True on success, false on failure.
     */
    public function addFaultPhoto($faultId, $imagePath) {
        $this->db->query('INSERT INTO FaultPhotos (FaultID, ImagePath) VALUES (:faultId, :imagePath)');
        $this->db->bind(':faultId', $faultId);
        $this->db->bind(':imagePath', $imagePath);
        return $this->db->execute();
    }

    /**
     * Remove a photo associated with a fault.
     * @param int $photoId The ID of the photo to remove.
     * @return bool True on success, false on failure.
     */
    public function removeFaultPhoto($photoId) {
        // Optional: Delete actual file before DB record
        $this->db->query('DELETE FROM FaultPhotos WHERE PhotoID = :photoId');
        $this->db->bind(':photoId', $photoId);
        return $this->db->execute();
    }
    
    /**
     * Deletes a fault and its associated data (photos, comments, assignments).
     * @param int $faultId The ID of the fault to delete.
     * @return bool True on success, false on failure.
     */
    public function deleteFault($faultId) {
        $this->db->beginTransaction();
        try {
            // Delete associated photos, comments, assignments first (safer than relying only on CASCADE)
            $this->db->query('DELETE FROM FaultPhotos WHERE FaultID = :faultId');
            $this->db->bind(':faultId', $faultId); $this->db->execute();
            $this->db->query('DELETE FROM Comments_Updates WHERE FaultID = :faultId');
            $this->db->bind(':faultId', $faultId); $this->db->execute();
            $this->db->query('DELETE FROM Assignments WHERE FaultID = :faultId');
            $this->db->bind(':faultId', $faultId); $this->db->execute();
            // Delete notifications related to this fault
            $this->db->query('DELETE FROM Notifications WHERE FaultID = :faultId');
            $this->db->bind(':faultId', $faultId); $this->db->execute();

            // Delete the main fault record
            $this->db->query('DELETE FROM Faults WHERE FaultID = :faultId');
            $this->db->bind(':faultId', $faultId);
            
            if ($this->db->execute()) {
                $this->db->endTransaction(); return true;
            } else {
                $this->db->cancelTransaction(); return false;
            }
        } catch (Exception $e) {
            $this->db->cancelTransaction(); return false;
        }
    }

    // --- REPORTING METHODS ---

    /**
     * Get the count of faults grouped by status.
     * @return array Array of objects, each with 'Status' and 'count'.
     */
    public function getFaultCountsByStatus() {
        $this->db->query('SELECT Status, COUNT(*) as count FROM Faults GROUP BY Status ORDER BY Status');
        return $this->db->resultSet();
    }

    /**
     * Get the count of faults grouped by category.
     * @return array Array of objects, each with 'Category' and 'count'.
     */
    public function getFaultCountsByCategory() {
        $this->db->query('SELECT Category, COUNT(*) as count FROM Faults GROUP BY Category ORDER BY Category');
        return $this->db->resultSet();
    }

    /**
     * Get the count of faults grouped by priority.
     * @return array Array of objects, each with 'Priority' and 'count'.
     */
    public function getFaultCountsByPriority() {
        $this->db->query('SELECT Priority, COUNT(*) as count FROM Faults GROUP BY Priority ORDER BY FIELD(Priority, "High", "Medium", "Low")'); // Order High->Low
        return $this->db->resultSet();
    }

}
?>
