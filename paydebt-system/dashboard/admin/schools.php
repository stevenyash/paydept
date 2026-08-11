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
    if (isset($_POST['add_school'])) {
        $school_name = $_POST['school_name'];
        $school_code = $_POST['school_code'];
        $contact_person = $_POST['contact_person'];
        $phone_number = $_POST['phone_number'];
        
        // Validate inputs
        if (empty($school_name) || empty($school_code) || empty($contact_person) || empty($phone_number)) {
            $error = "All fields are required.";
        } else {
            try {
                // Insert new school
                $query = "INSERT INTO Schools (school_name, school_code, contact_person, phone_number, created_at) 
                         VALUES (:school_name, :school_code, :contact_person, :phone_number, NOW())";
                $stmt = $pdo->prepare($query);
                $stmt->bindParam(':school_name', $school_name);
                $stmt->bindParam(':school_code', $school_code);
                $stmt->bindParam(':contact_person', $contact_person);
                $stmt->bindParam(':phone_number', $phone_number);
                $stmt->execute();
                
                $success = "School '$school_name' has been added successfully.";
logActivity($pdo, "add_school", "Added school: $school_name (Code: $school_code)", "admin", $_SESSION['user_id'], "Schools", $pdo->lastInsertId(), "success");

            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                  $error = "A school with that code already exists.";
logActivity($pdo, "add_school", "Failed to add school (duplicate code: $school_code)", "admin", $_SESSION['user_id'], "Schools", null, "error");

                } else {
                    $error = "Error adding school: " . $e->getMessage();
logActivity($pdo, "add_school", "DB Error adding school: " . $e->getMessage(), "admin", $_SESSION['user_id'], "Schools", null, "error");

                }
            }
        }
    } elseif (isset($_POST['edit_school'])) {
        $school_id = $_POST['school_id'];
        $school_name = $_POST['school_name'];
        $school_code = $_POST['school_code'];
        $contact_person = $_POST['contact_person'];
        $phone_number = $_POST['phone_number'];
        
        // Validate inputs
        if (empty($school_name) || empty($school_code) || empty($contact_person) || empty($phone_number)) {
            $error = "All fields are required.";
        } else {
            try {
                // Update school
                $query = "UPDATE Schools 
                         SET school_name = :school_name, school_code = :school_code, 
                             contact_person = :contact_person, phone_number = :phone_number 
                         WHERE school_id = :school_id";
                $stmt = $pdo->prepare($query);
                $stmt->bindParam(':school_name', $school_name);
                $stmt->bindParam(':school_code', $school_code);
                $stmt->bindParam(':contact_person', $contact_person);
                $stmt->bindParam(':phone_number', $phone_number);
                $stmt->bindParam(':school_id', $school_id);
                $stmt->execute();
                
                $success = "School '$school_name' has been updated successfully.";
                logActivity(
    $pdo,
    "edit_school",
    "Updated school: $school_name (Code: $school_code)",
    "admin",
    $_SESSION['user_id'],
    "Schools",
    $school_id,
    "success"
);

            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "A school with that code already exists.";
                    
                } else {
                    $error = "Error updating school: " . $e->getMessage();
                    logActivity(
    $pdo,
    "edit_school",
    "Error updating school: " . $e->getMessage(),
    "admin",
    $_SESSION['user_id'],
    "Schools",
    $school_id,
    "error"
);

                }
            }
        }
    } elseif (isset($_POST['delete_school'])) {
        $school_id = $_POST['school_id'];
        
        // Check if school has students
$query = "SELECT COUNT(*) FROM Students WHERE school_id = :school_id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':school_id', $school_id);
$stmt->execute();
$studentCount = $stmt->fetchColumn();

if ($studentCount > 0) {
    $error = "You cannot delete this school because it has registered students. Remove or reassign them first.";
    logActivity(
    $pdo,
    "delete_school",
    "Attempted to delete school with active students (ID: $school_id)",
    "admin",
    $_SESSION['user_id'],
    "Schools",
    $school_id,
    "error"
);

} else {
   // Fetch school name for success message
        $query = "SELECT school_name FROM Schools WHERE school_id = :school_id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':school_id', $school_id);
        $stmt->execute();
        $school = $stmt->fetch(PDO::FETCH_ASSOC);

        // Delete school
        $query = "DELETE FROM Schools WHERE school_id = :school_id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':school_id', $school_id);
        $stmt->execute();

        $success = "School '" . $school['school_name'] . "' has been deleted successfully.";
        logActivity(
    $pdo,
    "delete_school",
    "Deleted school: " . $school['school_name'],
    "admin",
    $_SESSION['user_id'],
    "Schools",
    $school_id,
    "success"
);

    }

    }
}

// Get all schools
$query = "SELECT * FROM Schools ORDER BY school_name";
$stmt = $pdo->prepare($query);
$stmt->execute();
$schools = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Manage Schools - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <h2>Manage Schools</h2>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSchoolModal">
            <i class="fas fa-plus me-2"></i>Add School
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
            <h5 class="mb-0">Registered Schools</h5>
        </div>
        <div class="card-body">
            <?php if (count($schools) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>School Name</th>
                            <th>School Code</th>
                            <th>Contact Person</th>
                            <th>Phone Number</th>
                            <th>Registered Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $count=1; foreach ($schools as $school): ?>
                        <tr>
                            <td><?php echo $count++;?></td>
                            <td><?php echo htmlspecialchars($school['school_name']); ?></td>
                            <td><?php echo htmlspecialchars($school['school_code']); ?></td>
                            <td><?php echo htmlspecialchars($school['contact_person']); ?></td>
                            <td><?php echo format_phone($school['phone_number']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($school['created_at'])); ?></td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#editSchoolModal<?php echo $school['school_id']; ?>">
                                        Edit
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                            data-bs-toggle="modal" data-bs-target="#deleteSchoolModal<?php echo $school['school_id']; ?>">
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
                <i class="fas fa-school fa-4x text-muted mb-3"></i>
                <h5>No Schools Registered</h5>
                <p class="text-muted">Get started by adding your first school.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add School Modal -->
<div class="modal fade" id="addSchoolModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New School</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="school_name" class="form-label">School Name</label>
                        <input type="text" class="form-control" id="school_name" name="school_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="school_code" class="form-label">School Code</label>
                        <input type="text" class="form-control" id="school_code" name="school_code" required>
                    </div>
                    <div class="mb-3">
                        <label for="contact_person" class="form-label">Contact Person</label>
                        <input type="text" class="form-control" id="contact_person" name="contact_person" required>
                    </div>
                    <div class="mb-3">
                        <label for="phone_number" class="form-label">Phone Number</label>
                        <div class="input-group">
                            <span class="input-group-text">+254</span>
                            <input type="tel" class="form-control" id="phone_number" name="phone_number" placeholder="700123456" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_school" class="btn btn-primary">Add School</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit and Delete Modals for each school -->
<?php foreach ($schools as $school): ?>
<!-- Edit School Modal -->
<div class="modal fade" id="editSchoolModal<?php echo $school['school_id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit School</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_school_name<?php echo $school['school_id']; ?>" class="form-label">School Name</label>
                        <input type="text" class="form-control" id="edit_school_name<?php echo $school['school_id']; ?>" 
                               name="school_name" value="<?php echo htmlspecialchars($school['school_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_school_code<?php echo $school['school_id']; ?>" class="form-label">School Code</label>
                        <input type="text" class="form-control" id="edit_school_code<?php echo $school['school_id']; ?>" 
                               name="school_code" value="<?php echo htmlspecialchars($school['school_code']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_contact_person<?php echo $school['school_id']; ?>" class="form-label">Contact Person</label>
                        <input type="text" class="form-control" id="edit_contact_person<?php echo $school['school_id']; ?>" 
                               name="contact_person" value="<?php echo htmlspecialchars($school['contact_person']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_phone_number<?php echo $school['school_id']; ?>" class="form-label">Phone Number</label>
                        <div class="input-group">
                            <span class="input-group-text">+254</span>
                            <input type="tel" class="form-control" id="edit_phone_number<?php echo $school['school_id']; ?>" 
                                   name="phone_number" value="<?php echo substr($school['phone_number'], -9); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="school_id" value="<?php echo $school['school_id']; ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_school" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete School Modal -->
<div class="modal fade" id="deleteSchoolModal<?php echo $school['school_id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the school <strong><?php echo htmlspecialchars($school['school_name']); ?></strong>?</p>
                    <p class="text-danger">This action cannot be undone. All associated data will be removed.</p>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="school_id" value="<?php echo $school['school_id']; ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_school" class="btn btn-danger">Delete School</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include '../../includes/footer.php'; ?>