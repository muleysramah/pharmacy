<?php
require_once '../config/db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'cashier') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        $pdo->beginTransaction();
        
        // Generate invoice number
        $invoice_no = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
        
        // Calculate totals
        $subtotal = 0;
        foreach($data['items'] as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        
        $tax = $subtotal * 0.1;
        $total = $subtotal + $tax - $data['discount'];
        
        // Insert sale
        $stmt = $pdo->prepare("
            INSERT INTO sales (invoice_no, cashier_id, customer_name, customer_phone, subtotal, discount, total_amount, payment_method, payment_reference) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $invoice_no,
            $_SESSION['user_id'],
            $data['customer_name'] ?? null,
            $data['customer_phone'] ?? null,
            $subtotal,
            $data['discount'],
            $total,
            $data['payment_method'],
            $data['payment_reference'] ?? null
        ]);
        
        $sale_id = $pdo->lastInsertId();
        
        // Insert sale items and update stock
        foreach($data['items'] as $item) {
            // Insert sale item
            $stmt = $pdo->prepare("
                INSERT INTO sale_items (sale_id, product_id, quantity, price, total) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $sale_id,
                $item['id'],
                $item['quantity'],
                $item['price'],
                $item['price'] * $item['quantity']
            ]);
            
            // Update stock
            $stmt = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
            $stmt->execute([$item['quantity'], $item['id']]);
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'invoice_no' => $invoice_no,
            'sale_id' => $sale_id
        ]);
        
    } catch(Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>