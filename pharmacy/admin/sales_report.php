<?php
require_once '../config/db.php';
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Get date filter
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get sales data
$stmt = $pdo->prepare("
    SELECT s.*, u.full_name as cashier_name 
    FROM sales s 
    JOIN users u ON s.cashier_id = u.id 
    WHERE DATE(s.sale_date) BETWEEN ? AND ?
    ORDER BY s.sale_date DESC
");
$stmt->execute([$start_date, $end_date]);
$sales = $stmt->fetchAll();

// Get summary
$summary = $pdo->prepare("
    SELECT 
        COUNT(*) as total_sales,
        COALESCE(SUM(total_amount), 0) as total_revenue,
        COALESCE(AVG(total_amount), 0) as avg_sale,
        COUNT(DISTINCT cashier_id) as active_cashiers
    FROM sales 
    WHERE DATE(sale_date) BETWEEN ? AND ?
");
$summary->execute([$start_date, $end_date]);
$summary = $summary->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report - Admin Panel</title>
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
        .summary-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
                <a href="sales_report.php" class="active">
                    <i class="fas fa-chart-line"></i> Sales Report
                </a>
                <a href="low_stock.php">
                    <i class="fas fa-exclamation-triangle"></i> Low Stock
                </a>
                <hr class="bg-light">
                <a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 main-content p-4">
                <h2 class="mb-4">Sales Report</h2>
                
                <!-- Date Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row">
                            <div class="col-md-4">
                                <label>Start Date</label>
                                <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                            </div>
                            <div class="col-md-4">
                                <label>End Date</label>
                                <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                            </div>
                            <div class="col-md-4">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary form-control">
                                    <i class="fas fa-filter"></i> Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Summary Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card summary-card bg-primary text-white">
                            <div class="card-body">
                                <h6>Total Sales</h6>
                                <h3><?php echo $summary['total_sales']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card summary-card bg-success text-white">
                            <div class="card-body">
                                <h6>Total Revenue</h6>
                                <h3>GHS <?php echo number_format($summary['total_revenue'], 2); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card summary-card bg-info text-white">
                            <div class="card-body">
                                <h6>Average Sale</h6>
                                <h3>GHS <?php echo number_format($summary['avg_sale'], 2); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card summary-card bg-warning text-white">
                            <div class="card-body">
                                <h6>Active Cashiers</h6>
                                <h3><?php echo $summary['active_cashiers']; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Sales Table -->
                <div class="card">
                    <div class="card-header">
                        <h5>Sales Transactions</h5>
                    </div>
                    <div class="card-body">
                        <table id="salesTable" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Invoice #</th>
                                    <th>Cashier</th>
                                    <th>Customer</th>
                                    <th>Subtotal</th>
                                    <th>Discount</th>
                                    <th>Total</th>
                                    <th>Payment</th>
                                    <th>Date/Time</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($sales as $sale): ?>
                                <tr>
                                    <td><?php echo $sale['invoice_no']; ?></td>
                                    <td><?php echo $sale['cashier_name']; ?></td>
                                    <td><?php echo $sale['customer_name'] ?? 'Walk-in Customer'; ?></td>
                                    <td>GHS <?php echo number_format($sale['subtotal'], 2); ?></td>
                                    <td>GHS <?php echo number_format($sale['discount'], 2); ?></td>
                                    <td><strong>GHS <?php echo number_format($sale['total_amount'], 2); ?></strong></td>
                                    <td>
                                        <span class="badge bg-<?php echo $sale['payment_method'] == 'cash' ? 'success' : 'info'; ?>">
                                            <?php echo strtoupper($sale['payment_method']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('Y-m-d H:i:s', strtotime($sale['sale_date'])); ?></td>
                                    <td>
                                        <a href="view_invoice.php?id=<?php echo $sale['id']; ?>" class="btn btn-sm btn-info" target="_blank">
                                            <i class="fas fa-print"></i>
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
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#salesTable').DataTable({
                order: [[7, 'desc']]
            });
        });
    </script>
</body>
</html>