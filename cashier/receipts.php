<?php
require_once '../includes/auth.php';
requireCashier();
require_once '../includes/functions.php';

// Get today's transactions for this cashier
$transactions = mysqli_query($conn, 
    "SELECT t.*, c.name as customer_name 
     FROM transactions t 
     LEFT JOIN customers c ON t.customer_id = c.id 
     WHERE t.user_id = {$_SESSION['user_id']} 
     ORDER BY t.transaction_date DESC"
);

include '../includes/header.php';
?>

<style>
    .btn-custom {
        background: #610505;
        color: white;
        border: 1px solid #610505;
    }
    .btn-custom:hover {
        color: white;
        border: 1px solid #b40808;
    }
</style>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>My Receipts</h2>
    </div>
</div>

<!-- Transactions List -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-primary">
                    <tr>
                        <th>Invoice No</th>
                        <th>Date & Time</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Discount</th>
                        <th>Grand Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($transactions) > 0): ?>
                        <?php while($trans = mysqli_fetch_assoc($transactions)): 
                            // Get items for this transaction
                            $items_query = mysqli_query($conn, 
                                "SELECT ti.*, p.name as product_name 
                                 FROM transaction_items ti 
                                 JOIN products p ON ti.product_id = p.id 
                                 WHERE ti.transaction_id = {$trans['id']}"
                            );
                            $item_count = mysqli_num_rows($items_query);
                        ?>
                        <tr>
                            <td><?php echo $trans['invoice_no']; ?></td>
                            <td><?php echo date('d-m-Y H:i', strtotime($trans['transaction_date'])); ?></td>
                            <td><?php echo $trans['customer_name'] ?? 'Walk-in Customer'; ?></td>
                            <td><?php echo $item_count; ?> items</td>
                            <td><?php echo formatCurrency($trans['total_amount']); ?></td>
                            <td><?php echo formatCurrency($trans['discount']); ?></td>
                            <td><strong><?php echo formatCurrency($trans['grand_total']); ?></strong></td>
                            <td>
                                <button class="btn btn-sm btn-custom" onclick="viewReceipt(<?php echo $trans['id']; ?>)">
                                    <i class="fas fa-receipt"></i> View
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">No transactions found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div class="modal fade" id="receiptModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Transaction Receipt</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="receiptContent">
                <!-- Receipt content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>