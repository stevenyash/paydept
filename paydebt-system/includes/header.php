<?php
// Set default page title if not provided
if (!isset($page_title)) {
    $page_title = "PayDebt System";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/jpeg" href="https://paydebttechsystems.co.ke/paydebt-system/assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css">

    <!-- Custom CSS -->
    <link href="https://paydebttechsystems.co.ke/paydebt-system/assets/css/style.css" rel="stylesheet">

    <style>
        .nav-link {
            position: relative;
            font-weight: bold;
        }

        .nav-link::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: 0;
            height: 3px;
            /* line thickness */
            width: 0;
            background-color: var(--bs-primary);
            /* Bootstrap primary color */
            transition: width 0.3s ease-in-out;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        /* Spinner overlay styling */
        #spinner-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(255, 255, 255, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s, visibility 0.3s;
        }

        #spinner-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .spinner-border {
            width: 3rem;
            height: 3rem;
        }
    </style>
</head>

<body style="background-color:#c1dbdb;">
    <!-- Spinner Overlay -->
    <div id="spinner-overlay">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>

    <nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background-color:#1F3A44">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="https://paydebttechsystems.co.ke/paydebt-system/index.php">
                <img src="https://paydebttechsystems.co.ke/paydebt-system/assets/images/logo.png" alt="PayDebt Logo" height="40" class="me-2">
                <span class="fw-bold">PayDebt Micro-Finance</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link nav-btn fw-bold" href="https://paydebttechsystems.co.ke/paydebt-system/index.php">
                            <i class="fas fa-home me-2"></i> Home
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link nav-btn fw-bold" href="https://paydebttechsystems.co.ke" target="_blank">
                            <i class="fas fa-coins me-2"></i>
                            Claim Debt
                        </a>
                    </li>
                <?php if (!isset($_SESSION['user_id'])): ?>
    <li class="nav-item">
        <a class="nav-link nav-btn fw-bold" 
           href="login.php?role=parent&redirect=dashboard/parent/apply.php">
            <i class="fas fa-file-signature me-2"></i>
            Apply Loan
        </a>
    </li>
<?php endif; ?>


                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item" ><a class="nav-link nav-btn fw-bold" href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/<?php echo $_SESSION['role']; ?>/">
                                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                                    </a></li>
                                <li>
                        <!-- Role-specific navigation links -->
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle fw-bold" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-cog me-1"></i> Management
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/admin/parents.php">Manage Parents</a></li>
                                      <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/admin/schools.php">Manage Schools</a></li>
                                      <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item " href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/admin/mfis.php">Manage MFIs</a></li>
                                      <li><hr class="dropdown-divider"></li>
                                      <li><a class="dropdown-item " href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/admin/testimonials.php">Testimonials</a></li>
                                      <li><hr class="dropdown-divider"></li>
                                      <li><a class="dropdown-item " href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/admin/activities.php">Activity Logs</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/admin/settings.php">System Settings</a></li>
                                      <li><hr class="dropdown-divider"></li>
                                      
                                    <li><a class="dropdown-item" href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/admin/reports.php">Reports</a></li>
                                </ul>
                            </li>
                        <?php endif; ?>

                        <?php if ($_SESSION['role'] == 'parent'): ?>
                            <li class="nav-item">
                                <a class="nav-link nav-btn" href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/parent/apply.php">
                                    <i class="fas fa-pen-square me-2"></i> Apply for Loan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link nav-btn fw-bold" href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/parent/Loans.php">
                                    <i class="fas fa-file-alt me-2"></i> My Loans
                                </a>
                            </li>


                        <?php endif; ?>

                        <?php if ($_SESSION['role'] == 'school'): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle fw-bold" href="#" id="schoolDropdown" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-school me-1"></i> School Admin
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/school/school_students.php">Manage Students</a></li>
                                      <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item " href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/school/fee-structure.php">Fee Structure</a></li>
                                      <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item " href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/school/payments.php">Payments</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item " href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/school/reports.php">School Reports</a></li>
                                </ul>
                            </li>
                        <?php endif; ?>

                        <?php if ($_SESSION['role'] == 'mfi'): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle fw-bold" href="#" id="mfiDropdown" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-university me-1"></i> MFI Portal
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item " href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/mfi/applications.php">Loan Applications</a></li>
                                      <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item " href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/mfi/applications.php?show_available=1">Approved Loans</a></li>
                                      <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item " href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/mfi/disbursements.php">Disbursements</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item " href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/mfi/reports.php">Financial Reports</a></li>
                                </ul>
                            </li>
                        <?php endif; ?>

                    <?php endif; ?>
                </ul>

                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle fw-bold" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i> <?php echo $_SESSION['full_name']; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item fw-bold" href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/<?php echo $_SESSION['role']; ?>/portfolio.php">
                                        <i class="fas fa-tachometer-alt me-2"></i>Portfolio
                                    </a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item fw-bold" href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/<?php echo $_SESSION['role']; ?>/settings.php">
                                        <i class="fas fa-cog me-2"></i>Settings
                                    </a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item fw-bold" href="https://paydebttechsystems.co.ke/paydebt-system/logout.php">
                                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                                    </a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link fw-bold" href="https://paydebttechsystems.co.ke/paydebt-system/login.php">
                                <i class="fas fa-sign-in-alt me-2"></i> Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-bold" href="https://paydebttechsystems.co.ke/paydebt-system/register.php">
                                <i class="fas fa-user-plus me-2"></i> Register
                            </a>
                        </li>

                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <main style="min-height:69vh;">

        <script>
            // Get DOM elements
            const spinnerOverlay = document.getElementById('spinner-overlay');
            const navButtons = document.querySelectorAll('.nav-btn');

            // Function to show spinner
            function showSpinner() {
                spinnerOverlay.classList.add('active');
            }

            // Function to hide spinner
            function hideSpinner() {
                spinnerOverlay.classList.remove('active');
            }

            // Add click events to navigation buttons
            navButtons.forEach(button => {
                button.addEventListener('click', function() {
                    showSpinner();

                    // Simulate page loading with a timeout
                    // In a real application, you would tie this to actual page load events
                    setTimeout(function() {
                        hideSpinner();
                    }, 1000); // 1 second simulation
                });
            });

            // Hide spinner when page is fully loaded
            window.addEventListener('load', function() {
                hideSpinner();
            });
        </script>