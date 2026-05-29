<?php
// index.php - Main entry point, redirect to appropriate dashboard
require_once 'includes/auth.php';

if (isAdminLoggedIn()) {
    redirect('admin/dashboard');
} elseif (isEmployeeLoggedIn()) {
    redirect('employee/dashboard');
} else {
    redirect('admin/login');
}
?>
