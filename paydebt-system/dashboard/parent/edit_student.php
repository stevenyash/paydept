<?php
session_start();
require_once '../../config/database.php';

// Check if user is logged in and is a parent
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = intval($_POST['student_id']);
    $student_name = trim($_POST['student_name']);
    $class = trim($_POST['class']);
    $admission_number = trim($_POST['admission_number']);
    
    // Validate inputs
    if (empty($student_name) || empty($class) || empty($admission_number)) {
        $_SESSION['error'] = "All fields are required.";
        logActivity($pdo, "update_student", "Validation failed: missing fields", "parent", $_SESSION['user_id'], "Student", $student_id, "failed");
        header("Location: students.php");
        exit();
    }
    
    // Check if student belongs to this parent
    $check_query = "SELECT parent_id FROM Students WHERE student_id = :student_id";
    $check_stmt = $pdo->prepare($check_query);
    $check_stmt->bindParam(':student_id', $student_id);
    $check_stmt->execute();
    $student = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student['parent_id'] != $_SESSION['user_id']) {
        $_SESSION['error'] = "You are not authorized to edit this student.";
        logActivity($pdo, "update_student", "Unauthorized attempt to edit student ID $student_id", "parent", $_SESSION['user_id'], "Student", $student_id, "failed");
        header("Location: students.php");
        exit();
    }
    
    // Update student
    $update_query = "UPDATE Students 
                     SET student_name = :student_name, class = :class, admission_number = :admission_number 
                     WHERE student_id = :student_id";
    $update_stmt = $pdo->prepare($update_query);
    $update_stmt->bindParam(':student_name', $student_name);
    $update_stmt->bindParam(':class', $class);
    $update_stmt->bindParam(':admission_number', $admission_number);
    $update_stmt->bindParam(':student_id', $student_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success'] = "Student updated successfully!";
        logActivity($pdo, "update_student", "Student ID $student_id updated successfully", "parent", $_SESSION['user_id'], "Student", $student_id, "success");
    } else {
        $_SESSION['error'] = "Failed to update student. Please try again.";
        logActivity($pdo, "update_student", "Database error updating student ID $student_id", "parent", $_SESSION['user_id'], "Student", $student_id, "failed");
    }
    
    header("Location: students.php");
    exit();
} else {
    header("Location: students.php");
    exit();
}
?>
