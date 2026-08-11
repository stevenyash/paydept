<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is a school
require_login();
require_role('school');

$school_id = $_SESSION['user_id'];

// Get report parameters
$report_type = $_GET['report_type'] ?? 'overview';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$class = $_GET['class'] ?? '';

// Build query conditions
$conditions = ["l.school_id = :school_id"];
$params = [':school_id' => $school_id];

if (!empty($start_date)) {
    $conditions[] = "DATE(l.created_at) >= :start_date";
    $params[':start_date'] = $start_date;
}

if (!empty($end_date)) {
    $conditions[] = "DATE(l.created_at) <= :end_date";
    $params[':end_date'] = $end_date;
}

if (!empty($class)) {
    $conditions[] = "st.class = :class";
    $params[':class'] = $class;
}

$where_clause = implode(' AND ', $conditions);

// Generate report based on type
$report_data = [];
$report_title = '';

switch ($report_type) {
    case 'overview':
        $report_title = 'School Overview Report';
        
        $query = "SELECT 
                    COUNT(*) as total_loans,
                    SUM(CASE WHEN l.status = 'Disbursed' THEN 1 ELSE 0 END) as disbursed,
                    SUM(CASE WHEN l.status = 'Repayment Active' THEN 1 ELSE 0 END) as repayment_active,
                    SUM(CASE WHEN l.status = 'Cleared' THEN 1 ELSE 0 END) as cleared,
                    COALESCE(SUM(l.amount_approved), 0) as total_amount,
                    COALESCE(SUM(CASE WHEN l.status IN ('Disbursed', 'Repayment Active', 'Cleared') THEN l.amount_approved ELSE 0 END), 0) as total_received
                  FROM Loans l 
                  WHERE $where_clause";
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $report_data = $stmt->fetch(PDO::FETCH_ASSOC);
        break;
        
    case 'class':
        $report_title = 'Class Performance Report';
        
        $query = "SELECT 
                    st.class,
                    COUNT(l.loan_id) as total_loans,
                    COALESCE(SUM(l.amount_approved), 0) as total_amount,
                    SUM(CASE WHEN l.status = 'Disbursed' THEN 1 ELSE 0 END) as disbursed_count,
                    SUM(CASE WHEN l.status = 'Repayment Active' THEN 1 ELSE 0 END) as active_count,
                    SUM(CASE WHEN l.status = 'Cleared' THEN 1 ELSE 0 END) as cleared_count
                  FROM Students st
                  JOIN Loans l ON st.student_id = l.student_id
                  WHERE $where_clause
                  GROUP BY st.class
                  ORDER BY st.class";
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
        
    case 'students':
        $report_title = 'Students Report';
        
        $query = "SELECT 
                    st.student_name,
                    st.class,
                    st.admission_number,
                    COUNT(l.loan_id) as total_loans,
                    COALESCE(SUM(l.amount_approved), 0) as total_amount,
                    MAX(l.created_at) as latest_loan
                  FROM Students st
                  LEFT JOIN Loans l ON st.student_id = l.student_id AND $where_clause
                  WHERE st.school_id = :school_id
                  GROUP BY st.student_id, st.student_name, st.class, st.admission_number
                  ORDER BY st.class, st.student_name";
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
}

// Get unique classes for filter
$classes_query = "SELECT DISTINCT class FROM Students WHERE school_id = :school_id ORDER BY class";
$classes_stmt = $pdo->prepare($classes_query);
$classes_stmt->bindParam(':school_id', $school_id);
$classes_stmt->execute();
$classes = $classes_stmt->fetchAll(PDO::FETCH_COLUMN);

$page_title = "School Reports - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <h2>School Reports</h2>
        <div>
             <a href="generate_portfolio_pdf.php" class="btn btn-light btn-sm" target="_blank">
        <i class="fas fa-file-pdf me-1"></i> Download PDF
    </a>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Report Parameters</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="report_type" class="form-label">Report Type</label>
                    <select class="form-select" id="report_type" name="report_type">
                        <option value="overview" <?php echo $report_type == 'overview' ? 'selected' : ''; ?>>School Overview</option>
                        <option value="class" <?php echo $report_type == 'class' ? 'selected' : ''; ?>>Class Performance</option>
                        <option value="students" <?php echo $report_type == 'students' ? 'selected' : ''; ?>>Students Report</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-2">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-2">
                    <label for="class" class="form-label">Class Filter</label>
                    <select class="form-select" id="class" name="class">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $class_option): ?>
                        <option value="<?php echo $class_option; ?>" <?php echo $class == $class_option ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class_option); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 align-self-end">
                    <button type="submit" class="btn btn-primary">Generate</button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><?php echo $report_title; ?></h5>
            <p class="text-muted mb-0">Period: <?php echo date('M j, Y', strtotime($start_date)); ?> to <?php echo date('M j, Y', strtotime($end_date)); ?></p>
        </div>
        <div class="card-body">
            <?php if ($report_type == 'overview'): ?>
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card dashboard-stat bg-primary">
                        <div class="card-body">
                            <div class="stat-number"><?php echo $report_data['total_loans']; ?></div>
                            <div class="stat-label">Total Loans</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card dashboard-stat bg-success">
                        <div class="card-body">
                            <div class="stat-number"><?php echo format_currency($report_data['total_received']); ?></div>
                            <div class="stat-label">Total Received</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card dashboard-stat bg-info">
                        <div class="card-body">
                            <div class="stat-number"><?php echo $report_data['repayment_active']; ?></div>
                            <div class="stat-label">Active Loans</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card dashboard-stat bg-warning">
                        <div class="card-body">
                            <div class="stat-number"><?php echo $report_data['cleared']; ?></div>
                            <div class="stat-label">Cleared Loans</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Metric</th>
                            <th>Count</th>
                            <th>Amount (KES)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Total Loan Applications</td>
                            <td><?php echo $report_data['total_loans']; ?></td>
                            <td><?php echo format_currency($report_data['total_amount']); ?></td>
                        </tr>
                        <tr>
                            <td>Disbursed Loans</td>
                            <td><?php echo $report_data['disbursed']; ?></td>
                            <td><?php echo format_currency($report_data['total_received']); ?></td>
                        </tr>
                        <tr>
                            <td>Active Repayments</td>
                            <td><?php echo $report_data['repayment_active']; ?></td>
                            <td>-</td>
                        </tr>
                        <tr>
                            <td>Cleared Loans</td>
                            <td><?php echo $report_data['cleared']; ?></td>
                            <td>-</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <?php elseif ($report_type == 'class'): ?>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Class</th>
                            <th>Total Loans</th>
                            <th>Total Amount</th>
                            <th>Disbursed</th>
                            <th>Active</th>
                            <th>Cleared</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['class']); ?></td>
                            <td><?php echo $row['total_loans']; ?></td>
                            <td><?php echo format_currency($row['total_amount']); ?></td>
                            <td><?php echo $row['disbursed_count']; ?></td>
                            <td><?php echo $row['active_count']; ?></td>
                            <td><?php echo $row['cleared_count']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php elseif ($report_type == 'students'): ?>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Student Name</th>
                            <th>Class</th>
                            <th>Admission No</th>
                            <th>Total Loans</th>
                            <th>Total Amount</th>
                            <th>Latest Loan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['class']); ?></td>
                            <td><?php echo htmlspecialchars($row['admission_number']); ?></td>
                            <td><?php echo $row['total_loans']; ?></td>
                            <td><?php echo format_currency($row['total_amount']); ?></td>
                            <td>
                                <?php if ($row['latest_loan']): ?>
                                <?php echo date('M j, Y', strtotime($row['latest_loan'])); ?>
                                <?php else: ?>
                                <span class="text-muted">No loans</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>