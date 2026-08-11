<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check login and role
require_login();
require_role('admin');

if (!isset($_GET['activity_id'])) {
    die('Missing activity ID');
}

$activity_id = (int)$_GET['activity_id'];

// Fetch activity details
$query = "SELECT a.*, 
            CASE 
                WHEN a.actor_type = 'parent' THEN p.full_name
                WHEN a.actor_type = 'school' THEN s.school_name
                WHEN a.actor_type = 'mfi' THEN m.name
                WHEN a.actor_type = 'admin' THEN ad.full_name
                ELSE 'System'
            END as actor_name,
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
          WHERE a.activity_id = :activity_id
          LIMIT 1";

$stmt = $pdo->prepare($query);
$stmt->bindParam(':activity_id', $activity_id, PDO::PARAM_INT);
$stmt->execute();
$activity = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$activity) {
    die('Activity not found');
}

// Include TCPDF
require_once('../../tcpdf/tcpdf.php');
ob_clean();

// Create PDF
$pdf = new TCPDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->SetCreator('PayDebt');
$pdf->SetAuthor('PayDebt System');
$pdf->SetTitle('Activity Details #'.$activity['activity_id']);
$pdf->SetHeaderData('../../assets/images/logo.png', 25, 'Activity Details', "Activity ID: ".$activity['activity_id']);
$pdf->setHeaderFont(['helvetica','B',12]);
$pdf->setFooterFont(['helvetica','',10]);
$pdf->SetMargins(15, 35, 15);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->AddPage();

// Prepare HTML content with styling
$style = <<<EOD
<style>
    table { border-collapse: collapse; width: 100%; font-size: 11pt; }
    th { background-color: #4CAF50; color: white; font-weight: bold; padding: 6px; text-align: left; width: 30%; }
    td { padding: 6px; vertical-align: top; }
    .status-success { background-color: #28a745; color: white; font-weight: bold; padding: 4px; text-align:center; }
    .status-failed { background-color: #dc3545; color: white; font-weight: bold; padding: 4px; text-align:center; }
    .status-pending { background-color: #ffc107; color: black; font-weight: bold; padding: 4px; text-align:center; }
</style>
EOD;

$status_class = 'status-secondary';
switch(strtolower($activity['status'] ?? '')) {
    case 'success': $status_class='status-success'; break;
    case 'failed': $status_class='status-failed'; break;
    case 'pending': $status_class='status-pending'; break;
}

$html = $style;
$html .= '<h2 style="text-align:center;">Activity Details</h2>';
$html .= '<table border="1">';
$html .= '<tr><th>Activity ID</th><td>'.($activity['activity_id'] ?? '').'</td></tr>';
$html .= '<tr><th>Date & Time</th><td>'.date('M j, Y g:i a', strtotime($activity['created_at'] ?? '')).'</td></tr>';
$html .= '<tr><th>Activity Type</th><td>'.ucfirst(str_replace('_',' ',$activity['activity_type'] ?? '')).'</td></tr>';
$html .= '<tr><th>Status</th><td class="'.$status_class.'">'.($activity['status'] ?? '').'</td></tr>';
$html .= '<tr><th>Actor</th><td>'.htmlspecialchars($activity['actor_name'] ?? 'System').' ('.($activity['actor_type'] ?? 'System').')</td></tr>';
$html .= '<tr><th>Affected Party</th><td>'.htmlspecialchars($activity['affected_name'] ?? 'N/A').' ('.($activity['affected_type'] ?? 'N/A').')</td></tr>';
$html .= '<tr><th>Description</th><td>'.nl2br(htmlspecialchars($activity['description'] ?? '')).'</td></tr>';
$html .= '<tr><th>IP Address</th><td>'.htmlspecialchars($activity['ip_address'] ?? '').'</td></tr>';
$html .= '<tr><th>User Agent</th><td>'.htmlspecialchars($activity['user_agent'] ?? '').'</td></tr>';
$html .= '</table>';

// Output PDF
$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('activity_'.$activity['activity_id'].'.pdf','I');
