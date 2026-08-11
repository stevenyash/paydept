<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is admin
require_login();
require_role('admin');


// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_admin'])) {
        // Add new admin
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone_number = trim($_POST['phone_number']);
        $role = $_POST['role'];
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        $errors = [];
        
        // Validation
        if (empty($full_name)) $errors[] = "Full name is required.";
        if (empty($email)) $errors[] = "Email is required.";
        if (empty($phone_number)) $errors[] = "Phone number is required.";
        if (empty($password)) $errors[] = "Password is required.";
        if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
        if ($password !== $confirm_password) $errors[] = "Passwords do not match.";
        
        // Check if email already exists
        $check_email = $pdo->prepare("SELECT * FROM Admins WHERE email = ?");
        $check_email->execute([$email]);
        if ($check_email->rowCount() > 0) {
            $errors[] = "An admin with this email already exists.";
        }
        
        if (empty($errors)) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO Admins (full_name, email, phone_number, role, password_hash) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$full_name, $email, $phone_number, $role, $password_hash])) {
                $_SESSION['success'] = "Admin added successfully!";
                logActivity($pdo, "admin_management", "Added new admin: $full_name ($role)", 'super_admin', $_SESSION['user_id'], 'Admin', null, "success");
            } else {
                $errors[] = "Failed to add admin. Please try again.";
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
        }
        header("Location: admins.php");
        exit();
        
    } elseif (isset($_POST['edit_admin'])) {
        // Edit admin
        $admin_id = $_POST['admin_id'];
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone_number = trim($_POST['phone_number']);
        $role = $_POST['role'];
        
        $errors = [];
        
        // Validation
        if (empty($full_name)) $errors[] = "Full name is required.";
        if (empty($email)) $errors[] = "Email is required.";
        if (empty($phone_number)) $errors[] = "Phone number is required.";
        
        // Check if email already exists (excluding current admin)
        $check_email = $pdo->prepare("SELECT * FROM Admins WHERE email = ? AND admin_id != ?");
        $check_email->execute([$email, $admin_id]);
        if ($check_email->rowCount() > 0) {
            $errors[] = "An admin with this email already exists.";
        }
        
        if (empty($errors)) {
            $stmt = $pdo->prepare("UPDATE Admins SET full_name = ?, email = ?, phone_number = ?, role = ? WHERE admin_id = ?");
            if ($stmt->execute([$full_name, $email, $phone_number, $role, $admin_id])) {
                $_SESSION['success'] = "Admin updated successfully!";
                logActivity($pdo, "admin_management", "Updated admin: $full_name ($role)", 'super_admin', $_SESSION['user_id'], 'Admin', $admin_id, "success");
            } else {
                $errors[] = "Failed to update admin. Please try again.";
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
        }
        header("Location: admins.php");
        exit();
        
    } elseif (isset($_POST['delete_admin'])) {
        // Delete admin
        $admin_id = $_POST['admin_id'];
        
        // Prevent deleting own account
        if ($admin_id == $_SESSION['user_id']) {
            $_SESSION['errors'] = ["You cannot delete your own account."];
        } else {
            // Get admin info for logging
            $admin_info = $pdo->prepare("SELECT full_name, role FROM Admins WHERE admin_id = ?");
            $admin_info->execute([$admin_id]);
            $admin = $admin_info->fetch();
            
            $stmt = $pdo->prepare("DELETE FROM Admins WHERE admin_id = ?");
            if ($stmt->execute([$admin_id])) {
                $_SESSION['success'] = "Admin deleted successfully!";
                logActivity($pdo, "admin_management", "Deleted admin: {$admin['full_name']} ({$admin['role']})", 'super_admin', $_SESSION['user_id'], 'Admin', $admin_id, "success");
            } else {
                $_SESSION['errors'] = ["Failed to delete admin. Please try again."];
            }
        }
        header("Location: admins.php");
        exit();
        
    } elseif (isset($_POST['reset_password'])) {
        // Reset admin password
        $admin_id = $_POST['admin_id'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        $errors = [];
        
        if (empty($new_password)) $errors[] = "New password is required.";
        if (strlen($new_password) < 6) $errors[] = "Password must be at least 6 characters.";
        if ($new_password !== $confirm_password) $errors[] = "Passwords do not match.";
        
        if (empty($errors)) {
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE Admins SET password_hash = ? WHERE admin_id = ?");
            if ($stmt->execute([$password_hash, $admin_id])) {
                $_SESSION['success'] = "Password reset successfully!";
                
                // Get admin info for logging
                $admin_info = $pdo->prepare("SELECT full_name FROM Admins WHERE admin_id = ?");
                $admin_info->execute([$admin_id]);
                $admin = $admin_info->fetch();
                
                logActivity($pdo, "admin_management", "Reset password for admin: {$admin['full_name']}", 'super_admin', $_SESSION['user_id'], 'Admin', $admin_id, "success");
            } else {
                $errors[] = "Failed to reset password. Please try again.";
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
        }
        header("Location: admins.php");
        exit();
    }
}

// Get all admins with proper error handling
try {
    $admins = $pdo->query("SELECT * FROM Admins ORDER BY created_at DESC")->fetchAll();
    
    // Debug: Check what data we're getting
    error_log("Admins data: " . print_r($admins, true));
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $admins = [];
}

// Get admin count by role
try {
    $role_stats = $pdo->query("SELECT role, COUNT(*) as count FROM Admins GROUP BY role")->fetchAll();
} catch (PDOException $e) {
    error_log("Role stats error: " . $e->getMessage());
    $role_stats = [];
}


$page_title = "Manage Admins - PayDebt";
include '../../includes/header.php';
?>

<div class="container-fluid col-md-9 py-4 mt-5">
    <div class="row mt-3">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6>Manage Administrators</h6>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAdminModal">
                            <i class="fas fa-plus me-1"></i> Add New Admin
                        </button>
                    </div>
                </div>
                <div class="card-body px-0 pt-0 pb-2">
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show mx-4" role="alert">
                            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['errors'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show mx-4" role="alert">
                            <ul class="mb-0">
                                <?php foreach ($_SESSION['errors'] as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php unset($_SESSION['errors']); ?>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="row mx-4 mb-4">
                        <?php 
                        $roles = ['Super Admin' => 0, 'Finance' => 0, 'Support' => 0];
                        foreach ($role_stats as $stat) {
                            $roles[$stat['role']] = $stat['count'];
                        }
                        ?>
                        
                        <div class="col-xl-3 col-sm-6 mb-4">
                            <div class="card">
                                <div class="card-body p-3">
                                    <div class="row">
                                        <div class="col-8">
                                            <div class="numbers">
                                                <p class="text-sm mb-0 font-weight-bold">Super Admins</p>
                                                <h5 class="font-weight-bolder mb-0"><?php echo $roles['Super Admin']; ?></h5>
                                            </div>
                                        </div>
                                        <div class="col-4 text-end">
                                            <div class="icon icon-shape bg-gradient-danger shadow text-center border-radius-md">
                                                <i class="fas fa-crown text-lg opacity-10"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-sm-6 mb-4">
                            <div class="card">
                                <div class="card-body p-3">
                                    <div class="row">
                                        <div class="col-8">
                                            <div class="numbers">
                                                <p class="text-sm mb-0 font-weight-bold">Finance Admins</p>
                                                <h5 class="font-weight-bolder mb-0"><?php echo $roles['Finance']; ?></h5>
                                            </div>
                                        </div>
                                        <div class="col-4 text-end">
                                            <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                                <i class="fas fa-money-bill-wave text-lg opacity-10"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-sm-6 mb-4">
                            <div class="card">
                                <div class="card-body p-3">
                                    <div class="row">
                                        <div class="col-8">
                                            <div class="numbers">
                                                <p class="text-sm mb-0 font-weight-bold">Support Staff</p>
                                                <h5 class="font-weight-bolder mb-0"><?php echo $roles['Support']; ?></h5>
                                            </div>
                                        </div>
                                        <div class="col-4 text-end">
                                            <div class="icon icon-shape bg-gradient-info shadow text-center border-radius-md">
                                                <i class="fas fa-headset text-lg opacity-10"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-sm-6 mb-4">
                            <div class="card">
                                <div class="card-body p-3">
                                    <div class="row">
                                        <div class="col-8">
                                            <div class="numbers">
                                                <p class="text-sm mb-0 font-weight-bold">Total Admins</p>
                                                <h5 class="font-weight-bolder mb-0"><?php echo count($admins); ?></h5>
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
                    </div>

                    <div class="table-responsive p-0">
                        <table class="table align-items-center mb-0" id="adminsTable">
                            <thead>
                                <tr><th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">No.</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Admin</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Role</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Contact</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Created</th>
                                    <th class="text-secondary opacity-7">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($admins)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            <div class="text-muted">No administrators found.</div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php  $count =1; foreach ($admins as $admin): ?>
                                    <tr><td><?php echo $count++;?></td>
                                        <td>
                                            <div class="d-flex px-2 py-1">
                                                <div>
                                                    <i class="fas fa-user-circle fa-2x text-primary"></i>
                                                </div>
                                                <div class="d-flex flex-column justify-content-center ms-4">
                                                    <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($admin['full_name']); ?></h6>
                                                    <p class="text-xs text-secondary mb-0"><?php echo htmlspecialchars($admin['email']); ?></p>
                                                </div>
                                            </div>
                                        </td>
                                       <td>
    <?php echo get_admin_role_badge($admin['role']); ?>
</td>
                                        <td>
                                            <p class="text-xs font-weight-bold mb-0">
                                                <?php echo !empty($admin['phone_number']) ? htmlspecialchars($admin['phone_number']) : 'N/A'; ?>
                                            </p>
                                        </td>
                                        <td>
                                            <span class="text-secondary text-xs font-weight-bold">
                                                <?php echo date('M j, Y', strtotime($admin['created_at'])); ?>
                                            </span>
                                        </td>
                                        <td class="align-middle">
                                            <div class="btn-group">
                                                <button class="btn btn-link text-dark px-3 mb-0" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editAdminModal"
                                                        onclick="editAdmin(
                                                            <?php echo $admin['admin_id']; ?>,
                                                            '<?php echo addslashes($admin['full_name']); ?>',
                                                            '<?php echo addslashes($admin['email']); ?>',
                                                            '<?php echo addslashes($admin['phone_number']); ?>',
                                                            '<?php echo addslashes($admin['role']); ?>'
                                                        )">
                                                    <i class="fas fa-edit text-info me-2"></i>Edit
                                                </button>
                                                <button class="btn btn-link text-dark px-3 mb-0" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#resetPasswordModal"
                                                        onclick="resetPassword(<?php echo $admin['admin_id']; ?>, '<?php echo addslashes($admin['full_name']); ?>')">
                                                    <i class="fas fa-key text-warning me-2"></i>Reset Password
                                                </button>
                                                <?php if ($admin['admin_id'] != $_SESSION['user_id']): ?>
                                                <button class="btn btn-link text-danger px-3 mb-0" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#deleteAdminModal"
                                                        onclick="deleteAdmin(<?php echo $admin['admin_id']; ?>, '<?php echo addslashes($admin['full_name']); ?>')">
                                                    <i class="fas fa-trash text-danger me-2"></i>Delete
                                                </button>
                                                <?php endif; ?>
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

<!-- Add Admin Modal -->
<div class="modal fade" id="addAdminModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Administrator</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" class="form-control" name="full_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address *</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number *</label>
                        <input type="tel" class="form-control" name="phone_number" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role *</label>
                        <select class="form-control" name="role" required>
                            <option value="">Select Role</option>
                            <option value="Support">Support</option>
                            <option value="Finance">Finance</option>
                            <option value="Super Admin">Super Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password *</label>
                        <input type="password" class="form-control" name="password" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm Password *</label>
                        <input type="password" class="form-control" name="confirm_password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_admin" class="btn btn-primary">Add Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Admin Modal -->
<div class="modal fade" id="editAdminModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Administrator</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="admin_id" id="edit_admin_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" class="form-control" name="full_name" id="edit_full_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address *</label>
                        <input type="email" class="form-control" name="email" id="edit_email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number *</label>
                        <input type="tel" class="form-control" name="phone_number" id="edit_phone" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role *</label>
                        <select class="form-control" name="role" id="edit_role" required>
                            <option value="">Select Role</option>
                            <option value="Support">Support</option>
                            <option value="Finance">Finance</option>
                            <option value="Super Admin">Super Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_admin" class="btn btn-primary">Update Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reset Password for <span id="reset_admin_name"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="admin_id" id="reset_admin_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">New Password *</label>
                        <input type="password" class="form-control" name="new_password" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password *</label>
                        <input type="password" class="form-control" name="confirm_password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="reset_password" class="btn btn-warning">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Admin Modal -->
<div class="modal fade" id="deleteAdminModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="admin_id" id="delete_admin_id">
                <div class="modal-body">
                    <p>Are you sure you want to delete administrator: <strong id="delete_admin_name"></strong>?</p>
                    <p class="text-danger">This action cannot be undone!</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_admin" class="btn btn-danger">Delete Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editAdmin(adminId, fullName, email, phone, role) {
    console.log('Editing admin:', {adminId, fullName, email, phone, role});
    document.getElementById('edit_admin_id').value = adminId;
    document.getElementById('edit_full_name').value = fullName;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_phone').value = phone;
    document.getElementById('edit_role').value = role;
}

function resetPassword(adminId, fullName) {
    document.getElementById('reset_admin_id').value = adminId;
    document.getElementById('reset_admin_name').textContent = fullName;
}

function deleteAdmin(adminId, fullName) {
    document.getElementById('delete_admin_id').value = adminId;
    document.getElementById('delete_admin_name').textContent = fullName;
}

// Initialize DataTable
$(document).ready(function() {
    $('#adminsTable').DataTable({
        "pageLength": 10,
        "ordering": true,
        "language": {
            "paginate": {
                "previous": "<i class='fas fa-angle-left'></i>",
                "next": "<i class='fas fa-angle-right'></i>"
            }
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>