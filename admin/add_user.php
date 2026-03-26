<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = sanitize($_POST['password']);
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $role = sanitize($_POST['role']);
    
    // Check if username exists
    $check = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['error'] = "Username already exists";
    } else {
        $query = "INSERT INTO users (username, password, full_name, email, role) 
                  VALUES ('$username', '$password', '$full_name', '$email', '$role')";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "User added successfully";
        } else {
            $_SESSION['error'] = "Error adding user: " . mysqli_error($conn);
        }
    }
}

header('Location: users.php');
exit();
?>