<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is an admin
require_login();
require_role('admin');

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $settings = [
        'system_name' => $_POST['system_name'] ?? 'PayDebt',
        'currency' => $_POST['currency'] ?? 'KES',
        'access_fee' => $_POST['access_fee'] ?? 150,
        'repayment_period' => $_POST['repayment_period'] ?? 4,
        'sms_enabled' => isset($_POST['sms_enabled']) ? 1 : 0,
        'mpesa_enabled' => isset($_POST['mpesa_enabled']) ? 1 : 0,
        'late_fee_percentage' => $_POST['late_fee_percentage'] ?? 5,
        'max_loan_amount' => $_POST['max_loan_amount'] ?? 50000
    ];
  try {
    foreach ($settings as $key => $value) {
        $stmt = $pdo->prepare("
            INSERT INTO SystemSettings (setting_key, setting_value)
            VALUES (:key, :value)
            ON DUPLICATE KEY UPDATE setting_value = :value
        ");
        $stmt->execute([
            ':key' => $key,
            ':value' => $value
        ]);
    }

    $success = "System settings have been updated successfully.";

    logActivity(
        $pdo,
        'system_settings_update',              
        'Updated system settings',          
        'admin',                               
        $_SESSION['user_id'],                  
        null,
        null,
        'success'                          
    );

} catch (Exception $e) {
    $error = "Error updating settings: " . $e->getMessage();

   
    logActivity(
        $pdo,
        'system_settings_update',              
        'FAILED to update system settings: ' . $e->getMessage(),
        'admin',
        $_SESSION['user_id'],
        null,
        null,
        'failure'
    );
}

}

$current_settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM SystemSettings");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $current_settings[$row['setting_key']] = $row['setting_value'];
}

// fallback defaults if not set
$current_settings = array_merge([
    'system_name' => 'PayDebt',
    'currency' => 'KES',
    'access_fee' => 150,
    'repayment_period' => 4,
    'sms_enabled' => 1,
    'mpesa_enabled' => 1,
    'late_fee_percentage' => 5,
    'max_loan_amount' => 50000
], $current_settings);


$page_title = "System Settings - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>System Settings</h2>
    </div>
    
    <?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="row mt-3">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">General Settings</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="system_name" class="form-label">System Name</label>
                                <input type="text" class="form-control" id="system_name" name="system_name" 
                                       value="<?php echo htmlspecialchars($current_settings['system_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="currency" class="form-label">Currency</label>
                                <select class="form-select" id="currency" name="currency" required>
                                    <option value="KES" <?php echo $current_settings['currency'] == 'KES' ? 'selected' : ''; ?>>Kenyan Shilling (KES)</option>
                                    <option value="USD" <?php echo $current_settings['currency'] == 'USD' ? 'selected' : ''; ?>>US Dollar (USD)</option>
                                    <option value="EUR" <?php echo $current_settings['currency'] == 'EUR' ? 'selected' : ''; ?>>Euro (EUR)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="access_fee" class="form-label">Access Fee (KES)</label>
                                <input type="number" class="form-control" id="access_fee" name="access_fee" 
                                       value="<?php echo $current_settings['access_fee']; ?>" min="0" step="1" required>
                                <div class="form-text">Fee charged to parents for loan application</div>
                            </div>
                            <div class="col-md-6">
                                <label for="repayment_period" class="form-label">Repayment Period (Months)</label>
                                <input type="number" class="form-control" id="repayment_period" name="repayment_period" 
                                       value="<?php echo $current_settings['repayment_period']; ?>" min="1" max="12" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="late_fee_percentage" class="form-label">Late Fee Percentage</label>
                                <input type="number" class="form-control" id="late_fee_percentage" name="late_fee_percentage" 
                                       value="<?php echo $current_settings['late_fee_percentage']; ?>" min="0" max="100" step="0.5" required>
                                <div class="form-text">Percentage charged on overdue payments</div>
                            </div>
                            <div class="col-md-6">
                                <label for="max_loan_amount" class="form-label">Maximum Loan Amount (KES)</label>
                                <input type="number" class="form-control" id="max_loan_amount" name="max_loan_amount" 
                                       value="<?php echo $current_settings['max_loan_amount']; ?>" min="1000" step="1000" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="sms_enabled" name="sms_enabled" 
                                           <?php echo $current_settings['sms_enabled'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="sms_enabled">Enable SMS Notifications</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="mpesa_enabled" name="mpesa_enabled" 
                                           <?php echo $current_settings['mpesa_enabled'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="mpesa_enabled">Enable M-Pesa Payments</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Save Settings</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">System Information</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>PHP Version</span>
                        <span class="badge bg-info"><?php echo phpversion(); ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>Database</span>
                        <span class="badge bg-success">MySQL</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>Server</span>
                        <span class="badge bg-secondary"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span>System Status</span>
                        <span class="badge bg-success">Online</span>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="../admin/backup-system.php" class="btn btn-outline-primary mb-2">Backup Database</a>
                        <a href="../admin/activities.php" class="btn btn-outline-info mb-2">View System Logs</a>
                        <a href="../admin/admins.php" class="btn btn-outline-secondary">Manage Admins</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>