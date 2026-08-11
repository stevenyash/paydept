<?php
require_once __DIR__ . '/../../src/Database/Connection.php';

/**
 * Transaction Model - reusable data access
 */
class Transaction {
    private $pdo;

    public function __construct() {
        $this->pdo = DatabaseConnection::getInstance();
    }

    public function findByMerchant(string $merchantId, string $checkoutId): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM Org_mpesa_data WHERE MerchantRequestID = ? AND CheckoutRequestID = ? LIMIT 1");
        $stmt->execute([$merchantId, $checkoutId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function insert(array $data): bool {
        $stmt = $this->pdo->prepare("INSERT INTO Org_mpesa_data (MerchantRequestID, CheckoutRequestID, ResultCode, ResultDesc, Amount, MpesaReceiptNumber, TransactionDate, PhoneNumber, TransactionDesc, CollectorName, DebtorName, DebtorPhone, Debt, RequestDate, OrganizationName, Indemnity, Messg, CollMessg, Processed, ServiceFee, TaxAmount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['MerchantRequestID'],
            $data['CheckoutRequestID'],
            $data['ResultCode'],
            $data['ResultDesc'],
            $data['Amount'],
            $data['MpesaReceiptNumber'],
            $data['TransactionDate'],
            $data['PhoneNumber'],
            $data['TransactionDesc'],
            $data['CollectorName'],
            $data['DebtorName'],
            $data['DebtorPhone'],
            $data['Debt'],
            $data['RequestDate'],
            $data['OrganizationName'],
            $data['Indemnity'],
            $data['Messg'],
            $data['CollMessg'],
            $data['Processed'],
            $data['ServiceFee'],
            $data['TaxAmount'],
        ]);
    }

    public function updateStatus(string $merchantId, string $checkoutId, array $fields): bool {
        $sets = [];
        $params = [];
        foreach ($fields as $k => $v) {
            $sets[] = "$k = ?";
            $params[] = $v;
        }
        $params[] = $merchantId;
        $params[] = $checkoutId;
        $stmt = $this->pdo->prepare("UPDATE Org_mpesa_data SET " . implode(', ', $sets) . " WHERE MerchantRequestID = ? AND CheckoutRequestID = ?");
        return $stmt->execute($params);
    }

    public function deletePending(string $merchantId, string $checkoutId): bool {
        $stmt = $this->pdo->prepare("DELETE FROM pending_payments WHERE MerchantRequestID = ? AND CheckoutRequestID = ?");
        return $stmt->execute([$merchantId, $checkoutId]);
    }
}
