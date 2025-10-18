<?php
// /fixitnow/app/views/maintenance.php
// This page is shown when maintenance mode is active for non-admins.
// It should ideally have minimal dependencies.

// Define basic variables if needed, avoiding full app bootstrap
$siteName = defined('SITE_NAME') ? SITE_NAME : 'FixItNow'; // Use constant if available
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Site Maintenance - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
    <style>
        body {
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            text-align: center;
        }
        .maintenance-box {
            background-color: #ffffff;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            max-width: 600px;
        }
        .maintenance-icon {
            font-size: 4rem;
            color: #ffc107; /* Bootstrap warning color */
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="maintenance-box">
        <div class="maintenance-icon">
            <i class="fas fa-tools"></i>
        </div>
        <h1 class="display-5 mb-3">Under Maintenance</h1>
        <p class="lead text-muted">
            The <?php echo htmlspecialchars($siteName); ?> system is currently undergoing scheduled maintenance. 
            We expect to be back shortly.
        </p>
        <p class="text-muted">
            Thank you for your patience.
        </p>
        <hr class="my-4">
        <small class="text-muted">If you are an administrator, you may still be able to <a href="<?php echo defined('URL_ROOT') ? URL_ROOT . '/auth/login' : '/auth/login'; ?>">log in</a>.</small>
    </div>
</body>
</html>
