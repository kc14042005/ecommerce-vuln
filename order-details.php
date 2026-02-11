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
    redirect('profile.php?action=orders');
}

// VULNERABILITY: IDOR - No check if order belongs to user
$stmt = $pdo->prepare('SELECT o.*, u.name as user_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = :id');
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order not found.');
    redirect('profile.php?action=orders');
}

// Get order items with category information
$stmt = $pdo->prepare('SELECT oi.*, p.name, p.slug, pc.name as category_name, pc.id as category_id FROM order_items oi JOIN products p ON oi.product_id = p.id JOIN product_categories pc ON p.category_id = pc.id WHERE oi.order_id = :oid');
$stmt->execute(['oid' => $orderId]);
$orderItems = $stmt->fetchAll();

// Get billing address
$stmt = $pdo->prepare('SELECT * FROM addresses WHERE id = :id');
$stmt->execute(['id' => $order['address_id']]);
$billingAddress = $stmt->fetch();

// Get payment details
$stmt = $pdo->prepare('SELECT * FROM payments WHERE order_id = :oid ORDER BY created_at DESC LIMIT 1');
$stmt->execute(['oid' => $orderId]);
$payment = $stmt->fetch();

// Check if this is a print request
$isPrint = isset($_GET['print']) && $_GET['print'] == '1';

// Calculate tax based on categories
$subtotal = 0;
$totalTax = 0;
$taxDetails = [];

foreach ($orderItems as $item) {
    $itemTotal = $item['price'] * $item['quantity'];
    $subtotal += $itemTotal;
    
    // No tax for any category
    $taxRate = 0;
    $itemTax = 0;
    $totalTax += $itemTax;
    
    // Store tax details for display (will show 0% tax for all items)
    if (!isset($taxDetails[$item['category_name']])) {
        $taxDetails[$item['category_name']] = [
            'rate' => 0,
            'amount' => 0
        ];
    }
    $taxDetails[$item['category_name']]['amount'] += $itemTax;
}

include __DIR__ . '/header.php';
?>

<style>
.order-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
}

.order-card {
    border-radius: 15px;
    border: none;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
}

.order-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(102, 126, 234, 0.15);
}

.status-badge {
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
}

.bg-processing {
    background-color: #ffc107 !important;
    color: #212529;
}

.bg-shipped {
    background-color: #17a2b8 !important;
    color: white;
}

.bg-delivered {
    background-color: #28a745 !important;
    color: white;
}

.bg-cancelled {
    background-color: #dc3545 !important;
    color: white;
}

.bg-pending {
    background-color: #6c757d !important;
    color: white;
}

.bg-out-for-delivery {
    background-color: #fd7e14 !important;
    color: white;
}

.print-btn {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    border-radius: 15px;
    padding: 0.75rem 1.5rem;
    font-weight: 700;
    transition: all 0.3s ease;
    box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
}

.print-btn:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
}

.print-btn:active {
    transform: translateY(-1px) scale(0.98);
}

@media print {
    /* Hide elements that shouldn't be printed */
    .no-print, 
    .btn, 
    .dropdown, 
    .navbar, 
    .footer,
    nav,
    header,
    aside,
    .print-debug {
        display: none !important;
    }
    
    /* Ensure the main content is visible */
    body {
        visibility: visible !important;
        background: white !important;
        color: black !important;
        font-size: 12px;
        margin: 0;
        padding: 0;
    }
    
    /* Make sure our print section takes the full page */
    .print-section {
        position: relative !important;
        width: 100% !important;
        height: auto !important;
        margin: 0 !important;
        padding: 10px !important;
        box-shadow: none !important;
        border: none !important;
        font-size: 12px;
    }
    
    /* Force content to fit on one page */
    .order-header, .order-card {
        page-break-inside: avoid;
        font-size: 12px;
    }
    
    .table-responsive {
        overflow-x: visible !important;
    }
    
    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
    }
    
    th, td {
        border: 1px solid #ddd;
        padding: 4px;
        text-align: left;
    }
    
    th {
        background-color: #f2f2f2;
        font-size: 12px;
    }
    
    h1, h5 {
        font-size: 16px;
        margin: 5px 0;
    }
    
    h5 {
        font-size: 14px;
    }
    
    p {
        margin: 2px 0;
        font-size: 12px;
    }
    
    .fs-5 {
        font-size: 14px !important;
    }
    
    .fs-4 {
        font-size: 13px !important;
    }
    
    /* Style adjustments for print */
    .order-header {
        background: #667eea !important;
        color: white !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        padding: 8px !important;
    }
    
    .order-card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
        margin-bottom: 10px !important;
        font-size: 12px;
    }
    
    .card-header {
        background-color: #f8f9fa !important;
        border-bottom: 1px solid #ddd !important;
        padding: 5px !important;
    }
    
    .card-body {
        padding: 8px !important;
    }
    
    .status-badge, .badge {
        border: 1px solid #000 !important;
        background: transparent !important;
        color: #000 !important;
        font-size: 10px !important;
        padding: 2px 4px !important;
    }
    
    .text-primary {
        color: #000 !important;
    }
    
    hr {
        border-top: 1px solid #000 !important;
        margin: 5px 0 !important;
    }
    
    address {
        font-style: normal;
        font-size: 11px;
        margin: 0;
    }
    
    .page-break {
        page-break-before: always;
    }
    
    /* Remove background images */
    * {
        background-image: none !important;
    }
    
    /* Ensure all content stays together */
    .row {
        page-break-inside: avoid;
    }
}
</style>

<div class="print-section">
    <div class="order-header mb-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="mb-2">
                    <i class="fas fa-receipt me-3"></i>Order Details
                </h1>
                <p class="lead mb-0">View and print your order information</p>
            </div>
            <div class="col-md-4 text-end no-print">
                <div class="badge bg-light text-dark fs-6">
                    <i class="fas fa-hashtag me-1"></i>Order #<?php echo $order['id']; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4 no-print">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <a href="profile.php?action=orders" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Orders
                    </a>
                </div>
                <div>
                    <button class="btn btn-info me-2" onclick="testPrint()">
                        <i class="fas fa-bug me-2"></i>Test Print
                    </button>
                    <button class="btn print-btn" onclick="window.print()">
                        <i class="fas fa-print me-2"></i>Print Invoice
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card order-card mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Order Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <p class="mb-1"><strong><i class="fas fa-hashtag me-2"></i>Order ID:</strong></p>
                            <p class="mb-0 fs-5">#<?php echo $order['id']; ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <p class="mb-1"><strong><i class="fas fa-calendar me-2"></i>Order Date:</strong></p>
                            <p class="mb-0"><?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <p class="mb-1"><strong><i class="fas fa-rupee-sign me-2"></i>Total Amount:</strong></p>
                            <p class="mb-0 fs-4 text-primary">₹<?php echo number_format($order['total_amount'], 2); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <p class="mb-1"><strong><i class="fas fa-truck me-2"></i>Shipping Amount:</strong></p>
                            <p class="mb-0">₹<?php echo number_format($order['shipping_amount'], 2); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <p class="mb-1"><strong><i class="fas fa-user me-2"></i>Customer:</strong></p>
                            <p class="mb-0"><?php echo htmlspecialchars($order['user_name']); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <p class="mb-1"><strong><i class="fas fa-tasks me-2"></i>Status:</strong></p>
                            <p class="mb-0">
                                <span class="status-badge bg-<?php 
                                    echo $order['status'] === 'delivered' ? 'delivered' : 
                                         ($order['status'] === 'pending' ? 'pending' : 
                                          ($order['status'] === 'cancelled' ? 'cancelled' : 
                                           ($order['status'] === 'shipped' ? 'shipped' : 
                                            ($order['status'] === 'out_for_delivery' ? 'out-for-delivery' : 'processing')))); 
                                ?>">
                                    <?php echo ucfirst(htmlspecialchars($order['status'])); ?>
                                </span>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <p class="mb-1"><strong><i class="fas fa-credit-card me-2"></i>Payment Status:</strong></p>
                            <p class="mb-0">
                                <span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : ($order['payment_status'] === 'failed' ? 'danger' : 'warning'); ?>">
                                    <?php echo ucfirst(htmlspecialchars($order['payment_status'])); ?>
                                </span>
                            </p>
                        </div>
                        <?php if ($payment): ?>
                        <div class="col-md-6 mb-3">
                            <p class="mb-1"><strong><i class="fas fa-receipt me-2"></i>Transaction ID:</strong></p>
                            <p class="mb-0"><?php echo htmlspecialchars($payment['transaction_ref']); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="card order-card">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-box me-2"></i>Order Items</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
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
        </div>
        
        <div class="col-md-4">
            <div class="card order-card mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Billing Address</h5>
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
                            <abbr title="Phone">P:</abbr> <?php echo htmlspecialchars($billingAddress['phone']); ?>
                        </address>
                    <?php else: ?>
                        <p class="text-muted">Billing address not found.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card order-card">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-calculator me-2"></i>Order Summary</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <strong>₹<?php echo number_format($subtotal, 2); ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Shipping:</span>
                        <strong>₹<?php echo number_format($order['shipping_amount'], 2); ?></strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span><strong>Total:</strong></span>
                        <strong class="text-primary fs-5">₹<?php echo number_format($subtotal + $order['shipping_amount'], 2); ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Print function with debugging
function printInvoice() {
    console.log('Print function called');
    try {
        window.print();
        console.log('Print command executed');
    } catch (e) {
        console.error('Print error:', e);
        alert('Unable to print. Please use your browser\'s print function (Ctrl+P).');
    }
}

// Test print function
function testPrint() {
    console.log('Test print function called');
    try {
        window.print();
        console.log('Test print command executed');
    } catch (e) {
        console.error('Test print error:', e);
    }
}

// Auto-print if requested
<?php if ($isPrint): ?>
console.log('Auto-print mode activated');
window.addEventListener('load', function() {
    console.log('Window loaded, setting timeout for auto-print');
    // Small delay to ensure page is fully loaded
    setTimeout(function() {
        console.log('Auto-print timeout triggered');
        try {
            window.print();
            console.log('Auto-print command executed');
        } catch (e) {
            console.error('Auto-print error:', e);
        }
    }, 1000);
});

// Fallback in case print fails
setTimeout(function() {
    console.log('Checking print availability');
    if (typeof window.print === 'undefined') {
        console.log('Print function not available');
        alert('Please use your browser\'s print function (Ctrl+P) to print this page.');
    }
}, 2000);
<?php endif; ?>
</script>

<?php include __DIR__ . '/footer.php'; ?>