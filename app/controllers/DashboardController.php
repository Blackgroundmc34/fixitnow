<?php
// /fixitnow/app/controllers/DashboardController.php

class DashboardController {
    private $userModel;
    private $faultModel; 

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(dirname(__DIR__)));
        }
        // Ensure models are loaded
        if (!class_exists('User')) {
            require_once BASE_PATH . '/app/models/User.php';
        }
        if (!class_exists('Fault')) { 
            require_once BASE_PATH . '/app/models/Fault.php';
        }
        // Ensure Helper is available
        if (!class_exists('Helper')) {
            require_once BASE_PATH . '/app/core/Helper.php';
        }

        $this->userModel = new User();
        $this->faultModel = new Fault();
    }

    /**
     * Prepares data for the Administrator Dashboard.
     * @return array Data for the admin dashboard view.
     */
    public function adminDashboard() {
        if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
            Helper::flash('dashboard_auth_error', 'You are not authorized to view this page.', 'alert alert-danger');
            Helper::redirect('auth/login'); // Clean URL
            return []; // Should not reach here
        }

        $data = [
            'pageTitle' => 'Admin Dashboard',
            'totalFaults' => 0, // Placeholder
            'openFaults' => 0,  // Placeholder
            'resolvedFaults' => 0, // Placeholder
            'totalUsers' => 0, // Placeholder
            'totalTechnicians' => 0, // Placeholder
            'recentFaults' => [] // Placeholder
        ];

        // Example: Fetch some statistics (you'll need to add methods to your models)
        // $data['totalFaults'] = $this->faultModel->getFaultCount();
        // $data['openFaults'] = $this->faultModel->getFaultCountByStatus(['Reported', 'Assigned', 'In Progress']);
        // $data['resolvedFaults'] = $this->faultModel->getFaultCountByStatus(['Resolved']);
        // $data['totalUsers'] = $this->userModel->getUserCount();
        // $data['totalTechnicians'] = $this->userModel->getUserCountByRole('technician');
        // $data['recentFaults'] = $this->faultModel->getRecentFaults(5); // Get 5 most recent faults

        // For now, we'll keep it simple. You can expand this by adding methods to your models
        // to fetch these counts and lists.
        
        // Example: Get all faults to count them (less efficient than a dedicated count method)
        $allFaults = $this->faultModel->getAllFaults();
        $data['totalFaults'] = count($allFaults);
        $openStatuses = ['Reported', 'Assigned', 'In Progress'];
        $resolvedStatuses = ['Resolved'];
        
        foreach ($allFaults as $fault) {
            if (in_array($fault->Status, $openStatuses)) {
                $data['openFaults']++;
            }
            if (in_array($fault->Status, $resolvedStatuses)) {
                $data['resolvedFaults']++;
            }
        }
        // Slice to get recent faults (assuming getAllFaults orders by date desc)
        $data['recentFaults'] = array_slice($allFaults, 0, 5);

        // Similarly for users - this is inefficient, better to have count methods in model
        // $allUsers = $this->userModel->getAllUsers(); // Assuming such a method exists
        // $data['totalUsers'] = count($allUsers);
        // foreach($allUsers as $user) {
        //     if ($user->Role === 'technician') $data['totalTechnicians']++;
        // }

        return $data;
    }

    /**
     * Prepares data for the Technician Dashboard.
     * @return array Data for the technician dashboard view.
     */
    public function technicianDashboard() {
        if (!Helper::isLoggedIn() || !Helper::hasRole('technician')) {
            Helper::flash('dashboard_auth_error', 'You are not authorized to view this page.', 'alert alert-danger');
            Helper::redirect('auth/login'); // Clean URL
            return []; // Should not reach here
        }

        $technicianUserId = $_SESSION['user_id'];
        $data = [
            'pageTitle' => 'Technician Dashboard',
            'assignedFaults' => [],
            'faultsInProgress' => 0, // Placeholder
            'completedFaultsToday' => 0 // Placeholder
        ];

        $data['assignedFaults'] = $this->faultModel->getFaultsByTechnicianId($technicianUserId);
        
        foreach ($data['assignedFaults'] as $fault) {
            if ($fault->Status === 'In Progress' || (isset($fault->AssignmentStatus) && $fault->AssignmentStatus === 'In Progress')) {
                $data['faultsInProgress']++;
            }
            // For 'completedFaultsToday', you'd need to check ActualCompletionDate in Assignments table
        }

        return $data;
    }
    
    /**
     * Prepares data for the Student Dashboard.
     * @return array Data for the student dashboard view.
     */
    public function studentDashboard() {
        if (!Helper::isLoggedIn() || !Helper::hasRole('student')) {
            Helper::flash('dashboard_auth_error', 'You are not authorized to view this page.', 'alert alert-danger');
            Helper::redirect('auth/login'); // Clean URL
            return []; // Should not reach here
        }

        $studentUserId = $_SESSION['user_id'];
        $data = [
            'pageTitle' => 'My Dashboard',
            'myOpenFaults' => [],
            'myOpenFaultsCount' => 0,
            'myTotalFaultsCount' => 0
        ];
        
        $myFaults = $this->faultModel->getFaultsByUserId($studentUserId);
        $data['myTotalFaultsCount'] = count($myFaults);
        foreach ($myFaults as $fault) {
            if (!in_array($fault->Status, ['Resolved', 'Closed'])) {
                $data['myOpenFaults'][] = $fault;
            }
        }
        $data['myOpenFaultsCount'] = count($data['myOpenFaults']);
        
        return $data;
    }

}
?>