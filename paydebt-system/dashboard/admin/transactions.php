<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is an admin
require_login();
require_role('admin');

// Get filter parameters
$type = $_GET['type'] ?? '';
$status = $_GET['status'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$page = max(1, $_GET['page'] ?? 1);
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query with filters
$where_conditions = ["1 = 1"];
$params = [];

if (!empty($type)) {
    $where_conditions[] = "txn_type = :type";
    $params[':type'] = $type;
}

if (!empty($status)) {
    $where_conditions[] = "status = :status";
    $params[':status'] = $status;
}

if (!empty($start_date)) {
    $where_conditions[] = "DATE(txn_date) >= :start_date";
    $params[':start_date'] = $start_date;
}

if (!empty($end_date)) {
    $where_conditions[] = "DATE(txn_date) <= :end_date";
    $params[':end_date'] = $end_date;
}

$where_clause = implode(' AND ', $where_conditions);

// Get transactions
$query = "SELECT t.*, 
                 COALESCE(l.loan_id, 'N/A') as loan_id,
                 COALESCE(l.loan_reference, 'N/A') as loan_reference,
                 CASE 
                   WHEN t.payer_type = 'Parent' THEN p.full_name
                   WHEN t.payer_type = 'MFI' THEN m.name
                   WHEN t.payer_type = 'School' THEN s.school_name
                   WHEN t.payer_type = 'Admin' THEN a.full_name
                   ELSE 'System'
                 END as payer_name
          FROM Transactions t
          LEFT JOIN Loans l ON t.loan_id = l.loan_id
          LEFT JOIN Parents p ON t.payer_type = 'Parent' AND t.payer_id = p.parent_id
          LEFT JOIN MicroFinance m ON t.payer_type = 'MFI' AND t.payer_id = m.mfi_id
          LEFT JOIN Schools s ON t.payer_type = 'School' AND t.payer_id = s.school_id
          LEFT JOIN Admins a ON t.payer_type = 'Admin' AND t.payer_id = a.admin_id
          WHERE $where_clause 
          ORDER BY t.txn_date DESC 
          LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM Transactions t WHERE $where_clause";
$count_stmt = $pdo->prepare($count_query);
foreach ($params as $key => $value) {
    $count_stmt->bindValue($key, $value);
}
$count_stmt->execute();
$total_transactions = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_transactions / $limit);

// Get summary statistics
$summary_query = "SELECT 
                    COUNT(*) as total_count,
                    COALESCE(SUM(CASE WHEN status IN ('Success', 'Completed') THEN amount ELSE 0 END), 0) AS total_amount,
                    SUM(CASE WHEN status IN ('Success', 'Completed') THEN 1 ELSE 0 END) AS success_count,
                    SUM(CASE WHEN status IN ('Success', 'Completed') THEN amount ELSE 0 END) AS success_amount,
                    SUM(CASE WHEN status = 'Failed' THEN 1 ELSE 0 END) as failed_count,
                    SUM(CASE WHEN status IN ('Pending', 'Failed') THEN 1 ELSE 0 END) AS pending_count
                  FROM Transactions 
                  WHERE $where_clause";
$summary_stmt = $pdo->prepare($summary_query);
foreach ($params as $key => $value) {
    $summary_stmt->bindValue($key, $value);
}
$summary_stmt->execute();
$summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);

$page_title = "Transaction History - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <h2>Transaction History</h2>
        <a href="txn_print_pdf.php?<?php echo http_build_query($_GET); ?>" target="_blank" class="btn btn-outline-primary">Generate PDF Report</a>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Filter Transactions</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="type" class="form-label">Transaction Type</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">All Types</option>
                        <option value="Access Fee" <?php echo $type == 'Access Fee' ? 'selected' : ''; ?>>Access Fee</option>
                        <option value="Disbursement" <?php echo $type == 'Disbursement' ? 'selected' : ''; ?>>Disbursement</option>
                        <option value="Repayment" <?php echo $type == 'Repayment' ? 'selected' : ''; ?>>Repayment</option>
                        <option value="Reversal" <?php echo $type == 'Reversal' ? 'selected' : ''; ?>>Reversal</option>
                        <option value="Adjustment" <?php echo $type == 'Adjustment' ? 'selected' : ''; ?>>Adjustment</option>
                        <option value="Confirmation" <?php echo $type == 'Confirmation' ? 'selected' : ''; ?>>Confirmation</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="Completed" <?php echo $status == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="Success" <?php echo $status == 'Success' ? 'selected' : ''; ?>>Success</option>
                        <option value="Failed" <?php echo $status == 'Failed' ? 'selected' : ''; ?>>Failed</option>
                        <option value="Pending" <?php echo $status == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="transactions.php" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card dashboard-stat bg-primary">
                <div class="card-body">
                    <div class="stat-number"><?php echo $summary['total_count']; ?></div>
                    <div class="stat-label">Total Transactions</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-stat bg-success">
                <div class="card-body">
                    <div class="stat-number">
                    <?php
                                        $totall = $summary['total_amount'];
                                        if ($totall >= 1000000000) { // Billion
                                            echo round($totall / 1000000000, 1) . 'B';
                                        } elseif ($totall >= 1000000) { // Million
                                            echo round($totall / 1000000, 1) . 'M';
                                        } elseif ($totall >= 100000) { // Thousand (100K+)
                                            echo round($totall / 1000) . 'K';
                                        } elseif ($totall >= 10000) {
                                            echo round($totall / 1000) . 'K';
                                        } else {
                                            echo format_currency($totall);
                                        }
                                        ?>
                    
                    </div>
                    <div class="stat-label">Total Amount</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-stat bg-info">
                <div class="card-body">
                    <div class="stat-number"><?php echo $summary['success_count']; ?></div>
                    <div class="stat-label">Successful / Complete</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-stat bg-warning">
                <div class="card-body">
                    <div class="stat-number"><?php echo $summary['pending_count']; ?></div>
                    <div class="stat-label">Pending / Failed</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Transaction List</h5>
            <span class="text-muted"><?php echo $total_transactions; ?> transactions found</span>
        </div>
        <div class="card-body">
            <?php if (count($transactions) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Ref. No</th>
                                <th>Type</th>
                                <th>Payer</th>
                                <th>Amount</th>
                                <th>Payment Method</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Reference</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $count = 1;
                            foreach ($transactions as $txn): ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td>
                                        <?php if ($txn['loan_id'] != 'N/A'): ?>
                                            <a href="#" data-bs-toggle="modal" data-bs-target="#loanModal<?php echo $txn['loan_id']; ?>">
                                                <?php echo $txn['loan_reference']; ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php
                                                                switch ($txn['txn_type']) {
                                                                    case 'Access Fee':
                                                                        echo 'primary';
                                                                        break;
                                                                    case 'Disbursement':
                                                                        echo 'success';
                                                                        break;
                                                                    case 'Repayment':
                                                                        echo 'info';
                                                                        break;
                                                                    case 'Reversal':
                                                                        echo 'danger';
                                                                        break;
                                                                    default:
                                                                        echo 'secondary';
                                                                }
                                                                ?>"><?php echo $txn['txn_type']; ?></span>
                                    </td>
                                    <td>
                                        <?php echo $txn['payer_name'] ? htmlspecialchars($txn['payer_name']) : '<span class="text-muted">System</span>'; ?>
                                        <br><small class="text-muted"><?php echo $txn['payer_type']; ?></small>
                                    </td>
                                    <td><?php
                                        $total = $txn['amount'];
                                        if ($total >= 1000000000) { // Billion
                                            echo round($total / 1000000000, 1) . 'B';
                                        } elseif ($total >= 1000000) { // Million
                                            echo round($total / 1000000, 1) . 'M';
                                        } elseif ($total >= 100000) { // Thousand (100K+)
                                            echo round($total / 1000) . 'K';
                                        } elseif ($total >= 10000) {
                                            echo round($total / 1000) . 'K';
                                        } else {
                                            echo format_currency($total);
                                        }
                                        ?>

                                    </td>
                                    <td><?php echo $txn['payment_method'] ?: '<span class="text-muted">N/A</span>'; ?></td>
                                    <td>
                                        <?php if ($txn['status'] == 'Success'): ?>
                                            <span class="badge bg-success">Success</span>
                                        <?php elseif ($txn['status'] == 'Failed'): ?>
                                            <span class="badge bg-danger">Failed</span>
                                        <?php elseif ($txn['status'] == 'Completed'): ?>
                                            <span class="badge bg-success">Completed</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y H:i', strtotime($txn['txn_date'])); ?></td>
                                    <td>
                                        <small class="text-muted"><?php echo $txn['reference_no'] ?: 'N/A'; ?></small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Transaction pagination">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a>
                            </li>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-exchange-alt fa-4x text-muted mb-3"></i>
                    <h5>No transactions found</h5>
                    <p class="text-muted">There are no transactions matching your filters.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Loan Detail Modals -->
<?php foreach ($transactions as $txn): ?>
    <?php if ($txn['loan_id'] != 'N/A'): ?>
        <div class="modal fade" id="loanModal<?php echo $txn['loan_id']; ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Loan Details #<?php echo $txn['loan_id']; ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <?php
                        $loan_query = "SELECT l.*, p.full_name as parent_name, p.phone_number, s.school_name, st.student_name, st.class, st.admission_number
                             FROM Loans l
                             JOIN Parents p ON l.parent_id = p.parent_id
                             JOIN Schools s ON l.school_id = s.school_id
                             JOIN Students st ON l.student_id = st.student_id
                             WHERE l.loan_id = :loan_id";
                        $loan_stmt = $pdo->prepare($loan_query);
                        $loan_stmt->bindParam(':loan_id', $txn['loan_id']);
                        $loan_stmt->execute();
                        $loan = $loan_stmt->fetch(PDO::FETCH_ASSOC);

                        if ($loan):
                        ?>
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Parent Information</h6>
                                    <p><strong>Name:</strong> <?php echo htmlspecialchars($loan['parent_name']); ?></p>
                                    <p><strong>Phone:</strong> <?php echo format_phone($loan['phone_number']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Student Information</h6>
                                    <p><strong>Name:</strong> <?php echo htmlspecialchars($loan['student_name']); ?></p>
                                    <p><strong>Class:</strong> <?php echo htmlspecialchars($loan['class']); ?></p>
                                    <p><strong>Admission No:</strong> <?php echo htmlspecialchars($loan['admission_number']); ?></p>
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <h6>Loan Details</h6>
                                    <p><strong>Amount Requested:</strong> <?php echo format_currency($loan['amount_requested']); ?></p>
                                    <p><strong>Amount Approved:</strong> <?php echo format_currency($loan['amount_approved']); ?></p>
                                    <p><strong>Status:</strong> <?php echo get_loan_status_badge($loan['status']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Dates</h6>
                                    <p><strong>Application Date:</strong> <?php echo date('M j, Y', strtotime($loan['created_at'])); ?></p>
                                    <?php if ($loan['disbursed_date']): ?>
                                        <p><strong>Disbursed Date:</strong> <?php echo date('M j, Y', strtotime($loan['disbursed_date'])); ?></p>
                                    <?php endif; ?>
                                    <?php if ($loan['due_date']): ?>
                                        <p><strong>Due Date:</strong> <?php echo date('M j, Y', strtotime($loan['due_date'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                <p>Loan details not found.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<?php include '../../includes/footer.php'; ?>