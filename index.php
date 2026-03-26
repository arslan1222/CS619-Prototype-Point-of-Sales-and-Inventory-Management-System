<?php
require_once 'includes/auth.php';
requireLogin();

// Redirect based on role
if (hasRole('Admin')) {
    header('Location: admin/dashboard.php');
} elseif (hasRole('Cashier')) {
    header('Location: cashier/dashboard.php');
} elseif (hasRole('Manager')) {
    header('Location: admin/dashboard.php');
} else {
    header('Location: login.php');
}
exit();
?>