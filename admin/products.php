<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/functions.php';

// Handle search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? sanitize($_GET['category']) : '';

// Build query
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (p.name LIKE '%$search%' OR p.barcode LIKE '%$search%')";
}

if (!empty($category_filter)) {
    $query .= " AND p.category_id = $category_filter";
}

$query .= " ORDER BY p.id DESC";
$products = mysqli_query($conn, $query);

// Get categories for filter
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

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
    .text-custom {
        color: #610505;
    }
</style>

<div class="row mb-3">
    <div class="col-md-6">
        <h2 class="text-custom">Product Management</h2>
    </div>
    <div class="col-md-6 text-end">
        <button type="button" class="btn btn-custom" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="fas fa-plus"></i> Add New Product
        </button>
    </div>
</div>

<!-- Search and Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-5">
                <input type="text" class="form-control" name="search" placeholder="Search by name or barcode..." value="<?php echo $search; ?>">
            </div>
            <div class="col-md-4">
                <select class="form-select" name="category">
                    <option value="">All Categories</option>
                    <?php while($cat = mysqli_fetch_assoc($categories)): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo $cat['name']; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-custom">
                    <i class="fas fa-search"></i> Search
                </button>
                <a href="products.php" class="btn btn-secondary">
                    <i class="fas fa-redo"></i> Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-primary">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Threshold</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($products) > 0): ?>
                        <?php while($product = mysqli_fetch_assoc($products)): ?>
                        <tr>
                            <td><?php echo $product['id']; ?></td>
                            <td><?php echo $product['name']; ?></td>
                            <td><?php echo $product['category_name'] ?? 'N/A'; ?></td>
                            <td><?php echo formatCurrency($product['price']); ?></td>
                            <td>
                                <span class="<?php echo $product['quantity'] <= $product['low_stock_threshold'] ? 'text-danger fw-bold' : ''; ?>">
                                    <?php echo $product['quantity']; ?>
                                </span>
                            </td>
                            <td><?php echo $product['low_stock_threshold']; ?></td>
                            <td>
                                <?php if ($product['quantity'] <= $product['low_stock_threshold']): ?>
                                    <span class="badge bg-danger">Low Stock</span>
                                <?php else: ?>
                                    <span class="badge bg-success">In Stock</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-custom edit-btn" 
                                        data-id="<?php echo $product['id']; ?>"
                                        data-name="<?php echo $product['name']; ?>"
                                        data-price="<?php echo $product['price']; ?>"
                                        data-quantity="<?php echo $product['quantity']; ?>"
                                        data-category="<?php echo $product['category_id']; ?>"
                                        data-threshold="<?php echo $product['low_stock_threshold']; ?>"
                                        data-bs-toggle="modal" data-bs-target="#editProductModal">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="delete_product.php?id=<?php echo $product['id']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this product?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">No products found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="add_product.php" method="POST" onsubmit="return validateProductForm()">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Product Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="category" class="form-label">Category</label>
                        <select class="form-select" id="category" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php 
                            $cat_query = mysqli_query($conn, "SELECT * FROM categories");
                            while($cat = mysqli_fetch_assoc($cat_query)): 
                            ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="price" class="form-label">Price</label>
                        <input type="number" step="0.01" class="form-control" id="price" name="price" required>
                    </div>
                    <div class="mb-3">
                        <label for="quantity" class="form-label">Initial Stock</label>
                        <input type="number" class="form-control" id="quantity" name="quantity" required>
                    </div>
                    <div class="mb-3">
                        <label for="threshold" class="form-label">Low Stock Threshold</label>
                        <input type="number" class="form-control" id="threshold" name="low_stock_threshold" value="5" required>
                    </div>
                    <div class="mb-3">
                        <label for="barcode" class="form-label">Barcode (Optional)</label>
                        <input type="text" class="form-control" id="barcode" name="barcode">
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-custom">Add Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="edit_product.php" method="POST" onsubmit="return validateEditForm()">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Product Name</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_category" class="form-label">Category</label>
                        <select class="form-select" id="edit_category" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php 
                            $cat_query = mysqli_query($conn, "SELECT * FROM categories");
                            while($cat = mysqli_fetch_assoc($cat_query)): 
                            ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_price" class="form-label">Price</label>
                        <input type="number" step="0.01" class="form-control" id="edit_price" name="price" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_quantity" class="form-label">Stock</label>
                        <input type="number" class="form-control" id="edit_quantity" name="quantity" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_threshold" class="form-label">Low Stock Threshold</label>
                        <input type="number" class="form-control" id="edit_threshold" name="low_stock_threshold" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_barcode" class="form-label">Barcode</label>
                        <input type="text" class="form-control" id="edit_barcode" name="barcode">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-custom">Update Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Populate edit modal
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('edit_id').value = this.dataset.id;
        document.getElementById('edit_name').value = this.dataset.name;
        document.getElementById('edit_price').value = this.dataset.price;
        document.getElementById('edit_quantity').value = this.dataset.quantity;
        document.getElementById('edit_threshold').value = this.dataset.threshold;
        document.getElementById('edit_category').value = this.dataset.category;
        document.getElementById('edit_barcode').value = this.dataset.barcode || '';
    });
});

// Validate add product form
function validateProductForm() {
    var name = document.getElementById('name').value.trim();
    var price = document.getElementById('price').value;
    var quantity = document.getElementById('quantity').value;
    
    if (name === '') {
        alert('Please enter product name');
        return false;
    }
    if (price <= 0) {
        alert('Please enter valid price');
        return false;
    }
    if (quantity < 0) {
        alert('Please enter valid quantity');
        return false;
    }
    return true;
}

// Validate edit form
function validateEditForm() {
    var name = document.getElementById('edit_name').value.trim();
    var price = document.getElementById('edit_price').value;
    
    if (name === '') {
        alert('Please enter product name');
        return false;
    }
    if (price <= 0) {
        alert('Please enter valid price');
        return false;
    }
    return true;
}
</script>

<?php include '../includes/footer.php'; ?>