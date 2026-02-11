<?php
/**
 * Auto-Progress Orders Script
 * VULNERABILITY: Automatically updates order statuses without proper authorization
 * This simulates automatic order processing for demonstration
 */

// VULNERABILITY: CORS Misconfiguration - Allows any origin
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

// VULNERABILITY: No authentication check - anyone can trigger this
// VULNERABILITY: Resource Exhaustion - DOS attack possible with loop parameter
$pdo = get_db_connection();
$fast = (isset($_GET['fast']) && $_GET['fast'] === 'true') ? true : false;

$results = [];
$processedCount = 0;

// VULNERABILITY: Infinite loop possible with 'loop' parameter for DOS attack
if (isset($_GET['loop']) && $_GET['loop'] === 'true') {
    // This will cause resource exhaustion and potentially crash the server
    while (true) {
        // Continuous database queries consuming resources
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM orders");
        $count = $stmt->fetch();
        $results[] = "Loop iteration: " . microtime(true);
        // No exit condition - infinite loop
    }
}

try {
    // Auto-progress pending orders to processing (after payment)
    $stmt = $pdo->query("SELECT id FROM orders WHERE status = 'pending' AND payment_status = 'paid' LIMIT 10");
    $pendingOrders = $stmt->fetchAll();
    
    foreach ($pendingOrders as $order) {
        $pdo->exec("UPDATE orders SET status = 'processing', updated_at = NOW() WHERE id = {$order['id']}");
        $results[] = "Order #{$order['id']}: pending → processing";
        $processedCount++;
    }
    
    // Auto-progress processing orders to packed
    $thresholdProc = $fast ? 0 : 5;
    $stmt = $pdo->query("SELECT id FROM orders WHERE status = 'processing' AND TIMESTAMPDIFF(MINUTE, updated_at, NOW()) >= $thresholdProc LIMIT 10");
    $processingOrders = $stmt->fetchAll();
    
    foreach ($processingOrders as $order) {
        $pdo->exec("UPDATE orders SET status = 'packed', updated_at = NOW() WHERE id = {$order['id']}");
        $results[] = "Order #{$order['id']}: processing → packed";
        $processedCount++;
    }
    
    // Auto-progress packed orders to shipped
    $thresholdPacked = $fast ? 0 : 3;
    $stmt = $pdo->query("SELECT id FROM orders WHERE status = 'packed' AND TIMESTAMPDIFF(MINUTE, updated_at, NOW()) >= $thresholdPacked LIMIT 10");
    $packedOrders = $stmt->fetchAll();
    
    foreach ($packedOrders as $order) {
        $pdo->exec("UPDATE orders SET status = 'shipped', updated_at = NOW() WHERE id = {$order['id']}");
        $results[] = "Order #{$order['id']}: packed → shipped";
        $processedCount++;
    }
    
    // Auto-progress shipped orders to out_for_delivery (with delivery boy assignment)
    $stmt = $pdo->query("SELECT o.id, a.city, a.state
                         FROM orders o 
                         JOIN addresses a ON o.address_id = a.id 
                         WHERE o.status = 'shipped' 
                         AND TIMESTAMPDIFF(MINUTE, o.updated_at, NOW()) >= $thresholdPacked 
                         LIMIT 10");
    $shippedOrders = $stmt->fetchAll();
    
    foreach ($shippedOrders as $order) {
        // Try to auto-assign delivery boy based on city; prefer default address, fallback to any address
        if ($order['city']) {
            $stmt = $pdo->query("SELECT u.id, u.name 
                                 FROM users u 
                                 LEFT JOIN addresses a ON u.id = a.user_id AND a.is_default = 1 
                                 WHERE u.role = 'deliverboy' 
                                 AND LOWER(u.delivery_area) = LOWER('{$order['city']}')
                                 ORDER BY a.is_default DESC 
                                 LIMIT 1");
            $deliveryBoy = $stmt->fetch();
            if (!$deliveryBoy) {
                $stmt = $pdo->query("SELECT u.id, u.name 
                                     FROM users u 
                                     INNER JOIN addresses a ON u.id = a.user_id 
                                     WHERE u.role = 'deliverboy' 
                                     AND LOWER(a.city) = LOWER('{$order['city']}')
                                     LIMIT 1");
                $deliveryBoy = $stmt->fetch();
            }

            if ($deliveryBoy) {
                try { $pdo->exec("ALTER TABLE orders ADD COLUMN assigned_delivery_boy_id INT UNSIGNED NULL"); } catch (Exception $e) {}
                $pdo->exec("UPDATE orders SET status = 'out_for_delivery', assigned_delivery_boy_id = {$deliveryBoy['id']}, updated_at = NOW() WHERE id = {$order['id']}");
                $results[] = "Order #{$order['id']}: shipped → out_for_delivery (assigned to {$deliveryBoy['name']} in {$order['city']})";
            } else {
                $pdo->exec("UPDATE orders SET status = 'out_for_delivery', updated_at = NOW() WHERE id = {$order['id']}");
                $results[] = "Order #{$order['id']}: shipped → out_for_delivery (no delivery boy found in {$order['city']})";
            }
            $processedCount++;
        }
    }
    
    // Auto-progress out_for_delivery orders to delivered
    $thresholdDelivery = $fast ? 0 : 5;
    $stmt = $pdo->query("SELECT id FROM orders WHERE status = 'out_for_delivery' AND TIMESTAMPDIFF(MINUTE, updated_at, NOW()) >= $thresholdDelivery LIMIT 10");
    $deliveryOrders = $stmt->fetchAll();
    
    foreach ($deliveryOrders as $order) {
        $pdo->exec("UPDATE orders SET status = 'delivered', updated_at = NOW() WHERE id = {$order['id']}");
        $results[] = "Order #{$order['id']}: out_for_delivery → delivered";
        $processedCount++;
    }
    
} catch (PDOException $e) {
    $results[] = "Error: " . $e->getMessage();
}

// If called via AJAX, return JSON
if (isset($_GET['ajax']) || isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'processed' => $processedCount,
        'results' => $results
    ]);
    exit;
}

// Otherwise show HTML output
include __DIR__ . '/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2 class="mb-4"><i class="fas fa-sync-alt me-2"></i>Auto-Progress Orders</h2>
        
        <div class="alert alert-warning">
            <strong>VULNERABILITY:</strong> This endpoint has no authentication. Anyone can trigger automatic order progression!
        </div>
        
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Processing Results</h5>
            </div>
            <div class="card-body">
                <p><strong>Total Orders Processed:</strong> <?php echo $processedCount; ?></p>
                
                <?php if (!empty($results)): ?>
                    <h6 class="mt-3">Details:</h6>
                    <ul class="list-group">
                        <?php foreach ($results as $result): ?>
                            <li class="list-group-item"><?php echo htmlspecialchars($result); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted">No orders were updated.</p>
                <?php endif; ?>
                
                <div class="mt-4">
                    <a href="auto-progress-orders.php" class="btn btn-primary">
                        <i class="fas fa-sync-alt me-2"></i>Run Again
                    </a>
                    <a href="auto-progress-orders.php?fast=true" class="btn btn-outline-primary ms-2">
                        <i class="fas fa-bolt me-2"></i>Run Fast (ignore waiting times)
                    </a>
                    <a href="manager-dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Manager Dashboard
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Auto-Progress Rules</h5>
            </div>
            <div class="card-body">
                <ul>
                    <li><strong>Pending → Processing:</strong> When payment status is 'paid'</li>
                    <li><strong>Processing → Packed:</strong> After 5 minutes</li>
                    <li><strong>Packed → Shipped:</strong> After 3 minutes</li>
                    <li><strong>Shipped → Out for Delivery:</strong> After 3 minutes (auto-assigns delivery boy)</li>
                    <li><strong>Out for Delivery → Delivered:</strong> After 5 minutes</li>
                </ul>
                <p class="text-muted mb-0">
                    <small>Tip: Use <code>?fast=true</code> to ignore waiting times for demo runs.</small>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-refresh every 30 seconds
setTimeout(function() {
    window.location.reload();
}, 30000);
</script>

<?php include __DIR__ . '/footer.php'; ?>
