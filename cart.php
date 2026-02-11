<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$pdo = get_db_connection();
$userId = $_SESSION['user_id'];

// Handle remove item
if (isset($_GET['remove'])) {
    // VULNERABILITY: IDOR - No check if item belongs to user
    $itemId = (int)$_GET['remove'];
    $stmt = $pdo->prepare('DELETE FROM cart WHERE id = :id');
    $stmt->execute(['id' => $itemId]);
    set_flash('success', 'Item removed from cart.');
    redirect('cart.php');
}

// Handle update quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    $adjusted = 0;
    foreach ($_POST['quantities'] as $itemId => $quantity) {
        $itemId = (int)$itemId;
        $quantity = max(1, (int)$quantity);
        $rowStmt = $pdo->prepare('SELECT c.product_id, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.id = :id AND c.user_id = :uid');
        $rowStmt->execute(['id' => $itemId, 'uid' => $userId]);
        $row = $rowStmt->fetch();
        if ($row) {
            $newQty = min((int)$row['stock'], $quantity);
            if ($newQty !== $quantity) { $adjusted++; }
            $stmt = $pdo->prepare('UPDATE cart SET quantity = :qty, updated_at = NOW() WHERE id = :id');
            $stmt->execute(['qty' => max(1, $newQty), 'id' => $itemId]);
        }
    }
    if ($adjusted > 0) {
        set_flash('error', 'Some quantities were reduced due to limited stock.');
    } else {
        set_flash('success', 'Cart updated.');
    }
    redirect('cart.php');
}

// Get cart items
$stmt = $pdo->prepare('SELECT c.*, p.name, p.price, p.stock, p.slug
                       FROM cart c
                       JOIN products p ON c.product_id = p.id
                       WHERE c.user_id = :uid AND c.item_type = "cart"
                       ORDER BY c.created_at DESC');
$stmt->execute(['uid' => $userId]);
$cartItems = $stmt->fetchAll();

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

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">
    <i class="fas fa-shopping-cart me-2"></i>Shopping Cart
</h2>

<?php if (empty($cartItems)): ?>
    <div class="alert alert-info text-center">
        <i class="fas fa-info-circle me-2"></i>
        <p class="mb-0">Your cart is empty. <a href="products.php">Browse products</a></p>
    </div>
<?php else: ?>
    <form method="post" action="cart.php">
        <input type="hidden" name="update_cart" value="1">
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartItems as $item): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                            </td>
                            <td>
                                <i class="fas fa-rupee-sign me-1"></i><?php echo number_format($item['price'], 2); ?>
                            </td>
                            <td>
                                <input type="number" 
                                       name="quantities[<?php echo $item['id']; ?>]" 
                                       value="<?php echo $item['quantity']; ?>" 
                                       min="1" 
                                       max="<?php echo $item['stock']; ?>"
                                       class="form-control" 
                                       style="width: 80px;">
                            </td>
                            <td>
                                <strong>
                                    <i class="fas fa-rupee-sign me-1"></i><?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                                </strong>
                            </td>
                            <td>
                                <a href="cart.php?remove=<?php echo $item['id']; ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Remove this item?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <a href="move-to-wishlist.php?item_id=<?php echo $item['id']; ?>" 
                                   class="btn btn-sm btn-outline-secondary ms-1"
                                   onclick="return confirm('Move this item to wishlist?');">
                                    <i class="fas fa-heart"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-6">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="fas fa-sync me-2"></i>Update Cart
                </button>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Order Summary</h5>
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
                            <strong class="text-primary fs-5">
                                <i class="fas fa-rupee-sign me-1"></i><?php echo number_format($total, 2); ?>
                            </strong>
                        </div>
                        <a href="checkout.php" class="btn btn-primary w-100">
                            <i class="fas fa-credit-card me-2"></i>Proceed to Checkout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>

