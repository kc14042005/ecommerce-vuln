<?php
/**
 * Cancel Order for Volt E-commerce
 * 
 * This page allows customers to cancel their orders.
 * Contains intentional vulnerabilities for security training.
 */

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$pdo = get_db_connection();
$userId = $_SESSION['user_id'];

// Get order ID from GET parameter
$orderId = (int)($_GET['order_id'] ?? 0);

if ($orderId <= 0) {
    set_flash('error', 'Invalid order ID.');
    redirect('customer-dashboard.php');
}

// VULNERABILITY: IDOR - No check if order belongs to user
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id');
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order not found.');
    redirect('customer-dashboard.php');
}

// Check if order can be cancelled (only pending orders)
if ($order['status'] !== 'pending') {
    set_flash('error', 'Only pending orders can be cancelled.');
    redirect('customer-dashboard.php');
}

// Process cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // VULNERABILITY: No CSRF protection
    
    // Update order status to cancelled
    // VULNERABILITY: Direct SQL injection point
    $pdo->exec("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = $orderId");
    
    set_flash('success', 'Order #' . $orderId . ' has been successfully cancelled.');
    redirect('customer-dashboard.php');
}

include __DIR__ . '/header.php';
?>

<style>
.cancel-header {
    background: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%);
    color: white;
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(255, 65, 108, 0.3);
}

.cancel-card {
    border-radius: 15px;
    border: none;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
}

.btn-cancel-confirm {
    background: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%);
    border: none;
    border-radius: 15px;
    padding: 1rem 2rem;
    font-weight: 700;
    font-size: 1.1rem;
    transition: all 0.3s ease;
    box-shadow: 0 5px 20px rgba(255, 65, 108, 0.4);
}

.btn-cancel-confirm:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 8px 25px rgba(255, 65, 108, 0.6);
}

.btn-cancel-confirm:active {
    transform: translateY(-1px) scale(0.98);
}
</style>

<div class="cancel-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h1 class="mb-2">
                <i class="fas fa-times-circle me-3"></i>Cancel Order
            </h1>
            <p class="lead mb-0">Confirm cancellation of your order</p>
        </div>
        <div class="col-md-4 text-end">
            <div class="badge bg-light text-dark fs-6">
                <i class="fas fa-receipt me-1"></i>Order #<?php echo $order['id']; ?>
            </div>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card cancel-card">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Order Cancellation Confirmation</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-warning">
                    <div class="d-flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle fa-2x"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h5 class="alert-heading">Important Notice</h5>
                            <p class="mb-0">
                                You are about to cancel order #<?php echo $order['id']; ?>. 
                                This action cannot be undone. Are you sure you want to proceed?
                            </p>
                        </div>
                    </div>
                </div>
                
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
                        <p class="mb-0 fs-4 text-danger">₹<?php echo number_format($order['total_amount'], 2); ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <p class="mb-1"><strong><i class="fas fa-truck me-2"></i>Shipping:</strong></p>
                        <p class="mb-0">₹<?php echo number_format($order['shipping_amount'], 2); ?></p>
                    </div>
                </div>
                
                <form method="post" action="cancel-order.php?order_id=<?php echo $orderId; ?>">
                    <div class="d-flex justify-content-between">
                        <a href="customer-dashboard.php" class="btn btn-outline-secondary btn-lg">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                        <button type="submit" class="btn btn-cancel-confirm btn-lg">
                            <i class="fas fa-times-circle me-2"></i>Confirm Cancellation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>