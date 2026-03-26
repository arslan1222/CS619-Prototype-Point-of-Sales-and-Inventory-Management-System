<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = sanitize($_POST['id']);
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $role = sanitize($_POST['role']);
    $status = sanitize($_POST['status']);
    
    $query = "UPDATE users SET 
              full_name = '$full_name',
              email = '$email',
              role = '$role',
              status = '$status'
              WHERE id = $id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "User updated successfully";
    } else {
        $_SESSION['error'] = "Error updating user: " . mysqli_error($conn);
    }
}

header('Location: users.php');
exit();
?>