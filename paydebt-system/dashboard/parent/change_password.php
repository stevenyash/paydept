<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is a parent
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../../login.php");
    exit();
}

$parent_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "All password fields are required.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match.";
    } elseif (strlen($new_password) < 8) {
        $error = "New password must be at least 8 characters long.";
    } else {
        try {
            // Get current password hash
            $query = "SELECT password_hash FROM Parents WHERE parent_id = :parent_id";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':parent_id', $parent_id);
            $stmt->execute();
            $parent = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($parent && md5($current_password) === $parent['password_hash']) {
                // Update password
                $new_password_hash = md5($new_password);
                $update_query = "UPDATE Parents SET password_hash = :password_hash WHERE parent_id = :parent_id";
                $stmt = $pdo->prepare($update_query);
                $stmt->bindParam(':password_hash', $new_password_hash);
                $stmt->bindParam(':parent_id', $parent_id);
                
                if ($stmt->execute()) {
                    $success = "Password changed successfully!";
                    logActivity($pdo, "change_password", "Parent changed password successfully", "parent", $parent_id, "Parents", $parent_id, "success");

                } else {
                    $error = "Failed to change password. Please try again.";
                    logActivity($pdo, "change_password", "Parent failed to change password in DB", "parent", $parent_id, "Parents", $parent_id, "failed");

                }
            } else {
                $error = "Current password is incorrect.";
                logActivity($pdo, "change_password", "Parent entered wrong current password", "parent", $parent_id, "Parents", $parent_id, "failed");

            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
            logActivity($pdo, "change_password", "Database error during password change: " . $e->getMessage(), "parent", $parent_id, "Parents", $parent_id, "failed");

        }
    }
}

// Redirect back to settings page with message
$_SESSION['password_change_message'] = $success ?: $error;
$_SESSION['message_type'] = $success ? 'success' : 'error';
header("Location: settings.php");
exit();