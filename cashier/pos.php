<?php
require_once '../includes/auth.php';
requireCashier();
require_once '../includes/functions.php';

$products = mysqli_query($conn, "SELECT p.*, c.name as category_name 
                                FROM products p 
                                LEFT JOIN categories c ON p.category_id = c.id 
                                WHERE p.quantity > 0 
                                ORDER BY p.name");

$customers = mysqli_query($conn, "SELECT * FROM customers ORDER BY name");

include '../includes/header.php';
?>

<style>
    .pos-container {
        min-height: calc(100vh - 150px);
    }
    .product-grid {
        height: 500px;
        overflow-y: auto;
    }
    .product-card {
        cursor: pointer;
        transition: transform 0.2s;
        border: 1px solid #dee2e6;
        margin-bottom: 10px;
    }
    .product-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        border-color: #007bff;
    }
    .cart-items {
        max-height: 400px;
        overflow-y: auto;
    }
    .cart-item {
        background: #f8f9fa;
        padding: 10px;
        margin-bottom: 5px;
        border-radius: 5px;
    }
    .grand-total {
        font-size: 24px;
        font-weight: bold;
        color: #28a745;
    }
    .out-of-stock {
        opacity: 0.5;
        pointer-events: none;
    }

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

<div class="row pos-container">
    <div class="col-md-12 mb-3">
        <h2>Point of Sale</h2>
    </div>
    
    <!-- Left Panel - Products -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header bg-custom text-white">
                <h5 class="mb-0"><i class="fas fa-search"></i> Search Products</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-8">
                        <input type="text" class="form-control" id="searchProduct" placeholder="Search by name or category...">
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" id="categoryFilter">
                            <option value="">All Categories</option>
                            <?php 
                            $cats = mysqli_query($conn, "SELECT * FROM categories");
                            while($cat = mysqli_fetch_assoc($cats)): 
                            ?>
                            <option value="<?php echo $cat['name']; ?>"><?php echo $cat['name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                
                <div class="product-grid" id="productGrid">
                    <div class="row">
                        <?php while($product = mysqli_fetch_assoc($products)): ?>
                        <div class="col-md-4 product-item" 
                             data-name="<?php echo strtolower($product['name']); ?>"
                             data-category="<?php echo strtolower($product['category_name'] ?? ''); ?>">
                            <div class="card product-card <?php echo $product['quantity'] <= 0 ? 'out-of-stock' : ''; ?>" 
                                 onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>', <?php echo $product['price']; ?>, <?php echo $product['quantity']; ?>)">
                                <div class="card-body">
                                    <h6 class="card-title"><?php echo $product['name']; ?></h6>
                                    <p class="card-text">
                                        <strong><?php echo formatCurrency($product['price']); ?></strong><br>
                                        <small class="text-muted">Stock: <?php echo $product['quantity']; ?></small>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Right Panel - Cart -->
    <div class="col-md-5">
        <div class="card">
            <div class="card-header bg-custom text-white">
                <h5 class="mb-0"><i class="fas fa-shopping-cart"></i> Shopping Cart</h5>
            </div>
            <div class="card-body">
                <!-- Customer Selection -->
                <div class="mb-3">
                    <label for="customer_id" class="form-label">Customer</label>
                    <div class="input-group">
                        <select class="form-select" id="customer_id">
                            <option value="1">Walk-in Customer</option>
                            <?php 
                            mysqli_data_seek($customers, 0);
                            while($customer = mysqli_fetch_assoc($customers)): 
                                if($customer['id'] != 1):
                            ?>
                            <option value="<?php echo $customer['id']; ?>"><?php echo htmlspecialchars($customer['name']); ?> (<?php echo htmlspecialchars($customer['phone']); ?>)</option>
                            <?php 
                                endif;
                            endwhile; 
                            ?>
                        </select>
                        <button class="btn btn-custom" type="button">
                            <i class="fas fa-plus"></i> New
                        </button>
                    </div>
                </div>
                
                <!-- Cart Items -->
                <div class="cart-items mb-3" id="cartItems">
                    <!-- Cart items will be displayed here -->
                </div>
                
                <!-- Cart Summary -->
                <div class="card bg-light mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span id="subtotal">Rs0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Discount (%):</span>
                            <div class="col-4">
                                <input type="number" class="form-control form-control-sm" id="discount" value="0" min="0" max="100" onchange="calculateTotal()">
                            </div>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <strong>Grand Total:</strong>
                            <strong class="grand-total" id="grandTotal">Rs: 0.00</strong>
                        </div>
                    </div>
                </div>
                
                <!-- Checkout Button -->
                <div class="d-grid gap-2">
                    <button class="btn btn-custom btn-lg" onclick="checkout()" id="checkoutBtn" disabled>
                        <i class="fas fa-check-circle"></i> Checkout
                    </button>
                    <button class="btn btn-danger" onclick="clearCart()">
                        <i class="fas fa-trash"></i> Clear Cart
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div class="modal fade" id="receiptModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Payment Receipt</h5>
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

<script>
// Cart array
let cart = [];

// Search and filter functionality
document.getElementById('searchProduct').addEventListener('keyup', filterProducts);
document.getElementById('categoryFilter').addEventListener('change', filterProducts);

function filterProducts() {
    let searchText = document.getElementById('searchProduct').value.toLowerCase();
    let category = document.getElementById('categoryFilter').value.toLowerCase();
    
    document.querySelectorAll('.product-item').forEach(item => {
        let name = item.dataset.name;
        let itemCategory = item.dataset.category;
        let matchesSearch = name.includes(searchText);
        let matchesCategory = category === '' || itemCategory.includes(category);
        
        if (matchesSearch && matchesCategory) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}

// Add to cart function
function addToCart(id, name, price, stock) {
    // Check if item already in cart
    let existingItem = cart.find(item => item.id === id);
    
    if (existingItem) {
        if (existingItem.quantity < stock) {
            existingItem.quantity++;
            existingItem.total = existingItem.quantity * price;
        } else {
            alert('Cannot add more than available stock!');
            return;
        }
    } else {
        if (stock > 0) {
            cart.push({
                id: id,
                name: name,
                price: price,
                quantity: 1,
                total: price,
                stock: stock
            });
        } else {
            alert('Product out of stock!');
            return;
        }
    }
    
    updateCartDisplay();
}

// Update cart display
function updateCartDisplay() {
    let cartHtml = '';
    let subtotal = 0;
    
    cart.forEach((item, index) => {
        subtotal += item.total;
        cartHtml += `
            <div class="cart-item">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong>${item.name}</strong><br>
                        <small>${formatCurrency(item.price)} x ${item.quantity}</small>
                    </div>
                    <div>
                        <strong>${formatCurrency(item.total)}</strong>
                        <button class="btn btn-sm btn-danger ms-2" onclick="removeFromCart(${index})">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-1">
                    <button class="btn btn-sm btn-secondary" onclick="updateQuantity(${index}, -1)">-</button>
                    <span class="mx-2">${item.quantity}</span>
                    <button class="btn btn-sm btn-secondary" onclick="updateQuantity(${index}, 1)">+</button>
                </div>
            </div>
        `;
    });
    
    document.getElementById('cartItems').innerHTML = cartHtml || '<p class="text-center text-muted">Cart is empty</p>';
    document.getElementById('subtotal').textContent = formatCurrency(subtotal);
    
    calculateTotal();
    
    // Enable/disable checkout button
    document.getElementById('checkoutBtn').disabled = cart.length === 0;
}

// Update quantity
function updateQuantity(index, change) {
    let item = cart[index];
    let newQuantity = item.quantity + change;
    
    if (newQuantity > 0 && newQuantity <= item.stock) {
        item.quantity = newQuantity;
        item.total = item.quantity * item.price;
        updateCartDisplay();
    } else if (newQuantity <= 0) {
        removeFromCart(index);
    } else {
        alert('Cannot exceed available stock!');
    }
}

// Remove from cart
function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartDisplay();
}

// Clear cart
function clearCart() {
    if (confirm('Clear all items from cart?')) {
        cart = [];
        updateCartDisplay();
    }
}

// Calculate grand total with discount
function calculateTotal() {
    let subtotal = 0;
    cart.forEach(item => subtotal += item.total);
    
    let discountPercent = parseFloat(document.getElementById('discount').value) || 0;
    let discountAmount = (subtotal * discountPercent) / 100;
    let grandTotal = subtotal - discountAmount;
    
    document.getElementById('grandTotal').textContent = formatCurrency(grandTotal);
    return grandTotal;
}

// Format currency
function formatCurrency(amount) {
    return '₹' + parseFloat(amount).toFixed(2);
}

// Checkout function
function checkout() {
    if (cart.length === 0) {
        alert('Cart is empty!');
        return;
    }
    
    let customer_id = document.getElementById('customer_id').value;
    let discount = document.getElementById('discount').value || 0;
    let grandTotal = calculateTotal();
    
    // Prepare data
    let data = {
        customer_id: customer_id,
        discount: discount,
        grand_total: grandTotal,
        items: cart.map(item => ({
            product_id: item.id,
            quantity: item.quantity,
            price: item.price,
            total: item.total
        }))
    };
    
    // Send to server
    fetch('checkout.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show receipt
            showReceipt(data);
            // Clear cart
            cart = [];
            updateCartDisplay();
            document.getElementById('discount').value = 0;
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred during checkout');
    });
}

// Show receipt
function showReceipt(data) {
    let receiptHtml = `
        <div class="text-center mb-3">
            <h4>POS & Inventory System</h4>
            <p>Invoice: ${data.invoice_no}<br>
            Date: ${data.date}<br>
            Cashier: ${data.cashier}</p>
        </div>
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
    `;
    
    data.items.forEach(item => {
        receiptHtml += `
            <tr>
                <td>${item.name}</td>
                <td>${item.quantity}</td>
                <td>${formatCurrency(item.price)}</td>
                <td>${formatCurrency(item.total)}</td>
            </tr>
        `;
    });
    
    receiptHtml += `
            </tbody>
        </table>
        <hr>
        <div class="text-end">
            <p>Subtotal: ${formatCurrency(data.subtotal)}</p>
            <p>Discount: ${formatCurrency(data.discount_amount)}</p>
            <h5>Grand Total: ${formatCurrency(data.grand_total)}</h5>
        </div>
        <p class="text-center mt-3">Thank you for shopping!</p>
    `;
    
    document.getElementById('receiptContent').innerHTML = receiptHtml;
    
    // Show modal
    var modal = new bootstrap.Modal(document.getElementById('receiptModal'));
    modal.show();
}

// Initial cart display
updateCartDisplay();
</script>

<?php include '../includes/footer.php'; ?>