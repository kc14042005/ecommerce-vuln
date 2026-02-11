<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$pdo = get_db_connection();
$userId = $_SESSION['user_id'];

// Get cart items (both regular cart and buy_now items)
$stmt = $pdo->prepare('SELECT c.*, p.name, p.price, p.stock
                       FROM cart c
                       JOIN products p ON c.product_id = p.id
                       WHERE c.user_id = :uid AND (c.item_type = "cart" OR c.item_type = "buy_now")');
$stmt->execute(['uid' => $userId]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    set_flash('error', 'Your cart is empty.');
    redirect('cart.php');
}

// Calculate totals
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

// Calculate shipping: Minimum ₹40, Maximum ₹100 based on subtotal
if ($subtotal > 1000) {
    $shipping = 40; // Minimum shipping for high-value orders
} elseif ($subtotal > 500) {
    $shipping = 60; // Mid-range shipping
} elseif ($subtotal > 250) {
    $shipping = 80; // Higher shipping for medium orders
} else {
    $shipping = 100; // Maximum shipping for low-value orders
}

$total = $subtotal + $shipping;

// Get user addresses
$stmt = $pdo->prepare('SELECT * FROM addresses WHERE user_id = :uid ORDER BY is_default DESC, created_at DESC');
$stmt->execute(['uid' => $userId]);
$addresses = $stmt->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $addressId = (int)($_POST['address_id'] ?? 0);
    
    if ($addressId <= 0) {
        $errors[] = 'Please select a delivery address.';
    } else {
        // VULNERABILITY: IDOR - No check if address belongs to user
        $stmt = $pdo->prepare('SELECT * FROM addresses WHERE id = :id');
        $stmt->execute(['id' => $addressId]);
        $address = $stmt->fetch();
        
        if (!$address) {
            $errors[] = 'Invalid address selected.';
        } else {
            foreach ($cartItems as $item) {
                if ((int)$item['quantity'] > (int)$item['stock']) {
                    $errors[] = 'Insufficient stock for ' . $item['name'] . '. Available: ' . (int)$item['stock'];
                }
            }
            if (!empty($errors)) {
                goto render;
            }
            // Create order
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('INSERT INTO orders (user_id, address_id, total_amount, shipping_amount, status, payment_status, created_at)
                                       VALUES (:uid, :aid, :total, :ship, "pending", "pending", NOW())');
                $stmt->execute([
                    'uid' => $userId,
                    'aid' => $addressId,
                    'total' => $total,
                    'ship' => $shipping,
                ]);
                $orderId = $pdo->lastInsertId();
                
                // Add order items
                foreach ($cartItems as $item) {
                    $stmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price, created_at)
                                           VALUES (:oid, :pid, :qty, :price, NOW())');
                    $stmt->execute([
                        'oid' => $orderId,
                        'pid' => $item['product_id'],
                        'qty' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }
                
                // Clear cart (both regular cart and buy_now items)
                $stmt = $pdo->prepare('DELETE FROM cart WHERE user_id = :uid AND (item_type = "cart" OR item_type = "buy_now")');
                $stmt->execute(['uid' => $userId]);
                
                $pdo->commit();
                redirect('payment-gateway.php?order_id=' . $orderId);
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Order creation failed. Please try again.';
            }
        }
    }
}

include __DIR__ . '/header.php';
render:
?>

<h2 class="mb-4">
    <i class="fas fa-shopping-bag me-2"></i>Checkout
</h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle me-2"></i>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-map-marker-alt me-2"></i>Select Delivery Address
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($addresses)): ?>
                    <p>No addresses found. <a href="address.php">Add a new address</a></p>
                <?php else: ?>
                    <form method="post" action="checkout.php">
                        <?php foreach ($addresses as $addr): ?>
                            <div class="form-check mb-3 p-3 border rounded">
                                <input class="form-check-input" 
                                       type="radio" 
                                       name="address_id" 
                                       id="addr_<?php echo $addr['id']; ?>" 
                                       value="<?php echo $addr['id']; ?>"
                                       <?php echo $addr['is_default'] ? 'checked' : ''; ?>>
                                <label class="form-check-label w-100" for="addr_<?php echo $addr['id']; ?>">
                                    <strong><?php echo htmlspecialchars($addr['full_name']); ?></strong><br>
                                    <?php echo htmlspecialchars($addr['line1']); ?><br>
                                    <?php if ($addr['line2']): ?>
                                        <?php echo htmlspecialchars($addr['line2']); ?><br>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($addr['city']); ?>, <?php echo htmlspecialchars($addr['state']); ?> <?php echo htmlspecialchars($addr['postal_code']); ?><br>
                                    <?php echo htmlspecialchars($addr['country']); ?><br>
                                    <small class="text-muted">Phone: <?php echo htmlspecialchars($addr['phone']); ?></small>
                                    <?php if ($addr['is_default']): ?>
                                        <span class="badge bg-primary ms-2">Default</span>
                                    <?php endif; ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="mt-3">
                            <a href="address.php" class="btn btn-outline-primary">
                                <i class="fas fa-plus me-2"></i>Add New Address
                            </a>
                        </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-list me-2"></i>Order Items
                </h5>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><i class="fas fa-rupee-sign me-1"></i><?php echo number_format($item['price'], 2); ?></td>
                                <td><i class="fas fa-rupee-sign me-1"></i><?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card sticky-top" style="top: 20px;">
            <div class="card-header">
                <h5 class="mb-0">Order Summary</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span>Subtotal:</span>
                    <strong><i class="fas fa-rupee-sign me-1"></i><?php echo number_format($subtotal, 2); ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Shipping:</span>
                    <strong><i class="fas fa-rupee-sign me-1"></i><?php echo number_format($shipping, 2); ?></strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-3">
                    <span><strong>Total:</strong></span>
                    <strong class="text-primary fs-4">
                        <i class="fas fa-rupee-sign me-1"></i><?php echo number_format($total, 2); ?>
                    </strong>
                </div>
                <?php if (!empty($addresses)): ?>
                    <button type="submit" class="btn btn-primary w-100 btn-lg">
                        <i class="fas fa-credit-card me-2"></i>Place Order
                    </button>
                <?php endif; ?>
                    </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>

