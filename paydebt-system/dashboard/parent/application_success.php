<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is a parent
require_login();
require_role('parent');

// Check if application ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$loan_id = $_GET['id'];
$parent_id = $_SESSION['user_id'];

// Get loan details
$query = "SELECT l.*, s.school_name, st.student_name 
          FROM Loans l 
          JOIN Schools s ON l.school_id = s.school_id 
          JOIN Students st ON l.student_id = st.student_id 
          WHERE l.loan_id = :loan_id AND l.parent_id = :parent_id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':loan_id', $loan_id);
$stmt->bindParam(':parent_id', $parent_id);
$stmt->execute();
$loan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$loan) {
    header("Location: index.php");
    exit();
}

$page_title = "Application Submitted - PayDebt";
include '../../includes/header.php';

// Clear success message from session
$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);
?>

<div class="container py-4 mt-5">
    <div class="row justify-content-center mt-3">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-check-circle fa-5x text-success"></i>
                    </div>
                    
                    <h2 class="mb-3">Application Submitted Successfully!</h2>
                    
                    <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Application Details</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Application ID:</strong> #<?php echo $loan['loan_id']; ?></p>
                                    <p><strong>Student:</strong> <?php echo htmlspecialchars($loan['student_name']); ?></p>
                                    <p><strong>School:</strong> <?php echo htmlspecialchars($loan['school_name']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Amount Requested:</strong> <?php echo format_currency($loan['amount_requested']); ?></p>
                                    <p><strong>Status:</strong> <?php echo get_loan_status_badge($loan['status']); ?></p>
                                    <p><strong>Application Date:</strong> <?php echo date('F j, Y', strtotime($loan['created_at'])); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle me-2"></i>What Happens Next?</h5>
                        <ol class="text-start">
                            <li>Your application will be reviewed by our partner micro-finance institutions</li>
                            <li>You will receive an SMS notification once your application is approved or declined</li>
                            <li>If approved, funds will be disbursed directly to the school</li>
                            <li>You will begin repaying the loan in 4 equal monthly installments</li>
                        </ol>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-block">
                        <a href="index.php" class="btn btn-primary me-md-2">Back to Dashboard</a>
                        <a href="apply.php" class="btn btn-outline-primary">Apply for Another Loan</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>