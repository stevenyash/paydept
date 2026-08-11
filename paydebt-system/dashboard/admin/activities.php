<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is an admin
require_login();
require_role('admin');

// Initialize filters
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$filter_actor = isset($_GET['actor']) ? $_GET['actor'] : '';
$filter_affected = isset($_GET['affected']) ? $_GET['affected'] : '';
$filter_date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$filter_date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';

// Build the base query with filters
$query = "SELECT 
            a.activity_id,
            a.activity_type,
            a.description,
            a.actor_type,
            a.actor_id,
            a.affected_type,
            a.affected_id,
            a.status,
            a.ip_address,
            a.user_agent,
            a.created_at,
            -- Actor information
            CASE 
                WHEN a.actor_type = 'parent' THEN p.full_name
                WHEN a.actor_type = 'school' THEN s.school_name
                WHEN a.actor_type = 'mfi' THEN m.name
                WHEN a.actor_type = 'admin' THEN ad.full_name
                ELSE 'System'
            END as actor_name,
            -- Affected party information
            CASE 
                WHEN a.affected_type = 'parent' THEN pa.full_name
                WHEN a.affected_type = 'school' THEN sc.school_name
                WHEN a.affected_type = 'mfi' THEN mf.name
                WHEN a.affected_type = 'loan' THEN CONCAT('Loan #', l.loan_id)
                WHEN a.affected_type = 'transaction' THEN CONCAT('Txn #', t.transaction_id)
                ELSE NULL
            END as affected_name
          FROM Activities a
          LEFT JOIN Parents p ON a.actor_type = 'parent' AND a.actor_id = p.parent_id
          LEFT JOIN Schools s ON a.actor_type = 'school' AND a.actor_id = s.school_id
          LEFT JOIN MicroFinance m ON a.actor_type = 'mfi' AND a.actor_id = m.mfi_id
          LEFT JOIN Admins ad ON a.actor_type = 'admin' AND a.actor_id = ad.admin_id
          LEFT JOIN Parents pa ON a.affected_type = 'parent' AND a.affected_id = pa.parent_id
          LEFT JOIN Schools sc ON a.affected_type = 'school' AND a.affected_id = sc.school_id
          LEFT JOIN MicroFinance mf ON a.affected_type = 'mfi' AND a.affected_id = mf.mfi_id
          LEFT JOIN Loans l ON a.affected_type = 'loan' AND a.affected_id = l.loan_id
          LEFT JOIN Transactions t ON a.affected_type = 'transaction' AND a.affected_id = t.transaction_id
          WHERE 1=1";

$params = [];

// Apply filters
if (!empty($filter_type)) {
    $query .= " AND a.activity_type = :type";
    $params[':type'] = $filter_type;
}

if (!empty($filter_actor)) {
    $query .= " AND a.actor_type = :actor";
    $params[':actor'] = $filter_actor;
}

if (!empty($filter_affected)) {
    $query .= " AND a.affected_type = :affected";
    $params[':affected'] = $filter_affected;
}

if (!empty($filter_status)) {
    $query .= " AND a.status = :status";
    $params[':status'] = $filter_status;
}

if (!empty($filter_date_from)) {
    $query .= " AND DATE(a.created_at) >= :date_from";
    $params[':date_from'] = $filter_date_from;
}

if (!empty($filter_date_to)) {
    $query .= " AND DATE(a.created_at) <= :date_to";
    $params[':date_to'] = $filter_date_to;
}

$query .= " ORDER BY a.created_at DESC";

// Get pagination parameters
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get total count for pagination
// Get total count for pagination
$count_query = "SELECT COUNT(*) as total
                FROM Activities a
                WHERE 1=1";

if (!empty($filter_type)) {
    $count_query .= " AND a.activity_type = :type";
}
if (!empty($filter_actor)) {
    $count_query .= " AND a.actor_type = :actor";
}
if (!empty($filter_affected)) {
    $count_query .= " AND a.affected_type = :affected";
}
if (!empty($filter_status)) {
    $count_query .= " AND a.status = :status";
}
if (!empty($filter_date_from)) {
    $count_query .= " AND DATE(a.created_at) >= :date_from";
}
if (!empty($filter_date_to)) {
    $count_query .= " AND DATE(a.created_at) <= :date_to";
}

$count_stmt = $pdo->prepare($count_query);
foreach ($params as $key => $value) {
    // Don't bind limit/offset here
    if ($key !== ':limit' && $key !== ':offset') {
        $count_stmt->bindValue($key, $value);
    }
}
$count_stmt->execute();
$total_activities = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_activities / $per_page);

// Add pagination to main query
$query .= " LIMIT :limit OFFSET :offset";
$params[':limit'] = $per_page;
$params[':offset'] = $offset;

// Execute main query
$stmt = $pdo->prepare($query);
foreach ($params as $key => $value) {
    if ($key === ':limit' || $key === ':offset') {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    } else {
        $stmt->bindValue($key, $value);
    }
}
$stmt->execute();
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get activity types for filter dropdown
$activity_types_query = "SELECT DISTINCT activity_type FROM Activities ORDER BY activity_type";
$activity_types_stmt = $pdo->query($activity_types_query);
$activity_types = $activity_types_stmt->fetchAll(PDO::FETCH_COLUMN);

// Get actor types for filter dropdown
$actor_types_query = "SELECT DISTINCT actor_type FROM Activities WHERE actor_type IS NOT NULL ORDER BY actor_type";
$actor_types_stmt = $pdo->query($actor_types_query);
$actor_types = $actor_types_stmt->fetchAll(PDO::FETCH_COLUMN);

// Get affected types for filter dropdown
$affected_types_query = "SELECT DISTINCT affected_type FROM Activities WHERE affected_type IS NOT NULL ORDER BY affected_type";
$affected_types_stmt = $pdo->query($affected_types_query);
$affected_types = $affected_types_stmt->fetchAll(PDO::FETCH_COLUMN);

// Get status types for filter dropdown
$status_types_query = "SELECT DISTINCT status FROM Activities WHERE status IS NOT NULL ORDER BY status";
$status_types_stmt = $pdo->query($status_types_query);
$status_types = $status_types_stmt->fetchAll(PDO::FETCH_COLUMN);

$page_title = "System Activities - PayDebt";
include '../../includes/header.php';
?>

<div class="container-fluid col-md-10 py-4 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <h2>System Activities & Audit Trail</h2>
        <span class="text-muted fw-bold">Total Activities: <?php echo $total_activities; ?></span>
    </div>

    <!-- Filters Card -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Filter Activities</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="type" class="form-label">Activity Type</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">All Types</option>
                        <?php foreach ($activity_types as $type): ?>
                            <option value="<?php echo $type; ?>" <?php echo $filter_type == $type ? 'selected' : ''; ?>>
                                <?php echo ucfirst(str_replace('_', ' ', $type)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="actor" class="form-label">Actor Type</label>
                    <select class="form-select" id="actor" name="actor">
                        <option value="">All Actors</option>
                        <?php foreach ($actor_types as $actor): ?>
                            <option value="<?php echo $actor; ?>" <?php echo $filter_actor == $actor ? 'selected' : ''; ?>>
                                <?php echo ucfirst($actor); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="affected" class="form-label">Affected Type</label>
                    <select class="form-select" id="affected" name="affected">
                        <option value="">All Affected</option>
                        <?php foreach ($affected_types as $affected): ?>
                            <option value="<?php echo $affected; ?>" <?php echo $filter_affected == $affected ? 'selected' : ''; ?>>
                                <?php echo ucfirst($affected); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All Statuses</option>
                        <?php foreach ($status_types as $status): ?>
                            <option value="<?php echo $status; ?>" <?php echo $filter_status == $status ? 'selected' : ''; ?>>
                                <?php echo ucfirst($status); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="date_from" class="form-label">Date From</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo $filter_date_from; ?>">
                </div>

                <div class="col-md-3">
                    <label for="date_to" class="form-label">Date To</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo $filter_date_to; ?>">
                </div>

                <div class="col-md-6 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">Apply Filters</button>
                    <a href="activities.php" class="btn btn-outline-secondary me-2">Clear Filters</a>
                    <a href="all-logs-pdf.php" target="_blank" class="btn btn-outline-info me-2">Print all Logs</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Activities Table -->
    <div class="card col-md-12">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Activity Log</h5>
            <span class="text-muted">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
        </div>
        <div class="card-body">
            <?php if (count($activities) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Date & Time</th>
                                <th>Activity Type</th>
                                <th>Actor</th>
                                <th>Description</th>
                                <th>Affected Party</th>
                                <th>Status</th>
                                <th>IP Address</th>
                                <th>Actions</th>
                                <th>PDF</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $count = 1;
                            foreach ($activities as $activity): ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td><?php echo date('M j, Y g:i a', strtotime($activity['created_at'])); ?></td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo ucfirst(str_replace('_', ' ', $activity['activity_type'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($activity['actor_type']): ?>
                                            <span class="badge bg-<?php echo get_actor_badge_color($activity['actor_type']); ?>">
                                                <?php echo ucfirst($activity['actor_type']); ?>
                                            </span>
                                            <div class="small"><?php echo $activity['actor_name'] ?: 'ID: ' . $activity['actor_id']; ?></div>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">System</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($activity['description']); ?></td>
                                    <td>
                                        <?php if ($activity['affected_type']): ?>
                                            <span class="badge bg-<?php echo get_actor_badge_color($activity['affected_type']); ?>">
                                                <?php echo ucfirst($activity['affected_type']); ?>
                                            </span>
                                            <div class="small"><?php echo $activity['affected_name'] ?: 'ID: ' . $activity['affected_id']; ?></div>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo get_activity_status_badge($activity['status']); ?>
                                    </td>
                                    <td>
                                        <span class="small font-monospace"><?php echo $activity['ip_address']; ?></span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-info activity-detail-btn"
                                            data-activity='<?php echo json_encode($activity); ?>'
                                            data-bs-toggle="modal"
                                            data-bs-target="#activityDetailModal">
                                            Details
                                        </button>

                                    </td>
                                    <td> <a href="activity-pdf.php?activity_id=<?php echo $activity['activity_id']; ?>"
                                            class="btn btn-sm btn-outline-primary" target="_blank">
                                            <i class="fas fa-file-pdf"></i> Print
                                        </a></td>
                                </tr>


                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Activities pagination">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a>
                            </li>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-history fa-4x text-muted mb-3"></i>
                    <h5>No activities found</h5>
                    <p class="text-muted">Try adjusting your filters or check back later for new activities.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<!-- Reusable Activity Detail Modal -->
<div class="modal fade" id="activityDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Activity Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="activityDetailContent">
                <!-- Content will be filled dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="window.print();">Print</button>
            </div>
        </div>
    </div>
</div>

<?php
// Helper function to get badge color based on actor type
function get_actor_badge_color($type)
{
    switch ($type) {
        case 'admin':
            return 'danger';
        case 'parent':
            return 'primary';
        case 'school':
            return 'success';
        case 'mfi':
            return 'warning';
        case 'loan':
            return 'info';
        case 'transaction':
            return 'secondary';
        default:
            return 'dark';
    }
}



// Helper function to get status badge
function get_activity_status_badge($status)
{
    if (!$status) return '<span class="badge bg-secondary">N/A</span>';

    switch (strtolower($status)) {
        case 'success':
            return '<span class="badge bg-success">Success</span>';
        case 'failed':
            return '<span class="badge bg-danger">Failed</span>';
        case 'pending':
            return '<span class="badge bg-warning">Pending</span>';
        default:
            return '<span class="badge bg-info">' . ucfirst($status) . '</span>';
    }
}

include '../../includes/footer.php';
?>
<script>
    document.querySelectorAll('.activity-detail-btn').forEach(button => {
        button.addEventListener('click', () => {
            const activity = JSON.parse(button.dataset.activity);

            const content = `
        <div class="row mb-3">
            <div class="col-md-6"><strong>Activity ID:</strong> ${activity.activity_id}</div>
            <div class="col-md-6"><strong>Date & Time:</strong> ${new Date(activity.created_at).toLocaleString()}</div>
        </div>
        <div class="row mb-3">
            <div class="col-md-6">
                <strong>Activity Type:</strong> 
                <span class="badge bg-info">${activity.activity_type.replace(/_/g, ' ')}</span>
            </div>
            <div class="col-md-6">
                <strong>Status:</strong> ${activity.status}
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-6">
                <strong>Actor:</strong> 
                ${activity.actor_type 
                    ? `<span class="badge bg-${getActorBadgeColor(activity.actor_type)}">${activity.actor_type}</span><div>${activity.actor_name || 'ID: ' + activity.actor_id}</div>` 
                    : '<span class="badge bg-secondary">System</span>'}
            </div>
            <div class="col-md-6">
                <strong>Affected Party:</strong> 
                ${activity.affected_type 
                    ? `<span class="badge bg-${getActorBadgeColor(activity.affected_type)}">${activity.affected_type}</span><div>${activity.affected_name || 'ID: ' + activity.affected_id}</div>` 
                    : '<span class="text-muted">N/A</span>'}
            </div>
        </div>
        <div class="mb-3">
            <strong>Description:</strong>
            <p class="p-2 bg-light rounded">${activity.description}</p>
        </div>
        <div class="row">
            <div class="col-md-6"><strong>IP Address:</strong> ${activity.ip_address}</div>
            <div class="col-md-6"><strong>User Agent:</strong> ${activity.user_agent}</div>
        </div>
        `;

            document.getElementById('activityDetailContent').innerHTML = content;
        });
    });

    // Helper to assign badge colors (same as your PHP function)
    function getActorBadgeColor(type) {
        switch (type) {
            case 'admin':
                return 'danger';
            case 'parent':
                return 'primary';
            case 'school':
                return 'success';
            case 'mfi':
                return 'warning';
            case 'loan':
                return 'info';
            case 'transaction':
                return 'secondary';
            default:
                return 'dark';
        }
    }
</script>