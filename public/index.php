<?php
// /fixitnow/public/index.php

// Define BASE_PATH if not already defined (e.g., in a central bootstrap file)
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__)); // Assuming public is one level down from project root
}

// Load Config
require_once BASE_PATH . '/app/config/config.php';
// Load Helpers
require_once BASE_PATH . '/app/core/Helper.php';
// Placeholder for Database class (will be used later)
// require_once BASE_PATH . '/app/core/Database.php';

$pageTitle = "Welcome to FixItNow";

// Include header - Make sure header.php does not add its own top-level container if you want carousel full-width
require_once BASE_PATH . '/app/includes/header.php';
?>

<div id="homeCarousel" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-indicators">
        <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
        <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
        <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
    </div>
    <div class="carousel-inner">
        <div class="carousel-item active" data-bs-interval="5000">
            <img src="https://placehold.co/1920x600/007bff/ffffff?text=Welcome+to+FixItNow" class="d-block w-100" alt="Welcome to FixItNow">
            <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 p-3 rounded">
                <h5>Report Faults Easily</h5>
                <p>Quickly submit maintenance issues in your student residence with our simple reporting system.</p>
                <?php if (!Helper::isLoggedIn()) : ?>
                    <a href="<?php echo URL_ROOT; ?>/auth/register.php" class="btn btn-primary btn-lg mt-2">
                        <i class="fas fa-user-plus me-2"></i>Get Started - Register Now
                    </a>
                <?php else : ?>
                     <a class="btn btn-primary btn-lg mt-2" href="<?php echo URL_ROOT; ?>/faults/report" role="button">
                        <i class="fas fa-file-medical me-2"></i>Report a New Fault
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="carousel-item" data-bs-interval="5000">
            <img src="https://placehold.co/1920x600/28a745/ffffff?text=Real-Time+Tracking" class="d-block w-100" alt="Real-Time Tracking">
            <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 p-3 rounded">
                <h5>Track Your Requests</h5>
                <p>Stay informed with real-time updates on the status of your reported faults from start to finish.</p>
                 <a href="<?php echo URL_ROOT; ?>/faults/list" class="btn btn-success btn-lg mt-2">
                    <i class="fas fa-list-check me-2"></i>View Your Faults
                </a>
            </div>
        </div>
        <div class="carousel-item" data-bs-interval="5000">
            <img src="https://placehold.co/1920x600/ffc107/000000?text=Efficient+Resolution" class="d-block w-100" alt="Efficient Resolution">
            <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 p-3 rounded">
                <h5>Prompt & Efficient Service</h5>
                <p>Our system ensures that issues are assigned and resolved by technicians efficiently.</p>
                <?php if (!Helper::isLoggedIn()) : ?>
                     <a class="btn btn-info btn-lg mt-2" href="<?php echo URL_ROOT; ?>/auth/login" role="button">
                        <i class="fas fa-sign-in-alt me-2"></i>Login to Report
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#homeCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Previous</span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#homeCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Next</span>
    </button>
</div>

<div class="container mt-5">
    <div class="row">
        <div class="col-md-12 text-center mb-4">
             <h2>Key Features of <?php echo SITE_NAME; ?></h2>
             <p class="lead">Streamlining fault management for a better living experience.</p>
        </div>
    </div>

    <div class="row mt-4 text-center">
        <div class="col-md-4">
            <div class="card shadow-sm mb-4 h-100">
                <div class="card-body d-flex flex-column">
                    <i class="fas fa-bolt fa-3x text-primary mb-3"></i>
                    <h5 class="card-title">Fast Reporting</h5>
                    <p class="card-text">Easily submit fault reports in minutes with our intuitive interface. Attach photos and provide details effortlessly.</p>
                    <div class="mt-auto">
                        <a href="<?php echo URL_ROOT; ?>/faults/report" class="btn btn-outline-primary">Report Now</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm mb-4 h-100">
                <div class="card-body d-flex flex-column">
                    <i class="fas fa-tasks fa-3x text-success mb-3"></i>
                    <h5 class="card-title">Real-Time Tracking</h5>
                    <p class="card-text">Stay updated on the status of your reported faults from submission to resolution with live notifications.</p>
                     <div class="mt-auto">
                        <a href="<?php echo URL_ROOT; ?>/faults/list" class="btn btn-outline-success">Track Faults</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm mb-4 h-100">
                <div class="card-body d-flex flex-column">
                    <i class="fas fa-users-cog fa-3x text-info mb-3"></i>
                    <h5 class="card-title">Efficient Management</h5>
                    <p class="card-text">A streamlined process for technicians and administrators to manage assignments and ensure quick turnaround.</p>
                    <div class="mt-auto">
                         <a href="#" class="btn btn-outline-info">Learn More</a> </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
require_once BASE_PATH . '/app/includes/footer.php';
?>
