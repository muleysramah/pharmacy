<?php
require_once '../config/db.php';
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Get all products
$products = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar" style="min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="text-center py-4">
                    <i class="fas fa-hospital-user fa-3x text-white"></i>
                    <h5 class="text-white mt-2">Pharmacy POS</h5>
                    <small class="text-white">Admin Panel</small>
                </div>
                <hr class="bg-light">
                <a href="dashboard.php" style="color: white; text-decoration: none; padding: 12px 20px; display: block;">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="products.php" style="color: white; text-decoration: none; padding: 12px 20px; display: block; background: rgba(255,255,255,0.3);">
                    <i class="fas fa-boxes"></i> Products
                </a>
                <a href="categories.php" style="color: white; text-decoration: none; padding: 12px 20px; display: block;">
                    <i class="fas fa-tags"></i> Categories
                </a>
                <a href="users.php" style="color: white; text-decoration: none; padding: 12px 20px; display: block;">
                    <i class="fas fa-users"></i> Cashiers
                </a>
                <a href="sales_report.php" style="color: white; text-decoration: none; padding: 12px 20px; display: block;">
                    <i class="fas fa-chart-line"></i> Sales Report
                </a>
                <a href="low_stock.php" style="color: white; text-decoration: none; padding: 12px 20px; display: block;">
                    <i class="fas fa-exclamation-triangle"></i> Low Stock
                </a>
                <hr class="bg-light">
                <a href="../logout.php" style="color: white; text-decoration: none; padding: 12px 20px; display: block;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Products Management</h2>
                    <a href="add_product.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Add New Product
                    </a>
                </div>
                
                <?php if(isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php 
                        if($_GET['success'] == 'added') echo "Product added successfully!";
                        if($_GET['success'] == 'updated') echo "Product updated successfully!";
                        if($_GET['success'] == 'deleted') echo "Product deleted successfully!";
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <table id="productsTable" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Barcode</th>
                                    <th>Product Name</th>
                                    <th>Category</th>
                                    <th>Price (GHS)</th>
                                    <th>Stock</th>
                                    <th>Min Stock</th>
                                    <th>Expiry Date</th>
                                    <th>Rx</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($products as $product): ?>
                                <tr>
                                    <td><?php echo $product['id']; ?></td>
                                    <td><?php echo $product['barcode'] ?? 'N/A'; ?></td>
                                    <td><?php echo $product['name']; ?></td>
                                    <td><?php echo $product['category_name'] ?? 'Uncategorized'; ?></td>
                                    <td><?php echo number_format($product['price'], 2); ?></td>
                                    <td>
                                        <?php if($product['quantity'] <= $product['min_stock']): ?>
                                            <span class="badge bg-warning"><?php echo $product['quantity']; ?></span>
                                        <?php else: ?>
                                            <?php echo $product['quantity']; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $product['min_stock']; ?></td>
                                    <td>
                                        <?php 
                                        if($product['expiry_date']) {
                                            echo date('Y-m-d', strtotime($product['expiry_date']));
                                            if(strtotime($product['expiry_date']) < strtotime('+30 days')) {
                                                echo ' <span class="badge bg-danger">Expiring!</span>';
                                            }
                                        } else {
                                            echo 'N/A';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php echo $product['requires_prescription'] ? '<span class="badge bg-danger">Yes</span>' : '<span class="badge bg-success">No</span>'; ?>
                                    </td>
                                    <td>
                                        <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="deleteProduct(<?php echo $product['id']; ?>)" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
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
            $('#productsTable').DataTable();
        });
        
        function deleteProduct(id) {
            if(confirm('Are you sure you want to delete this product?')) {
                window.location.href = 'delete_product.php?id=' + id;
            }
        }
    </script>
</body>
</html>