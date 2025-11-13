<?php
// /fixitnow/public/notifications/index.php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(__DIR__))); // Assuming public/notifications/ is two levels down
}

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/NotificationController.php';

// Authorization check
if (!Helper::isLoggedIn()) {
    Helper::flash('auth_error', 'Please log in to view your notifications.', 'alert alert-warning');
    Helper::redirect('auth/login'); // Clean URL
    exit;
}

$notificationController = new NotificationController();

// Handle "Mark all as read" action if submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['markAllRead'])) {
     if (isset($_POST['csrf_token']) && Helper::validateCsrfToken($_POST['csrf_token'])) {
         if ($notificationController->markAllNotificationsAsRead()) {
             Helper::flash('notif_all_read_success', 'All notifications marked as read.', 'alert alert-success');
         } else {
             Helper::flash('notif_all_read_fail', 'Could not mark all notifications as read.', 'alert alert-danger');
         }
     } else {
         Helper::flash('notif_all_read_fail', 'Invalid request.', 'alert alert-danger');
     }
     // Redirect back to the same page to show changes and prevent resubmission
     Helper::redirect('notifications/index?page=' . ($_GET['page'] ?? 1));
     exit;
}


$pageData = $notificationController->viewAllNotifications(); // Fetch paginated notifications

// **FIX APPLIED EARLIER:** Ensure $pageData keys are defined with safe defaults.
$notifications = $pageData['notifications'] ?? [];
$pagination = $pageData['pagination'] ?? [
    'totalResults' => 0,
    'totalPages' => 1,
    'currentPage' => 1,
    'resultsPerPage' => 10
];


$pageTitle = "All Notifications";
require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="container mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1><i class="fas fa-bell me-2 text-primary"></i><?php echo htmlspecialchars($pageTitle); ?></h1>
    <form action="<?php echo URL_ROOT; ?>/notifications/index?page=<?php echo $pagination['currentPage'] ?? 1; ?>" method="POST" class="d-inline">
             <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">
             <button type="submit" name="markAllRead" class="btn btn-sm btn-outline-secondary" <?php echo ($notificationController->getUnreadCountForCurrentUser() == 0) ? 'disabled' : ''; ?>>
                 <i class="fas fa-check-double me-1"></i> Mark All as Read
             </button>
        </form>
    </div>

    <?php Helper::flash('auth_error'); ?>
    <?php Helper::flash('notif_all_read_success'); ?>
    <?php Helper::flash('notif_all_read_fail'); ?>

    <div class="card shadow-sm">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Notification History</h5>
             <small class="text-muted">
                 <?php
                 $totalResults = $pagination['totalResults'] ?? 0;
                 $currentPage = $pagination['currentPage'] ?? 1;
                 $resultsPerPage = $pagination['resultsPerPage'] ?? 10;
                 if (!empty($notifications)) {
                     $startItem = (($currentPage - 1) * $resultsPerPage) + 1;
                     $endItem = min($startItem + $resultsPerPage - 1, $totalResults);
                     echo "Showing {$startItem}-{$endItem} of {$totalResults} notifications";
                 } else {
                     echo "No notifications found";
                 }
                 ?>
             </small>
        </div>
        <div class="list-group list-group-flush">
            <?php if (empty($notifications)): ?>
                <div class="list-group-item">
                    <p class="text-muted text-center my-3">You have no notifications.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                    <?php
                    // Determine link and styles based on read status and fault ID
                    $isRead = (bool)$notification->IsRead;
                    // list-group-item-action is used to target unread items for the AJAX click handler
                    $itemClass = $isRead ? 'list-group-item-light text-muted' : 'list-group-item-action'; 
                    $iconClass = $isRead ? 'fa-envelope-open' : 'fa-envelope';
                    $link = '#'; // Default link if no fault ID
                    
                    // AJAX ENHANCEMENT: Remove &notif_id parameter as read status is handled via AJAX
                    if ($notification->FaultID) {
                        $link = URL_ROOT . '/faults/view?id=' . $notification->FaultID; 
                    }
                    ?>
                    <a href="<?php echo $link; ?>" class="list-group-item <?php echo $itemClass; ?> p-3 mark-read-link" data-notification-id="<?php echo $notification->NotificationID; ?>">
                        <div class="d-flex w-100 justify-content-between">
                            <p class="mb-1 <?php echo !$isRead ? 'fw-bold' : ''; ?>">
                               <i class="fas <?php echo $iconClass; ?> me-2"></i> <?php echo htmlspecialchars($notification->Message); ?>
                            </p>
                            <small class="<?php echo !$isRead ? 'text-primary fw-bold' : ''; ?>" title="<?php echo Helper::formatDate($notification->CreatedAt, 'Y-m-d H:i:s'); ?>">
                                 <?php echo Helper::timeAgo($notification->CreatedAt); // You'll need a timeAgo helper function ?>
                            </small>
                        </div>
                        </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div> 
    <?php $totalPages = $pagination['totalPages'] ?? 1; if ($totalPages > 1): ?>
             <div class="card-footer bg-light border-top-0"> <?php // Removed border top ?>
                 <nav aria-label="Notifications navigation">
                     <ul class="pagination justify-content-center mb-0">
                         <?php
                         // Build base URL for pagination links
                         $baseUrl = URL_ROOT . '/notifications/index?';
                         ?>

                         <li class="page-item <?php echo (($pagination['currentPage'] ?? 1) <= 1) ? 'disabled' : ''; ?>">
                             <a class="page-link" href="<?php echo $baseUrl . 'page=' . (($pagination['currentPage'] ?? 1) - 1); ?>" aria-label="Previous">
                                 <span aria-hidden="true">&laquo;</span>
                             </a>
                         </li>

                         <?php for ($i = 1; $i <= ($pagination['totalPages'] ?? 1); $i++): ?>
                             <li class="page-item <?php echo ($i == ($pagination['currentPage'] ?? 1)) ? 'active' : ''; ?>">
                                 <a class="page-link" href="<?php echo $baseUrl . 'page=' . $i; ?>"><?php echo $i; ?></a>
                             </li>
                         <?php endfor; ?>
                         
                         <li class="page-item <?php echo (($pagination['currentPage'] ?? 1) >= ($pagination['totalPages'] ?? 1)) ? 'disabled' : ''; ?>">
                             <a class="page-link" href="<?php echo $baseUrl . 'page=' . (($pagination['currentPage'] ?? 1) + 1); ?>" aria-label="Next">
                                 <span aria-hidden="true">&raquo;</span>
                             </a>
                         </li>
                     </ul>
                 </nav>
             </div>
         <?php endif; ?>

    </div> </div> <?php
require_once BASE_PATH . '/app/includes/footer.php';
?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const markReadLinks = document.querySelectorAll('.mark-read-link');

    markReadLinks.forEach(link => {
        // We only attach the handler if the item is currently unread (indicated by list-group-item-action)
        if (link.classList.contains('list-group-item-action')) {
            link.addEventListener('click', function(e) {
                const notificationId = this.getAttribute('data-notification-id');
                const $this = this; // Cache the clicked element

                // If the item is already marked as read, prevent further action.
                if (!$this.classList.contains('list-group-item-action')) {
                    return;
                }

                // AJAX call to the mark_read script
                // Note: The click is NOT prevented if there is a valid link (link !== '#'), allowing navigation 
                // but the AJAX request runs simultaneously for a smooth experience.
                fetch('<?php echo URL_ROOT; ?>/notifications/mark_read.php?id=' + notificationId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // 1. Visually mark as read
                            $this.classList.remove('list-group-item-action');
                            $this.classList.add('list-group-item-light', 'text-muted');

                            // 2. Update icon from closed envelope to open
                            const icon = $this.querySelector('.fa-envelope, .fa-envelope-open');
                            if (icon) {
                                icon.classList.remove('fa-envelope');
                                icon.classList.add('fa-envelope-open');
                            }
                            
                            // 3. Remove bold formatting from text and timestamp
                            $this.querySelectorAll('.fw-bold').forEach(el => {
                                el.classList.remove('fw-bold');
                            });
                            
                            // 4. Update the unread count in the header (assumes an element with ID 'unread-count' exists)
                            // You will need to add id="unread-count" to your unread notification badge element in header.php
                            const unreadCountElement = document.getElementById('unread-count');
                            if (unreadCountElement) {
                                let currentCount = parseInt(unreadCountElement.textContent);
                                if (!isNaN(currentCount) && currentCount > 0) {
                                    unreadCountElement.textContent = currentCount - 1;
                                }
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error marking notification as read:', error);
                    });
            });
        }
    });
});
</script>