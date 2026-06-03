<?php
require_once '../config/db.php';
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'cashier') {
    header("Location: ../index.php");
    exit();
}

// Get today's sales for this cashier
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as today_count,
        COALESCE(SUM(total_amount), 0) as today_total,
        COUNT(CASE WHEN payment_method = 'cash' THEN 1 END) as cash_count,
        COUNT(CASE WHEN payment_method = 'momo' THEN 1 END) as momo_count
    FROM sales 
    WHERE cashier_id = ? AND DATE(sale_date) = CURDATE()
");
$stmt->execute([$_SESSION['user_id']]);
$today = $stmt->fetch();

// Get this week's sales
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as week_count,
        COALESCE(SUM(total_amount), 0) as week_total
    FROM sales 
    WHERE cashier_id = ? AND WEEK(sale_date) = WEEK(CURDATE())
");
$stmt->execute([$_SESSION['user_id']]);
$week = $stmt->fetch();

// Get recent sales
$stmt = $pdo->prepare("
    SELECT * FROM sales 
    WHERE cashier_id = ? 
    ORDER BY sale_date DESC 
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_sales = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Dashboard - Pharmacy POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #f4f6f9;
        }
        .navbar-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .stat-card {
            border-radius: 15px;
            border: none;
            transition: transform 0.3s;
            cursor: pointer;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .quick-action {
            transition: all 0.3s;
            cursor: pointer;
        }
        .quick-action:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            padding: 30px;
            color: white;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-custom navbar-dark">
        <div class="container-fluid">
            <span class="navbar-brand">
                <i class="fas fa-cash-register"></i> Pharmacy POS - Cashier Panel
            </span>
            <div class="d-flex">
                <span class="navbar-text me-3 text-white">
                    <i class="fas fa-user"></i> <?php echo $_SESSION['full_name']; ?>
                </span>
                <a href="../logout.php" class="btn btn-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="row">
                <div class="col-md-8">
                    <h2>Welcome back, <?php echo $_SESSION['full_name']; ?>! 👋</h2>
                    <p class="mb-0">Ready to serve customers? Start a new sale or continue where you left off.</p>
                </div>
                <div class="col-md-4 text-end">
                    <i class="fas fa-chart-line fa-3x"></i>
                </div>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="card-title">Today's Sales</h6>
                                <h2 class="mb-0"><?php echo $today['today_count']; ?></h2>
                                <small>Transactions</small>
                            </div>
                            <i class="fas fa-shopping-cart fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="card-title">Today's Revenue</h6>
                                <h2 class="mb-0">GHS <?php echo number_format($today['today_total'], 2); ?></h2>
                                <small>Total sales</small>
                            </div>
                            <i class="fas fa-money-bill-wave fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="card-title">This Week</h6>
                                <h2 class="mb-0"><?php echo $week['week_count']; ?></h2>
                                <small>Transactions</small>
                            </div>
                            <i class="fas fa-calendar-week fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="card-title">Week Revenue</h6>
                                <h2 class="mb-0">GHS <?php echo number_format($week['week_total'], 2); ?></h2>
                                <small>Total sales</small>
                            </div>
                            <i class="fas fa-chart-line fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-md-6 mb-3">
                <div class="card quick-action text-center" onclick="window.location.href='pos.php'">
                    <div class="card-body py-5">
                        <i class="fas fa-cash-register fa-4x text-primary mb-3"></i>
                        <h4>Start New Sale</h4>
                        <p class="text-muted">Create a new transaction for customer</p>
                        <span class="badge bg-primary">Click to start</span>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card quick-action text-center" onclick="window.location.href='sales_history.php'">
                    <div class="card-body py-5">
                        <i class="fas fa-history fa-4x text-success mb-3"></i>
                        <h4>Sales History</h4>
                        <p class="text-muted">View your past transactions</p>
                        <span class="badge bg-success">View records</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Sales -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-clock"></i> Recent Sales</h5>
            </div>
            <div class="card-body">
                <?php if(count($recent_sales) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Invoice #</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Payment</th>
                                    <th>Time</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recent_sales as $sale): ?>
                                <tr>
                                    <td><?php echo $sale['invoice_no']; ?></td>
                                    <td><?php echo $sale['customer_name'] ?? 'Walk-in Customer'; ?></td>
                                    <td><strong>GHS <?php echo number_format($sale['total_amount'], 2); ?></strong></td>
                                    <td>
                                        <span class="badge bg-<?php echo $sale['payment_method'] == 'cash' ? 'success' : 'info'; ?>">
                                            <?php echo strtoupper($sale['payment_method']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('H:i:s', strtotime($sale['sale_date'])); ?></td>
                                    <td>
                                        <a href="receipt.php?invoice=<?php echo $sale['invoice_no']; ?>" class="btn btn-sm btn-info" target="_blank">
                                            <i class="fas fa-print"></i> Reprint
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center mb-0">No sales yet today. Start selling!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>