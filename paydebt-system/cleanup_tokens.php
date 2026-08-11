<?php
require_once 'config/database.php';

// Delete tokens that expired more than 24 hours ago
$query = "DELETE FROM PasswordResetTokens WHERE expires_at < DATE_SUB(NOW(), INTERVAL 1 DAY)";
$stmt = $pdo->prepare($query);
$stmt->execute();

echo "Expired tokens cleaned up successfully.";
?>