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

$errors = [];
$success = '';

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

.payment-method {
    border: 2px solid #e9ecef;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.payment-method:hover {
    border-color: #3a7bd5;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(58, 123, 213, 0.1);
}

.payment-method.selected {
    border-color: #3a7bd5;
    background-color: rgba(58, 123, 213, 0.05);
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
                <i class="fas fa-credit-card me-3"></i>Payment Options
            </h1>
            <p class="lead mb-0">Select your preferred payment method to complete your order</p>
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
                <div class="mb-4">
                    <!-- Cash on Delivery -->
                    <div class="payment-method mb-3" onclick="selectPaymentMethod('cod')">
                        <div class="d-flex align-items-center">
                            <div class="payment-icon bg-success text-white">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div>
                                <strong>Cash on Delivery</strong>
                                <p class="mb-0 text-muted small">Pay when your order is delivered</p>
                            </div>
                            <div class="ms-auto">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="cod" value="cod" checked>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Credit/Debit Card -->
                    <div class="payment-method mb-3" onclick="selectPaymentMethod('card')">
                        <div class="d-flex align-items-center">
                            <div class="payment-icon bg-primary text-white">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            <div>
                                <strong>Credit/Debit Card</strong>
                                <p class="mb-0 text-muted small">Visa, MasterCard, Rupay</p>
                            </div>
                            <div class="ms-auto">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="card" value="card">
                                </div>
                            </div>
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
                    <div class="payment-method mb-3" onclick="selectPaymentMethod('upi')">
                        <div class="d-flex align-items-center">
                            <div class="payment-icon bg-info text-white">
                                <i class="fas fa-mobile-alt"></i>
                            </div>
                            <div>
                                <strong>UPI</strong>
                                <p class="mb-0 text-muted small">Google Pay, PhonePe, Paytm</p>
                            </div>
                            <div class="ms-auto">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="upi" value="upi">
                                </div>
                            </div>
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
                    <div class="payment-method mb-3" onclick="selectPaymentMethod('wallet')">
                        <div class="d-flex align-items-center">
                            <div class="payment-icon bg-purple text-white">
                                <i class="fas fa-wallet"></i>
                            </div>
                            <div>
                                <strong>Digital Wallet</strong>
                                <p class="mb-0 text-muted small">Paytm, Amazon Pay, PhonePe</p>
                            </div>
                            <div class="ms-auto">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="wallet" value="wallet">
                                </div>
                            </div>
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
                    <div class="payment-method mb-3" onclick="selectPaymentMethod('razorpay')">
                        <div class="d-flex align-items-center">
                            <div class="payment-icon bg-orange text-white">
                                <i class="fas fa-bolt"></i>
                            </div>
                            <div>
                                <strong>Razorpay</strong>
                                <p class="mb-0 text-muted small">Secure online payments with Razorpay</p>
                            </div>
                            <div class="ms-auto">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="razorpay" value="razorpay">
                                </div>
                            </div>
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
                    <div class="payment-method mb-3" onclick="selectPaymentMethod('netbanking')">
                        <div class="d-flex align-items-center">
                            <div class="payment-icon bg-warning text-white">
                                <i class="fas fa-university"></i>
                            </div>
                            <div>
                                <strong>Net Banking</strong>
                                <p class="mb-0 text-muted small">All major banks supported</p>
                            </div>
                            <div class="ms-auto">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="netbanking" value="netbanking">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Bank Details (Hidden by default) -->
                        <div class="payment-details" id="netbankingDetails">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label"><strong>Select Bank</strong></label>
                                    <select class="form-select" name="bank_name">
                                        <option value="">Choose your bank</option>
                                        <option value="sbi">State Bank of India</option>
                                        <option value="hdfc">HDFC Bank</option>
                                        <option value="icici">ICICI Bank</option>
                                        <option value="axis">Axis Bank</option>
                                        <option value="kotak">Kotak Mahindra Bank</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <button type="button" class="btn btn-pay-now w-100" onclick="processPayment()">
                    <i class="fas fa-lock me-2"></i>Pay ₹<?php echo number_format($order['total_amount'], 2); ?> Now
                </button>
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
let selectedPaymentMethod = 'cod';

function selectPaymentMethod(method) {
    // Update selected payment method
    selectedPaymentMethod = method;
    
    // Update UI
    document.querySelectorAll('.payment-method').forEach(el => {
        el.classList.remove('selected');
    });
    
    event.currentTarget.classList.add('selected');
    
    // Update radio button
    document.getElementById(method).checked = true;
    
    // Hide all payment details
    document.querySelectorAll('.payment-details').forEach(detail => {
        detail.style.display = 'none';
    });
    
    // Show relevant payment details
    if (method === 'card') {
        document.getElementById('cardDetails').style.display = 'block';
    } else if (method === 'upi') {
        document.getElementById('upiDetails').style.display = 'block';
    } else if (method === 'wallet') {
        document.getElementById('walletDetails').style.display = 'block';
    } else if (method === 'razorpay') {
        document.getElementById('razorpayDetails').style.display = 'block';
    } else if (method === 'netbanking') {
        document.getElementById('netbankingDetails').style.display = 'block';
    }
}

function processPayment() {
    // For Razorpay, simulate successful payment
    if (selectedPaymentMethod === 'razorpay') {
        // Create a form to simulate Razorpay callback
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'payment-gateway.php?order_id=<?php echo $orderId; ?>';
        
        const methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = 'payment_method';
        methodInput.value = 'razorpay';
        form.appendChild(methodInput);
        
        const paymentIdInput = document.createElement('input');
        paymentIdInput.type = 'hidden';
        paymentIdInput.name = 'razorpay_payment_id';
        paymentIdInput.value = 'rzp_demo_' + new Date().getTime();
        form.appendChild(paymentIdInput);
        
        document.body.appendChild(form);
        form.submit();
        return;
    }
    
    // Redirect to payment gateway with selected method
    window.location.href = 'payment-gateway.php?order_id=<?php echo $orderId; ?>&method=' + selectedPaymentMethod;
}

// Initialize first payment method as selected
document.addEventListener('DOMContentLoaded', function() {
    document.querySelector('.payment-method').classList.add('selected');
});
</script>

<?php include __DIR__ . '/footer.php'; ?>