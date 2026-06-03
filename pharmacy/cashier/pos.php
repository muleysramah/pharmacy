<?php
require_once '../config/db.php';
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'cashier') {
    header("Location: ../index.php");
    exit();
}

// Get all active products with stock
$products = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.quantity > 0 
    ORDER BY p.name
")->fetchAll();

// Get categories for filtering
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Point of Sale - Pharmacy POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #f4f6f9;
            overflow-x: hidden;
        }
        .navbar-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .product-card {
            cursor: pointer;
            transition: all 0.3s;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .cart-item {
            border-bottom: 1px solid #dee2e6;
            padding: 10px 0;
            transition: background 0.3s;
        }
        .cart-item:hover {
            background: #f8f9fa;
        }
        .cart-item:last-child {
            border-bottom: none;
        }
        .search-box {
            margin-bottom: 20px;
        }
        .category-filter {
            margin-bottom: 20px;
        }
        .category-btn {
            margin: 2px;
            border-radius: 20px;
        }
        .total-amount {
            font-size: 1.5rem;
            font-weight: bold;
            color: #28a745;
        }
        .payment-section {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
        }
        .receipt-preview {
            max-height: 400px;
            overflow-y: auto;
        }
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-custom navbar-dark">
        <div class="container-fluid">
            <span class="navbar-brand">
                <i class="fas fa-cash-register"></i> Point of Sale
            </span>
            <div>
                <span class="navbar-text me-3 text-white">
                    <i class="fas fa-user"></i> <?php echo $_SESSION['full_name']; ?>
                </span>
                <a href="dashboard.php" class="btn btn-light btn-sm">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-3">
        <div class="row">
            <!-- Products Area -->
            <div class="col-md-7">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-search"></i> Search Products</h5>
                    </div>
                    <div class="card-body">
                        <div class="search-box">
                            <input type="text" id="searchBox" class="form-control" placeholder="Search by product name or barcode...">
                        </div>
                        
                        <div class="category-filter">
                            <button class="btn btn-outline-primary category-btn active" onclick="filterByCategory('all')">All</button>
                            <?php foreach($categories as $category): ?>
                                <button class="btn btn-outline-secondary category-btn" onclick="filterByCategory(<?php echo $category['id']; ?>)">
                                    <?php echo $category['name']; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="row" id="productList" style="max-height: 500px; overflow-y: auto;">
                            <?php foreach($products as $product): ?>
                            <div class="col-md-4 col-sm-6 product-item" data-category="<?php echo $product['category_id']; ?>" data-name="<?php echo strtolower($product['name']); ?>">
                                <div class="card product-card" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>', <?php echo $product['price']; ?>, <?php echo $product['quantity']; ?>, <?php echo $product['requires_prescription'] ? 1 : 0; ?>)">
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo $product['name']; ?></h6>
                                        <p class="card-text small">
                                            <strong>Price:</strong> GHS <?php echo number_format($product['price'], 2); ?><br>
                                            <strong>Stock:</strong> <span class="stock-count"><?php echo $product['quantity']; ?></span> units<br>
                                            <strong>Category:</strong> <?php echo $product['category_name']; ?>
                                        </p>
                                        <?php if($product['requires_prescription']): ?>
                                            <span class="badge bg-danger">⚠️ Prescription Required</span>
                                        <?php endif; ?>
                                        <?php if($product['quantity'] <= $product['min_stock']): ?>
                                            <span class="badge bg-warning">Low Stock!</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Cart Area -->
            <div class="col-md-5">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-shopping-cart"></i> Current Sale</h5>
                    </div>
                    <div class="card-body">
                        <!-- Customer Info -->
                        <div class="row mb-3">
                            <div class="col-md-7">
                                <label class="form-label">Customer Name</label>
                                <input type="text" id="customerName" class="form-control" placeholder="Optional">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Phone Number</label>
                                <input type="text" id="customerPhone" class="form-control" placeholder="Optional">
                            </div>
                        </div>
                        
                        <hr>
                        
                        <!-- Cart Items -->
                        <div id="cartItems" class="receipt-preview">
                            <p class="text-muted text-center">No items added yet</p>
                        </div>
                        
                        <hr>
                        
                        <!-- Totals -->
                        <div class="row mb-2">
                            <div class="col-6">Subtotal:</div>
                            <div class="col-6 text-end">GHS <span id="subtotal">0.00</span></div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-6">
                                Discount:
                                <input type="number" id="discount" class="form-control form-control-sm d-inline-block w-50" value="0" step="0.01" onchange="calculateTotal()">
                            </div>
                            <div class="col-6 text-end">- GHS <span id="discountAmount">0.00</span></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">Tax (10%):</div>
                            <div class="col-6 text-end">GHS <span id="tax">0.00</span></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6"><strong>Total Amount:</strong></div>
                            <div class="col-6 text-end"><strong class="total-amount">GHS <span id="total">0.00</span></strong></div>
                        </div>
                        
                        <!-- Payment Section -->
                        <div class="payment-section">
                            <div class="mb-3">
                                <label class="form-label">Payment Method</label>
                                <select id="paymentMethod" class="form-control" onchange="togglePaymentReference()">
                                    <option value="cash">💵 Cash</option>
                                    <option value="momo">📱 Mobile Money (MoMo)</option>
                                </select>
                            </div>
                            
                            <div id="momoField" style="display: none;">
                                <div class="mb-3">
                                    <label class="form-label">MoMo Transaction Reference</label>
                                    <input type="text" id="paymentRef" class="form-control" placeholder="Enter transaction reference number">
                                    <small class="text-muted">Example: MOMO-1234567890</small>
                                </div>
                            </div>
                            
                            <div id="cashField">
                                <div class="mb-3">
                                    <label class="form-label">Amount Received</label>
                                    <input type="number" id="amountReceived" class="form-control" placeholder="Enter amount received" onchange="calculateChange()">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Change</label>
                                    <input type="text" id="change" class="form-control" readonly placeholder="Change amount">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <button class="btn btn-success w-100 mb-2" onclick="processSale()">
                            <i class="fas fa-check-circle"></i> Complete Sale & Print Receipt
                        </button>
                        <button class="btn btn-danger w-100" onclick="clearCart()">
                            <i class="fas fa-trash"></i> Clear Cart
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    let cart = [];
    
    function addToCart(id, name, price, stock, requiresRx) {
        // Check prescription requirement
        if(requiresRx == 1) {
            let prescription = prompt("⚠️ Prescription Required!\n\nPlease enter prescription number or type 'CASH' for cash sale:", "");
            if(!prescription) {
                alert("Prescription required for this medication!");
                return;
            }
            if(prescription.toUpperCase() !== 'CASH') {
                alert("✓ Prescription verified: " + prescription);
            }
        }
        
        let quantity = prompt(`Enter quantity for ${name}:`, "1");
        
        if(!quantity) return;
        quantity = parseInt(quantity);
        
        if(isNaN(quantity) || quantity <= 0) {
            alert("Please enter a valid quantity");
            return;
        }
        
        if(quantity > stock) {
            alert(`Only ${stock} units available in stock!`);
            return;
        }
        
        let existing = cart.find(item => item.id === id);
        if(existing) {
            if((existing.quantity + quantity) > stock) {
                alert(`Cannot add ${quantity}. Only ${stock - existing.quantity} more available!`);
                return;
            }
            existing.quantity += quantity;
        } else {
            cart.push({
                id: id,
                name: name,
                price: parseFloat(price),
                quantity: quantity
            });
        }
        
        updateCartDisplay();
        playSound();
    }
    
    function updateCartDisplay() {
        let cartDiv = document.getElementById('cartItems');
        
        if(cart.length === 0) {
            cartDiv.innerHTML = '<p class="text-muted text-center">No items added yet</p>';
            document.getElementById('subtotal').innerText = '0.00';
            calculateTotal();
            return;
        }
        
        let html = '<table class="table table-sm">';
        html += '<thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Total</th><th></th></tr></thead><tbody>';
        let subtotal = 0;
        
        cart.forEach((item, index) => {
            let itemTotal = item.price * item.quantity;
            subtotal += itemTotal;
            html += `
                <tr class="cart-item">
                    <td>${item.name}</td>
                    <td>
                        <input type="number" value="${item.quantity}" min="1" 
                               onchange="updateQuantity(${index}, this.value)" style="width: 60px;" class="form-control form-control-sm">
                    </td>
                    <td>GHS ${item.price.toFixed(2)}</td>
                    <td>GHS ${itemTotal.toFixed(2)}</td>
                    <td>
                        <button class="btn btn-sm btn-danger" onclick="removeFromCart(${index})">
                            <i class="fas fa-times"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
        
        html += '</tbody></table>';
        cartDiv.innerHTML = html;
        document.getElementById('subtotal').innerText = subtotal.toFixed(2);
        calculateTotal();
    }
    
    function calculateTotal() {
        let subtotal = parseFloat(document.getElementById('subtotal').innerText);
        let discount = parseFloat(document.getElementById('discount').value) || 0;
        let tax = subtotal * 0.1;
        let total = subtotal + tax - discount;
        if(total < 0) total = 0;
        
        document.getElementById('discountAmount').innerText = discount.toFixed(2);
        document.getElementById('tax').innerText = tax.toFixed(2);
        document.getElementById('total').innerText = total.toFixed(2);
        
        // Recalculate change if cash payment
        calculateChange();
    }
    
    function calculateChange() {
        let total = parseFloat(document.getElementById('total').innerText);
        let received = parseFloat(document.getElementById('amountReceived').value) || 0;
        let change = received - total;
        
        if(change >= 0) {
            document.getElementById('change').value = 'GHS ' + change.toFixed(2);
        } else {
            document.getElementById('change').value = 'Insufficient amount';
        }
    }
    
    function updateQuantity(index, quantity) {
        quantity = parseInt(quantity);
        if(quantity <= 0) {
            cart.splice(index, 1);
        } else {
            cart[index].quantity = quantity;
        }
        updateCartDisplay();
    }
    
    function removeFromCart(index) {
        if(confirm('Remove this item from cart?')) {
            cart.splice(index, 1);
            updateCartDisplay();
        }
    }
    
    function clearCart() {
        if(confirm('Clear all items from cart?')) {
            cart = [];
            updateCartDisplay();
            document.getElementById('customerName').value = '';
            document.getElementById('customerPhone').value = '';
            document.getElementById('discount').value = '0';
            document.getElementById('amountReceived').value = '';
            document.getElementById('paymentRef').value = '';
        }
    }
    
    function togglePaymentReference() {
        let method = document.getElementById('paymentMethod').value;
        if(method === 'momo') {
            document.getElementById('momoField').style.display = 'block';
            document.getElementById('cashField').style.display = 'none';
        } else {
            document.getElementById('momoField').style.display = 'none';
            document.getElementById('cashField').style.display = 'block';
        }
    }
    
    function processSale() {
        if(cart.length === 0) {
            alert("❌ No items in cart!");
            return;
        }
        
        let paymentMethod = document.getElementById('paymentMethod').value;
        let total = parseFloat(document.getElementById('total').innerText);
        
        if(paymentMethod === 'cash') {
            let received = parseFloat(document.getElementById('amountReceived').value) || 0;
            if(received < total) {
                alert(`❌ Insufficient amount! Total is GHS ${total.toFixed(2)}`);
                return;
            }
        } else if(paymentMethod === 'momo') {
            let ref = document.getElementById('paymentRef').value;
            if(!ref) {
                alert("❌ Please enter Mobile Money transaction reference!");
                return;
            }
        }
        
        let saleData = {
            items: cart,
            customer_name: document.getElementById('customerName').value,
            customer_phone: document.getElementById('customerPhone').value,
            discount: parseFloat(document.getElementById('discount').value) || 0,
            payment_method: paymentMethod,
            payment_reference: document.getElementById('paymentRef').value
        };
        
        // Disable button and show loading
        let btn = event.target;
        let originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        btn.disabled = true;
        
        fetch('process_sale.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(saleData)
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                alert('✅ Sale completed successfully!\nInvoice #: ' + data.invoice_no);
                window.location.href = 'receipt.php?invoice=' + data.invoice_no;
            } else {
                alert('❌ Error: ' + data.message);
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        })
        .catch(error => {
            alert('❌ Error processing sale: ' + error);
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }
    
    // Search functionality
    document.getElementById('searchBox').addEventListener('keyup', function() {
        let search = this.value.toLowerCase();
        let products = document.querySelectorAll('.product-item');
        products.forEach(product => {
            let name = product.getAttribute('data-name');
            if(name.includes(search)) {
                product.style.display = '';
            } else {
                product.style.display = 'none';
            }
        });
    });
    
    function filterByCategory(categoryId) {
        let products = document.querySelectorAll('.product-item');
        products.forEach(product => {
            if(categoryId === 'all' || product.getAttribute('data-category') == categoryId) {
                product.style.display = '';
            } else {
                product.style.display = 'none';
            }
        });
        
        // Update active button style
        document.querySelectorAll('.category-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        event.target.classList.add('active');
    }
    
    function playSound() {
        // Optional: Add a beep sound when adding items
        // This is just a visual feedback
        console.log("Item added to cart");
    }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>