<?php
/**
 * Shared Header Layout
 */
require_once __DIR__ . '/../config/config.php';

// Find current page for navbar active states
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . " - " . APP_NAME : APP_NAME . " | " . APP_TAGLINE; ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="Share&Care is a premium platform connecting generous donors with receivers and NGOs to recycle clothes and household items. Sustainability made simple.">
    <meta name="keywords" content="donation, clothes donation, household items, recycling, NGO portal, sustainability, eco-friendly, India donation">
    <meta name="author" content="Share&Care Team">
    
    <!-- Typography & Styles -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg custom-navbar sticky-top">
    <div class="container">
        <!-- Logo -->
        <a class="navbar-brand d-flex align-items-center" href="<?php echo BASE_URL; ?>public/index.php">
            <i class="bi bi-recycle text-success fs-3 me-2"></i>
            <span class="fw-bold tracking-tight text-success font-heading" style="font-size: 1.5rem;">
                Share<span class="text-primary">&Care</span>
            </span>
        </a>
        
        <!-- Mobile Toggle Button -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Navbar Links -->
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'index.php') ? 'active text-success fw-semibold' : 'text-secondary'; ?>" href="<?php echo BASE_URL; ?>public/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'about.php') ? 'active text-success fw-semibold' : 'text-secondary'; ?>" href="<?php echo BASE_URL; ?>public/about.php">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'donations.php' || $current_page == 'donation-details.php') ? 'active text-success fw-semibold' : 'text-secondary'; ?>" href="<?php echo BASE_URL; ?>public/donations.php">Browse Items</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'ngos.php') ? 'active text-success fw-semibold' : 'text-secondary'; ?>" href="<?php echo BASE_URL; ?>public/ngos.php">NGO Partners</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'blog.php' || $current_page == 'blog-post.php') ? 'active text-success fw-semibold' : 'text-secondary'; ?>" href="<?php echo BASE_URL; ?>public/blog.php">Blogs</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'contact.php') ? 'active text-success fw-semibold' : 'text-secondary'; ?>" href="<?php echo BASE_URL; ?>public/contact.php">Contact</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'faq.php') ? 'active text-success fw-semibold' : 'text-secondary'; ?>" href="<?php echo BASE_URL; ?>public/faq.php">FAQ</a>
                </li>
            </ul>

            <!-- Right side theme toggle & User actions -->
            <div class="d-flex align-items-center gap-3">
                <!-- Theme Switcher -->
                <div class="theme-switch-wrapper me-2">
                    <label class="theme-switch" for="themeCheckbox" title="Toggle Light/Dark Theme">
                        <input type="checkbox" id="themeCheckbox">
                        <span class="slider"></span>
                    </label>
                    <i class="bi bi-moon-stars ms-2 text-secondary d-none d-lg-inline"></i>
                </div>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- Logged In Controls -->
                    <div class="dropdown">
                        <button class="btn btn-outline-primary dropdown-toggle d-flex align-items-center gap-2" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                            <!-- Dynamic user dynamic profile initials fallback if image doesn't exist -->
                            <span class="d-inline-block bg-success text-white rounded-circle text-center fw-bold" style="width: 28px; height: 28px; line-height: 28px; font-size: 0.8rem;">
                                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                            </span>
                            <span class="d-none d-sm-inline"><?php echo sanitize($_SESSION['user_name']); ?></span>
                            <span class="badge bg-secondary text-capitalize fs-8 px-2" style="font-size: 0.65rem;"><?php echo $_SESSION['user_role']; ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="userMenu" style="border-radius: 12px; min-width: 200px;">
                            <li><h6 class="dropdown-header text-muted">Manage Account</h6></li>
                            <li>
                                <a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>dashboard/index.php">
                                    <i class="bi bi-speedometer2 text-success me-2"></i>Dashboard
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>dashboard/shared/profile.php">
                                    <i class="bi bi-person-circle text-primary me-2"></i>My Profile
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item py-2 text-danger" href="<?php echo BASE_URL; ?>public/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <!-- Authentication Actions -->
                    <a href="<?php echo BASE_URL; ?>public/login.php" class="btn btn-outline-primary py-2 px-3 btn-sm d-none d-sm-inline-block">Login</a>
                    <a href="<?php echo BASE_URL; ?>public/register.php" class="btn btn-primary py-2 px-3 btn-sm">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- SweetAlert2 flash system container -->
<?php if (isset($_SESSION['flash_success'])): ?>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: '<?php echo addslashes($_SESSION['flash_success']); ?>',
                    timer: 3500,
                    showConfirmButton: false
                });
            }
        });
    </script>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['flash_error'])): ?>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: '<?php echo addslashes($_SESSION['flash_error']); ?>',
                    confirmButtonColor: '#2E7D32'
                });
            }
        });
    </script>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>
