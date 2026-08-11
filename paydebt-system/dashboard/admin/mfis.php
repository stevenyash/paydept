<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is an admin
require_login();
require_role('admin');

$actor_type = "admin";
$actor_id = $_SESSION['user_id'];

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_mfi'])) {
        $name = $_POST['name'];
        $contact_person = $_POST['contact_person'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $agreement_terms = $_POST['agreement_terms'];
        
        // Validate inputs
        if (empty($name) || empty($contact_person) || empty($email) || empty($phone)) {
            $error = "All fields are required.";
           logActivity($pdo, "add_mfi", "Failed to add MFI (missing fields)", $actor_type, $actor_id, "MicroFinance", null, "failed");
  } else {
            try {
                // Insert new MFI
                $query = "INSERT INTO MicroFinance (name, contact_person, email, phone, agreement_terms, created_at) 
                         VALUES (:name, :contact_person, :email, :phone, :agreement_terms, NOW())";
                $stmt = $pdo->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':contact_person', $contact_person);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':agreement_terms', $agreement_terms);
                $stmt->execute();
                
                $success = "MFI '$name' has been added successfully.";
                 logActivity($pdo, "add_mfi", "Added MFI '$name'", $actor_type, $actor_id, "MicroFinance", $pdo->lastInsertId(), "success");
            } catch (PDOException $e) {
                $error = "Error adding MFI: " . $e->getMessage();
                logActivity($pdo, "add_mfi", "Error adding MFI: " . $e->getMessage(), $actor_type, $actor_id, "MicroFinance", null, "error");

            }
        }
    } elseif (isset($_POST['edit_mfi'])) {
        $mfi_id = $_POST['mfi_id'];
        $name = $_POST['name'];
        $contact_person = $_POST['contact_person'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $agreement_terms = $_POST['agreement_terms'];
        
        // Validate inputs
        if (empty($name) || empty($contact_person) || empty($email) || empty($phone)) {
            $error = "All fields are required.";
            logActivity($pdo, "edit_mfi", "Failed to edit MFI (missing fields)", $actor_type, $actor_id, "MicroFinance", null, "failed");

        } else {
            try {
                // Update MFI
                $query = "UPDATE MicroFinance 
                         SET name = :name, contact_person = :contact_person, 
                             email = :email, phone = :phone, agreement_terms = :agreement_terms 
                         WHERE mfi_id = :mfi_id";
                $stmt = $pdo->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':contact_person', $contact_person);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':agreement_terms', $agreement_terms);
                $stmt->bindParam(':mfi_id', $mfi_id);
                $stmt->execute();
                
                $success = "MFI '$name' has been updated successfully.";
                logActivity($pdo, "edit_mfi", "Updated MFI '$name' (ID: $mfi_id)", $actor_type, $actor_id, "MicroFinance", $mfi_id, "success");

            } catch (PDOException $e) {
                $error = "Error updating MFI: " . $e->getMessage();
                logActivity($pdo, "edit_mfi", "Error updating MFI ID $mfi_id: " . $e->getMessage(), $actor_type, $actor_id, "MicroFinance", $mfi_id, "error");

            }
        }
    } elseif (isset($_POST['delete_mfi'])) {
        $mfi_id = $_POST['mfi_id'];
        
        try {
            // Get MFI name for message
            $query = "SELECT name FROM MicroFinance WHERE mfi_id = :mfi_id";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':mfi_id', $mfi_id);
            $stmt->execute();
            $mfi = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Delete MFI (in a real system, you might want to soft delete)
            $query = "DELETE FROM MicroFinance WHERE mfi_id = :mfi_id";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':mfi_id', $mfi_id);
            $stmt->execute();
            
            $success = "MFI '" . $mfi['name'] . "' has been deleted successfully.";
            logActivity($pdo, "delete_mfi", "Deleted MFI '" . $mfi['name'] . "' (ID: $mfi_id)", $actor_type, $actor_id, "MicroFinance", $mfi_id, "success");

        } catch (PDOException $e) {
            $error = "Error deleting MFI: " . $e->getMessage();
            logActivity($pdo, "delete_mfi", "Error deleting MFI ID $mfi_id: " . $e->getMessage(), $actor_type, $actor_id, "MicroFinance", $mfi_id, "error");

        }
    }
}

// Get all MFIs
$query = "SELECT * FROM MicroFinance ORDER BY name";
$stmt = $pdo->prepare($query);
$stmt->execute();
$mfis = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Manage MFIs - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <h2>Manage Micro-Finance Institutions</h2>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMfiModal">
            <i class="fas fa-plus me-2"></i>Add MFI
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
            <h5 class="mb-0">Registered MFIs</h5>
        </div>
        <div class="card-body">
            <?php if (count($mfis) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>MFI Name</th>
                            <th>Contact Person</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Registered Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $count=1; foreach ($mfis as $mfi): ?>
                        <tr>
                            <td><?php echo $count ++; ?></td>
                            <td><?php echo htmlspecialchars($mfi['name']); ?></td>
                            <td><?php echo htmlspecialchars($mfi['contact_person']); ?></td>
                            <td><?php echo htmlspecialchars($mfi['email']); ?></td>
                            <td><?php echo format_phone($mfi['phone']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($mfi['created_at'])); ?></td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#editMfiModal<?php echo $mfi['mfi_id']; ?>">
                                        Edit
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                            data-bs-toggle="modal" data-bs-target="#deleteMfiModal<?php echo $mfi['mfi_id']; ?>">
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
                <i class="fas fa-university fa-4x text-muted mb-3"></i>
                <h5>No MFIs Registered</h5>
                <p class="text-muted">Get started by adding your first MFI partner.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add MFI Modal -->
<div class="modal fade" id="addMfiModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New MFI</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">MFI Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="contact_person" class="form-label">Contact Person</label>
                        <input type="text" class="form-control" id="contact_person" name="contact_person" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <div class="input-group">
                            <span class="input-group-text">+254</span>
                            <input type="tel" class="form-control" id="phone" name="phone" placeholder="700123456" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="agreement_terms" class="form-label">Agreement Terms</label>
                        <textarea class="form-control" id="agreement_terms" name="agreement_terms" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_mfi" class="btn btn-primary">Add MFI</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit and Delete Modals for each MFI -->
<?php foreach ($mfis as $mfi): ?>
<!-- Edit MFI Modal -->
<div class="modal fade" id="editMfiModal<?php echo $mfi['mfi_id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit MFI</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_name<?php echo $mfi['mfi_id']; ?>" class="form-label">MFI Name</label>
                        <input type="text" class="form-control" id="edit_name<?php echo $mfi['mfi_id']; ?>" 
                               name="name" value="<?php echo htmlspecialchars($mfi['name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_contact_person<?php echo $mfi['mfi_id']; ?>" class="form-label">Contact Person</label>
                        <input type="text" class="form-control" id="edit_contact_person<?php echo $mfi['mfi_id']; ?>" 
                               name="contact_person" value="<?php echo htmlspecialchars($mfi['contact_person']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_email<?php echo $mfi['mfi_id']; ?>" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="edit_email<?php echo $mfi['mfi_id']; ?>" 
                               name="email" value="<?php echo htmlspecialchars($mfi['email']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_phone<?php echo $mfi['mfi_id']; ?>" class="form-label">Phone Number</label>
                        <div class="input-group">
                            <span class="input-group-text">+254</span>
                            <input type="tel" class="form-control" id="edit_phone<?php echo $mfi['mfi_id']; ?>" 
                                   name="phone" value="<?php echo substr($mfi['phone'], -9); ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_agreement_terms<?php echo $mfi['mfi_id']; ?>" class="form-label">Agreement Terms</label>
                        <textarea class="form-control" id="edit_agreement_terms<?php echo $mfi['mfi_id']; ?>" 
                                  name="agreement_terms" rows="3"><?php echo htmlspecialchars($mfi['agreement_terms']); ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="mfi_id" value="<?php echo $mfi['mfi_id']; ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_mfi" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete MFI Modal -->
<div class="modal fade" id="deleteMfiModal<?php echo $mfi['mfi_id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the MFI <strong><?php echo htmlspecialchars($mfi['name']); ?></strong>?</p>
                    <p class="text-danger">This action cannot be undone. All associated data will be removed.</p>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="mfi_id" value="<?php echo $mfi['mfi_id']; ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_mfi" class="btn btn-danger">Delete MFI</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include '../../includes/footer.php'; ?>