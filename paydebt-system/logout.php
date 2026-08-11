<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Log activity before destroying session
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    logActivity(
        $pdo,
        "logout",
        "User logged out",
        $_SESSION['role'],
        $_SESSION['user_id'],
        "Logout",
        null,
        "success"
    );
}

session_unset();
session_destroy();

header("Location: index.php");
exit();
?>
