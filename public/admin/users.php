<?php
// /fixitnow/public/admin/users.php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(__DIR__)));
}

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Helper.php';
require_once BASE_PATH . '/app/controllers/UserController.php'; // For listing users
require_once BASE_PATH . '/app/controllers/AuthController.php'; // For adding new user link

// Authorization check
if (!Helper::isLoggedIn() || !Helper::hasRole('administrator')) {
    Helper::flash('admin_auth_error', 'Access Denied: You must be an administrator to view this page.', 'alert alert-danger');
    Helper::redirect('auth/login'); // Clean URL
    exit;
}

$userController = new UserController();

// Handle Delete Action if submitted from this page (via a POST form for each delete button)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['deleteUser'])) {
    if (isset($_POST['userId']) && is_numeric($_POST['userId']) && isset($_POST['csrf_token']) && Helper::validateCsrfToken($_POST['csrf_token'])) {
        $userIdToDelete = (int)$_POST['userId'];
        $userController->adminDeleteUser($userIdToDelete); // Controller sets flash messages
        Helper::redirect('admin/users'); // Refresh the list
        exit;
    } else {
        Helper::flash('user_delete_fail', 'Invalid delete request.', 'alert alert-danger');
    }
}


$users = $userController->listAllUsers();
$pageTitle = "Manage Users";

require_once BASE_PATH . '/app/includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1><i class="fas fa-users-cog me-2"></i><?php echo htmlspecialchars($pageTitle); ?></h1>
        <a href="<?php echo URL_ROOT; ?>/auth/register" class="btn btn-primary"> <i class="fas fa-user-plus me-2"></i>Add New User
        </a>
    </div>

    <?php Helper::flash('admin_auth_error'); ?>
    <?php Helper::flash('user_edit_success'); ?>
    <?php Helper::flash('user_edit_fail'); ?>
    <?php Helper::flash('user_delete_success'); ?>
    <?php Helper::flash('user_delete_fail'); ?>

    <?php if (empty($users)): ?>
        <div class="alert alert-info">No users found.</div>
    <?php else: ?>
        <div class="table-responsive shadow-sm rounded">
            <table class="table table-hover table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Registered On</th>
                        <th style="min-width: 150px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user->UserID); ?></td>
                            <td><?php echo htmlspecialchars($user->FullName); ?></td>
                            <td><?php echo htmlspecialchars($user->Username); ?></td>
                            <td><?php echo htmlspecialchars($user->Email); ?></td>
                            <td>
                                <?php 
                                $roleClass = 'secondary';
                                if ($user->Role === 'administrator') $roleClass = 'danger';
                                elseif ($user->Role === 'technician') $roleClass = 'info';
                                elseif ($user->Role === 'student') $roleClass = 'success';
                                ?>
                                <span class="badge bg-<?php echo $roleClass; ?> p-2"><?php echo htmlspecialchars(ucfirst($user->Role)); ?></span>
                            </td>
                            <td><?php echo Helper::formatDate($user->CreatedAt, 'd M Y'); ?></td>
                            <td>
                                <a href="<?php echo URL_ROOT; ?>/admin/edit_user?id=<?php echo $user->UserID; ?>" class="btn btn-sm btn-outline-primary mb-1 me-1" title="Edit User">
                                    <i class="fas fa-user-edit"></i> <span class="d-none d-md-inline">Edit</span>
                                </a>
                                <?php if ($_SESSION['user_id'] != $user->UserID) : // Prevent admin from showing delete button for themselves ?>
                                <form action="<?php echo URL_ROOT; ?>/admin/users" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete user <?php echo htmlspecialchars($user->Username); ?>? This action might be irreversible.');">
                                    <input type="hidden" name="userId" value="<?php echo $user->UserID; ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo Helper::generateCsrfToken(); ?>">
                                    <button type="submit" name="deleteUser" class="btn btn-sm btn-outline-danger mb-1" title="Delete User">
                                        <i class="fas fa-user-times"></i> <span class="d-none d-md-inline">Delete</span>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
require_once BASE_PATH . '/app/includes/footer.php';
?>
