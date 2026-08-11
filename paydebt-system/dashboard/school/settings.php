<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is a school
require_login();
require_role('school');

$school_id = $_SESSION['user_id'];

// Get school details
$query = "SELECT * FROM Schools WHERE school_id = :school_id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':school_id', $school_id);
$stmt->execute();
$school = $stmt->fetch(PDO::FETCH_ASSOC);

// Get school payment methods
$query = "SELECT * FROM SchoolPaymentMethods WHERE school_id = :school_id ORDER BY is_default DESC, created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':school_id', $school_id);
$stmt->execute();
$payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $school_name = $_POST['school_name'];
        $school_code = $_POST['school_code'];
        $contact_person = $_POST['contact_person'];
        $phone_number = $_POST['phone_number'];
        $email = $_POST['email'] ?? '';
        
        // Validate inputs
        if (empty($school_name) || empty($school_code) || empty($contact_person) || empty($phone_number)) {
            $error = "All required fields must be filled.";
        } else {
            try {
                // Update school profile
                $query = "UPDATE Schools 
                         SET school_name = :school_name, school_code = :school_code, 
                             contact_person = :contact_person, phone_number = :phone_number,
                             email = :email
                         WHERE school_id = :school_id";
                $stmt = $pdo->prepare($query);
                $stmt->bindParam(':school_name', $school_name);
                $stmt->bindParam(':school_code', $school_code);
                $stmt->bindParam(':contact_person', $contact_person);
                $stmt->bindParam(':phone_number', $phone_number);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':school_id', $school_id);
                $stmt->execute();
                
                // Update session data
                $_SESSION['full_name'] = $school_name;
                $_SESSION['phone_number'] = $phone_number;
                logActivity(
    $pdo,
    "update_school_profile",
    "School profile updated for {$school_name} (ID: $school_id)",
    "school",
    $school_id,
    "Schools",
    $school_id,
    "success"
);
                $success = "School profile updated successfully.";
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "A school with that code already exists.";
                    logActivity(
        $pdo,
        "update_school_profile",
        $error,
        "school",
        $school_id,
        "Schools",
        $school_id,
        "error"
    );
                } else {
                    $error = "Error updating profile: " . $e->getMessage();
                }
            }
        }
    } 
    elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate inputs
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $error = "New password must be at least 6 characters.";
        } else {
            // Verify current password
            if (md5($current_password) === $school['password_hash']) {
                try {
                    // Update password
                    $new_password_hash = md5($new_password); // In production, use password_hash()
                    $query = "UPDATE Schools SET password_hash = :password_hash WHERE school_id = :school_id";
                    $stmt = $pdo->prepare($query);
                    $stmt->bindParam(':password_hash', $new_password_hash);
                    $stmt->bindParam(':school_id', $school_id);
                    $stmt->execute();
                    
                    $success = "Password changed successfully.";
                    logActivity(
    $pdo,
    "change_password",
    "Password changed for school ID: $school_id",
    "school",
    $school_id,
    "Schools",
    $school_id,
    "success"
);
                } catch (PDOException $e) {
                    $error = "Error changing password: " . $e->getMessage();
                    logActivity(
    $pdo,
    "change_password",
    "Error changing password: " . $e->getMessage(),
    "school",
    $school_id,
    "Schools",
    $school_id,
    "error"
);

                }
            } else {
                $error = "Current password is incorrect.";
                  logActivity(
        $pdo,
        "change_password",
        $error,
        "school",
        $school_id,
        "Schools",
        $school_id,
        "error"
    );
            }
        }
    }
    elseif (isset($_POST['add_payment_method'])) {
        $method_type = $_POST['method_type'];
        $account_number = $_POST['account_number'];
        $is_default = isset($_POST['is_default']) ? 1 : 0;
        
        // Validate inputs
        if (empty($method_type) || empty($account_number)) {
            $error = "Payment method type and account number are required.";
        } else {
            try {
                // If setting as default, remove default from other methods
                if ($is_default) {
                    $query = "UPDATE SchoolPaymentMethods SET is_default = 0 WHERE school_id = :school_id";
                    $stmt = $pdo->prepare($query);
                    $stmt->bindParam(':school_id', $school_id);
                    $stmt->execute();
                }
                
                // Add new payment method
                $query = "INSERT INTO SchoolPaymentMethods (school_id, method_type, account_number, is_default, created_at) 
                         VALUES (:school_id, :method_type, :account_number, :is_default, NOW())";
                $stmt = $pdo->prepare($query);
                $stmt->bindParam(':school_id', $school_id);
                $stmt->bindParam(':method_type', $method_type);
                $stmt->bindParam(':account_number', $account_number);
                $stmt->bindParam(':is_default', $is_default);
                $stmt->execute();
                
                $success = "Payment method added successfully.";
                logActivity(
    $pdo,
    "add_payment_method",
    "Added payment method '{$method_type}' for school ID: $school_id",
    "school",
    $school_id,
    "SchoolPaymentMethods",
    $pdo->lastInsertId(),
    "success"
);
            } catch (PDOException $e) {
                $error = "Error adding payment method: " . $e->getMessage();
                  logActivity(
        $pdo,
        "add_payment_method",
        $error,
        "school",
        $school_id,
        "SchoolPaymentMethods",
        null,
        "error"
    );
            }
        }
    }
    elseif (isset($_POST['set_default_method'])) {
        $method_id = $_POST['method_id'];
        
        try {
            // Remove default from all methods
            $query = "UPDATE SchoolPaymentMethods SET is_default = 0 WHERE school_id = :school_id";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':school_id', $school_id);
            $stmt->execute();
            
            // Set the selected method as default
            $query = "UPDATE SchoolPaymentMethods SET is_default = 1 WHERE method_id = :method_id AND school_id = :school_id";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':method_id', $method_id);
            $stmt->bindParam(':school_id', $school_id);
            $stmt->execute();
            
            $success = "Default payment method updated successfully.";
            logActivity(
    $pdo,
    "set_default_payment_method",
    "Set method ID $method_id as default for school ID: $school_id",
    "school",
    $school_id,
    "SchoolPaymentMethods",
    $method_id,
    "success"
);
        } catch (PDOException $e) {
            $error = "Error updating default payment method: " . $e->getMessage();
    logActivity(
        $pdo,
        "set_default_payment_method",
        $error,
        "school",
        $school_id,
        "SchoolPaymentMethods",
        $method_id,
        "error"
    );
        }
    }
    elseif (isset($_POST['delete_method'])) {
        $method_id = $_POST['method_id'];
        
        try {
            // Check if this is the default method
            $query = "SELECT is_default FROM SchoolPaymentMethods WHERE method_id = :method_id";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':method_id', $method_id);
            $stmt->execute();
            $method = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($method['is_default']) {
                $error = "Cannot delete the default payment method. Please set another method as default first.";
    logActivity(
        $pdo,
        "delete_payment_method",
        $error,
        "school",
        $school_id,
        "SchoolPaymentMethods",
        $method_id,
        "error"
    );
            } else {
                // Delete the payment method
                $query = "DELETE FROM SchoolPaymentMethods WHERE method_id = :method_id AND school_id = :school_id";
                $stmt = $pdo->prepare($query);
                $stmt->bindParam(':method_id', $method_id);
                $stmt->bindParam(':school_id', $school_id);
                $stmt->execute();
                
                $success = "Payment method deleted successfully.";
                logActivity(
    $pdo,
    "delete_payment_method",
    "Deleted method ID $method_id for school ID: $school_id",
    "school",
    $school_id,
    "SchoolPaymentMethods",
    $method_id,
    "success"
);
            }
        } catch (PDOException $e) {
            $error = "Error deleting payment method: " . $e->getMessage(); logActivity(
        $pdo,
        "delete_payment_method",
        $error,
        "school",
        $school_id,
        "SchoolPaymentMethods",
        $method_id,
        "error"
    );
        }
    }
}

// Refresh school data after updates
$query = "SELECT * FROM Schools WHERE school_id = :school_id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':school_id', $school_id);
$stmt->execute();
$school = $stmt->fetch(PDO::FETCH_ASSOC);

// Refresh payment methods
$query = "SELECT * FROM SchoolPaymentMethods WHERE school_id = :school_id ORDER BY is_default DESC, created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':school_id', $school_id);
$stmt->execute();
$payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "School Settings - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    
    <div class="mt-2">
        <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>School Settings</h2>
        <a href="../school/" class="btn btn-outline-primary">Back to Dashboard</a>
    </div>
    
    <?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">School Profile</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="school_name" class="form-label">School Name</label>
                            <input type="text" class="form-control" id="school_name" name="school_name" 
                                   value="<?php echo htmlspecialchars($school['school_name']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="school_code" class="form-label">School Code</label>
                            <input type="text" class="form-control" id="school_code" name="school_code" 
                                   value="<?php echo htmlspecialchars($school['school_code']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="contact_person" class="form-label">Contact Person</label>
                            <input type="text" class="form-control" id="contact_person" name="contact_person" 
                                   value="<?php echo htmlspecialchars($school['contact_person']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="phone_number" class="form-label">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text">+254</span>
                                <input type="tel" class="form-control" id="phone_number" name="phone_number" 
                                       value="<?php echo htmlspecialchars($school['phone_number']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address (Optional)</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($school['email'] ?? ''); ?>">
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Change Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Payment Methods</h5>
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addPaymentMethodModal">
                        Add Method
                    </button>
                </div>
                <div class="card-body">
                    <?php if (count($payment_methods) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Account Number</th>
                                    <th>Default</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payment_methods as $method): ?>
                                <tr>
                                    <td><?php echo ucfirst($method['method_type']); ?></td>
                                    <td><?php echo htmlspecialchars($method['account_number']); ?></td>
                                    <td>
                                        <?php if ($method['is_default']): ?>
                                        <span class="badge bg-success">Yes</span>
                                        <?php else: ?>
                                        <span class="badge bg-secondary">No</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <?php if (!$method['is_default']): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="method_id" value="<?php echo $method['method_id']; ?>">
                                                <button type="submit" name="set_default_method" class="btn btn-sm btn-outline-primary">Set Default</button>
                                            </form>
                                            <?php endif; ?>
                                            
                                            <?php if (!$method['is_default']): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this payment method?');">
                                                <input type="hidden" name="method_id" value="<?php echo $method['method_id']; ?>">
                                                <button type="submit" name="delete_method" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-credit-card fa-3x text-muted mb-3"></i>
                        <p>No payment methods added yet.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Account Information</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">School ID</label>
                        <p class="form-control-static"><?php echo $school['school_id']; ?></p>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Registration Date</label>
                        <p class="form-control-static"><?php echo date('F j, Y', strtotime($school['created_at'])); ?></p>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Last Login</label>
                        <p class="form-control-static"><?php echo date('F j, Y, g:i a'); ?> (Current)</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Payment Method Modal -->
<div class="modal fade" id="addPaymentMethodModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add Payment Method</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="method_type" class="form-label">Method Type</label>
                        <select class="form-select" id="method_type" name="method_type" required>
                            <option value="">Select Type</option>
                            <option value="Bank">Bank Account</option>
                            <option value="Till">M-Pesa Till</option>
                            <option value="Paybill">M-Pesa Paybill</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="account_number" class="form-label">Account Number</label>
                        <input type="text" class="form-control" id="account_number" name="account_number" required>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="is_default" name="is_default">
                        <label class="form-check-label" for="is_default">Set as default payment method</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_payment_method" class="btn btn-primary">Add Method</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>