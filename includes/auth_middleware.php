<?php
// includes/auth_middleware.php
require_once __DIR__ . '/functions.php';

function requireLogin() {
    if (!isLoggedIn()) {
        setFlashMessage('error', 'Please log in to access this page.');
        redirect('/Campus Auction System/auth/login.php');
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        setFlashMessage('error', 'Unauthorized access.');
        redirect('/Campus Auction System/index.php');
    }
}

function requireStaffOrAdmin() {
    requireLogin();
    if (!isAdmin() && !isStaff()) {
        setFlashMessage('error', 'Only staff can perform this action.');
        redirect('/Campus Auction System/dashboard/index.php');
    }
}
?>
