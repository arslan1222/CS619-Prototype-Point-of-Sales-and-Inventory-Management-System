<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/functions.php';

if (isset($_GET['id'])) {
    $id = sanitize($_GET['id']);
    
    // Don't allow deleting walk-in customer (ID 1)
    if ($id == 1) {
        $_SESSION['error'] = "Cannot delete the default walk-in customer";
    } else {
        // Check if customer has transactions
        $check_query = "SELECT COUNT(*) as count FROM transactions WHERE customer_id = $id";
        $check_result = mysqli_query($conn, $check_query);
        $check = mysqli_fetch_assoc($check_result);
        
        if ($check['count'] == 0) {
            // No transactions, safe to delete
            $query = "DELETE FROM customers WHERE id = $id";
            if (mysqli_query($conn, $query)) {
                $_SESSION['success'] = "Customer deleted successfully";
            } else {
                $_SESSION['error'] = "Error deleting customer: " . mysqli_error($conn);
            }
        } else {
            // Customer has transactions, cannot delete
            $_SESSION['error'] = "Cannot delete customer with transaction history";
        }
    }
}

header('Location: customers.php');
exit();
?>