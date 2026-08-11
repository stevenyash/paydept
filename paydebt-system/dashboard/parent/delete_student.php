<?php
session_start();
require_once '../../config/database.php';

// Check if user is logged in and is a parent
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../../login.php");
    exit();
}

if (isset($_GET['id'])) {
    $student_id = intval($_GET['id']);
    
    // Check if student belongs to this parent
    $check_query = "SELECT parent_id FROM Students WHERE student_id = :student_id";
    $check_stmt = $pdo->prepare($check_query);
    $check_stmt->bindParam(':student_id', $student_id);
    $check_stmt->execute();
    $student = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student['parent_id'] != $_SESSION['user_id']) {
        $_SESSION['error'] = "You are not authorized to delete this student.";
        logActivity($pdo, "delete_student", "Unauthorized attempt to delete student ID $student_id", "parent", $_SESSION['user_id'], "Student", $student_id, "failed");
        header("Location: students.php");
        exit();
    }
    
    // Delete student
    $delete_query = "DELETE FROM Students WHERE student_id = :student_id";
    $delete_stmt = $pdo->prepare($delete_query);
    $delete_stmt->bindParam(':student_id', $student_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success'] = "Student removed successfully!";
        logActivity($pdo, "delete_student", "Student ID $student_id deleted by parent ID {$_SESSION['user_id']}", "parent", $_SESSION['user_id'], "Student", $student_id, "success");
    } else {
        $_SESSION['error'] = "Failed to remove student. Please try again.";
        logActivity($pdo, "delete_student", "Failed to delete student ID $student_id", "parent", $_SESSION['user_id'], "Student", $student_id, "failed");
    }
    
    header("Location: students.php");
    exit();
} else {
    header("Location: students.php");
    exit();
}
?>