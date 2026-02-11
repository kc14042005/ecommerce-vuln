<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('login.php');
}

$pdo = get_db_connection();
$userId = $_SESSION['user_id'];

if (isset($_GET['url'])) {
    $raw = trim((string)$_GET['url']);
    if (preg_match('/^:\\/\\//', $raw)) { $raw = 'http' . $raw; }
    if (!preg_match('/^[a-z]+:\\/\\//i', $raw) && preg_match('/^[\\w.-]+\\.[A-Za-z]{2,}/', $raw)) { $raw = 'http://' . $raw; }
    $content = false;
    if (filter_var($raw, FILTER_VALIDATE_URL)) {
        if (preg_match('/^https?:\\/\\//i', $raw)) {
            $context = stream_context_create([
                'http' => ['timeout' => 5, 'header' => "User-Agent: Mozilla/5.0\r\n"],
                'https' => ['timeout' => 5, 'header' => "User-Agent: Mozilla/5.0\r\n"],
                'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]
            ]);
            $content = @file_get_contents($raw, false, $context);
        } elseif (preg_match('/^file:\\/\\//i', $raw)) {
            $content = @file_get_contents($raw);
        }
    }
    if ($content === false && function_exists('curl_init') && preg_match('/^https?:\\/\\//i', $raw)) {
        $ch = curl_init($raw);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
        $content = curl_exec($ch);
        curl_close($ch);
    }
    if ($content === false) {
        if (preg_match('/^[A-Za-z]:\\\\|^\\\\|^\\//', $raw)) {
            $content = @file_get_contents($raw);
        }
    }
    $ssrf_result = $content !== false ? $content : 'Fetch failed';
}

// Load display name
$stmt = $pdo->prepare('SELECT username, name FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$userRow = $stmt->fetch();
$displayName = $userRow ? ($userRow['name'] ?: ($userRow['username'] ?: 'User')) : 'User';

// Handle upload
$uploadMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'user_upload') {
    $originalName = $_FILES['userFile']['name'] ?? '';
    $targetDir = __DIR__ . '/uploads/';
    if (!is_dir($targetDir)) { @mkdir($targetDir, 0777, true); }
    $targetFile = $targetDir . basename($originalName);
    $ext = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
    $allowed = ['php','txt','pdf','jpg','jpeg','png','gif'];
    if ($originalName && in_array($ext, $allowed)) {
        if (move_uploaded_file($_FILES['userFile']['tmp_name'] ?? '', $targetFile)) {
            $uploadMessage = 'Uploaded: ' . htmlspecialchars($originalName);
        } else {
            $uploadMessage = 'Upload failed.';
        }
    } else {
        $uploadMessage = 'Invalid file type.';
    }
}

// Get customer statistics
$stats = [];

// Total orders
$stmt = $pdo->prepare('SELECT COUNT(*) as total FROM orders WHERE user_id = ?');
$stmt->execute([$userId]);
$stats['total_orders'] = (int)$stmt->fetch()['total'];

// Pending orders
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ? AND status = 'pending'");
$stmt->execute([$userId]);
$stats['pending_orders'] = (int)$stmt->fetch()['total'];

// Total spent
$stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM orders WHERE user_id = ? AND payment_status = 'paid'");
$stmt->execute([$userId]);
$stats['total_spent'] = (float)($stmt->fetch()['total'] ?? 0);

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ? AND payment_status = 'paid'");
$stmt->execute([$userId]);
$stats['paid_orders'] = (int)$stmt->fetch()['total'];

// Cart items
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM cart WHERE user_id = ? AND item_type = 'cart'");
$stmt->execute([$userId]);
$stats['cart_items'] = (int)$stmt->fetch()['total'];

// Recent orders with detailed tracking
$stmt = $pdo->prepare('SELECT o.*, COUNT(oi.id) as item_count, a.city, a.state, 
                      dboy.name as delivery_boy_name
                      FROM orders o
                      LEFT JOIN order_items oi ON o.id = oi.order_id
                      LEFT JOIN addresses a ON o.address_id = a.id
                      LEFT JOIN users dboy ON o.assigned_delivery_boy_id = dboy.id
                      WHERE o.user_id = ?
                      GROUP BY o.id
                      ORDER BY o.created_at DESC
                      LIMIT 10');
$stmt->execute([$userId]);
$recentOrders = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<style>
.stat-card {
    border-radius: 15px;
    padding: 20px;
    color: white;
    border: none;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    transition: transform 0.3s ease;
}
.stat-card:hover {
    transform: translateY(-5px);
}
.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 5px;
}
.stat-label {
    font-size: 0.9rem;
    opacity: 0.9;
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* Order tracking timeline */
.order-tracking {
    display: flex;
    justify-content: space-between;
    position: relative;
    margin: 20px 0;
}
.order-tracking::before {
    content: '';
    position: absolute;
    top: 15px;
    left: 0;
    right: 0;
    height: 2px;
    background: #e0e0e0;
    z-index: 0;
}
.tracking-step {
    position: relative;
    z-index: 1;
    text-align: center;
    flex: 1;
}
.tracking-icon {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #e0e0e0;
    color: #999;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 5px;
    font-size: 14px;
}
.tracking-step.active .tracking-icon {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}
.tracking-step.completed .tracking-icon {
    background: #28a745;
    color: white;
}
.tracking-label {
    font-size: 11px;
    color: #666;
    display: block;
}
.tracking-step.active .tracking-label {
    color: #667eea;
    font-weight: bold;
}
.tracking-step.completed .tracking-label {
    color: #28a745;
}
</style>

<?php if (isset($_GET['page'])) { $page = $_GET['page']; include($page); } ?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="display-6 fw-bold mb-2">
            <i class="fas fa-user me-3" style="color: #667eea;"></i>Customer Dashboard
        </h1>
        <p class="text-muted">Welcome back, <?php echo htmlspecialchars($displayName); ?>!</p>
    </div>
</div>

<div class="row mb-5">
    <div class="col-md-3 mb-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="stat-number">
                <i class="fas fa-shopping-bag me-2"></i><?php echo $stats['total_orders']; ?>
            </div>
            <div class="stat-label">Total Orders</div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
            <div class="stat-number">
                <i class="fas fa-clock me-2"></i><?php echo $stats['pending_orders']; ?>
            </div>
            <div class="stat-label">Pending Orders</div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
            <div class="stat-number">
                <i class="fas fa-rupee-sign"></i><?php echo number_format($stats['total_spent'], 0); ?>
            </div>
            <div class="stat-label">Total Spent</div>
            <div class="text-white-75 small">Paid Orders: <?php echo (int)$stats['paid_orders']; ?></div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
            <div class="stat-number">
                <i class="fas fa-shopping-cart me-2"></i><?php echo $stats['cart_items']; ?>
            </div>
            <div class="stat-label">Cart Items</div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <a href="products.php" class="btn btn-primary me-2"><i class="fas fa-shopping-bag me-1"></i> Browse Products</a>
                <a href="cart.php" class="btn btn-outline-primary me-2"><i class="fas fa-shopping-cart me-1"></i> View Cart</a>
                <a href="wishlist.php" class="btn btn-outline-primary me-2"><i class="fas fa-heart me-1"></i> Wishlist</a>
                <a href="profile.php" class="btn btn-outline-secondary me-2"><i class="fas fa-user me-1"></i> My Profile</a>
                <form method="post" enctype="multipart/form-data" class="d-inline ms-2">
                    <input type="hidden" name="action" value="user_upload">
                    <input type="file" name="userFile" class="form-control d-inline" style="max-width:280px; display:inline-block;">
                    <button type="submit" class="btn btn-outline-danger"><i class="fas fa-upload me-1"></i> Upload</button>
                </form>
                <?php if ($uploadMessage): ?>
                    <div class="alert alert-info mt-3"><i class="fas fa-info-circle me-2"></i><?php echo $uploadMessage; ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <h4 class="mb-3 fw-bold"><i class="fas fa-history me-2" style="color: #667eea;"></i>My Orders & Tracking</h4>
        <?php if ($recentOrders): ?>
            <?php foreach ($recentOrders as $order): ?>
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center" style="background: #f8f9fa;">
                        <div>
                            <strong>Order #<?php echo (int)$order['id']; ?></strong>
                            <span class="text-muted ms-2"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                        </div>
                        <div>
                            <span class="badge bg-<?php 
                                echo $order['status'] === 'delivered' ? 'success' : 
                                    ($order['status'] === 'cancelled' ? 'danger' : 'warning'); 
                            ?>">
                                <?php echo htmlspecialchars(ucfirst($order['status'])); ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Order Tracking Timeline -->
                        <div class="order-tracking">
                            <?php 
                            $steps = ['pending', 'processing', 'packed', 'shipped', 'out_for_delivery', 'delivered'];
                            $currentStatus = $order['status'];
                            $currentIndex = array_search($currentStatus, $steps);
                            
                            $stepIcons = [
                                'pending' => 'fa-clock',
                                'processing' => 'fa-cog',
                                'packed' => 'fa-box',
                                'shipped' => 'fa-shipping-fast',
                                'out_for_delivery' => 'fa-truck',
                                'delivered' => 'fa-check-circle'
                            ];
                            
                            $stepLabels = [
                                'pending' => 'Pending',
                                'processing' => 'Processing',
                                'packed' => 'Packed',
                                'shipped' => 'Shipped',
                                'out_for_delivery' => 'Out for Delivery',
                                'delivered' => 'Delivered'
                            ];
                            
                            foreach ($steps as $index => $step):
                                $isActive = ($step === $currentStatus);
                                $isCompleted = ($index < $currentIndex);
                                $class = $isActive ? 'active' : ($isCompleted ? 'completed' : '');
                            ?>
                                <div class="tracking-step <?php echo $class; ?>">
                                    <div class="tracking-icon">
                                        <i class="fas <?php echo $stepIcons[$step]; ?>"></i>
                                    </div>
                                    <span class="tracking-label"><?php echo $stepLabels[$step]; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Order Details -->
                        <div class="row mt-3">
                            <div class="col-md-3">
                                <small class="text-muted d-block">Items</small>
                                <strong><?php echo (int)$order['item_count']; ?> items</strong>
                            </div>
                            <div class="col-md-3">
                                <small class="text-muted d-block">Total Amount</small>
                                <strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong>
                            </div>
                            <div class="col-md-3">
                                <small class="text-muted d-block">Payment</small>
                                <span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : 'warning'; ?>">
                                    <?php echo htmlspecialchars(ucfirst($order['payment_status'])); ?>
                                </span>
                            </div>
                            <div class="col-md-3">
                                <small class="text-muted d-block">Delivery Location</small>
                                <strong><?php echo htmlspecialchars($order['city'] ?? 'N/A'); ?>, <?php echo htmlspecialchars($order['state'] ?? ''); ?></strong>
                            </div>
                        </div>
                        
                        <!-- Cancel Button for Pending Orders -->
                        <?php if ($order['status'] === 'pending'): ?>
                            <div class="mt-3">
                                <a href="cancel-order.php?order_id=<?php echo $order['id']; ?>" class="btn btn-danger">
                                    <i class="fas fa-times-circle me-1"></i>Cancel Order
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($order['delivery_boy_name']): ?>
                            <div class="alert alert-info mt-3 mb-0">
                                <i class="fas fa-user-circle me-2"></i>
                                <strong>Delivery Partner:</strong> <?php echo htmlspecialchars($order['delivery_boy_name']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($order['tracking_code']): ?>
                            <div class="mt-2">
                                <small class="text-muted">Tracking Code:</small>
                                <code><?php echo htmlspecialchars($order['tracking_code']); ?></code>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>You haven't placed any orders yet. <a href="products.php">Start shopping now!</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
