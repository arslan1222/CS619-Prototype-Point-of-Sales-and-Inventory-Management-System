<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = sanitize($_POST['id']);
    $name = sanitize($_POST['name']);
    $category_id = sanitize($_POST['category_id']);
    $price = sanitize($_POST['price']);
    $quantity = sanitize($_POST['quantity']);
    $threshold = sanitize($_POST['low_stock_threshold']);
    $barcode = sanitize($_POST['barcode']);
    
    $query = "UPDATE products SET 
              name = '$name',
              category_id = '$category_id',
              price = '$price',
              quantity = '$quantity',
              low_stock_threshold = '$threshold',
              barcode = '$barcode'
              WHERE id = $id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Product updated successfully";
    } else {
        $_SESSION['error'] = "Error updating product: " . mysqli_error($conn);
    }
}

header('Location: products.php');
exit();
?>