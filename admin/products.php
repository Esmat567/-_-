<?php
/**
 * Product Management Page
 */

session_start();
require_once '../config/Database.php';
require_once '../config/constants.php';
require_once '../includes/Helper.php';
require_once '../includes/Auth.php';
require_once '../includes/Validation.php';
require_once '../includes/Models/Product.php';
require_once '../includes/Models/Category.php';

// Check if logged in
if (!Auth::isLoggedIn() || !Auth::checkSessionTimeout()) {
    Helper::redirect(ADMIN_URL . 'login.php');
}

$productModel = new Product($pdo);
$categoryModel = new Category($pdo);
$message = '';
$error = '';
$products = [];

// Handle Add/Edit Product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'name' => Helper::sanitize($_POST['name'] ?? ''),
        'description' => Helper::sanitize($_POST['description'] ?? ''),
        'category_id' => (int)$_POST['category_id'] ?? 0,
        'price' => (float)$_POST['price'] ?? 0,
        'cost' => (float)$_POST['cost'] ?? 0,
        'discount' => (float)$_POST['discount'] ?? 0,
        'quantity' => (int)$_POST['quantity'] ?? 0,
        'status' => $_POST['status'] ?? 'available'
    ];

    // Generate SKU and Barcode if not provided
    if (empty($_POST['sku'])) {
        $data['sku'] = Helper::generateSKU();
    } else {
        $data['sku'] = Helper::sanitize($_POST['sku']);
    }

    if (empty($_POST['barcode'])) {
        $data['barcode'] = Helper::generateBarcode();
    } else {
        $data['barcode'] = Helper::sanitize($_POST['barcode']);
    }

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $filename = Helper::uploadFile($_FILES['image'], PRODUCT_IMAGE_PATH);
        if ($filename) {
            $data['image'] = $filename;
        }
    }

    // Validate
    $validation = new Validation($data);
    $validation->required('name')->required('category_id')->required('price')->required('quantity');

    if ($validation->hasErrors()) {
        $error = 'Please fill in all required fields';
    } else {
        if (isset($_POST['product_id'])) {
            // Update
            if ($productModel->update($_POST['product_id'], $data)) {
                $message = 'Product updated successfully';
            } else {
                $error = 'Failed to update product';
            }
        } else {
            // Create
            if ($productModel->create($data)) {
                $message = 'Product added successfully';
            } else {
                $error = 'Failed to add product';
            }
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    if ($productModel->delete($_GET['delete'])) {
        $message = 'Product deleted successfully';
    } else {
        $error = 'Failed to delete product';
    }
}

// Get filters
$filters = [];
if (!empty($_GET['search'])) {
    $filters['search'] = $_GET['search'];
}
if (!empty($_GET['category'])) {
    $filters['category_id'] = $_GET['category'];
}

// Get products
$page = (int)$_GET['page'] ?? 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;
$products = $productModel->getAll(ITEMS_PER_PAGE, $offset, $filters);
$totalProducts = $productModel->countAll($filters);
$totalPages = ceil($totalProducts / ITEMS_PER_PAGE);

// Get categories for dropdown
$categories = $categoryModel->getAll();

// Get product for editing
$editProduct = null;
if (isset($_GET['edit'])) {
    $editProduct = $productModel->getById($_GET['edit']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Supermarket Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f7fa;
        }
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            overflow-y: auto;
        }
        .sidebar .logo {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar .logo h3 {
            margin: 0;
            font-size: 20px;
        }
        .sidebar .nav {
            margin-top: 20px;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-left-color: white;
        }
        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .topbar {
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .card {
            border: none;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            border-radius: 8px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6dd6 0%, #6b3f94 100%);
            color: white;
        }
        .table {
            margin-bottom: 0;
        }
        .logout-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
        }
        .logout-btn:hover {
            background: #c82333;
            color: white;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo">
            <i class="fas fa-store" style="font-size: 30px; margin-bottom: 10px;"></i>
            <h3>Supermarket</h3>
            <small>Management System</small>
        </div>
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-dashboard"></i> Dashboard
            </a>
            <a href="products.php" class="nav-link active">
                <i class="fas fa-box"></i> Products
            </a>
            <a href="categories.php" class="nav-link">
                <i class="fas fa-list"></i> Categories
            </a>
            <a href="customers.php" class="nav-link">
                <i class="fas fa-users"></i> Customers
            </a>
            <a href="orders.php" class="nav-link">
                <i class="fas fa-shopping-cart"></i> Orders
            </a>
            <a href="inventory.php" class="nav-link">
                <i class="fas fa-warehouse"></i> Inventory
            </a>
            <a href="reports.php" class="nav-link">
                <i class="fas fa-chart-bar"></i> Reports
            </a>
            <hr style="border-color: rgba(255, 255, 255, 0.1);">
            <a href="settings.php" class="nav-link">
                <i class="fas fa-cog"></i> Settings
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar">
            <h2>Products Management</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                <i class="fas fa-plus"></i> Add Product
            </button>
        </div>

        <!-- Messages -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Search and Filter -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <input type="text" class="form-control" name="search" placeholder="Search by name, SKU, or barcode" value="<?php echo $_GET['search'] ?? ''; ?>">
                    </div>
                    <div class="col-md-4">
                        <select class="form-control" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo ($_GET['category'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Products Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>SKU</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                    <td><?php echo Helper::formatPrice($product['price']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $product['quantity'] > 10 ? 'bg-success' : 'bg-warning'; ?>">
                                            <?php echo $product['quantity']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['sku']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $product['status'] === 'available' ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo ucfirst($product['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?delete=<?php echo $product['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav>
                <ul class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo $_GET['search'] ?? ''; ?>&category=<?php echo $_GET['category'] ?? ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>

    <!-- Add/Edit Product Modal -->
    <div class="modal fade" id="addProductModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo isset($_GET['edit']) ? 'Edit Product' : 'Add New Product'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <?php if (isset($_GET['edit'])): ?>
                        <input type="hidden" name="product_id" value="<?php echo $editProduct['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Product Name *</label>
                            <input type="text" class="form-control" name="name" required value="<?php echo $editProduct['name'] ?? ''; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"><?php echo $editProduct['description'] ?? ''; ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category *</label>
                                <select class="form-control" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo ($editProduct['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-control" name="status">
                                    <option value="available" <?php echo ($editProduct['status'] ?? 'available') === 'available' ? 'selected' : ''; ?>>Available</option>
                                    <option value="unavailable" <?php echo ($editProduct['status'] ?? '') === 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Price *</label>
                                <input type="number" class="form-control" name="price" step="0.01" required value="<?php echo $editProduct['price'] ?? ''; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Cost</label>
                                <input type="number" class="form-control" name="cost" step="0.01" value="<?php echo $editProduct['cost'] ?? ''; ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Discount (%)</label>
                                <input type="number" class="form-control" name="discount" step="0.01" value="<?php echo $editProduct['discount'] ?? '0'; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Quantity *</label>
                                <input type="number" class="form-control" name="quantity" required value="<?php echo $editProduct['quantity'] ?? ''; ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">SKU</label>
                                <input type="text" class="form-control" name="sku" value="<?php echo $editProduct['sku'] ?? ''; ?>" placeholder="Auto-generated if empty">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Barcode</label>
                                <input type="text" class="form-control" name="barcode" value="<?php echo $editProduct['barcode'] ?? ''; ?>" placeholder="Auto-generated if empty">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Product Image</label>
                            <input type="file" class="form-control" name="image" accept="image/*">
                            <?php if (!empty($editProduct['image'])): ?>
                                <small class="text-muted">Current: <?php echo htmlspecialchars($editProduct['image']); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Show modal if editing -->
    <?php if (isset($_GET['edit'])): ?>
        <script>
            window.addEventListener('load', function() {
                new bootstrap.Modal(document.getElementById('addProductModal')).show();
            });
        </script>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>