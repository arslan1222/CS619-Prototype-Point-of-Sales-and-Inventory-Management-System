<?php
// Include database connection
require_once __DIR__ . '/../config/database.php';

// Function to sanitize input
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(trim($data)));
}

// Function to generate invoice number
function generateInvoiceNo() {
    return 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
}

// Function to update stock after sale
function updateStock($product_id, $quantity_sold) {
    global $conn;
    $query = "UPDATE products SET quantity = quantity - $quantity_sold WHERE id = $product_id";
    mysqli_query($conn, $query);
    
    // Check low stock
    checkLowStock($product_id);
}

// Function to check low stock
function checkLowStock($product_id) {
    global $conn;
    $query = "SELECT * FROM products WHERE id = $product_id";
    $result = mysqli_query($conn, $query);
    $product = mysqli_fetch_assoc($result);
    
    if ($product['quantity'] <= $product['low_stock_threshold']) {
        // Insert low stock alert
        $insert = "INSERT INTO low_stock_alerts (product_id, current_quantity, threshold) 
                   VALUES ($product_id, {$product['quantity']}, {$product['low_stock_threshold']})";
        mysqli_query($conn, $insert);
    }
}

// Function to get low stock products
function getLowStockProducts() {
    global $conn;
    $query = "SELECT p.*, c.name as category_name 
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              WHERE p.quantity <= p.low_stock_threshold";
    return mysqli_query($conn, $query);
}

// Function to format currency
function formatCurrency($amount) {
    return 'Rs' . number_format($amount, 2);
}

// Function to get user by id
function getUserById($user_id) {
    global $conn;
    $query = "SELECT * FROM users WHERE id = $user_id";
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result);
}
?>