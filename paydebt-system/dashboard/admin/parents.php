<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is an admin
require_login();
require_role('admin');

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $actor_type = 'admin';
    $actor_id = $_SESSION['user_id']; // assuming user_id is stored in session

    if (isset($_POST['add_parent'])) {
        $full_name = $_POST['full_name'];
        $phone_number = $_POST['phone_number'];
        $email = $_POST['email'];
        $national_id = $_POST['national_id'];
        $password = $_POST['password'];
        
        if (empty($full_name) || empty($phone_number) || empty($national_id) || empty($password)) {
            $error = "Required fields: Full Name, Phone Number, National ID, and Password.";
            logActivity($pdo, "add_parent", "Failed to add parent (missing fields)", $actor_type, $actor_id, "Parent", null, "failed");
        } else {
            try {
                // Check phone number
                $check_query = "SELECT * FROM Parents WHERE phone_number = :phone_number";
                $check_stmt = $pdo->prepare($check_query);
                $check_stmt->bindParam(':phone_number', $phone_number);
                $check_stmt->execute();
                
                if ($check_stmt->rowCount() > 0) {
                    $error = "A parent with this phone number already exists.";
                    logActivity($pdo, "add_parent", "Failed: Duplicate phone number ($phone_number)", $actor_type, $actor_id, "Parent", null, "failed");
                } else {
                    // Check national ID
                    $check_query = "SELECT * FROM Parents WHERE national_id = :national_id";
                    $check_stmt = $pdo->prepare($check_query);
                    $check_stmt->bindParam(':national_id', $national_id);
                    $check_stmt->execute();
                    
                    if ($check_stmt->rowCount() > 0) {
                        $error = "A parent with this National ID already exists.";
                        logActivity($pdo, "add_parent", "Failed: Duplicate National ID ($national_id)", $actor_type, $actor_id, "Parent", null, "failed");
                    } else {
                        $password_hash = md5($password);
                        
                        $query = "INSERT INTO Parents (full_name, phone_number, email, national_id, password_hash, created_at) 
                                  VALUES (:full_name, :phone_number, :email, :national_id, :password_hash, NOW())";
                        $stmt = $pdo->prepare($query);
                        $stmt->bindParam(':full_name', $full_name);
                        $stmt->bindParam(':phone_number', $phone_number);
                        $stmt->bindParam(':email', $email);
                        $stmt->bindParam(':national_id', $national_id);
                        $stmt->bindParam(':password_hash', $password_hash);
                        $stmt->execute();
                        
                        $new_parent_id = $pdo->lastInsertId();
                        $success = "Parent '$full_name' has been added successfully.";
                        logActivity($pdo, "add_parent", "Added parent '$full_name'", $actor_type, $actor_id, "Parent", $new_parent_id, "success");
                    }
                }
            } catch (PDOException $e) {
                $error = "Error adding parent: " . $e->getMessage();
                logActivity($pdo, "add_parent", "Error: " . $e->getMessage(), $actor_type, $actor_id, "Parent", null, "failed");
            }
        }
    } elseif (isset($_POST['edit_parent'])) {
        $parent_id = $_POST['parent_id'];
        $full_name = $_POST['full_name'];
        $phone_number = $_POST['phone_number'];
        $email = $_POST['email'];
        $national_id = $_POST['national_id'];
        $password = $_POST['password'];
        
        if (empty($full_name) || empty($phone_number) || empty($national_id)) {
            $error = "Full Name, Phone Number, and National ID are required.";
            logActivity($pdo, "edit_parent", "Failed: Missing fields", $actor_type, $actor_id, "Parent", $parent_id, "failed");
        } else {
            try {
                // Duplicate checks
                $check_query = "SELECT * FROM Parents WHERE phone_number = :phone_number AND parent_id != :parent_id";
                $check_stmt = $pdo->prepare($check_query);
                $check_stmt->bindParam(':phone_number', $phone_number);
                $check_stmt->bindParam(':parent_id', $parent_id);
                $check_stmt->execute();
                
                if ($check_stmt->rowCount() > 0) {
                    $error = "Another parent with this phone number already exists.";
                    logActivity($pdo, "edit_parent", "Failed: Duplicate phone number ($phone_number)", $actor_type, $actor_id, "Parent", $parent_id, "failed");
                } else {
                    $check_query = "SELECT * FROM Parents WHERE national_id = :national_id AND parent_id != :parent_id";
                    $check_stmt = $pdo->prepare($check_query);
                    $check_stmt->bindParam(':national_id', $national_id);
                    $check_stmt->bindParam(':parent_id', $parent_id);
                    $check_stmt->execute();
                    
                    if ($check_stmt->rowCount() > 0) {
                        $error = "Another parent with this National ID already exists.";
                        logActivity($pdo, "edit_parent", "Failed: Duplicate National ID ($national_id)", $actor_type, $actor_id, "Parent", $parent_id, "failed");
                    } else {
                        if (!empty($password)) {
                            $password_hash = md5($password);
                            $query = "UPDATE Parents 
                                      SET full_name = :full_name, phone_number = :phone_number, 
                                          email = :email, national_id = :national_id, password_hash = :password_hash 
                                      WHERE parent_id = :parent_id";
                            $stmt = $pdo->prepare($query);
                            $stmt->bindParam(':password_hash', $password_hash);
                        } else {
                            $query = "UPDATE Parents 
                                      SET full_name = :full_name, phone_number = :phone_number, 
                                          email = :email, national_id = :national_id 
                                      WHERE parent_id = :parent_id";
                            $stmt = $pdo->prepare($query);
                        }
                        
                        $stmt->bindParam(':full_name', $full_name);
                        $stmt->bindParam(':phone_number', $phone_number);
                        $stmt->bindParam(':email', $email);
                        $stmt->bindParam(':national_id', $national_id);
                        $stmt->bindParam(':parent_id', $parent_id);
                        $stmt->execute();
                        
                        $success = "Parent '$full_name' has been updated successfully.";
                        logActivity($pdo, "edit_parent", "Updated parent '$full_name'", $actor_type, $actor_id, "Parent", $parent_id, "success");
                    }
                }
            } catch (PDOException $e) {
                $error = "Error updating parent: " . $e->getMessage();
                logActivity($pdo, "edit_parent", "Error: " . $e->getMessage(), $actor_type, $actor_id, "Parent", $parent_id, "failed");
            }
        }
    } elseif (isset($_POST['delete_parent'])) {
        $parent_id = $_POST['parent_id'];
        
        try {
            $query = "SELECT full_name FROM Parents WHERE parent_id = :parent_id";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':parent_id', $parent_id);
            $stmt->execute();
            $parent = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $query = "DELETE FROM Parents WHERE parent_id = :parent_id";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':parent_id', $parent_id);
            $stmt->execute();
            
            $success = "Parent '" . $parent['full_name'] . "' has been deleted successfully.";
            logActivity($pdo, "delete_parent", "Deleted parent '" . $parent['full_name'] . "'", $actor_type, $actor_id, "Parent", $parent_id, "success");
        } catch (PDOException $e) {
            $error = "Error deleting parent: " . $e->getMessage();
            logActivity($pdo, "delete_parent", "Error: " . $e->getMessage(), $actor_type, $actor_id, "Parent", $parent_id, "failed");
        }
    }
}

// Get all parents
$query = "SELECT * FROM Parents ORDER BY created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute();
$parents = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Manage Parents - PayDebt";
include '../../includes/header.php';
?>


<div class="container py-4 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <h2>Manage Parents</h2>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addParentModal">
            <i class="fas fa-user-plus me-2"></i>Add Parent
        </button>
    </div>
    
    <?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Registered Parents</h5>
        </div>
        <div class="card-body">
            <?php if (count($parents) > 0): ?>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Full Name</th>
                            <th>Phone Number</th>
                            <th>Email</th>
                            <th>National ID</th>
                            <th>Registered Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $counti=1; foreach ($parents as $parent): ?>
                        <tr><td><?php echo $counti++; ?></td>
                            <td><?php echo htmlspecialchars($parent['full_name']); ?></td>
                            <td><?php echo format_phone($parent['phone_number']); ?></td>
                            <td><?php echo htmlspecialchars($parent['email']); ?></td>
                            <td><?php echo htmlspecialchars($parent['national_id']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($parent['created_at'])); ?></td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#editParentModal<?php echo $parent['parent_id']; ?>">
                                        Edit
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                            data-bs-toggle="modal" data-bs-target="#deleteParentModal<?php echo $parent['parent_id']; ?>">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-users fa-4x text-muted mb-3"></i>
                <h5>No Parents Registered</h5>
                <p class="text-muted">Get started by adding your first parent.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Parent Modal -->
<div class="modal fade" id="addParentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Parent</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="full_name" name="full_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="phone_number" class="form-label">Phone Number <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">+254</span>
                            <input type="tel" class="form-control" id="phone_number" name="phone_number" 
                                   placeholder="Enter your Phone Number" pattern="[0-9]{9}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email">
                    </div>
                    <div class="mb-3">
                        <label for="national_id" class="form-label">National ID <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="national_id" name="national_id" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="form-text">Must be at least 6 characters long</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_parent" class="btn btn-primary">Add Parent</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit and Delete Modals for each Parent -->
<?php foreach ($parents as $parent): ?>
<!-- Edit Parent Modal -->
<div class="modal fade" id="editParentModal<?php echo $parent['parent_id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Parent</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_full_name<?php echo $parent['parent_id']; ?>" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_full_name<?php echo $parent['parent_id']; ?>" 
                               name="full_name" value="<?php echo htmlspecialchars($parent['full_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_phone_number<?php echo $parent['parent_id']; ?>" class="form-label">Phone Number <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">+254</span>
                            <input type="tel" class="form-control" id="edit_phone_number<?php echo $parent['parent_id']; ?>" 
                                   name="phone_number" value="<?php echo htmlspecialchars($parent['phone_number']); ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_email<?php echo $parent['parent_id']; ?>" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="edit_email<?php echo $parent['parent_id']; ?>" 
                               name="email" value="<?php echo htmlspecialchars($parent['email']); ?>">
                    </div>
                    <div class="mb-3">
                        <label for="edit_national_id<?php echo $parent['parent_id']; ?>" class="form-label">National ID <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_national_id<?php echo $parent['parent_id']; ?>" 
                               name="national_id" value="<?php echo htmlspecialchars($parent['national_id']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_password<?php echo $parent['parent_id']; ?>" class="form-label">New Password</label>
                        <input type="password" class="form-control" id="edit_password<?php echo $parent['parent_id']; ?>" 
                               name="password">
                        <div class="form-text">Leave blank to keep current password</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="parent_id" value="<?php echo $parent['parent_id']; ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_parent" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Parent Modal -->
<div class="modal fade" id="deleteParentModal<?php echo $parent['parent_id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the parent <strong><?php echo htmlspecialchars($parent['full_name']); ?></strong>?</p>
                    <p class="text-danger">This action cannot be undone. All associated data will be removed.</p>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="parent_id" value="<?php echo $parent['parent_id']; ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_parent" class="btn btn-danger">Delete Parent</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include '../../includes/footer.php'; ?>