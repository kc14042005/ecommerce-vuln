<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$pdo = get_db_connection();
$userId = $_SESSION['user_id'];

// Get order details
$orderId = (int)($_GET['order_id'] ?? 0);

if ($orderId <= 0) {
    set_flash('error', 'Invalid order.');
    redirect('index.php');
}

// VULNERABILITY: IDOR - No check if order belongs to user
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id');
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order not found.');
    redirect('index.php');
}

// Get order items
$stmt = $pdo->prepare('SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = :oid');
$stmt->execute(['oid' => $orderId]);
$orderItems = $stmt->fetchAll();

// Get user details
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();

// Get billing address
$stmt = $pdo->prepare('SELECT * FROM addresses WHERE id = :id');
$stmt->execute(['id' => $order['address_id']]);
$billingAddress = $stmt->fetch();

// Get active banks for net banking option
$stmt = $pdo->query('SELECT * FROM bank_details WHERE is_active = 1 ORDER BY bank_name ASC');
$activeBanks = $stmt->fetchAll();

$errors = [];
$success = '';

// Process payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentMethod = $_POST['payment_method'] ?? '';
    $cardNumber = $_POST['card_number'] ?? '';
    $expiryDate = $_POST['expiry_date'] ?? '';
    $cvv = $_POST['cvv'] ?? '';
    $upiId = $_POST['upi_id'] ?? '';
    $walletType = $_POST['wallet_type'] ?? '';
    $bankName = $_POST['bank_name'] ?? '';
    $razorpayPaymentId = $_POST['razorpay_payment_id'] ?? '';
    $razorpayOrderId = $_POST['razorpay_order_id'] ?? '';
    $razorpaySignature = $_POST['razorpay_signature'] ?? '';
    
    // VULNERABILITY: No CSRF protection
    // VULNERABILITY: No input validation
    // VULNERABILITY: No encryption of sensitive data
    
    if (empty($paymentMethod)) {
        $errors[] = 'Please select a payment method.';
    }
    
    // Process payment based on method
    switch ($paymentMethod) {
        case 'card':
            if (empty($cardNumber) || empty($expiryDate) || empty($cvv)) {
                $errors[] = 'Please fill in all card details.';
            }
            // VULNERABILITY: Store card details in plain text
            $paymentDetails = "Card: $cardNumber, Expiry: $expiryDate, CVV: $cvv";
            break;
            
        case 'upi':
            if (empty($upiId)) {
                $errors[] = 'Please enter your UPI ID.';
            }
            $paymentDetails = "UPI ID: $upiId";
            break;
            
        case 'wallet':
            if (empty($walletType)) {
                $errors[] = 'Please select a wallet type.';
            }
            $paymentDetails = "Wallet: $walletType";
            break;
            
        case 'razorpay':
            // Razorpay payment processing
            $razorpayPaymentId = $_POST['razorpay_payment_id'] ?? '';
            $razorpayOrderId = $_POST['razorpay_order_id'] ?? '';
            $razorpaySignature = $_POST['razorpay_signature'] ?? '';
            
            // VULNERABILITY: Hardcoded API key (should be in config)
            $razorpayKeyId = 'rzp_test_4cn4C3yR1YaFcotXWx5JZsIl';
            
            // VULNERABILITY: No signature verification
            // In a real implementation, we would verify the signature
            
            // For demo purposes, we'll accept any payment (vulnerable)
            if (empty($razorpayPaymentId)) {
                // Simulate successful payment for demo
                $razorpayPaymentId = 'rzp_demo_' . time();
            }
            
            $paymentDetails = "Razorpay Payment ID: $razorpayPaymentId";
            break;
            
        case 'netbanking':
            if (empty($bankName)) {
                $errors[] = 'Please select a bank.';
            }
            
            // VULNERABILITY: SSRF - Validate bank details by making external API call
            // In a real system, this would check with the bank's API
            if (!empty($bankName)) {
                // Simulate external bank validation API call
                $validationUrl = "https://bank-api.example.com/validate?bank=" . urlencode($bankName) . "&account=123456789";
                
                // VULNERABILITY: Making request to user-controlled URL
                $response = @file_get_contents($validationUrl);
                
                // Log the validation attempt (for demonstration)
                error_log("Bank validation attempted for: $bankName, URL: $validationUrl");
                
                // In a real implementation, we would check $response
                // But here we just pretend it's valid
            }
            
            $paymentDetails = "Bank: $bankName";
            break;
            
        case 'cod':
            $paymentDetails = "Cash on Delivery";
            // For COD, we still record the payment but with pending status until delivery
            $status = 'pending'; // Will be updated to 'success' when delivered
            break;
            
        default:
            $errors[] = 'Invalid payment method.';
    }
    
    if (empty($errors)) {
        // VULNERABILITY: SQL Injection - Direct concatenation
        $transactionId = 'TXN' . time() . rand(1000, 9999);
        $status = 'success'; // Simulate successful payment
        
        // Record payment
        $stmt = $pdo->prepare('INSERT INTO payments (order_id, amount, method, status, transaction_ref, created_at) 
                              VALUES (:oid, :amount, :method, :status, :txn, NOW())');
        $stmt->execute([
            'oid' => $orderId,
            'amount' => $order['total_amount'],
            'method' => $paymentMethod,
            'status' => $status,
            'txn' => $transactionId
        ]);
        
        // Update order status
        // VULNERABILITY: SQL Injection - Direct concatenation
        $pdo->exec("UPDATE orders SET payment_status = '$status', status = 'processing' WHERE id = $orderId");
        
        // Log payment details (VULNERABILITY: Storing sensitive data)
        $logStmt = $pdo->prepare('INSERT INTO payment_logs (order_id, user_id, payment_details, transaction_id, created_at) 
                                 VALUES (:oid, :uid, :details, :txn, NOW())');
        $logStmt->execute([
            'oid' => $orderId,
            'uid' => $userId,
            'details' => $paymentDetails,
            'txn' => $transactionId
        ]);
        
        if ($status === 'success') {
            foreach ($orderItems as $item) {
                $ustmt = $pdo->prepare('UPDATE products SET stock = stock - :qty, updated_at = NOW() WHERE id = :pid AND stock >= :qty');
                $ustmt->execute(['qty' => (int)$item['quantity'], 'pid' => (int)$item['product_id']]);
            }
        }
        
        $success = "Payment successful! Transaction ID: $transactionId";
        
        // Redirect to success page
        set_flash('success', $success);
        redirect('order-confirmation.php?order_id=' . $orderId);
    }
}

include __DIR__ . '/header.php';
?>

<style>
.payment-header {
    background: linear-gradient(135deg, #3a7bd5 0%, #00d2ff 100%);
    color: white;
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(58, 123, 213, 0.3);
}

.payment-card {
    border-radius: 15px;
    border: none;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
}

.payment-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(58, 123, 213, 0.15);
}

.payment-method-card {
    border-radius: 15px;
    border: 2px solid #e9ecef;
    transition: all 0.3s ease;
    margin-bottom: 1rem;
    cursor: pointer;
}

.payment-method-card:hover {
    transform: translateY(-3px);
    border-color: #3a7bd5;
    box-shadow: 0 5px 15px rgba(58, 123, 213, 0.2);
}

.payment-method-card.selected {
    border-color: #3a7bd5;
    background-color: rgba(58, 123, 213, 0.05);
    box-shadow: 0 5px 15px rgba(58, 123, 213, 0.2);
}

.payment-icon {
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    font-size: 1.5rem;
    margin-right: 15px;
}

.payment-details {
    display: none;
    padding: 20px;
    background-color: #f8f9fa;
    border-radius: 12px;
    margin-top: 15px;
}

.btn-pay-now {
    background: linear-gradient(135deg, #3a7bd5 0%, #00d2ff 100%);
    border: none;
    border-radius: 15px;
    padding: 1rem 2rem;
    font-weight: 700;
    font-size: 1.1rem;
    transition: all 0.3s ease;
    box-shadow: 0 5px 20px rgba(58, 123, 213, 0.4);
}

.btn-pay-now:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 8px 25px rgba(58, 123, 213, 0.6);
}

.btn-pay-now:active {
    transform: translateY(-1px) scale(0.98);
}

.summary-card {
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
}

.order-summary-item {
    padding: 0.75rem 0;
    border-bottom: 1px solid #e9ecef;
}

.order-summary-item:last-child {
    border-bottom: none;
}

.bg-purple {
    background-color: #6f42c1 !important;
}

.bg-orange {
    background-color: #ff6d00 !important;
}
</style>

<div class="payment-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h1 class="mb-2">
                <i class="fas fa-credit-card me-3"></i>Volt Payment Gateway
            </h1>
            <p class="lead mb-0">Complete your purchase with our secure payment system</p>
        </div>
        <div class="col-md-4 text-end">
            <div class="badge bg-light text-dark fs-6">
                <i class="fas fa-receipt me-1"></i>Order #<?php echo $order['id']; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger ai-glow">
        <div class="d-flex">
            <div class="flex-shrink-0">
                <i class="fas fa-exclamation-circle fa-2x"></i>
            </div>
            <div class="flex-grow-1 ms-3">
                <h5 class="alert-heading">Payment Error</h5>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success ai-glow">
        <div class="d-flex">
            <div class="flex-shrink-0">
                <i class="fas fa-check-circle fa-2x"></i>
            </div>
            <div class="flex-grow-1 ms-3">
                <h5 class="alert-heading">Payment Successful</h5>
                <p class="mb-0"><?php echo htmlspecialchars($success); ?></p>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card payment-card mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Order Details</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <p class="mb-1"><strong><i class="fas fa-hashtag me-2"></i>Order ID:</strong></p>
                        <p class="mb-0 fs-5">#<?php echo $order['id']; ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <p class="mb-1"><strong><i class="fas fa-calendar me-2"></i>Order Date:</strong></p>
                        <p class="mb-0"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <p class="mb-1"><strong><i class="fas fa-rupee-sign me-2"></i>Total Amount:</strong></p>
                        <p class="mb-0 fs-4 text-primary">₹<?php echo number_format($order['total_amount'], 2); ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <p class="mb-1"><strong><i class="fas fa-truck me-2"></i>Shipping:</strong></p>
                        <p class="mb-0">₹<?php echo number_format($order['shipping_amount'], 2); ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card payment-card">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-wallet me-2"></i>Select Payment Method</h5>
                <span class="badge bg-success"><i class="fas fa-shield-alt me-1"></i>100% Secure</span>
            </div>
            <div class="card-body">
                <form method="post" action="payment-gateway.php?order_id=<?php echo $orderId; ?>" id="paymentForm">
                    <div class="mb-4">
                        <!-- Cash on Delivery -->
                        <div class="payment-method-card mb-3 p-3 border rounded">
                            <div class="form-check">
                                <input class="form-check-input payment-radio" type="radio" name="payment_method" id="cod" value="cod" checked>
                                <label class="form-check-label w-100 d-flex align-items-center" for="cod">
                                    <div class="payment-icon bg-success text-white">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </div>
                                    <div>
                                        <strong>Cash on Delivery</strong>
                                        <p class="mb-0 text-muted small">Pay when your order is delivered</p>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Credit/Debit Card -->
                        <div class="payment-method-card mb-3 p-3 border rounded">
                            <div class="form-check">
                                <input class="form-check-input payment-radio" type="radio" name="payment_method" id="card" value="card">
                                <label class="form-check-label w-100 d-flex align-items-center" for="card">
                                    <div class="payment-icon bg-primary text-white">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div>
                                        <strong>Credit/Debit Card</strong>
                                        <p class="mb-0 text-muted small">Visa, MasterCard, Rupay</p>
                                    </div>
                                </label>
                            </div>
                            
                            <!-- Card Details (Hidden by default) -->
                            <div class="payment-details" id="cardDetails">
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label"><strong>Card Number</strong></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-credit-card"></i></span>
                                            <input type="text" class="form-control" name="card_number" placeholder="1234 5678 9012 3456">
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><strong>Expiry Date</strong></label>
                                        <input type="text" class="form-control" name="expiry_date" placeholder="MM/YY">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><strong>CVV</strong></label>
                                        <input type="text" class="form-control" name="cvv" placeholder="123">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- UPI -->
                        <div class="payment-method-card mb-3 p-3 border rounded">
                            <div class="form-check">
                                <input class="form-check-input payment-radio" type="radio" name="payment_method" id="upi" value="upi">
                                <label class="form-check-label w-100 d-flex align-items-center" for="upi">
                                    <div class="payment-icon bg-info text-white">
                                        <i class="fas fa-mobile-alt"></i>
                                    </div>
                                    <div>
                                        <strong>UPI</strong>
                                        <p class="mb-0 text-muted small">Google Pay, PhonePe, Paytm</p>
                                    </div>
                                </label>
                            </div>
                            
                            <!-- UPI Details (Hidden by default) -->
                            <div class="payment-details" id="upiDetails">
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label"><strong>UPI ID</strong></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-at"></i></span>
                                            <input type="text" class="form-control" name="upi_id" placeholder="yourname@upi">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="qr-code-placeholder text-center p-3 border rounded">
                                            <i class="fas fa-qrcode fa-3x mb-2"></i>
                                            <p class="mb-0">Scan QR Code</p>
                                            <small class="text-muted">Amount: ₹<?php echo number_format($order['total_amount'], 2); ?></small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="text-center p-3 border rounded">
                                            <i class="fas fa-mobile-alt fa-3x mb-2 text-info"></i>
                                            <p class="mb-0">Pay with UPI App</p>
                                            <small class="text-muted">Open your UPI app and scan</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Digital Wallet -->
                        <div class="payment-method-card mb-3 p-3 border rounded">
                            <div class="form-check">
                                <input class="form-check-input payment-radio" type="radio" name="payment_method" id="wallet" value="wallet">
                                <label class="form-check-label w-100 d-flex align-items-center" for="wallet">
                                    <div class="payment-icon bg-purple text-white">
                                        <i class="fas fa-wallet"></i>
                                    </div>
                                    <div>
                                        <strong>Digital Wallet</strong>
                                        <p class="mb-0 text-muted small">Paytm, Amazon Pay, PhonePe</p>
                                    </div>
                                </label>
                            </div>
                            
                            <!-- Wallet Details (Hidden by default) -->
                            <div class="payment-details" id="walletDetails">
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label"><strong>Select Wallet</strong></label>
                                        <select class="form-select" name="wallet_type">
                                            <option value="">Choose a wallet</option>
                                            <option value="paytm">Paytm</option>
                                            <option value="amazonpay">Amazon Pay</option>
                                            <option value="phonepe">PhonePe</option>
                                            <option value="googlepay">Google Pay</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Razorpay -->
                        <div class="payment-method-card mb-3 p-3 border rounded">
                            <div class="form-check">
                                <input class="form-check-input payment-radio" type="radio" name="payment_method" id="razorpay" value="razorpay">
                                <label class="form-check-label w-100 d-flex align-items-center" for="razorpay">
                                    <div class="payment-icon bg-orange text-white">
                                        <i class="fas fa-bolt"></i>
                                    </div>
                                    <div>
                                        <strong>Razorpay</strong>
                                        <p class="mb-0 text-muted small">Secure online payments</p>
                                    </div>
                                </label>
                            </div>
                            
                            <!-- Razorpay Details (Hidden by default) -->
                            <div class="payment-details" id="razorpayDetails">
                                <div class="text-center p-3">
                                    <p class="mb-3">You will be redirected to Razorpay to complete your payment securely.</p>
                                    <div class="razorpay-logo mb-3">
                                        <span class="badge bg-warning text-dark">Powered by Razorpay</span>
                                    </div>
                                    <small class="text-muted">Your payment details are encrypted and securely processed.</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Net Banking -->
                        <div class="payment-method-card mb-3 p-3 border rounded">
                            <div class="form-check">
                                <input class="form-check-input payment-radio" type="radio" name="payment_method" id="netbanking" value="netbanking">
                                <label class="form-check-label w-100 d-flex align-items-center" for="netbanking">
                                    <div class="payment-icon bg-warning text-white">
                                        <i class="fas fa-university"></i>
                                    </div>
                                    <div>
                                        <strong>Net Banking</strong>
                                        <p class="mb-0 text-muted small">All major banks supported</p>
                                    </div>
                                </label>
                            </div>
                            
                            <!-- Bank Details (Hidden by default) -->
                            <div class="payment-details" id="netbankingDetails">
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label"><strong>Select Bank</strong></label>
                                        <select class="form-select" name="bank_name">
                                            <option value="">Choose your bank</option>
                                            <?php foreach ($activeBanks as $bank): ?>
                                                <option value="<?php echo htmlspecialchars($bank['bank_code']); ?>">
                                                    <?php echo htmlspecialchars($bank['bank_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-pay-now w-100">
                        <i class="fas fa-lock me-2"></i>Pay ₹<?php echo number_format($order['total_amount'], 2); ?> Now
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card summary-card sticky-top" style="top: 20px;">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Order Summary</h5>
            </div>
            <div class="card-body">
                <h6 class="mb-3">Items in your order:</h6>
                <?php foreach ($orderItems as $item): ?>
                    <div class="order-summary-item">
                        <div class="d-flex justify-content-between">
                            <div>
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                <small class="d-block text-muted">Qty: <?php echo $item['quantity']; ?></small>
                            </div>
                            <div>
                                ₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <div class="order-summary-item">
                    <div class="d-flex justify-content-between">
                        <span>Subtotal:</span>
                        <strong>₹<?php echo number_format($order['total_amount'] - $order['shipping_amount'], 2); ?></strong>
                    </div>
                </div>
                <div class="order-summary-item">
                    <div class="d-flex justify-content-between">
                        <span>Shipping:</span>
                        <strong>₹<?php echo number_format($order['shipping_amount'], 2); ?></strong>
                    </div>
                </div>
                <div class="order-summary-item">
                    <div class="d-flex justify-content-between">
                        <span>Tax:</span>
                        <strong>₹0.00</strong>
                    </div>
                </div>
                <div class="order-summary-item bg-light p-3 rounded mt-3">
                    <div class="d-flex justify-content-between">
                        <span><strong>Order Total:</strong></span>
                        <strong class="text-primary fs-4">₹<?php echo number_format($order['total_amount'], 2); ?></strong>
                    </div>
                </div>
                
                <div class="mt-4 text-center">
                    <div class="d-flex justify-content-center mb-3">
                        <span class="badge bg-success me-2"><i class="fas fa-shield-alt me-1"></i>Secure</span>
                        <span class="badge bg-info me-2"><i class="fas fa-lock me-1"></i>Encrypted</span>
                        <span class="badge bg-primary"><i class="fas fa-sync me-1"></i>Fast</span>
                    </div>
                    <p class="text-muted small mb-0">
                        <i class="fas fa-info-circle me-1"></i>Your payment information is securely processed
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Handle payment method selection
document.querySelectorAll('.payment-radio').forEach(radio => {
    radio.addEventListener('change', function() {
        // Remove selected class from all payment cards
        document.querySelectorAll('.payment-method-card').forEach(card => {
            card.classList.remove('selected');
        });
        
        // Add selected class to parent card
        this.closest('.payment-method-card').classList.add('selected');
        
        // Hide all payment details
        document.querySelectorAll('.payment-details').forEach(detail => {
            detail.style.display = 'none';
        });
        
        // Show relevant payment details
        const paymentMethod = this.value;
        if (paymentMethod === 'card') {
            document.getElementById('cardDetails').style.display = 'block';
        } else if (paymentMethod === 'upi') {
            document.getElementById('upiDetails').style.display = 'block';
        } else if (paymentMethod === 'wallet') {
            document.getElementById('walletDetails').style.display = 'block';
        } else if (paymentMethod === 'razorpay') {
            document.getElementById('razorpayDetails').style.display = 'block';
        } else if (paymentMethod === 'netbanking') {
            document.getElementById('netbankingDetails').style.display = 'block';
        }
    });
});

// Initialize first payment method as selected
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('cod').closest('.payment-method-card').classList.add('selected');
});
</script>

<?php include __DIR__ . '/footer.php'; ?>
