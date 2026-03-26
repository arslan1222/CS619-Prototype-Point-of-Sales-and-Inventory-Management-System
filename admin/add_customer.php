<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $phone = sanitize($_POST['phone']);
    $email = sanitize($_POST['email']);
    $address = sanitize($_POST['address']);
    
    $query = "INSERT INTO customers (name, phone, email, address) 
              VALUES ('$name', '$phone', '$email', '$address')";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Customer added successfully";
    } else {
        $_SESSION['error'] = "Error adding customer: " . mysqli_error($conn);
    }
}

header('Location: customers.php');
exit();
?>