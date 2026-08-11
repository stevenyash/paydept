<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is a parent
require_login();
require_role('parent');

$parent_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch parent data
$query = "SELECT * FROM Parents WHERE parent_id = :parent_id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':parent_id', $parent_id);
$stmt->execute();
$parent = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$parent) {
    $error = "Parent profile not found.";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $phone_number = trim($_POST['phone_number']);
    $email = trim($_POST['email']);
    $national_id = trim($_POST['national_id']);
    
    // Validate inputs
    if (empty($full_name) || empty($phone_number)) {
        $error = "Full name and phone number are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) && !empty($email)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            // Check if phone number already exists (excluding current parent)
            $phone_check = "SELECT parent_id FROM Parents WHERE phone_number = :phone_number AND parent_id != :parent_id";
            $stmt = $pdo->prepare($phone_check);
            $stmt->bindParam(':phone_number', $phone_number);
            $stmt->bindParam(':parent_id', $parent_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error = "Phone number already exists.";
                 logActivity(
        $pdo,
        "update_profile",
        "Failed to update profile: Phone number $phone_number already exists.",
        "parent",
        $parent_id,
        "Parents",
        $parent_id,
        "failed"
    );
            } else {
                // Check if national ID already exists (excluding current parent)
                if (!empty($national_id)) {
                    $id_check = "SELECT parent_id FROM Parents WHERE national_id = :national_id AND parent_id != :parent_id";
                    $stmt = $pdo->prepare($id_check);
                    $stmt->bindParam(':national_id', $national_id);
                    $stmt->bindParam(':parent_id', $parent_id);
                    $stmt->execute();
                    
                    if ($stmt->rowCount() > 0) {
                        $error = "National ID already exists.";
                         logActivity(
        $pdo,
        "update_profile",
        "Failed to update profile: National ID $national_id already exists.",
        "parent",
        $parent_id,
        "Parents",
        $parent_id,
        "failed"
    );
                    }
                }
                
                if (empty($error)) {
                    // Update parent information
                    $update_query = "UPDATE Parents SET 
                                    full_name = :full_name, 
                                    phone_number = :phone_number, 
                                    email = :email, 
                                    national_id = :national_id 
                                    WHERE parent_id = :parent_id";
                    
                    $stmt = $pdo->prepare($update_query);
                    $stmt->bindParam(':full_name', $full_name);
                    $stmt->bindParam(':phone_number', $phone_number);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':national_id', $national_id);
                    $stmt->bindParam(':parent_id', $parent_id);
                    
                    if ($stmt->execute()) {
                        $success = "Profile updated successfully!";
                        logActivity(
    $pdo,
    "update_profile",
    "Parent profile updated successfully.",
    "parent",
    $parent_id,
    "Parents",
    $parent_id,
    "success"
);

                        // Update session variables
                        $_SESSION['full_name'] = $full_name;
                        $_SESSION['phone_number'] = $phone_number;
                        
                        // Refresh parent data
                        $stmt = $pdo->prepare("SELECT * FROM Parents WHERE parent_id = :parent_id");
                        $stmt->bindParam(':parent_id', $parent_id);
                        $stmt->execute();
                        $parent = $stmt->fetch(PDO::FETCH_ASSOC);
                    } else {
                        logActivity(
    $pdo,
    "update_profile",
    "Failed to update profile.: " . $e->getMessage(),
    "parent",
    $parent_id,
    "Parents",
    $parent_id,
    "failed"
);

                        $error = "Failed to update profile. Please try again.";
                    }
                }
            }
        } catch (PDOException $e) {
            logActivity(
    $pdo,
    "update_profile",
    "Database error while updating profile: " . $e->getMessage(),
    "parent",
    $parent_id,
    "Parents",
    $parent_id,
    "failed"
);

            $error = "Database error: " . $e->getMessage();
        }
    }
}

$page_title = "Parent Settings - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-5 mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header text-white" style="background-color:#1F3A44">
                    <h3 class="card-title mb-0">Parent Settings</h3>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" target="_self">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($parent['full_name'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="phone_number" class="form-label">Phone Number *</label>
                                <div class="input-group">
                                    <span class="input-group-text">+254</span>
                                    <input type="tel" class="form-control" id="phone_number" name="phone_number" 
                                           value="<?php echo htmlspecialchars($parent['phone_number'] ?? ''); ?>" 
                                           placeholder="700123456" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($parent['email'] ?? ''); ?>" 
                                       placeholder="your.email@example.com">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="national_id" class="form-label">National ID</label>
                                <input type="text" class="form-control" id="national_id" name="national_id" 
                                       value="<?php echo htmlspecialchars($parent['national_id'] ?? ''); ?>" 
                                       placeholder="Enter your national ID">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Account Created</label>
                                <p class="form-control-plaintext">
                                    <?php echo date('F j, Y', strtotime($parent['created_at'])); ?>
                                </p>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Parent ID</label>
                                <p class="form-control-plaintext">
                                    <?php echo $parent['parent_id']; ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-outline-primary">Update Profile</button>
                            <a href="index.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Security Section -->
            <div class="card shadow mt-4">
                <div class="card-header text-dark" style="background-color:#C49A3B">
                    <h4 class="card-title mb-0">Security Settings</h4>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-1">Change Password</h5>
                            <p class="mb-0 text-muted">Last changed: <?php echo date('F j, Y'); ?></p>
                        </div>
                        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                            Change Password
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="changePasswordModalLabel">Change Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="passwordForm" action="change_password.php" method="POST" target="_self">
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                        <div class="form-text">Password must be at least 8 characters long.</div>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="passwordForm" class="btn btn-primary">Change Password</button>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

<style>
.card {
    border: none;
    border-radius: 10px;
}

.card-header {
    border-radius: 10px 10px 0 0 !important;
}

.form-control-plaintext {
    padding: 0.375rem 0;
    margin-bottom: 0;
    line-height: 1.5;
    background-color: transparent;
    border: solid transparent;
    border-width: 1px 0;
}
</style>