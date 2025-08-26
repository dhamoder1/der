<?php
// admin/auth.php - Admin authentication middleware
session_start();

// Check if user is logged in and is admin
function isAdmin() {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        return false;
    }
    return true;
}

// Redirect to login if not admin
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ../login.php');
        exit();
    }
}

// Get current admin user
function getAdminUser() {
    return $_SESSION['user'] ?? null;
}
?>
