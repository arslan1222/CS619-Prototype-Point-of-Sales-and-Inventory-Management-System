<?php
require_once '../includes/auth.php';
requireCashier();
require_once '../includes/functions.php';

// Set content type to JSON
header('Content-Type: application/json');

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit();
}

// Start transaction
mysqli_begin_transaction($conn);

try {
    // Calculate subtotal
    $subtotal = 0;
    foreach ($input['items'] as $item) {
        $subtotal += $item['total'];
    }
    
    // Calculate discount amount
    $discount_percent = $input['discount'];
    $discount_amount = ($subtotal * $discount_percent) / 100;
    $grand_total = $input['grand_total'];
    
    // Generate invoice number
    $invoice_no = generateInvoiceNo();
    
    // Insert transaction
    $query = "INSERT INTO transactions (invoice_no, customer_id, user_id, total_amount, discount, grand_total, payment_method) 
              VALUES ('$invoice_no', {$input['customer_id']}, {$_SESSION['user_id']}, $subtotal, $discount_amount, $grand_total, 'Cash')";
    
    if (!mysqli_query($conn, $query)) {
        throw new Exception('Error inserting transaction: ' . mysqli_error($conn));
    }
    
    $transaction_id = mysqli_insert_id($conn);
    
    // Prepare items array with names for response
    $response_items = [];
    
    // Insert transaction items and update stock
    foreach ($input['items'] as $item) {
        // Insert transaction item
        $item_query = "INSERT INTO transaction_items (transaction_id, product_id, quantity, price, total) 
                       VALUES ($transaction_id, {$item['product_id']}, {$item['quantity']}, {$item['price']}, {$item['total']})";
        
        if (!mysqli_query($conn, $item_query)) {
            throw new Exception('Error inserting transaction item: ' . mysqli_error($conn));
        }
        
        // Update stock
        updateStock($item['product_id'], $item['quantity']);
        
        $product_query = mysqli_query($conn, "SELECT name FROM products WHERE id = {$item['product_id']}");
        $product = mysqli_fetch_assoc($product_query);
        
        $response_items[] = [
            'product_id' => $item['product_id'],
            'name' => $product['name'],
            'quantity' => $item['quantity'],
            'price' => $item['price'],
            'total' => $item['total']
        ];
    }
    
    mysqli_commit($conn);
    
    $response = [
        'success' => true,
        'invoice_no' => $invoice_no,
        'date' => date('d-m-Y H:i:s'),
        'cashier' => $_SESSION['user_name'],
        'subtotal' => $subtotal,
        'discount_amount' => $discount_amount,
        'grand_total' => $grand_total,
        'items' => $response_items 
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

exit();
?>