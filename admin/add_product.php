<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $category_id = sanitize($_POST['category_id']);
    $price = sanitize($_POST['price']);
    $quantity = sanitize($_POST['quantity']);
    $threshold = sanitize($_POST['low_stock_threshold']);
    $barcode = sanitize($_POST['barcode']);
    $description = sanitize($_POST['description']);
    
    $query = "INSERT INTO products (name, category_id, price, quantity, low_stock_threshold, barcode, description) 
              VALUES ('$name', '$category_id', '$price', '$quantity', '$threshold', '$barcode', '$description')";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Product added successfully";
    } else {
        $_SESSION['error'] = "Error adding product: " . mysqli_error($conn);
    }
}

header('Location: products.php');
exit();
?>