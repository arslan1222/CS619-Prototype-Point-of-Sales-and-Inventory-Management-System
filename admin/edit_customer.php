<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = sanitize($_POST['id']);
    $name = sanitize($_POST['name']);
    $phone = sanitize($_POST['phone']);
    $email = sanitize($_POST['email']);
    $address = sanitize($_POST['address']);
    
    $query = "UPDATE customers SET 
              name = '$name',
              phone = '$phone',
              email = '$email',
              address = '$address'
              WHERE id = $id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Customer updated successfully";
    } else {
        $_SESSION['error'] = "Error updating customer: " . mysqli_error($conn);
    }
}

header('Location: customers.php');
exit();
?>