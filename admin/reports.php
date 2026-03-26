<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/functions.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get date range with validation
$start_date = isset($_GET['start_date']) && !empty($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) && !empty($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Validate dates
if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $start_date) || !preg_match("/^\d{4}-\d{2}-\d{2}$/", $end_date)) {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-d');
}

// Debug: Check if there are any transactions at all
$check_transactions = mysqli_query($conn, "SELECT COUNT(*) as total FROM transactions");
$total_transactions = mysqli_fetch_assoc($check_transactions)['total'];

// Debug query to see what's in the date range
$debug_query = "SELECT COUNT(*) as count FROM transactions 
                WHERE DATE(transaction_date) BETWEEN '$start_date' AND '$end_date'";
$debug_result = mysqli_query($conn, $debug_query);
$date_range_count = mysqli_fetch_assoc($debug_result)['count'];

// Sales report query with error checking
$sales_query = "SELECT t.*, u.full_name as cashier_name, c.name as customer_name 
                FROM transactions t 
                JOIN users u ON t.user_id = u.id 
                LEFT JOIN customers c ON t.customer_id = c.id 
                WHERE DATE(t.transaction_date) BETWEEN '$start_date' AND '$end_date'
                ORDER BY t.transaction_date DESC";

$sales_result = mysqli_query($conn, $sales_query);

if (!$sales_result) {
    die("Error in sales query: " . mysqli_error($conn));
}

// Summary statistics with error checking
$summary_query = "SELECT 
                    COUNT(*) as total_transactions,
                    COALESCE(SUM(grand_total), 0) as total_sales,
                    COALESCE(AVG(grand_total), 0) as avg_sale,
                    COUNT(DISTINCT customer_id) as unique_customers
                  FROM transactions 
                  WHERE DATE(transaction_date) BETWEEN '$start_date' AND '$end_date'";

$summary_result = mysqli_query($conn, $summary_query);
if (!$summary_result) {
    die("Error in summary query: " . mysqli_error($conn));
}
$summary = mysqli_fetch_assoc($summary_result);

// Top products query with error checking
$top_products_query = "SELECT p.name, COALESCE(SUM(ti.quantity), 0) as total_sold, COALESCE(SUM(ti.total), 0) as revenue
                      FROM transaction_items ti
                      JOIN products p ON ti.product_id = p.id
                      JOIN transactions t ON ti.transaction_id = t.id
                      WHERE DATE(t.transaction_date) BETWEEN '$start_date' AND '$end_date'
                      GROUP BY p.id, p.name
                      ORDER BY total_sold DESC
                      LIMIT 5";

$top_products = mysqli_query($conn, $top_products_query);
if (!$top_products) {
    die("Error in top products query: " . mysqli_error($conn));
}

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
    .debug-info {
        background: #f8d7da;
        border: 1px solid #f5c6cb;
        color: #721c24;
        padding: 10px;
        margin-bottom: 20px;
        border-radius: 5px;
    }
    .text-custom {
        color: #610505;
    }
</style>

<div class="row mb-3">
    <div class="col-md-6">
        <h2 class="text-custom">Sales Reports</h2>
    </div>
    <div class="col-md-6 text-end">
        <button onclick="exportToExcel()" class="btn btn-custom">
            <i class="fas fa-file-excel"></i> Export to Excel
        </button>
    </div>
</div>

<!-- Date Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3" id="reportForm">
            <div class="col-md-4">
                <label for="start_date" class="form-label">Start Date</label>
                <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>" required>
            </div>
            <div class="col-md-4">
                <label for="end_date" class="form-label">End Date</label>
                <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>" required>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-custom">
                    <i class="fas fa-filter"></i> Generate Report
                </button>
                <a href="reports.php" class="btn btn-secondary ms-2">
                    <i class="fas fa-redo"></i> Reset to Current Month
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Quick Date Filters -->
<div class="row mb-3">
    <div class="col-md-12">
        <div class="btn-group" role="group">
            <button type="button" class="btn btn-custom" onclick="setDateRange('today')">Today</button>
            <button type="button" class="btn btn-custom" onclick="setDateRange('yesterday')">Yesterday</button>
            <button type="button" class="btn btn-custom" onclick="setDateRange('week')">This Week</button>
            <button type="button" class="btn btn-custom" onclick="setDateRange('month')">This Month</button>
            <button type="button" class="btn btn-custom" onclick="setDateRange('lastmonth')">Last Month</button>
        </div>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="card bg-custom text-white">
            <div class="card-body">
                <h6 class="text-white-50">Total Transactions</h6>
                <h3><?php echo $summary['total_transactions']; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card bg-custom text-white">
            <div class="card-body">
                <h6 class="text-white-50">Total Sales</h6>
                <h3><?php echo formatCurrency($summary['total_sales']); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card bg-custom text-white">
            <div class="card-body">
                <h6 class="text-white-50">Average Sale</h6>
                <h3><?php echo formatCurrency($summary['avg_sale']); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card bg-custom text-white">
            <div class="card-body">
                <h6 class="text-white-50">Unique Customers</h6>
                <h3><?php echo $summary['unique_customers']; ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Sales Table -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-list me-1"></i>
                Sales Details (<?php echo mysqli_num_rows($sales_result); ?> transactions)
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="salesTable">
                        <thead>
                            <tr>
                                <th>Invoice No</th>
                                <th>Date</th>
                                <th>Cashier</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Discount</th>
                                <th>Grand Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($sales_result) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($sales_result)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['invoice_no']); ?></td>
                                    <td><?php echo date('d-m-Y H:i', strtotime($row['transaction_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['cashier_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['customer_name'] ?? 'Walk-in Customer'); ?></td>
                                    <td class="text-end"><?php echo formatCurrency($row['total_amount']); ?></td>
                                    <td class="text-end"><?php echo formatCurrency($row['discount']); ?></td>
                                    <td class="text-end"><strong><?php echo formatCurrency($row['grand_total']); ?></strong></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">
                                        <div class="alert alert-info mb-0">
                                            <i class="fas fa-info-circle"></i> 
                                            No transactions found for the selected date range (<?php echo $start_date; ?> to <?php echo $end_date; ?>).
                                            <br>
                                            <small>Try selecting a different date range or make some sales first.</small>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Top Products -->
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-chart-pie me-1"></i>
                Top Selling Products
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-end">Qty Sold</th>
                                <th class="text-end">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($top_products) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($top_products)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td class="text-end"><?php echo $row['total_sold']; ?></td>
                                    <td class="text-end"><?php echo formatCurrency($row['revenue']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">
                                        <i class="fas fa-chart-line"></i> No sales data available
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Quick date range functions
function setDateRange(range) {
    let today = new Date();
    let startDate, endDate;
    
    switch(range) {
        case 'today':
            startDate = formatDate(today);
            endDate = formatDate(today);
            break;
        case 'yesterday':
            let yesterday = new Date(today);
            yesterday.setDate(yesterday.getDate() - 1);
            startDate = formatDate(yesterday);
            endDate = formatDate(yesterday);
            break;
        case 'week':
            let firstDay = new Date(today.setDate(today.getDate() - today.getDay()));
            let lastDay = new Date(today.setDate(today.getDate() - today.getDay() + 6));
            startDate = formatDate(firstDay);
            endDate = formatDate(lastDay);
            break;
        case 'month':
            startDate = formatDate(new Date(today.getFullYear(), today.getMonth(), 1));
            endDate = formatDate(new Date(today.getFullYear(), today.getMonth() + 1, 0));
            break;
        case 'lastmonth':
            startDate = formatDate(new Date(today.getFullYear(), today.getMonth() - 1, 1));
            endDate = formatDate(new Date(today.getFullYear(), today.getMonth(), 0));
            break;
    }
    
    document.getElementById('start_date').value = startDate;
    document.getElementById('end_date').value = endDate;
    document.getElementById('reportForm').submit();
}

function formatDate(date) {
    let d = new Date(date);
    let month = '' + (d.getMonth() + 1);
    let day = '' + d.getDate();
    let year = d.getFullYear();
    
    if (month.length < 2) month = '0' + month;
    if (day.length < 2) day = '0' + day;
    
    return [year, month, day].join('-');
}

// Export to Excel function
function exportToExcel() {
    let table = document.getElementById('salesTable');
    let html = table.outerHTML;
    let url = 'data:application/vnd.ms-excel,' + escape(html);
    let link = document.createElement('a');
    link.download = 'sales_report_' + document.getElementById('start_date').value + '_to_' + document.getElementById('end_date').value + '.xls';
    link.href = url;
    link.click();
}

// Validate dates
document.getElementById('reportForm').addEventListener('submit', function(e) {
    let start = new Date(document.getElementById('start_date').value);
    let end = new Date(document.getElementById('end_date').value);
    
    if (end < start) {
        e.preventDefault();
        alert('End date cannot be before start date');
    }
});
</script>

<?php include '../includes/footer.php'; ?>