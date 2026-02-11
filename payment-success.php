<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

// Redirect to the new order confirmation page
$orderId = (int)($_GET['order_id'] ?? 0);
redirect('order-confirmation.php?order_id=' . $orderId);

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

$success = get_flash('success');

include __DIR__ . '/header.php';
?>

<style>
.success-header {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(40, 167, 69, 0.3);
}

.order-card {
    border-radius: 15px;
    border: none;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
}

.order-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(40, 167, 69, 0.15);
}

.order-summary-item {
    padding: 0.75rem 0;
    border-bottom: 1px solid #e9ecef;
}

.order-summary-item:last-child {
    border-bottom: none;
}

.status-badge {
    font-size: 1.2rem;
    padding: 0.5rem 1rem;
}
</style>

<div class="success-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h1 class="mb-2">
                <i class="fas fa-check-circle me-3"></i>Payment Successful
            </h1>
            <p class="lead mb-0">Thank you for your order! Your payment has been processed successfully.</p>
        </div>
        <div class="col-md-4 text-end">
            <div class="badge bg-light text-dark fs-6">
                <i class="fas fa-receipt me-1"></i>Order #<?php echo $order['id']; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success ai-glow">
        <div class="d-flex">
            <div class="flex-shrink-0">
                <i class="fas fa-check-circle fa-2x"></i>
            </div>
            <div class="flex-grow-1 ms-3">
                <h5 class="alert-heading">Payment Confirmed</h5>
                <p class="mb-0"><?php echo htmlspecialchars($success); ?></p>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card order-card mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Order Details</h5>
            </div>
            <div class="card-body">
                <div class="row mb-4">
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
                        <p class="mb-0 fs-4 text-success">₹<?php echo number_format($order['total_amount'], 2); ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <p class="mb-1"><strong><i class="fas fa-truck me-2"></i>Shipping:</strong></p>
                        <p class="mb-0">₹<?php echo number_format($order['shipping_amount'], 2); ?></p>
                    </div>
                    <div class="col-md-12 mb-3">
                        <p class="mb-1"><strong><i class="fas fa-map-marker-alt me-2"></i>Delivery Address:</strong></p>
                        <p class="mb-0">
                            <?php echo htmlspecialchars($billingAddress['line1'] ?? ''); ?><br>
                            <?php echo htmlspecialchars($billingAddress['city'] ?? ''); ?>, 
                            <?php echo htmlspecialchars($billingAddress['state'] ?? ''); ?> - 
                            <?php echo htmlspecialchars($billingAddress['postal_code'] ?? ''); ?>
                        </p>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="d-grid">
                            <a href="index.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                            </a>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-grid">
                            <a href="profile.php" class="btn btn-outline-primary btn-lg">
                                <i class="fas fa-user me-2"></i>My Account
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card order-card">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-box me-2"></i>Order Items</h5>
                <span class="badge bg-success status-badge">Processing</span>
            </div>
            <div class="card-body">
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
                
                <div class="order-summary-item bg-light p-3 rounded mt-3">
                    <div class="d-flex justify-content-between">
                        <span><strong>Order Total:</strong></span>
                        <strong class="text-success fs-4">₹<?php echo number_format($order['total_amount'], 2); ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card order-card sticky-top" style="top: 20px;">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-truck-moving me-2"></i>Next Steps</h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-4">
                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                        <i class="fas fa-check fa-2x"></i>
                    </div>
                    <h5 class="mb-0">Payment Confirmed</h5>
                    <p class="text-muted mb-0">Your payment has been successfully processed</p>
                </div>
                
                <div class="timeline-steps">
                    <div class="step completed">
                        <div class="step-icon bg-success text-white rounded-circle">
                            <i class="fas fa-check"></i>
                        </div>
                        <div class="step-content">
                            <h6 class="mb-1">Order Placed</h6>
                            <p class="text-muted small mb-0">Your order has been confirmed</p>
                        </div>
                    </div>
                    
                    <div class="step active">
                        <div class="step-icon bg-primary text-white rounded-circle">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="step-content">
                            <h6 class="mb-1">Processing</h6>
                            <p class="text-muted small mb-0">We're preparing your order</p>
                        </div>
                    </div>
                    
                    <div class="step">
                        <div class="step-icon bg-light text-muted rounded-circle">
                            <i class="fas fa-truck"></i>
                        </div>
                        <div class="step-content">
                            <h6 class="mb-1">Shipped</h6>
                            <p class="text-muted small mb-0">Your order is on the way</p>
                        </div>
                    </div>
                    
                    <div class="step">
                        <div class="step-icon bg-light text-muted rounded-circle">
                            <i class="fas fa-home"></i>
                        </div>
                        <div class="step-content">
                            <h6 class="mb-1">Delivered</h6>
                            <p class="text-muted small mb-0">Your order has arrived</p>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4">
                    <h6 class="mb-3">Need Help?</h6>
                    <div class="d-grid gap-2">
                        <a href="#" class="btn btn-outline-secondary">
                            <i class="fas fa-headset me-2"></i>Contact Support
                        </a>
                        <a href="profile.php" class="btn btn-outline-secondary">
                            <i class="fas fa-question-circle me-2"></i>Order History
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.timeline-steps {
    position: relative;
    padding-left: 30px;
}

.timeline-steps:before {
    content: '';
    position: absolute;
    left: 30px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e9ecef;
}

.step {
    position: relative;
    margin-bottom: 2rem;
    display: flex;
}

.step:last-child {
    margin-bottom: 0;
}

.step-icon {
    position: absolute;
    left: -30px;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
}

.step-content {
    flex: 1;
}

.step.completed .step-icon {
    background: #28a745 !important;
    color: white !important;
}

.step.active .step-icon {
    background: #007bff !important;
    color: white !important;
}
</style>

<?php include __DIR__ . '/footer.php'; ?>