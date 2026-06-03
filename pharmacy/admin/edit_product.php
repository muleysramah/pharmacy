<?php
require_once '../config/db.php';
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

$id = $_GET['id'] ?? 0;
$product = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$product->execute([$id]);
$product = $product->fetch();

if(!$product) {
    header("Location: products.php");
    exit();
}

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
        UPDATE products 
        SET barcode=?, name=?, category_id=?, description=?, price=?, cost=?, quantity=?, min_stock=?, expiry_date=?, requires_prescription=? 
        WHERE id=?
    ");
    
    if($stmt->execute([$barcode, $name, $category_id, $description, $price, $cost, $quantity, $min_stock, $expiry_date, $requires_prescription, $id])) {
        header("Location: products.php?success=updated");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar (same as products.php) -->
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
            
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Edit Product</h2>
                    <a href="products.php" class="btn btn-secondary">Back</a>
                </div>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Barcode</label>
                                    <input type="text" class="form-control" name="barcode" value="<?php echo $product['barcode']; ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Product Name *</label>
                                    <input type="text" class="form-control" name="name" value="<?php echo $product['name']; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Category</label>
                                    <select class="form-control" name="category_id">
                                        <option value="">Select Category</option>
                                        <?php foreach($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" <?php echo $product['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                                <?php echo $category['name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Description</label>
                                    <textarea class="form-control" name="description" rows="3"><?php echo $product['description']; ?></textarea>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label>Selling Price (GHS) *</label>
                                    <input type="number" step="0.01" class="form-control" name="price" value="<?php echo $product['price']; ?>" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label>Cost Price (GHS) *</label>
                                    <input type="number" step="0.01" class="form-control" name="cost" value="<?php echo $product['cost']; ?>" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label>Current Stock</label>
                                    <input type="number" class="form-control" name="quantity" value="<?php echo $product['quantity']; ?>" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label>Minimum Stock</label>
                                    <input type="number" class="form-control" name="min_stock" value="<?php echo $product['min_stock']; ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Expiry Date</label>
                                    <input type="date" class="form-control" name="expiry_date" value="<?php echo $product['expiry_date']; ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" name="requires_prescription" <?php echo $product['requires_prescription'] ? 'checked' : ''; ?>>
                                        <label>Requires Prescription</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Update Product</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>