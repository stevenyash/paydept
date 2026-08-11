<?php
error_reporting(E_ALL);       
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1); 

session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is an admin
require_login();
require_role('admin');

$admin_id = $_SESSION['user_id'];

// Handle testimonial actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve_testimonial'])) {
        $testimonial_id = $_POST['testimonial_id'];
        
        $query = "UPDATE Testimonials SET status = 'approved', is_approved = TRUE, approved_by = :admin_id, approved_at = NOW() WHERE testimonial_id = :testimonial_id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':testimonial_id', $testimonial_id);
        $stmt->bindParam(':admin_id', $admin_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Testimonial approved successfully!";
            
            // Log activity
            logActivity($pdo, "testimonial_approval", "Testimonial #$testimonial_id approved", 'admin', $admin_id, 'Testimonial', $testimonial_id, "success");
        } else {
            $_SESSION['error'] = "Failed to approve testimonial.";
        }
        
    } elseif (isset($_POST['reject_testimonial'])) {
        $testimonial_id = $_POST['testimonial_id'];
        $rejection_reason = trim($_POST['rejection_reason'] ?? '');
        
        $query = "UPDATE Testimonials SET status = 'rejected', is_approved = FALSE, rejection_reason = :rejection_reason WHERE testimonial_id = :testimonial_id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':testimonial_id', $testimonial_id);
        $stmt->bindParam(':rejection_reason', $rejection_reason);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Testimonial rejected successfully!";
            
            // Log activity
            logActivity($pdo, "testimonial_rejection", "Testimonial #$testimonial_id rejected", 'admin', $admin_id, 'Testimonial', $testimonial_id, "success");
        } else {
            $_SESSION['error'] = "Failed to reject testimonial.";
        }
        
    } elseif (isset($_POST['delete_testimonial'])) {
        $testimonial_id = $_POST['testimonial_id'];
        
        $query = "DELETE FROM Testimonials WHERE testimonial_id = :testimonial_id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':testimonial_id', $testimonial_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Testimonial deleted successfully!";
            
            // Log activity
            logActivity($pdo, "testimonial_deletion", "Testimonial #$testimonial_id deleted", 'admin', $admin_id, 'Testimonial', $testimonial_id, "success");
        } else {
            $_SESSION['error'] = "Failed to delete testimonial.";
        }
        
    } elseif (isset($_POST['feature_testimonial'])) {
        $testimonial_id = $_POST['testimonial_id'];
        $featured = $_POST['featured'] ? 1 : 0;
        
        $query = "UPDATE Testimonials SET is_featured = :featured WHERE testimonial_id = :testimonial_id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':testimonial_id', $testimonial_id);
        $stmt->bindParam(':featured', $featured);
        
        if ($stmt->execute()) {
            $action = $featured ? "featured" : "unfeatured";
            $_SESSION['success'] = "Testimonial $action successfully!";
            
            // Log activity
            logActivity($pdo, "testimonial_feature", "Testimonial #$testimonial_id $action", 'admin', $admin_id, 'Testimonial', $testimonial_id, "success");
        } else {
            $_SESSION['error'] = "Failed to update testimonial feature status.";
        }
    }
    
    // Redirect to avoid form resubmission
    header("Location: testimonials.php");
    exit();
}

// Get filter parameters
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query with filters
$where_conditions = ["1=1"];
$params = [];

if ($filter !== 'all') {
    $where_conditions[] = "t.status = :status";
    $params[':status'] = $filter;
}

if (!empty($search)) {
    $where_conditions[] = "(
        t.testimonial_text LIKE :search 
        OR t.entity_type LIKE :search
        OR p.full_name LIKE :search
        OR s.school_name LIKE :search
        OR m.name LIKE :search
    )";
    $params[':search'] = "%$search%";
}


$where_clause = implode(' AND ', $where_conditions);

// Fetch all testimonials with user information
$testimonials_query = "
    SELECT t.*, 
           CASE 
               WHEN t.entity_type = 'parent' THEN p.full_name
               WHEN t.entity_type = 'school' THEN s.school_name
               WHEN t.entity_type = 'mfi' THEN m.name
               ELSE 'Unknown'
           END as user_name,
           a.full_name as approved_by_name
    FROM Testimonials t
    LEFT JOIN Parents p ON t.entity_type = 'parent' AND t.entity_id = p.parent_id
    LEFT JOIN Schools s ON t.entity_type = 'school' AND t.entity_id = s.school_id
    LEFT JOIN MicroFinance m ON t.entity_type = 'mfi' AND t.entity_id = m.mfi_id
    LEFT JOIN Admins a ON t.approved_by = a.admin_id
    WHERE $where_clause 
    ORDER BY 
        CASE 
            WHEN t.status = 'pending' THEN 1
            WHEN t.status = 'approved' THEN 2
            ELSE 3
        END,
        t.created_at DESC
";


$testimonials_stmt = $pdo->prepare($testimonials_query);
foreach ($params as $key => $value) {
    $testimonials_stmt->bindValue($key, $value);
}
$testimonials_stmt->execute();
$all_testimonials = $testimonials_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_query = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
        SUM(CASE WHEN is_featured = 1 THEN 1 ELSE 0 END) as featured
    FROM Testimonials
";
$stats_stmt = $pdo->query($stats_query);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

$page_title = "Manage Testimonials - PayDebt";
include '../../includes/header.php';
?>

<div class="container-fluid col-md-10 py-4 mt-5">
    <div class="row mt-3">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4>Manage Testimonials</h4>
                        <a href="portfolio.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-xl-2 col-md-4 col-6 mb-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <h3 class="text-primary"><?php echo $stats['total']; ?></h3>
                                    <p class="mb-0 text-sm">Total Testimonials</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-4 col-6 mb-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <h3 class="text-warning"><?php echo $stats['pending']; ?></h3>
                                    <p class="mb-0 text-sm">Pending Review</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-4 col-6 mb-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <h3 class="text-success"><?php echo $stats['approved']; ?></h3>
                                    <p class="mb-0 text-sm">Approved</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-4 col-6 mb-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <h3 class="text-danger"><?php echo $stats['rejected']; ?></h3>
                                    <p class="mb-0 text-sm">Rejected</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-4 col-6 mb-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <h3 class="text-info"><?php echo $stats['featured']; ?></h3>
                                    <p class="mb-0 text-sm">Featured</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filters and Search -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <select class="form-select" name="filter" onchange="this.form.submit()">
                                        <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Testimonials</option>
                                        <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>Pending Review</option>
                                        <option value="approved" <?php echo $filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                        <option value="rejected" <?php echo $filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="search" placeholder="Search testimonials..." value="<?php echo htmlspecialchars($search); ?>">
                                        <button class="btn btn-outline-secondary" type="submit">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <a href="testimonials.php" class="btn btn-outline-secondary w-100">Clear</a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Testimonials Table -->
                    <div class="table-responsive">
                        <table class="table table-hover align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Testimonial</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">User</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Rating</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Date</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($all_testimonials)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <i class="fas fa-comment-slash fa-3x text-muted mb-3"></i>
                                            <h5>No testimonials found</h5>
                                            <p class="text-muted"><?php echo !empty($search) ? 'Try adjusting your search criteria' : 'There are no testimonials matching your criteria'; ?></p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($all_testimonials as $testimonial): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex px-2 py-1">
                                                <div>
                                                    <i class="fas fa-quote-left text-primary me-2"></i>
                                                </div>
                                                <div class="d-flex flex-column justify-content-center">
                                                    <h6 class="mb-0 text-sm"><?php echo substr(htmlspecialchars($testimonial['testimonial_text']), 0, 80); ?>...</h6>
                                                    <p class="text-xs text-secondary mb-0"><?php echo ucfirst($testimonial['entity_type']); ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <p class="text-xs font-weight-bold mb-0">
    <?php echo htmlspecialchars($testimonial['user_name'] ?? 'Anonymous'); ?>
</p>
                                        </td>
                                        <td>
                                            <div class="text-warning">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= $testimonial['rating'] ? '' : 'text-light'; ?>"></i>
                                                <?php endfor; ?>
                                                <span class="text-xs text-muted">(<?php echo $testimonial['rating']; ?>/5)</span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-sm bg-<?php 
                                                switch($testimonial['status']) {
                                                    case 'approved': echo 'success'; break;
                                                    case 'rejected': echo 'danger'; break;
                                                    default: echo 'warning';
                                                }
                                            ?>">
                                                <?php echo ucfirst($testimonial['status']); ?>
                                                <?php if ($testimonial['is_featured']): ?>
                                                    <i class="fas fa-star ms-1" title="Featured"></i>
                                                <?php endif; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <p class="text-xs font-weight-bold mb-0"><?php echo date('M j, Y', strtotime($testimonial['created_at'])); ?></p>
                                            <p class="text-xs text-secondary mb-0"><?php echo date('g:i A', strtotime($testimonial['created_at'])); ?></p>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <!-- View Details Button -->
                                                <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $testimonial['testimonial_id']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>

                                                <?php if ($testimonial['status'] == 'pending'): ?>
                                                    <!-- Approve Button -->
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="testimonial_id" value="<?php echo $testimonial['testimonial_id']; ?>">
                                                        <button type="submit" name="approve_testimonial" class="btn btn-success btn-sm" title="Approve">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    </form>

                                                    <!-- Reject Button -->
                                                    <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?php echo $testimonial['testimonial_id']; ?>">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php endif; ?>

                                                <!-- Feature/Unfeature Button -->
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="testimonial_id" value="<?php echo $testimonial['testimonial_id']; ?>">
                                                    <input type="hidden" name="featured" value="<?php echo $testimonial['is_featured'] ? '0' : '1'; ?>">
                                                    <button type="submit" name="feature_testimonial" class="btn btn-<?php echo $testimonial['is_featured'] ? 'warning' : 'secondary'; ?> btn-sm">
                                                        <i class="fas fa-star"></i>
                                                    </button>
                                                </form>

                                                <!-- Delete Button -->
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this testimonial? This action cannot be undone.');">
                                                    <input type="hidden" name="testimonial_id" value="<?php echo $testimonial['testimonial_id']; ?>">
                                                    <button type="submit" name="delete_testimonial" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- View Details Modal -->
                                    <div class="modal fade" id="viewModal<?php echo $testimonial['testimonial_id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Testimonial Details</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h6>User Information</h6>
                                                            <p><strong>Name:</strong> <?php echo htmlspecialchars($testimonial['user_name']); ?></p>
                                                            <p><strong>Type:</strong> <?php echo ucfirst($testimonial['entity_type']); ?></p>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6>Testimonial Details</h6>
                                                            <p><strong>Rating:</strong> 
                                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                    <i class="fas fa-star <?php echo $i <= $testimonial['rating'] ? 'text-warning' : 'text-light'; ?>"></i>
                                                                <?php endfor; ?>
                                                                (<?php echo $testimonial['rating']; ?>/5)
                                                            </p>
                                                            <p><strong>Submitted:</strong> <?php echo date('F j, Y g:i A', strtotime($testimonial['created_at'])); ?></p>
                                                            <?php if ($testimonial['status'] == 'approved'): ?>
                                                                <p><strong>Approved by:</strong> <?php echo $testimonial['approved_by_name'] ?? 'System'; ?></p>
                                                                <p><strong>Approved on:</strong> <?php echo date('F j, Y g:i A', strtotime($testimonial['approved_at'])); ?></p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <div class="mt-3">
                                                        <h6>Testimonial Content</h6>
                                                        <div class="border rounded p-3 bg-light">
                                                            <i class="fas fa-quote-left text-primary me-2"></i>
                                                            <?php echo nl2br(htmlspecialchars($testimonial['testimonial_text'])); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Reject Modal -->
                                    <div class="modal fade" id="rejectModal<?php echo $testimonial['testimonial_id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Reject Testimonial</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="testimonial_id" value="<?php echo $testimonial['testimonial_id']; ?>">
                                                        <div class="mb-3">
                                                            <label for="rejection_reason" class="form-label">Reason for Rejection (Optional)</label>
                                                            <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" placeholder="Provide a reason for rejection..."></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="reject_testimonial" class="btn btn-danger">Reject Testimonial</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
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

<?php include '../../includes/footer.php'; ?>

<style>
.card {
    border: none;
    box-shadow: 0 0 2rem 0 rgba(136, 152, 170, 0.15);
}

.table-responsive {
    border-radius: 0.5rem;
}

.badge {
    font-size: 0.75em;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
}
</style>