<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is an admin
require_login();
require_role('admin');

$admin_id = $_SESSION['user_id'];

// Get admin details
$admin_stmt = $pdo->prepare("SELECT full_name, email, role FROM Admins WHERE admin_id = ?");
$admin_stmt->execute([$admin_id]);
$admin = $admin_stmt->fetch();

// Get system-wide statistics
$system_stats = $pdo->prepare("
    SELECT 
        -- Users Statistics
        (SELECT COUNT(*) FROM Parents) as total_parents,
        (SELECT COUNT(*) FROM Schools) as total_schools,
        (SELECT COUNT(*) FROM SchoolPaymentMethods) as total_payments,
        (SELECT COUNT(*) FROM Testimonials) as total_testimonies,
        (SELECT COUNT(*) FROM MicroFinance) as total_mfis,
        (SELECT COUNT(*) FROM Admins) as total_admins,
        
        -- Loans Statistics
        (SELECT COUNT(*) FROM Loans) as total_loans,
        (SELECT COALESCE(SUM(amount_disbursed), 0) FROM Loans WHERE status IN ('Disbursed', 'Repayment Active', 'Cleared')) as total_disbursed,
        (SELECT COALESCE(AVG(amount_disbursed), 0) FROM Loans WHERE status IN ('Disbursed', 'Repayment Active', 'Cleared')) as avg_loan_size,
        
        -- Loan Status Breakdown
        (SELECT COUNT(*) FROM Loans WHERE status = 'Pending') as pending_loans,
        (SELECT COUNT(*) FROM Loans WHERE status = 'Approved') as approved_loans,
        (SELECT COUNT(*) FROM Loans WHERE status = 'Disbursed') as disbursed_loans,
        (SELECT COUNT(*) FROM Loans WHERE status = 'Repayment Active') as repayment_active_loans,
        (SELECT COUNT(*) FROM Loans WHERE status = 'Cleared') as cleared_loans,
        (SELECT COUNT(*) FROM Loans WHERE status = 'Rejected') as rejected_loans,
        (SELECT COUNT(*) FROM Loans WHERE status = 'Defaulted') as defaulted_loans,
        
        -- Financial Metrics
        (SELECT COALESCE(SUM(amount_paid), 0) FROM Repayments WHERE status = 'Paid') as total_repayments,
        (SELECT COALESCE(SUM(amount_due), 0) FROM Repayments WHERE status IN ('Pending', 'Overdue')) as pending_repayments,
        
        -- System Activity (Updated to match your table structure)
        (SELECT COUNT(*) FROM Activities WHERE DATE(created_at) = CURDATE()) as today_activities,
        (SELECT COUNT(*) FROM Activities WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)) as yesterday_activities
");

$system_stats->execute();
$stats = $system_stats->fetch();

// Get recent system activities (Updated query to match your table structure)
$recent_activities = $pdo->prepare("
    SELECT al.*, 
           CASE 
               WHEN al.actor_type = 'parent' THEN p.full_name
               WHEN al.actor_type = 'school' THEN s.school_name
               WHEN al.actor_type = 'mfi' THEN m.name
               WHEN al.actor_type = 'admin' THEN a.full_name
               ELSE 'System'
           END as actor_name,
           CASE 
               WHEN al.affected_type = 'parent' THEN p2.full_name
               WHEN al.affected_type = 'school' THEN s2.school_name
               WHEN al.affected_type = 'mfi' THEN m2.name
               WHEN al.affected_type = 'loan' THEN CONCAT('Loan #', al.affected_id)
               WHEN al.affected_type = 'admin' THEN a2.full_name
               ELSE NULL
           END as affected_entity
    FROM Activities al
    LEFT JOIN Parents p ON al.actor_id = p.parent_id AND al.actor_type = 'parent'
    LEFT JOIN Schools s ON al.actor_id = s.school_id AND al.actor_type = 'school'
    LEFT JOIN MicroFinance m ON al.actor_id = m.mfi_id AND al.actor_type = 'mfi'
    LEFT JOIN Admins a ON al.actor_id = a.admin_id AND al.actor_type = 'admin'
    LEFT JOIN Parents p2 ON al.affected_id = p2.parent_id AND al.affected_type = 'parent'
    LEFT JOIN Schools s2 ON al.affected_id = s2.school_id AND al.affected_type = 'school'
    LEFT JOIN MicroFinance m2 ON al.affected_id = m2.mfi_id AND al.affected_type = 'mfi'
    LEFT JOIN Admins a2 ON al.affected_id = a2.admin_id AND al.affected_type = 'admin'
    ORDER BY al.created_at DESC
    LIMIT 10
");
$recent_activities->execute();
$activities = $recent_activities->fetchAll();

// Get activity trends by type (last 7 days)
$activity_trends = $pdo->prepare("
    SELECT 
        DATE(created_at) as activity_date,
        activity_type,
        COUNT(*) as activity_count
    FROM Activities  
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at), activity_type
    ORDER BY activity_date DESC, activity_count DESC
");
$activity_trends->execute();
$trends = $activity_trends->fetchAll();

// Get top performing schools
$top_schools = $pdo->prepare("
    SELECT 
        s.school_name,
        s.school_code,
        COUNT(l.loan_id) as total_loans,
        COALESCE(SUM(l.amount_disbursed), 0) as total_disbursed,
        COALESCE(SUM(r.amount_paid), 0) as total_repaid,
        COUNT(DISTINCT l.parent_id) as parents_served
    FROM Schools s
    LEFT JOIN Students st ON s.school_id = st.school_id
    LEFT JOIN Loans l ON st.student_id = l.student_id AND l.status IN ('Disbursed', 'Repayment Active', 'Cleared')
    LEFT JOIN Repayments r ON l.loan_id = r.loan_id AND r.status = 'Paid'
    GROUP BY s.school_id, s.school_name, s.school_code
    HAVING total_loans > 0
    ORDER BY total_disbursed DESC
    LIMIT 5
");
$top_schools->execute();
$schools = $top_schools->fetchAll();

// Get top performing MFIs
$top_mfis = $pdo->prepare("
    SELECT 
        m.name as mfi_name,
        COUNT(l.loan_id) as total_loans,
        COALESCE(SUM(l.amount_disbursed), 0) as total_disbursed,
        COALESCE(SUM(r.amount_paid), 0) as total_repaid,
        COUNT(DISTINCT l.parent_id) as parents_served,
        COALESCE(SUM(r.amount_paid) / NULLIF(SUM(l.amount_disbursed), 0) * 100, 0) as repayment_rate
    FROM MicroFinance m
    LEFT JOIN Loans l ON m.mfi_id = l.mfi_id AND l.status IN ('Disbursed', 'Repayment Active', 'Cleared')
    LEFT JOIN Repayments r ON l.loan_id = r.loan_id AND r.status = 'Paid'
    GROUP BY m.mfi_id, m.name
    HAVING total_loans > 0
    ORDER BY total_disbursed DESC
    LIMIT 5
");
$top_mfis->execute();
$mfis = $top_mfis->fetchAll();

// Get system health metrics
$system_health = $pdo->prepare("
    SELECT 
        -- Database size estimation
        ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as db_size_mb,
        
        -- Table row counts
        (SELECT COUNT(*) FROM Parents) as parent_count,
        (SELECT COUNT(*) FROM Schools) as school_count,
        (SELECT COUNT(*) FROM MicroFinance) as mfi_count,
        (SELECT COUNT(*) FROM Loans) as loan_count,
        (SELECT COUNT(*) FROM Repayments) as repayment_count,
        (SELECT COUNT(*) FROM Activities ) as activity_count,
        
        -- Performance metrics
        (SELECT COUNT(*) FROM Activities WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)) as hourly_activity,
        (SELECT COUNT(*) FROM Activities WHERE status = 'success') as successful_activities,
        (SELECT COUNT(*) FROM Activities WHERE status = 'failed') as failed_activities
    FROM information_schema.tables 
    WHERE table_schema = DATABASE()
");
$system_health->execute();
$health = $system_health->fetch();

// Get activity types distribution
$activity_types = $pdo->prepare("
    SELECT 
        activity_type,
        COUNT(*) as count,
        ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM Activities), 2) as percentage
    FROM Activities 
    GROUP BY activity_type 
    ORDER BY count DESC 
    LIMIT 10
");
$activity_types->execute();
$activity_distribution = $activity_types->fetchAll();

$page_title = "Admin Portfolio - System Overview";
include '../../includes/header.php';
?>

<div class="container-fluid col-md-10 py-4 mt-5">
    <div class="row mt-3">
        <div class="col-12">
            <!-- Welcome Card -->
            <div class="card mb-4">
                <div class="card-header pb-0 bg-gradient-danger text-white">
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <div>
                            <h6 class="mb-0 text-dark">System Administration Dashboard</h6>
                            <p class="text-sm mb-2 text-dark">Welcome, <?php echo htmlspecialchars($admin['full_name']); ?> (<?php echo htmlspecialchars($admin['role']); ?>)</p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="admins.php" class="btn btn-light btn-sm">
                                <i class="fas fa-users-cog me-1"></i> Manage Admins
                            </a>
                            <a href="activities.php" class="btn btn-light btn-sm">
                                <i class="fas fa-clipboard-list me-1"></i> System Logs
                            </a>
                           <a href="generate_portfolio_pdf.php" class="btn btn-light btn-sm" target="_blank">
        <i class="fas fa-file-pdf me-1"></i> Download PDF
    </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Key System Metrics -->
            <div class="row">
                <!-- Users Statistics -->
                <div class="col-xl-3 col-sm-6 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 font-weight-bold">Total Users</p>
                                        <h5 class="font-weight-bolder mb-0">
                                            <?php echo number_format($stats['total_parents'] + $stats['total_schools'] + $stats['total_mfis']); ?>
                                        </h5>
                                        <p class="mb-0">
                                            <span class="text-success text-sm font-weight-bolder">
                                                Today: <?php echo number_format($stats['today_activities']); ?> activities
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                        <i class="fas fa-users text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Loans Statistics -->
                <div class="col-xl-3 col-sm-6 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 font-weight-bold">Total Loans</p>
                                        <h5 class="font-weight-bolder mb-0"><?php echo number_format($stats['total_loans']); ?></h5>
                                        <p class="mb-0">
                                            <span class="text-success text-sm font-weight-bolder">
                                                Active: <?php echo number_format($stats['disbursed_loans'] + $stats['repayment_active_loans']); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fas fa-file-invoice-dollar text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Financial Overview -->
                <div class="col-xl-3 col-sm-6 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 font-weight-bold">Portfolio Value</p>
                                        <h5 class="font-weight-bolder mb-0">KES <?php echo number_format($stats['total_disbursed']); ?></h5>
                                        <p class="mb-0">
                                            <span class="text-success text-sm font-weight-bolder">
                                                Repaid: KES <?php echo number_format($stats['total_repayments']); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-info shadow text-center border-radius-md">
                                        <i class="fas fa-chart-line text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- System Health -->
                <div class="col-xl-3 col-sm-6 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 font-weight-bold">System Health</p>
                                        <h5 class="font-weight-bolder mb-0"><?php echo number_format($health['db_size_mb']); ?> MB</h5>
                                        <p class="mb-0">
                                            <span class="text-success text-sm font-weight-bolder">
                                                Success Rate: <?php echo $health['activity_count'] > 0 ? number_format(($health['successful_activities'] / $health['activity_count']) * 100, 1) : 0; ?>%
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                        <i class="fas fa-heartbeat text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Two Column Layout -->
            <div class="row mt-4">
                <!-- Left Column: Loan Status & Recent Activities -->
                <div class="col-lg-8 mb-4">
                    <!-- Loan Status Overview -->
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6>Loan Portfolio Overview</h6>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 bg-warning bg-opacity-10">
                                        <div class="text-warning display-6 fw-bold"><?php echo number_format($stats['pending_loans']); ?></div>
                                        <small class="text-muted">Pending</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 bg-info bg-opacity-10">
                                        <div class="text-info display-6 fw-bold"><?php echo number_format($stats['approved_loans']); ?></div>
                                        <small class="text-muted">Approved</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 bg-primary bg-opacity-10">
                                        <div class="text-primary display-6 fw-bold"><?php echo number_format($stats['disbursed_loans']); ?></div>
                                        <small class="text-muted">Disbursed</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 bg-secondary bg-opacity-10">
                                        <div class="text-secondary display-6 fw-bold"><?php echo number_format($stats['repayment_active_loans']); ?></div>
                                        <small class="text-muted">Repaying</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 bg-success bg-opacity-10">
                                        <div class="text-success display-6 fw-bold"><?php echo number_format($stats['cleared_loans']); ?></div>
                                        <small class="text-muted">Cleared</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 bg-danger bg-opacity-10">
                                        <div class="text-danger display-6 fw-bold"><?php echo number_format($stats['defaulted_loans']); ?></div>
                                        <small class="text-muted">Defaulted</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Statistics -->
                     <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6>Quick Statistics</h6>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 bg-warning bg-opacity-10">
                                        <div class="text-warning display-6 fw-bold"><?php echo number_format($stats['total_parents']); ?></div>
                                        <small class="text-muted">Parents</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 bg-info bg-opacity-10">
                                        <div class="text-info display-6 fw-bold"><?php echo number_format($stats['total_schools']); ?></div>
                                        <small class="text-muted">Schools</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 bg-primary bg-opacity-10">
                                        <div class="text-primary display-6 fw-bold"><?php echo number_format($stats['total_mfis']); ?></div>
                                        <small class="text-muted">MicroFinances</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 bg-secondary bg-opacity-10">
                                        <div class="text-secondary display-6 fw-bold"><?php echo number_format($stats['total_admins']); ?></div>
                                        <small class="text-muted">Admins</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 bg-success bg-opacity-10">
                                        <div class="text-success display-6 fw-bold"><?php echo number_format($stats['total_payments']); ?></div>
                                        <small class="text-muted">Payment Methods</small>
                                    </div>
                                </div>
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 bg-danger bg-opacity-10">
                                        <div class="text-danger display-6 fw-bold"><?php echo number_format($stats['total_testimonies']); ?></div>
                                        <small class="text-muted">Testimonies</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent System Activities -->
                    <div class="card">
                        <div class="card-header pb-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6>Recent System Activities</h6>
                                <a href="activities.php" class="btn btn-sm btn-outline-primary">View All Logs</a>
                            </div>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <div class="table-responsive p-0">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">No.</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Activity</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Actor</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Affected</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Time</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($activities)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4">
                                                    <div class="text-muted">No recent activities found.</div>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php $count=1; foreach ($activities as $activity): ?>
                                            <tr><td><?php echo $count++;?></td>
                                                <td>
                                                    <div class="d-flex px-2 py-1">
                                                        <div class="d-flex flex-column justify-content-center">
                                                            <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($activity['activity_type']); ?></h6>
                                                            <p class="text-xs text-secondary mb-0"><?php echo htmlspecialchars($activity['description']); ?></p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($activity['actor_name'] ?? 'System'); ?></p>
                                                    <p class="text-xs text-secondary mb-0"><?php echo ucfirst($activity['actor_type'] ?? 'system'); ?></p>
                                                </td>
                                                <td>
                                                    <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($activity['affected_entity'] ?? 'N/A'); ?></p>
                                                    <p class="text-xs text-secondary mb-0"><?php echo ucfirst($activity['affected_type'] ?? 'none'); ?></p>
                                                </td>
                                                <td>
                                                    <p class="text-xs font-weight-bold mb-0"><?php echo date('M j, Y', strtotime($activity['created_at'])); ?></p>
                                                    <p class="text-xs text-secondary mb-0"><?php echo date('H:i', strtotime($activity['created_at'])); ?></p>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php echo $activity['status'] == 'success' ? 'success' : ($activity['status'] == 'failed' ? 'danger' : 'warning'); ?>">
                                                        <?php echo ucfirst($activity['status'] ?? 'pending'); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Activity Distribution & System Info -->
                <div class="col-lg-4 mb-4">
                    <!-- Activity Types Distribution -->
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6>Activity Types Distribution</h6>
                        </div>
                        <div class="card-body p-3">
                            <?php if (empty($activity_distribution)): ?>
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-chart-pie fa-2x text-warning mb-2"></i>
                                    <p class="mb-0">No activity data available</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($activity_distribution as $activity): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($activity['activity_type']); ?></h6>
                                        <p class="text-xs text-secondary mb-0"><?php echo number_format($activity['percentage'], 1); ?>%</p>
                                    </div>
                                    <div class="text-end">
                                        <span class="text-sm font-weight-bold text-primary"><?php echo number_format($activity['count']); ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- System Information -->
                    <div class="card">
                        <div class="card-header pb-0">
                            <h6>System Information</h6>
                        </div>
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-sm">Database Size:</span>
                                <span class="text-sm font-weight-bold"><?php echo number_format($health['db_size_mb'], 2); ?> MB</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-sm">Total Activities:</span>
                                <span class="text-sm font-weight-bold"><?php echo number_format($health['activity_count']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-sm">Success Rate:</span>
                                <span class="text-sm font-weight-bold text-success">
                                    <?php echo $health['activity_count'] > 0 ? number_format(($health['successful_activities'] / $health['activity_count']) * 100, 1) : 0; ?>%
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-sm">Hourly Activity:</span>
                                <span class="text-sm font-weight-bold"><?php echo number_format($health['hourly_activity']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-sm">Server Time:</span>
                                <span class="text-sm font-weight-bold"><?php echo date('Y-m-d H:i:s'); ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-sm">PHP Version:</span>
                                <span class="text-sm font-weight-bold"><?php echo phpversion(); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activity Trends Chart Section -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h6>Activity Trends (Last 7 Days)</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm table-striped">
                                    <thead>
                                        <tr><th>No.</th>
                                            <th>Date</th>
                                            <th>Activity Type</th>
                                            <th>Count</th>
                                            <th>Trend</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($trends)): ?>
                                            <tr>
                                                <td colspan="4" class="text-center py-3 text-muted">No activity trends data available</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php $count=1; foreach ($trends as $trend): ?>
                                            <tr><td><?php echo $count++;?></td>
                                                <td><?php echo date('M j', strtotime($trend['activity_date'])); ?></td>
                                                <td><?php echo htmlspecialchars($trend['activity_type']); ?></td>
                                                <td><?php echo number_format($trend['activity_count']); ?></td>
                                                <td>
                                                    <div class="progress" style="height: 6px; width: 100px;">
                                                        <div class="progress-bar bg-info" 
                                                             style="width: <?php echo min($trend['activity_count'] * 10, 100); ?>%">
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

<style>
.icon-shape {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.card {
    transition: transform 0.2s;
}
.card:hover {
    transform: translateY(-2px);
}
</style>