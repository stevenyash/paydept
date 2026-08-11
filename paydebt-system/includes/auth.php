<?php
// Authentication functions

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../../login.php");
        exit();
    }
}

function require_role($allowed_roles) {
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], (array)$allowed_roles)) {
        header("Location: ../../login.php");
        exit();
    }
}

function get_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function get_user_role() {
    return $_SESSION['role'] ?? null;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}
?>