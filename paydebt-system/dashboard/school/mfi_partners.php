<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Ensure logged in school
require_login();
require_role('school');

$school_id = $_SESSION['user_id'];

// Fetch all MFIs that have disbursed fees for this school
$query = "
    SELECT DISTINCT m.mfi_id, m.name, m.contact_person, m.email, m.phone, m.address,
           COUNT(l.loan_id) AS total_loans,
           SUM(l.amount_approved) AS total_amount
    FROM Loans l
    JOIN MicroFinance m ON l.mfi_id = m.mfi_id
    WHERE l.school_id = :school_id
      AND l.status IN ('Disbursed','Repayment Active','Cleared')
    GROUP BY m.mfi_id, m.name, m.contact_person, m.email, m.phone, m.address
    ORDER BY total_amount DESC
";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':school_id', $school_id, PDO::PARAM_INT);
$stmt->execute();
$mfis = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Partner MFIs - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Partner MFIs</h2>
        <a href="generate_portfolio_pdf.php" class="btn btn-outline-dark">Generate Reports</a>
    </div>

    <?php if (count($mfis) > 0): ?>
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">MFIs that Paid Fees for Your Students</h5>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>MFI Name</th>
                            <th>Contact Person</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Total Loans</th>
                            <th>Total Amount Paid</th>
                            <th>Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $count=1; foreach ($mfis as $mfi): ?>
                            <tr><td><?php echo $count++;?></td>
                                <td><?php echo htmlspecialchars($mfi['name']); ?></td>
                                <td><?php echo htmlspecialchars($mfi['contact_person']); ?></td>
                                <td><?php echo htmlspecialchars($mfi['email']); ?></td>
                                <td><?php echo format_phone($mfi['phone']); ?></td>
                                <td><?php echo number_format($mfi['total_loans']); ?></td>
                                <td><?php echo format_currency($mfi['total_amount']); ?></td>
                                <td><?php echo htmlspecialchars($mfi['address']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-handshake fa-4x text-muted mb-3"></i>
            <h5>No MFI Payments Yet</h5>
            <p class="text-muted">No microfinance institutions have paid fees for your students so far.</p>
        </div>
    <?php endif; ?>
</div>

<?php include '../../includes/footer.php'; ?>
