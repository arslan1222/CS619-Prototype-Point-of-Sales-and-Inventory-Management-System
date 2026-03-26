<?php
require_once '../includes/auth.php';
requireCashier();
require_once '../includes/functions.php';

// Get today's sales for this cashier
$today_sales = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COALESCE(COUNT(*), 0) as count, COALESCE(SUM(grand_total), 0) as total 
     FROM transactions 
     WHERE user_id = {$_SESSION['user_id']} AND DATE(transaction_date) = CURDATE()"
));

// Get low stock alerts
$low_stock = mysqli_query($conn, 
    "SELECT COUNT(*) as count FROM products WHERE quantity <= low_stock_threshold"
);
$low_stock_count = mysqli_fetch_assoc($low_stock)['count'];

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

    .bg-custom {
        background: #610505;
        color: white;
    }
</style>

<div class="row">
    <div class="col-md-12">
        <h2>Cashier Dashboard</h2>
        <p>Welcome back, <?php echo $_SESSION['user_name']; ?>!</p>
    </div>
</div>

<div class="row mt-4">
    <div class="col-xl-4 col-md-6">
        <div class="card bg-custom text-white mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Today's Transactions</h6>
                        <h2 class="mt-2"><?php echo $today_sales['count']; ?></h2>
                    </div>
                    <i class="fas fa-receipt fa-3x opacity-50"></i>
                </div>
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a class="small text-white stretched-link" href="receipts.php">View Details</a>
                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4 col-md-6">
        <div class="card bg-custom text-white mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Today's Sales</h6>
                        <h2 class="mt-2"><?php echo formatCurrency($today_sales['total']); ?></h2>
                    </div>
                    <i class="fas fa-money-bill-wave fa-3x opacity-50"></i>
                </div>
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a class="small text-white stretched-link" href="receipts.php">View Details</a>
                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4 col-md-6">
        <div class="card bg-custom text-white mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Low Stock Alerts</h6>
                        <h2 class="mt-2"><?php echo $low_stock_count; ?></h2>
                    </div>
                    <i class="fas fa-exclamation-triangle fa-3x opacity-50"></i>
                </div>
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a class="small text-white stretched-link" href="#">Check Stock</a>
                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-2">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-shopping-cart"></i>
                Quick Actions
            </div>
            <div class="card-body text-center">
                <a href="pos.php" class="btn btn-custom btn-lg me-2">
                    <i class="fas fa-cash-register"></i> Open POS
                </a>
                <a href="receipts.php" class="btn btn-custom btn-lg">
                    <i class="fas fa-history"></i> View Receipts
                </a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>