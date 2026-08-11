<?php
session_start();
require_once '../../config/database.php';

// Check if user is logged in and is a parent
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../../login.php");
    exit();
}

// Get parent ID from session
$parent_id = $_SESSION['user_id'];

// Fetch parent details
$parent_query = "SELECT * FROM Parents WHERE parent_id = :parent_id";
$parent_stmt = $pdo->prepare($parent_query);
$parent_stmt->bindParam(':parent_id', $parent_id);
$parent_stmt->execute();
$parent = $parent_stmt->fetch(PDO::FETCH_ASSOC);

// Fetch students for this parent
$students_query = "
    SELECT s.*, sc.school_name, sc.contact_person, sc.phone_number as school_phone
    FROM Students s 
    JOIN Schools sc ON s.school_id = sc.school_id 
    WHERE s.parent_id = :parent_id 
    ORDER BY s.student_name
";
$students_stmt = $pdo->prepare($students_query);
$students_stmt->bindParam(':parent_id', $parent_id);
$students_stmt->execute();
$students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "My Students - PayDebt";
include '../../includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .dashboard-card {
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            margin-bottom: 20px;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        .btn-primary {
            background-color: #1F3A44;
            border-color: #1F3A44;
        }
        .btn-primary:hover {
            background-color: #0f222b;
            border-color: #0f222b;
        }
        .header {
            
            padding: 20px 0;
            margin-bottom: 30px;
        }
        .student-card {
            border-left: 4px solid #1F3A44;
        }
        .school-badge {
            background-color: #e9f7fe;
            color: #1F3A44;
            font-weight: 500;
        }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 5rem;
            margin-bottom: 20px;
            color: #dee2e6;
        }
        .action-buttons .btn {
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header mt-5">
        <div class="container mt-3 rounded">
            <div class="row align-items-center ">
                <div class="col-md-6">
                    <h1><i class="fas fa-user-graduate me-2"></i>My Students</h1>
                    <p class="lead">Welcome back, <?php echo htmlspecialchars($parent['full_name']); ?></p>
                </div>
                <div class="col-md-6 text-end">
                    <div class="btn-group">
                        <a href="index.php" class="btn btn-outline-dark"><i class="fas fa-arrow-left me-1"></i> Back to Dashboard</a>
                        <a class="btn btn-primary" href="index.php?openModal=addStudentModal">
   <i class="fas fa-plus-circle me-1"></i> Add Student
</a>

                    </div>
                </div>
            </div>
            <hr class="divider">
        </div>
    </div>

    <div class="container">
        <!-- Stats Overview -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card dashboard-card">
                    <div class="card-body text-center">
                        <h3 class="card-title"><?php echo count($students); ?></h3>
                        <p class="card-text">Total Students</p>
                        <i class="fas fa-user-graduate fa-2x text-primary"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card dashboard-card">
                    <div class="card-body text-center">
                        <h3 class="card-title">
                            <?php 
                            $schools = array_unique(array_column($students, 'school_id'));
                            echo count($schools); 
                            ?>
                        </h3>
                        <p class="card-text">Schools</p>
                        <i class="fas fa-school fa-2x text-success"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card dashboard-card">
                    <div class="card-body text-center">
                        <h3 class="card-title">
                            <?php
                            $classes = array();
                            foreach ($students as $student) {
                                if (!in_array($student['class'], $classes)) {
                                    $classes[] = $student['class'];
                                }
                            }
                            echo count($classes);
                            ?>
                        </h3>
                        <p class="card-text">Different Classes</p>
                        <i class="fas fa-chalkboard fa-2x text-info"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card dashboard-card">
                    <div class="card-body text-center">
                        <h3 class="card-title">-</h3>
                        <p class="card-text">Active Loans</p>
                        <i class="fas fa-money-bill-wave fa-2x text-warning"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Students List -->
        <div class="card dashboard-card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-list me-2"></i>Student List
                    <span class="badge bg-primary rounded-pill ms-2"><?php echo count($students); ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (count($students) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>Admission Number</th>
                                    <th>Class</th>
                                    <th>School</th>
                                    <th>School Contact</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): ?>
                                <tr>
                                    <td>
                                        <i class="fas fa-user-graduate me-2 text-primary"></i>
                                        <strong><?php echo htmlspecialchars($student['student_name']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($student['admission_number']); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark"><?php echo htmlspecialchars($student['class']); ?></span>
                                    </td>
                                    <td>
                                        <span class="school-badge badge"><?php echo htmlspecialchars($student['school_name']); ?></span>
                                    </td>
                                    <td>
                                        <small>
                                            <i class="fas fa-phone me-1 text-muted"></i>
                                            <?php echo htmlspecialchars($student['school_phone']); ?>
                                            <br>
                                            <i class="fas fa-user me-1 text-muted"></i>
                                            <?php echo htmlspecialchars($student['contact_person']); ?>
                                        </small>
                                    </td>
                                     <td>
                <?php 
                    if ($student['school_approved'] == 'approved') {
                        echo "<span class='badge bg-success'>Approved</span>";
                    } elseif ($student['school_approved'] == 'rejected') {
                        echo "<span class='badge bg-danger'>Rejected</span>";
                    } else {
                        echo "<span class='badge bg-warning text-dark'>Pending</span>";
                    }
                ?>
            </td>
                                    <td class="action-buttons">
                                        <button class="btn btn-sm btn-outline-primary" title="Edit Student" data-bs-toggle="modal" data-bs-target="#editStudentModal" 
                                                data-id="<?php echo $student['student_id']; ?>"
                                                data-name="<?php echo htmlspecialchars($student['student_name']); ?>"
                                                data-class="<?php echo htmlspecialchars($student['class']); ?>"
                                                data-admission="<?php echo htmlspecialchars($student['admission_number']); ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" title="Remove Student" onclick="confirmDelete(<?php echo $student['student_id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-user-graduate"></i>
                        <h4>No Students Added Yet</h4>
                        <p>You haven't added any students to your account. Add your first student to apply for school fee financing.</p>
                        <a href="add_student.php" class="btn btn-primary mt-3">
                            <i class="fas fa-plus-circle me-1"></i> Add Your First Student
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Edit Student Modal -->
    <div class="modal fade" id="editStudentModal" tabindex="-1" aria-labelledby="editStudentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editStudentModalLabel"><i class="fas fa-edit me-2"></i>Edit Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editStudentForm" action="edit_student.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" id="edit_student_id" name="student_id">
                        <div class="mb-3">
                            <label for="edit_student_name" class="form-label">Student Full Name</label>
                            <input type="text" class="form-control" id="edit_student_name" name="student_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_class" class="form-label">Class/Grade</label>
                            <input type="text" class="form-control" id="edit_class" name="class" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_admission_number" class="form-label">Admission Number</label>
                            <input type="text" class="form-control" id="edit_admission_number" name="admission_number" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Edit Student Modal
        var editStudentModal = document.getElementById('editStudentModal');
        editStudentModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var studentId = button.getAttribute('data-id');
            var studentName = button.getAttribute('data-name');
            var studentClass = button.getAttribute('data-class');
            var admissionNumber = button.getAttribute('data-admission');
            
            var modal = this;
            modal.querySelector('#edit_student_id').value = studentId;
            modal.querySelector('#edit_student_name').value = studentName;
            modal.querySelector('#edit_class').value = studentClass;
            modal.querySelector('#edit_admission_number').value = admissionNumber;
        });

        // Confirm delete function
        function confirmDelete(studentId) {
            if (confirm('Are you sure you want to remove this student? This action cannot be undone.')) {
                window.location.href = 'delete_student.php?id=' + studentId;
            }
        }

        // Form validation
        document.getElementById('editStudentForm').addEventListener('submit', function(event) {
            const admissionNumber = document.getElementById('edit_admission_number').value;
            
            if (!admissionNumber.trim()) {
                event.preventDefault();
                alert('Please enter a valid admission number.');
                return false;
            }
            
            return true;
        });
        // Function to initiate payment
async function initiatePayment(phone, amount, loanId, type) {
    try {
        const response = await fetch('/mpesa/initiate.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                phone: phone,
                amount: amount,
                loan_id: loanId,
                type: type
            })
        });

        const data = await response.json();
        
        if (data.success) {
            // Show success message to user
            alert(data.data.customer_message);
            
            // Start polling for payment confirmation
            pollPaymentStatus(data.data.checkout_request_id, data.data.redirect_url);
        } else {
            alert('Error: ' + data.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred while initiating payment');
    }
}

// Function to poll payment status
function pollPaymentStatus(checkoutRequestId, redirectUrl) {
    let attempts = 0;
    const maxAttempts = 30; // Check for 5 minutes (30 attempts × 10 seconds)
    
    const pollInterval = setInterval(async () => {
        attempts++;
        
        if (attempts > maxAttempts) {
            clearInterval(pollInterval);
            alert('Payment confirmation timeout. Please check your M-Pesa messages.');
            return;
        }
        
        try {
            const response = await fetch('/mpesa/check-payment-status.php?checkout_request_id=' + checkoutRequestId);
            const data = await response.json();
            
            if (data.status === 'Completed') {
                clearInterval(pollInterval);
                alert('Payment successful! Redirecting to application form...');
                window.location.href = redirectUrl;
            } else if (data.status === 'Failed') {
                clearInterval(pollInterval);
                alert('Payment failed: ' + data.message);
            }
            // If still pending, continue polling
        } catch (error) {
            console.error('Error checking payment status:', error);
        }
    }, 10000); // Check every 10 seconds
}

// Example usage
// initiatePayment('254712345678', 50, '12345', 'access_fee');
    </script>
</body>
</html>

<?php include '../../includes/footer.php'; ?>