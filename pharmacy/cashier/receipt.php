<?php
require_once '../config/db.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$invoice_no = $_GET['invoice'] ?? '';
if(!$invoice_no) {
    header("Location: dashboard.php");
    exit();
}

// Get sale details
$stmt = $pdo->prepare("
    SELECT s.*, u.full_name as cashier_name 
    FROM sales s 
    JOIN users u ON s.cashier_id = u.id 
    WHERE s.invoice_no = ?
");
$stmt->execute([$invoice_no]);
$sale = $stmt->fetch();

if(!$sale) {
    header("Location: dashboard.php");
    exit();
}

// Get sale items
$stmt = $pdo->prepare("
    SELECT si.*, p.name 
    FROM sale_items si 
    JOIN products p ON si.product_id = p.id 
    WHERE si.sale_id = ?
");
$stmt->execute([$sale['id']]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - <?php echo $invoice_no; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media print {
            .no-print {
                display: none;
            }
            .receipt {
                margin: 0;
                padding: 10px;
            }
        }
        .receipt {
            max-width: 400px;
            margin: 0 auto;
            padding: 20px;
            font-family: 'Courier New', monospace;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .receipt-footer {
            text-align: center;
            border-top: 2px dashed #000;
            padding-top: 10px;
            margin-top: 10px;
            font-size: 12px;
        }
        .items-table {
            width: 100%;
            margin: 10px 0;
            font-size: 12px;
        }
        .items-table td, .items-table th {
            padding: 5px 0;
        }
        .total-row {
            border-top: 1px dashed #000;
            font-weight: bold;
        }
        .thankyou {
            text-align: center;
            margin-top: 15px;
            font-style: italic;
        }
        .store-name {
            font-size: 18px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="receipt-header">
            <div class="store-name">🏥 PHARMACY POS</div>
            <p>123 Main Street, City<br>
            Tel: 024-XXX-XXXX<br>
            GST: PH123456789</p>
            <p><strong>INVOICE #: <?php echo $sale['invoice_no']; ?></strong><br>
            Date: <?php echo date('Y-m-d H:i:s', strtotime($sale['sale_date'])); ?></p>
        </div>
        
        <div class="cashier-info">
            <p><strong>Cashier:</strong> <?php echo $sale['cashier_name']; ?></p>
            <?php if($sale['customer_name']): ?>
                <p><strong>Customer:</strong> <?php echo $sale['customer_name']; ?></p>
            <?php endif; ?>
            <?php if($sale['customer_phone']): ?>
                <p><strong>Phone:</strong> <?php echo $sale['customer_phone']; ?></p>
            <?php endif; ?>
        </div>
        
        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $item): ?>
                <tr>
                    <td><?php echo $item['name']; ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td>GHS <?php echo number_format($item['price'], 2); ?></td>
                    <td>GHS <?php echo number_format($item['total'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="3" align="right"><strong>Subtotal:</strong></td><td>GHS <?php echo number_format($sale['subtotal'], 2); ?></td></tr>
                <tr><td colspan="3" align="right"><strong>Tax (10%):</strong></td><td>GHS <?php echo number_format($sale['subtotal'] * 0.1, 2); ?></td></tr>
                <?php if($sale['discount'] > 0): ?>
                <tr><td colspan="3" align="right"><strong>Discount:</strong></td><td>- GHS <?php echo number_format($sale['discount'], 2); ?></td></tr>
                <?php endif; ?>
                <tr class="total-row"><td colspan="3" align="right"><strong>TOTAL:</strong></td><td><strong>GHS <?php echo number_format($sale['total_amount'], 2); ?></strong></td></tr>
                <tr><td colspan="3" align="right"><strong>Payment Method:</strong></td><td><?php echo strtoupper($sale['payment_method']); ?></td></tr>
                <?php if($sale['payment_method'] == 'momo' && $sale['payment_reference']): ?>
                <tr><td colspan="3" align="right"><strong>MoMo Ref:</strong></td><td><?php echo $sale['payment_reference']; ?></td></tr>
                <?php endif; ?>
            </tfoot>
        </table>
        
        <div class="receipt-footer">
            <p>Thank you for your purchase!<br>
            Visit us again!<br>
            *This is a computer generated receipt*</p>
        </div>
    </div>
    
    <div class="text-center no-print mt-3 mb-5">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Print Receipt
        </button>
        <button onclick="window.location.href='pos.php'" class="btn btn-success">
            <i class="fas fa-cash-register"></i> New Sale
        </button>
        <button onclick="window.location.href='dashboard.php'" class="btn btn-secondary">
            <i class="fas fa-home"></i> Dashboard
        </button>
    </div>
    
    <script>
        // Auto print after page loads
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        }
    </script>
</body>
</html>