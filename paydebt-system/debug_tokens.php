<?php
// debug_password.php
session_start();
require_once 'config/database.php';

if (!isset($_GET['role']) || !isset($_GET['login'])) {
    die("Please provide role and login parameters");
}

$role = $_GET['role'];
$login = $_GET['login'];

// Determine table and field based on role
switch ($role) {
    case 'parent':
        $table = 'Parents';
        $login_field = 'phone_number';
        break;
    case 'school':
        $table = 'Schools';
        $login_field = 'phone_number';
        break;
    case 'mfi':
        $table = 'MicroFinance';
        $login_field = 'phone';
        break;
    case 'admin':
        $table = 'Admins';
        $login_field = 'email';
        break;
    default:
        die("Invalid role");
}

// Query the user
$query = "SELECT * FROM $table WHERE $login_field = :login";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':login', $login);
$stmt->execute();

if ($stmt->rowCount() == 1) {
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<h2>User Details for $role: $login</h2>";
    echo "<pre>";
    print_r($user);
    echo "</pre>";
    
    // Test password hashing
    if (isset($_GET['test_password'])) {
        $test_password = $_GET['test_password'];
        $hashed_test = md5($test_password);
        echo "<h3>Password Test</h3>";
        echo "Input password: $test_password<br>";
        echo "MD5 hash: $hashed_test<br>";
        echo "Stored hash: " . $user['password_hash'] . "<br>";
        echo "Match: " . ($hashed_test === $user['password_hash'] ? "YES" : "NO");
    }
} else {
    echo "User not found";
}
?>