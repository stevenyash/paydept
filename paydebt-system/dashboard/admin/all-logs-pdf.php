<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check login and role
require_login();
require_role('admin');

// Fetch filter parameters
$filter_type = $_GET['type'] ?? '';
$filter_actor = $_GET['actor'] ?? '';
$filter_affected = $_GET['affected'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';

// Build query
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
          WHERE 1=1";

$params = [];

// Fix: wrap if statements with braces
if ($filter_type) {
    $query .= " AND a.activity_type = :type";
    $params[':type'] = $filter_type;
}
if ($filter_actor) {
    $query .= " AND a.actor_type = :actor";
    $params[':actor'] = $filter_actor;
}
if ($filter_affected) {
    $query .= " AND a.affected_type = :affected";
    $params[':affected'] = $filter_affected;
}
if ($filter_status) {
    $query .= " AND a.status = :status";
    $params[':status'] = $filter_status;
}
if ($filter_date_from) {
    $query .= " AND DATE(a.created_at) >= :date_from";
    $params[':date_from'] = $filter_date_from;
}
if ($filter_date_to) {
    $query .= " AND DATE(a.created_at) <= :date_to";
    $params[':date_to'] = $filter_date_to;
}

$query .= " ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once('../../tcpdf/tcpdf.php');
ob_clean(); // Clear previous output

// Create PDF
$pdf = new TCPDF('L', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// PDF meta
$pdf->SetCreator('PayDebt');
$pdf->SetAuthor('PayDebt System');
$pdf->SetTitle('System Activities');
$pdf->SetSubject('Audit Trail');
$pdf->SetKeywords('PayDebt, Activities, Audit, Logs');

// Header & Footer with logo
$pdf->SetHeaderData('../../assets/images/logo.png', 30, 'System Activities', "Generated: ".date('M j, Y g:i a'));
$pdf->setHeaderFont(['helvetica','B',12]);
$pdf->setFooterFont(['helvetica','',10]);
$pdf->SetMargins(10, 35, 10);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(15);
$pdf->SetAutoPageBreak(TRUE, 20);

// Add page
$pdf->AddPage();

// Filter info
$filters = [];
if($filter_type) $filters[] = "Type: $filter_type";
if($filter_actor) $filters[] = "Actor: $filter_actor";
if($filter_affected) $filters[] = "Affected: $filter_affected";
if($filter_status) $filters[] = "Status: $filter_status";
if($filter_date_from) $filters[] = "From: $filter_date_from";
if($filter_date_to) $filters[] = "To: $filter_date_to";

if(count($filters) > 0){
    $pdf->SetFont('helvetica','I',10);
    $pdf->MultiCell(0, 0, "Filters applied: ".implode(', ', $filters), 0, 'L', 0, 1, '', '', true);
    $pdf->Ln(2);
}

// Define CSS for table
$style = <<<EOD
<style>
    table { border-collapse: collapse; width: 100%; font-size: 10pt; }
    th { background-color: #4CAF50; color: white; font-weight: bold; padding: 6px; text-align: center; }
    td { padding: 6px; vertical-align: top; }
    tr:nth-child(even) { background-color: #f2f2f2; }
    .status-success { background-color: #28a745; color: white; font-weight: bold; text-align:center; }
    .status-failed { background-color: #dc3545; color: white; font-weight: bold; text-align:center; }
    .status-pending { background-color: #ffc107; color: black; font-weight: bold; text-align:center; }
</style>
EOD;

$html = $style;
$html .= '<h2 style="text-align:center;">System Activities</h2>';
$html .= '<table border="1">';
$html .= '<tr>
<th style="width:4%">ID</th>
<th style="width:10%">Date & Time</th>
<th style="width:8%">Type</th>
<th style="width:12%">Actor</th>
<th style="width:12%">Affected Party</th>
<th style="width:40%">Description</th>
<th style="width:7%">Status</th>
<th style="width:7%">IP</th>
</tr>';

foreach ($activities as $a) {
    // Coalesce nulls
    $activity_type = htmlspecialchars($a['activity_type'] ?? '');
    $actor_name = htmlspecialchars($a['actor_name'] ?? '');
    $actor_type = htmlspecialchars($a['actor_type'] ?? 'System');
    $affected_name = htmlspecialchars($a['affected_name'] ?? 'N/A');
    $affected_type = htmlspecialchars($a['affected_type'] ?? 'N/A');
    $description = nl2br(htmlspecialchars($a['description'] ?? ''));
    $status = htmlspecialchars($a['status'] ?? '');
    $ip = htmlspecialchars($a['ip_address'] ?? '');

    // Status class
    $status_class = 'status-secondary';
    switch(strtolower($status)){
        case 'success': $status_class='status-success'; break;
        case 'failed': $status_class='status-failed'; break;
        case 'pending': $status_class='status-pending'; break;
    }

    $html .= "<tr>
        <td>{$a['activity_id']}</td>
        <td>".date('M j, Y g:i a', strtotime($a['created_at']))."</td>
        <td>{$activity_type}</td>
        <td>{$actor_name} ({$actor_type})</td>
        <td>{$affected_name} ({$affected_type})</td>
        <td>{$description}</td>
        <td class='{$status_class}'>{$status}</td>
        <td>{$ip}</td>
    </tr>";
}

$html .= '</table>';

// Page numbers in footer
$pdf->setPrintFooter(true);

// Output
$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('activities.pdf','I');
