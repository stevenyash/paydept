<?php
require_once '../../config/database.php';

// Clean up expired transactions (run this as a cron job daily)
try {
    $query = "UPDATE Transactions SET status = 'Expired' 
              WHERE status = 'Pending' 
              AND expires_at IS NOT NULL 
              AND expires_at < NOW()";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    
    $affected = $stmt->rowCount();
    error_log("Cleaned up $affected expired transactions");
    
} catch (Exception $e) {
    error_log("Error cleaning up expired transactions: " . $e->getMessage());
}