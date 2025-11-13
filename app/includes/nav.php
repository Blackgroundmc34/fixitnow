<?php
// /fixitnow/app/includes/nav.php

// Ensure config and helper are available 
// Instantiate NotificationController to get data
$unreadCount = 0;
$notifications = [];
if (Helper::isLoggedIn()) { // Only fetch if logged in
    if (!class_exists('NotificationController')) {
        // Define BASE_PATH if nav.php is included from different depths
         if (!defined('BASE_PATH')) { define('BASE_PATH', dirname(dirname(__DIR__))); }
         require_once BASE_PATH . '/app/controllers/NotificationController.php';
    }
    $notificationController = new NotificationController();
    $unreadCount = $notificationController->getUnreadCountForCurrentUser();
    $notifications = $notificationController->getUnreadNotificationsForCurrentUser(5); // Get latest 5 unread
}

?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="<?php echo URL_ROOT; ?>">
        <i class="fas fa-tools me-2"></i><?php echo SITE_NAME; ?>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown" aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNavDropdown">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link <?php echo (strpos($_SERVER['REQUEST_URI'], '/index') !== false || $_SERVER['REQUEST_URI'] == URL_ROOT.'/' || $_SERVER['REQUEST_URI'] == URL_ROOT) ? 'active' : ''; ?>" aria-current="page" href="<?php echo URL_ROOT; ?>/">
            <i class="fas fa-home me-1"></i>Home
          </a>
        </li>
        
        <?php if (Helper::isLoggedIn()) : ?>
            <li class="nav-item">
              <a class="nav-link <?php echo (strpos($_SERVER['REQUEST_URI'], '/faults/report') !== false) ? 'active' : ''; ?>" href="<?php echo URL_ROOT; ?>/faults/report">
                <i class="fas fa-file-medical me-1"></i>Report Fault
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?php echo (strpos($_SERVER['REQUEST_URI'], '/faults/list') !== false) ? 'active' : ''; ?>" href="<?php echo URL_ROOT; ?>/faults/list">
                <i class="fas fa-list-check me-1"></i>My Faults
              </a>
            </li>

            <?php if (Helper::hasRole('technician')) : ?>
              <li class="nav-item">
                <a class="nav-link <?php echo (strpos($_SERVER['REQUEST_URI'], '/dashboard/technician') !== false) ? 'active' : ''; ?>" href="<?php echo URL_ROOT; ?>/dashboard/technician">
                    <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                </a>
              </li>
            <?php endif; ?>

            <?php if (Helper::hasRole('administrator')) : ?>
              <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle <?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) ? 'active' : ''; ?>" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                  <i class="fas fa-user-shield me-1"></i>Admin
                </a>
                <ul class="dropdown-menu" aria-labelledby="adminDropdown">
                  <li><a class="dropdown-item" href="<?php echo URL_ROOT; ?>/admin/dashboard"><i class="fas fa-tachometer-alt fa-fw me-2"></i>Dashboard</a></li>
                  <li><a class="dropdown-item" href="<?php echo URL_ROOT; ?>/admin/users"><i class="fas fa-users-cog fa-fw me-2"></i>Manage Users</a></li>
                  <li><a class="dropdown-item" href="<?php echo URL_ROOT; ?>/admin/settings"><i class="fas fa-cog fa-fw me-2"></i>Settings</a></li>
                  <li><a class="dropdown-item" href="<?php echo URL_ROOT; ?>/faults/list"><i class="fas fa-tasks fa-fw me-2"></i>All Faults</a></li>
                  <li><a class="dropdown-item" href="<?php echo URL_ROOT; ?>/admin/reports"><i class="fas fa-chart-bar fa-fw me-2"></i>Reports</a></li>
                </ul>
              </li>
            <?php endif; ?>

        <?php endif; // end isLoggedIn ?>
      </ul>

      <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center">
        <?php if (Helper::isLoggedIn()) : ?>
          <li class="nav-item dropdown">
            <a class="nav-link position-relative" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fas fa-bell fa-lg"></i>
              <?php if ($unreadCount > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                  <?php echo $unreadCount; ?>
                  <span class="visually-hidden">unread notifications</span>
                </span>
              <?php endif; ?>
              <?php if ($unreadCount == 0): ?>
                <!-- No badge if all notifications are read -->
              <?php endif; ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end notification-dropdown-width" aria-labelledby="notificationDropdown">
              <li class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                 <h6 class="mb-0">Notifications</h6>
                 </li>
              <?php if (empty($notifications)): ?>
                <li><p class="text-muted text-center small my-3">No unread notifications.</p></li>
              <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                  <li>
                    <a class="dropdown-item notification-item" href="<?php echo $notification->FaultID ? URL_ROOT . '/faults/view?id=' . $notification->FaultID . '&notif_id=' . $notification->NotificationID : '#'; ?>">
                       <div class="small text-muted"><?php echo Helper::formatDate($notification->CreatedAt, 'd M Y, H:i'); ?></div>
                       <div class="fw-normal"><?php echo htmlspecialchars($notification->Message); ?></div>
                    </a>
                  </li>
                <?php endforeach; ?>
              <?php endif; ?>
              <li class="border-top"><a class="dropdown-item text-center small py-2" href="<?php echo URL_ROOT; ?>/notifications/index">View All Notifications</a></li>
            </ul>
          </li>
          <li class="nav-item dropdown ms-2">
            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fas fa-user-circle fa-lg me-1"></i><?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'Account'; ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
              <li><a class="dropdown-item" href="<?php echo URL_ROOT; ?>/users/profile"><i class="fas fa-user-edit fa-fw me-2"></i>Profile</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?php echo URL_ROOT; ?>/auth/logout"><i class="fas fa-sign-out-alt fa-fw me-2"></i>Logout</a></li>
            </ul>
          </li>
        <?php else : ?>
          <li class="nav-item">
            <a class="nav-link <?php echo (strpos($_SERVER['REQUEST_URI'], '/auth/login') !== false) ? 'active' : ''; ?>" href="<?php echo URL_ROOT; ?>/auth/login">
                <i class="fas fa-sign-in-alt me-1"></i>Login
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo (strpos($_SERVER['REQUEST_URI'], '/auth/register') !== false) ? 'active' : ''; ?>" href="<?php echo URL_ROOT; ?>/auth/register">
                <i class="fas fa-user-plus me-1"></i>Register
            </a>
          </li>
        <?php endif; // end isLoggedIn else ?>
      </ul>
    </div>
  </div>
</nav>
<style>
    .notification-dropdown-width {
        min-width: 300px; /* Adjust as needed */
        max-height: 400px; /* Prevent excessively long dropdowns */
        overflow-y: auto;
    }
    .notification-item {
        white-space: normal; /* Allow text wrapping */
        border-bottom: 1px solid #eee;
    }
     .notification-item:last-child {
        border-bottom: none;
    }
</style>
