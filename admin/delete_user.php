<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/functions.php';

if (isset($_GET['id'])) {
    $id = sanitize($_GET['id']);
    
    // Don't allow deleting own account
    if ($id == $_SESSION['user_id']) {
        $_SESSION['error'] = "You cannot delete your own account";
    } else {
        $query = "DELETE FROM users WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "User deleted successfully";
        } else {
            $_SESSION['error'] = "Error deleting user: " . mysqli_error($conn);
        }
    }
}

header('Location: users.php');
exit();
?>