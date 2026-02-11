<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$pdo = get_db_connection();
$role = $_SESSION['user_role'] ?? 'user';
if ($role !== 'deliverboy' && $role !== 'admin' && $role !== 'manager') {
    set_flash('error', 'Delivery access required');
    redirect('login.php');
}

try {
    $pdo->exec("ALTER TABLE orders ADD COLUMN assigned_delivery_boy_id INT UNSIGNED DEFAULT NULL");
} catch (PDOException $e) {}

$uid = (int)($_SESSION['user_id'] ?? 0);
$userRow = $pdo->query('SELECT name, delivery_area FROM users WHERE id = ' . $uid)->fetch();
$defaultCityRow = $pdo->query('SELECT city FROM addresses WHERE user_id = ' . $uid . ' AND is_default = 1 LIMIT 1')->fetch();
$actionMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $actionMsg = 'Invalid request token.';
    } else {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $newStatus = $_POST['status'] ?? '';
        if (in_array($newStatus, ['out_for_delivery', 'delivered'], true) && $orderId > 0) {
            $stmt = $pdo->prepare('UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ? AND assigned_delivery_boy_id = ?');
            $stmt->execute([$newStatus, $orderId, $uid]);
            $actionMsg = 'Order #' . $orderId . ' updated';
        }
    }
}

$pendingStmt = $pdo->prepare('SELECT o.*, u.name AS customer_name, a.line1, a.city, a.state, a.postal_code, a.phone FROM orders o JOIN users u ON o.user_id = u.id LEFT JOIN addresses a ON o.address_id = a.id WHERE o.status IN ("processing","packed","shipped","out_for_delivery") AND o.assigned_delivery_boy_id = ? ORDER BY o.created_at DESC LIMIT 20');
$pendingStmt->execute([$uid]);
$pending = $pendingStmt->fetchAll();

$completedStmt = $pdo->prepare('SELECT o.*, u.name AS customer_name, a.line1, a.city, a.state, a.postal_code, a.phone FROM orders o JOIN users u ON o.user_id = u.id LEFT JOIN addresses a ON o.address_id = a.id WHERE o.status = "delivered" AND o.assigned_delivery_boy_id = ? ORDER BY o.updated_at DESC LIMIT 20');
$completedStmt->execute([$uid]);
$completed = $completedStmt->fetchAll();

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">
    <i class="fas a-shipping-fast me-2"></i>Delivery Dashboard
    <a href="profile.php" class="btn btn-outline-primary btn-sm ms-3"><i class="fas fa-user-circle me-1"></i>My Profile</a>
    <?php if ($userRow): ?>
        <span class="badge bg-info ms-2">Area: <?php echo htmlspecialchars($userRow['delivery_area'] ?? 'N/A'); ?></span>
    <?php endif; ?>
    <?php if ($defaultCityRow): ?>
        <span class="badge bg-secondary ms-2">Default City: <?php echo htmlspecialchars($defaultCityRow['city'] ?? 'N/A'); ?></span>
    <?php endif; ?>
<?php if ($actionMsg): ?>
    <div class="alert alert-info mt-3">
        <?php echo htmlspecialchars($actionMsg); ?>
    </div>
<?php endif; ?>
</h2>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">Pending Deliveries</div>
            <div class="card-body">
                <?php if ($pending): ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Address</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($pending as $order): ?>
                            <tr>
                                <td>#<?php echo (int)$order['id']; ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td>
                                    <small>
                                        <?php echo htmlspecialchars($order['line1'] ?? ''); ?><br>
                                        <?php echo htmlspecialchars(($order['city'] ?? '') . ', ' . ($order['state'] ?? '')); ?><br>
                                        <?php echo htmlspecialchars($order['postal_code'] ?? ''); ?>
                                    </small>
                                </td>
                                <td><?php echo number_format((float)$order['total_amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($order['status']); ?></td>
                                <td>
                                    <form method="post" class="d-inline">
                                        <?php echo csrf_input(); ?>
                                        <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                                        <input type="hidden" name="status" value="delivered">
                                        <button class="btn btn-sm btn-success" type="submit">Mark Delivered</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info">No pending deliveries.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">Completed Deliveries</div>
            <div class="card-body">
                <?php if ($completed): ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Delivered On</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($completed as $order): ?>
                            <tr>
                                <td>#<?php echo (int)$order['id']; ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($order['updated_at'] ?? ''); ?></td>
                                <td><?php echo number_format((float)$order['total_amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info">No completed deliveries.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
