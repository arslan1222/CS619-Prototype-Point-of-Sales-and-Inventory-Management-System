<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/functions.php';

if (isset($_GET['id'])) {
    $id = sanitize($_GET['id']);
    
    // Check if product has been sold
    $check_query = "SELECT COUNT(*) as count FROM transaction_items WHERE product_id = $id";
    $check_result = mysqli_query($conn, $check_query);
    $check = mysqli_fetch_assoc($check_result);
    
    if ($check['count'] == 0) {
        // No sales record, safe to delete
        $query = "DELETE FROM products WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Product deleted successfully";
        } else {
            $_SESSION['error'] = "Error deleting product: " . mysqli_error($conn);
        }
    } else {
        // Product has been sold, cannot delete
        $_SESSION['error'] = "Cannot delete product that has been sold";
    }
}

header('Location: products.php');
exit();
?>