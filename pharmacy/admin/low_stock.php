<?php
require_once '../config/db.php';
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Get low stock products
$low_stock = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.quantity <= p.min_stock 
    ORDER BY (p.quantity / p.min_stock) ASC
")->fetchAll();

// Get expiring products (within 30 days)
$expiring = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.expiry_date IS NOT NULL 
    AND p.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY p.expiry_date ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Low Stock Alerts - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            display: block;
            transition: 0.3s;
        }
        .sidebar a:hover {
            background: rgba(255,255,255,0.2);
            padding-left: 30px;
        }
        .sidebar a.active {
            background: rgba(255,255,255,0.3);
            border-left: 4px solid white;
        }
        .main-content {
            background: #f4f6f9;
            min-height: 100vh;
        }
        .alert-critical {
            background-color: #dc3545;
            color: white;
        }
        .alert-warning {
            background-color: #ffc107;
            color: #000;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="text-center py-4">
                    <i class="fas fa-hospital-user fa-3x text-white"></i>
                    <h5 class="text-white mt-2">Pharmacy POS</h5>
                    <small class="text-white">Admin Panel</small>
                </div>
                <hr class="bg-light">
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="products.php">
                    <i class="fas fa-boxes"></i> Products
                </a>
                <a href="categories.php">
                    <i class="fas fa-tags"></i> Categories
                </a>
                <a href="users.php">
                    <i class="fas fa-users"></i> Cashiers
                </a>
                <a href="sales_report.php">
                    <i class="fas fa-chart-line"></i> Sales Report
                </a>
                <a href="low_stock.php" class="active">
                    <i class="fas fa-exclamation-triangle"></i> Low Stock
                </a>
                <hr class="bg-light">
                <a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 main-content p-4">
                <h2 class="mb-4">Inventory Alerts</h2>
                
                <!-- Low Stock Products -->
                <div class="card mb-4">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0">
                            <i class="fas fa-exclamation-triangle"></i> Low Stock Products
                            <span class="badge bg-danger float-end"><?php echo count($low_stock); ?> Items</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($low_stock) > 0): ?>
                            <table id="lowStockTable" class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Product Name</th>
                                        <th>Category</th>
                                        <th>Current Stock</th>
                                        <th>Minimum Stock</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($low_stock as $product): ?>
                                    <tr>
                                        <td><?php echo $product['name']; ?></td>
                                        <td><?php echo $product['category_name'] ?? 'Uncategorized'; ?></td>
                                        <td>
                                            <strong class="text-danger"><?php echo $product['quantity']; ?> units</strong>
                                        </td>
                                        <td><?php echo $product['min_stock']; ?> units</td>
                                        <td>
                                            <?php 
                                            $percentage = ($product['quantity'] / $product['min_stock']) * 100;
                                            if($percentage <= 25): ?>
                                                <span class="badge bg-danger">Critical</span>
                                            <?php elseif($percentage <= 50): ?>
                                                <span class="badge bg-warning">Low</span>
                                            <?php else: ?>
                                                <span class="badge bg-info">Warning</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-edit"></i> Restock
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> No low stock products! All inventory levels are good.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Expiring Products -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-alt"></i> Products Expiring Soon (30 days)
                            <span class="badge bg-light text-dark float-end"><?php echo count($expiring); ?> Items</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($expiring) > 0): ?>
                            <table id="expiringTable" class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Product Name</th>
                                        <th>Category</th>
                                        <th>Expiry Date</th>
                                        <th>Days Left</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($expiring as $product): 
                                        $days_left = (strtotime($product['expiry_date']) - strtotime(date('Y-m-d'))) / (60 * 60 * 24);
                                    ?>
                                    <tr>
                                        <td><?php echo $product['name']; ?></td>
                                        <td><?php echo $product['category_name'] ?? 'Uncategorized'; ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($product['expiry_date'])); ?></td>
                                        <td><?php echo round($days_left); ?> days</td>
                                        <td>
                                            <?php if($days_left <= 7): ?>
                                                <span class="badge bg-danger">Expiring Very Soon!</span>
                                            <?php elseif($days_left <= 14): ?>
                                                <span class="badge bg-warning">Expiring Soon</span>
                                            <?php else: ?>
                                                <span class="badge bg-info">Warning</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> No products expiring in the next 30 days!
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#lowStockTable, #expiringTable').DataTable();
        });
    </script>
</body>
</html>