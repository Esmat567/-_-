<?php
/**
 * Admin Dashboard
 */

session_start();
require_once '../config/Database.php';
require_once '../config/constants.php';
require_once '../includes/Helper.php';
require_once '../includes/Auth.php';
require_once '../includes/Models/Product.php';
require_once '../includes/Models/Category.php';
require_once '../includes/Models/Customer.php';
require_once '../includes/Models/Order.php';

// Check if logged in
if (!Auth::isLoggedIn()) {
    Helper::redirect(ADMIN_URL . 'login.php');
}

// Check session timeout
if (!Auth::checkSessionTimeout()) {
    Helper::redirect(ADMIN_URL . 'login.php');
}

// Initialize models
$productModel = new Product($pdo);
$categoryModel = new Category($pdo);
$customerModel = new Customer($pdo);
$orderModel = new Order($pdo);

// Get dashboard statistics
$totalProducts = $productModel->countAll();
$totalCategories = $categoryModel->countAll();
$totalCustomers = $customerModel->countAll();
$totalOrders = $orderModel->countAll();
$lowStockProducts = $productModel->getLowStock();
$totalRevenue = $orderModel->getTotalRevenue();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Supermarket Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.css" rel="stylesheet">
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
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #667eea;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
        }
        .stat-card .icon {
            font-size: 30px;
            color: #667eea;
            margin-bottom: 10px;
        }
        .stat-card .value {
            font-size: 28px;
            font-weight: 700;
            color: #333;
        }
        .stat-card .label {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }
        .logout-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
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
            <a href="dashboard.php" class="nav-link active">
                <i class="fas fa-dashboard"></i> Dashboard
            </a>
            <a href="products.php" class="nav-link">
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
            <h2>Dashboard</h2>
            <div style="display: flex; align-items: center; gap: 15px;">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-box"></i></div>
                    <div class="value"><?php echo $totalProducts; ?></div>
                    <div class="label">Total Products</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-list"></i></div>
                    <div class="value"><?php echo $totalCategories; ?></div>
                    <div class="label">Categories</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-users"></i></div>
                    <div class="value"><?php echo $totalCustomers; ?></div>
                    <div class="label">Total Customers</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="value"><?php echo $totalOrders; ?></div>
                    <div class="label">Total Orders</div>
                </div>
            </div>
        </div>

        <!-- Revenue Card -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="stat-card" style="border-left-color: #28a745;">
                    <div class="icon" style="color: #28a745;"><i class="fas fa-dollar-sign"></i></div>
                    <div class="value"><?php echo Helper::formatPrice($totalRevenue); ?></div>
                    <div class="label">Total Revenue</div>
                </div>
            </div>
        </div>

        <!-- Low Stock Alert -->
        <?php if (!empty($lowStockProducts)): ?>
        <div class="row">
            <div class="col-md-12">
                <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
                    <h5 style="color: #dc3545; margin-bottom: 15px;">
                        <i class="fas fa-exclamation-triangle"></i> Low Stock Alert
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Product Name</th>
                                    <th>SKU</th>
                                    <th>Current Stock</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lowStockProducts as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['sku']); ?></td>
                                    <td>
                                        <span class="badge bg-danger"><?php echo $product['quantity']; ?></span>
                                    </td>
                                    <td>
                                        <a href="products.php?edit=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
</body>
</html>