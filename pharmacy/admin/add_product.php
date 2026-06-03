<?php
require_once '../config/db.php';
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Get categories for dropdown
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $barcode = $_POST['barcode'];
    $name = $_POST['name'];
    $category_id = $_POST['category_id'] ?: NULL;
    $description = $_POST['description'];
    $price = $_POST['price'];
    $cost = $_POST['cost'];
    $quantity = $_POST['quantity'];
    $min_stock = $_POST['min_stock'];
    $expiry_date = $_POST['expiry_date'] ?: NULL;
    $requires_prescription = isset($_POST['requires_prescription']) ? 1 : 0;
    
    $stmt = $pdo->prepare("
        INSERT INTO products (barcode, name, category_id, description, price, cost, quantity, min_stock, expiry_date, requires_prescription) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    if($stmt->execute([$barcode, $name, $category_id, $description, $price, $cost, $quantity, $min_stock, $expiry_date, $requires_prescription])) {
        header("Location: products.php?success=added");
        exit();
    } else {
        $error = "Failed to add product";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Include Sidebar -->
            <div class="col-md-2 p-0" style="min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="text-center py-4">
                    <i class="fas fa-hospital-user fa-3x text-white"></i>
                    <h5 class="text-white mt-2">Pharmacy POS</h5>
                    <small class="text-white">Admin Panel</small>
                </div>
                <hr class="bg-light">
                <a href="dashboard.php" style="color: white; text-decoration: none; padding: 12px 20px; display: block;">Dashboard</a>
                <a href="products.php" style="color: white; text-decoration: none; padding: 12px 20px; display: block; background: rgba(255,255,255,0.3);">Products</a>
                <a href="categories.php" style="color: white; text-decoration: none; padding: 12px 20px; display: block;">Categories</a>
                <a href="users.php" style="color: white; text-decoration: none; padding: 12px 20px; display: block;">Cashiers</a>
                <a href="../logout.php" style="color: white; text-decoration: none; padding: 12px 20px; display: block;">Logout</a>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Add New Product</h2>
                    <a href="products.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Products
                    </a>
                </div>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="barcode" class="form-label">Barcode</label>
                                    <input type="text" class="form-control" id="barcode" name="barcode">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label">Product Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="category_id" class="form-label">Category</label>
                                    <select class="form-control" id="category_id" name="category_id">
                                        <option value="">Select Category</option>
                                        <?php foreach($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>"><?php echo $category['name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="price" class="form-label">Selling Price (GHS) *</label>
                                    <input type="number" step="0.01" class="form-control" id="price" name="price" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="cost" class="form-label">Cost Price (GHS) *</label>
                                    <input type="number" step="0.01" class="form-control" id="cost" name="cost" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="quantity" class="form-label">Initial Stock *</label>
                                    <input type="number" class="form-control" id="quantity" name="quantity" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="min_stock" class="form-label">Minimum Stock Alert</label>
                                    <input type="number" class="form-control" id="min_stock" name="min_stock" value="10">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="expiry_date" class="form-label">Expiry Date</label>
                                    <input type="date" class="form-control" id="expiry_date" name="expiry_date">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" id="requires_prescription" name="requires_prescription">
                                        <label class="form-check-label" for="requires_prescription">
                                            Requires Prescription
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Product
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>