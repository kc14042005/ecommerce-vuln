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

include __DIR__ . '/header.php';
?>

<style>
.confirmation-header {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(40, 167, 69, 0.3);
}

.confirmation-card {
    border-radius: 15px;
    border: none;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
}

.confirmation-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(40, 167, 69, 0.15);
}

.tick-icon {
    font-size: 4rem;
    color: #28a745;
    margin-bottom: 1rem;
}

.order-details-table th {
    background-color: #f8f9fa;
    border-top: none;
}

.btn-continue-shopping {
    background: linear-gradient(135deg, #3a7bd5 0%, #00d2ff 100%);
    border: none;
    border-radius: 10px;
    padding: 0.75rem 1.5rem;
    font-weight: 700;
    transition: all 0.3s ease;
    box-shadow: 0 5px 15px rgba(58, 123, 213, 0.3);
}

.btn-continue-shopping:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(58, 123, 213, 0.4);
}

.btn-view-orders {
    border: 2px solid #3a7bd5;
    border-radius: 10px;
    padding: 0.75rem 1.5rem;
    font-weight: 700;
    transition: all 0.3s ease;
}

.btn-view-orders:hover {
    background-color: #3a7bd5;
    color: white;
    transform: translateY(-2px);
}
</style>

<div class="confirmation-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-12 text-center">
            <div class="tick-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1 class="mb-2">
                Order Confirmed!
            </h1>
            <p class="lead mb-0">Thank you for your purchase. Your order has been placed successfully.</p>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card confirmation-card mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Order Details</h5>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <p class="mb-1"><strong><i class="fas fa-hashtag me-2"></i>Order ID:</strong></p>
                        <p class="mb-0 fs-5">#<?php echo $order['id']; ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong><i class="fas fa-calendar me-2"></i>Order Date:</strong></p>
                        <p class="mb-0"><?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></p>
                    </div>
                    <div class="col-md-6 mt-3">
                        <p class="mb-1"><strong><i class="fas fa-rupee-sign me-2"></i>Total Amount:</strong></p>
                        <p class="mb-0 fs-4 text-success">₹<?php echo number_format($order['total_amount'], 2); ?></p>
                    </div>
                    <div class="col-md-6 mt-3">
                        <p class="mb-1"><strong><i class="fas fa-tasks me-2"></i>Status:</strong></p>
                        <p class="mb-0">
                            <span class="badge bg-warning">Processing</span>
                        </p>
                    </div>
                </div>
                
                <h6 class="mb-3"><i class="fas fa-box me-2"></i>Items in your order:</h6>
                <div class="table-responsive">
                    <table class="table table-hover order-details-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderItems as $item): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                    </td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>₹<?php echo number_format($item['price'], 2); ?></td>
                                    <td>₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="card confirmation-card">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Delivery Address</h5>
            </div>
            <div class="card-body">
                <?php if ($billingAddress): ?>
                    <address>
                        <strong><?php echo htmlspecialchars($billingAddress['full_name']); ?></strong><br>
                        <?php echo htmlspecialchars($billingAddress['line1']); ?><br>
                        <?php if ($billingAddress['line2']): ?>
                            <?php echo htmlspecialchars($billingAddress['line2']); ?><br>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($billingAddress['city']); ?>, 
                        <?php echo htmlspecialchars($billingAddress['state']); ?> - 
                        <?php echo htmlspecialchars($billingAddress['postal_code']); ?><br>
                        <?php echo htmlspecialchars($billingAddress['country']); ?><br>
                        <abbr title="Phone">P:</abbr> <?php echo htmlspecialchars($billingAddress['phone']); ?>
                    </address>
                <?php else: ?>
                    <p class="text-muted">Billing address not found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card confirmation-card sticky-top" style="top: 20px;">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Next Steps</h5>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-start mb-4">
                    <div class="me-3">
                        <span class="badge bg-primary rounded-pill">1</span>
                    </div>
                    <div>
                        <h6 class="mb-2">Order Confirmation</h6>
                        <p class="mb-0 text-muted">We've received your order and are processing it.</p>
                    </div>
                </div>
                
                <div class="d-flex align-items-start mb-4">
                    <div class="me-3">
                        <span class="badge bg-secondary rounded-pill">2</span>
                    </div>
                    <div>
                        <h6 class="mb-2">Order Processing</h6>
                        <p class="mb-0 text-muted">Your order will be packed and shipped soon.</p>
                    </div>
                </div>
                
                <div class="d-flex align-items-start mb-4">
                    <div class="me-3">
                        <span class="badge bg-secondary rounded-pill">3</span>
                    </div>
                    <div>
                        <h6 class="mb-2">Out for Delivery</h6>
                        <p class="mb-0 text-muted">Your package is on its way to you.</p>
                    </div>
                </div>
                
                <div class="d-flex align-items-start">
                    <div class="me-3">
                        <span class="badge bg-secondary rounded-pill">4</span>
                    </div>
                    <div>
                        <h6 class="mb-2">Delivered</h6>
                        <p class="mb-0 text-muted">Your order will be delivered to your address.</p>
                    </div>
                </div>
                
                <hr>
                
                <div class="text-center">
                    <p class="mb-3"><strong>Need Help?</strong></p>
                    <p class="mb-0 text-muted">
                        <i class="fas fa-phone me-2"></i> Call us at: <strong>+91 9876543210</strong>
                    </p>
                    <p class="mb-0 text-muted">
                        <i class="fas fa-envelope me-2"></i> Email: <strong>support@voltshop.com</strong>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12 text-center">
        <a href="index.php" class="btn btn-continue-shopping me-3">
            <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
        </a>
        <a href="profile.php?action=orders" class="btn btn-view-orders">
            <i class="fas fa-list me-2"></i>View My Orders
        </a>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>