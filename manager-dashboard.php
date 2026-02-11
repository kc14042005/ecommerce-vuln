<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

// Minimal check (still vulnerable to Broken Access Control)
if (!is_logged_in()) {
    redirect('login.php');
}

$currentRole = $_SESSION['user_role'] ?? 'user';
if (!in_array($currentRole, ['manager', 'admin'], true)) {
    set_flash('error', 'Manager access required (bypass by changing session role).');
    redirect('login.php');
}

$pdo = get_db_connection();

$message = '';
$errorMsg = '';

// Ensure delivery_area column exists
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN delivery_area VARCHAR(100) DEFAULT NULL");
} catch (PDOException $e) {
    // Column already exists
}

try {
    $pdo->exec("ALTER TABLE orders ADD COLUMN assigned_delivery_boy_id INT UNSIGNED DEFAULT NULL");
    $pdo->exec("ALTER TABLE orders ADD CONSTRAINT fk_orders_delivery FOREIGN KEY (assigned_delivery_boy_id) REFERENCES users(id) ON DELETE SET NULL");
} catch (PDOException $e) {
    // Column already exists
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errorMsg = 'Invalid request token.';
    } else {
        $action = $_POST['action'] ?? 'update_order';
        
        if ($action === 'add_product') {
            // VULNERABILITY: No validation, no CSRF protection, SQL Injection
            $name = $_POST['product_name'] ?? '';
            $category = (int)($_POST['category_id'] ?? 0);
            $price = (float)($_POST['price'] ?? 0);
            $stock = (int)($_POST['stock'] ?? 0);
            $description = $_POST['description'] ?? '';
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
            
            // VULNERABILITY: Direct SQL execution without prepared statements
            try {
                $pdo->exec("INSERT INTO products (name, slug, category_id, price, stock, description, created_at) 
                        VALUES ('$name', '$slug', $category, $price, $stock, '$description', NOW())");
                $message = "Product '$name' added successfully! No validation, no CSRF token.";
            } catch (PDOException $e) {
                $errorMsg = "Error adding product: " . $e->getMessage();
            }
        } elseif ($action === 'delete_product') {
            // VULNERABILITY: No confirmation, no ownership check, no CSRF
            $productId = (int)($_POST['product_id'] ?? 0);
            $pdo->exec("DELETE FROM products WHERE id = $productId");
            $message = "Product #$productId deleted. No confirmation, no audit trail.";
        } elseif ($action === 'update_order') {
            // VULNERABILITY: No CSRF token, no role validation, IDOR on order id
            $orderId = (int)($_POST['order_id'] ?? 0);
            $newStatus = $_POST['status'] ?? 'processing';
            $pdo->exec("UPDATE orders SET status = '$newStatus', updated_at = NOW() WHERE id = $orderId");
            $message = "Order #$orderId status updated to $newStatus by $currentRole";
        } elseif ($action === 'assign_delivery_area') {
            // VULNERABILITY: No validation, direct SQL
            $userId = (int)($_POST['user_id'] ?? 0);
            $area = $_POST['delivery_area'] ?? '';
            $pdo->exec("UPDATE users SET delivery_area = '$area' WHERE id = $userId");
            $message = "Delivery area assigned to user #$userId: $area";
        } elseif ($action === 'auto_assign_delivery') {
            // VULNERABILITY: Auto-assign based on city match, checks if delivery boy has registered address
            $orderId = (int)($_POST['order_id'] ?? 0);
            // Get order city
            $stmt = $pdo->query("SELECT a.city FROM orders o JOIN addresses a ON o.address_id = a.id WHERE o.id = $orderId");
            $order = $stmt->fetch();
            if ($order) {
                $city = $order['city'];
                // Prefer default address; fall back to any address match
                $stmt = $pdo->query("SELECT u.id, u.name 
                                     FROM users u 
                                     LEFT JOIN addresses a ON u.id = a.user_id AND a.is_default = 1 
                                     WHERE u.role = 'deliverboy' 
                                     AND LOWER(u.delivery_area) = LOWER('$city')
                                     ORDER BY a.is_default DESC 
                                     LIMIT 1");
                $deliveryBoy = $stmt->fetch();
                if (!$deliveryBoy) {
                    // Fallback based on address city
                    $stmt = $pdo->query("SELECT u.id, u.name 
                                         FROM users u 
                                         INNER JOIN addresses a ON u.id = a.user_id 
                                         WHERE u.role = 'deliverboy' 
                                         AND LOWER(a.city) = LOWER('$city')
                                         LIMIT 1");
                    $deliveryBoy = $stmt->fetch();
                }

                if ($deliveryBoy) {
                    try { $pdo->exec("ALTER TABLE orders ADD COLUMN assigned_delivery_boy_id INT UNSIGNED NULL"); } catch (Exception $e) {}
                    $pdo->exec("UPDATE orders SET assigned_delivery_boy_id = {$deliveryBoy['id']} WHERE id = $orderId");
                    $message = "Order #$orderId auto-assigned to {$deliveryBoy['name']} for area: $city";
                } else {
                    $errorMsg = "No delivery boy found for area: $city. Ask delivery boys to set delivery area or add their address.";
                }
            }
        } elseif ($action === 'bulk_auto_assign_delivery') {
            try { $pdo->exec("ALTER TABLE orders ADD COLUMN assigned_delivery_boy_id INT UNSIGNED NULL"); } catch (Exception $e) {}
            $assigned = 0;
            $failed = 0;
            $ordersToAssign = $pdo->query("SELECT o.id, a.city
                                           FROM orders o
                                           LEFT JOIN addresses a ON o.address_id = a.id
                                           WHERE o.assigned_delivery_boy_id IS NULL
                                             AND o.status IN ('processing','packed','shipped')
                                           ORDER BY o.created_at DESC
                                           LIMIT 50")->fetchAll();
            foreach ($ordersToAssign as $ord) {
                $city = $ord['city'] ?? '';
                if ($city === '') { $failed++; continue; }
                $stmt = $pdo->query("SELECT u.id, u.name 
                                     FROM users u 
                                     LEFT JOIN addresses a ON u.id = a.user_id AND a.is_default = 1 
                                     WHERE u.role = 'deliverboy' 
                                     AND LOWER(u.delivery_area) = LOWER('" . addslashes($city) . "')
                                     ORDER BY a.is_default DESC 
                                     LIMIT 1");
                $db = $stmt->fetch();
                if (!$db) {
                    $stmt = $pdo->query("SELECT u.id, u.name 
                                         FROM users u 
                                         INNER JOIN addresses a ON u.id = a.user_id 
                                         WHERE u.role = 'deliverboy' 
                                         AND LOWER(a.city) = LOWER('" . addslashes($city) . "')
                                         LIMIT 1");
                    $db = $stmt->fetch();
                }
                if ($db) {
                    $pdo->exec("UPDATE orders SET assigned_delivery_boy_id = {$db['id']} WHERE id = {$ord['id']}");
                    $assigned++;
                } else {
                    $failed++;
                }
            }
            $message = "Bulk auto-assign complete: $assigned assigned, $failed not matched.";
        } elseif ($action === 'clear_sample_products') {
            try {
                $pdo->beginTransaction();
                // Delete dependent order_items first due to FK constraint (RESTRICT)
                $pdo->exec("DELETE oi FROM order_items oi 
                            JOIN products p ON oi.product_id = p.id
                            WHERE p.slug IN (
                                'smartphone-pro-max','wireless-earbuds','smart-watch','cotton-tshirt','denim-jeans',
                                'programming-guide','design-patterns','coffee-maker','air-fryer','yoga-mat','dumbbell-set'
                            )");
                // Remove known sample products by slug
                $pdo->exec("DELETE FROM products WHERE slug IN (
                    'smartphone-pro-max','wireless-earbuds','smart-watch','cotton-tshirt','denim-jeans',
                    'programming-guide','design-patterns','coffee-maker','air-fryer','yoga-mat','dumbbell-set'
                )");
                // Optionally clean up empty sample categories
                $pdo->exec("DELETE c FROM product_categories c
                            LEFT JOIN products p ON p.category_id = c.id
                            WHERE p.id IS NULL AND c.slug IN ('electronics','clothing','books','home-kitchen','sports')");
                $pdo->commit();
                $message = "Sample products removed.";
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                $errorMsg = 'Error clearing sample products: ' . $e->getMessage();
            }
        }
    }
}

// Get delivery boys for area management
$deliveryBoys = $pdo->query('SELECT id, name, email, delivery_area FROM users WHERE role = "deliverboy" ORDER BY name')->fetchAll();

// Get all categories for the add product form
$categories = $pdo->query('SELECT * FROM product_categories ORDER BY name')->fetchAll();

// Fetch recent orders (no scoping, IDOR risk) with delivery info
$orders = $pdo->query('SELECT o.*, a.city, a.state, dboy.name as delivery_boy_name 
                       FROM orders o 
                       LEFT JOIN addresses a ON o.address_id = a.id
                       LEFT JOIN users dboy ON o.assigned_delivery_boy_id = dboy.id
                       ORDER BY o.created_at DESC LIMIT 25')->fetchAll();
// VULNERABILITY: Managers can see and edit ALL products
$products = $pdo->query('SELECT p.*, c.name as category_name FROM products p 
                         JOIN product_categories c ON p.category_id = c.id 
                         ORDER BY p.updated_at DESC LIMIT 50')->fetchAll();

$totalPending = $pdo->query("SELECT COUNT(*) AS c FROM orders WHERE status = 'pending'")->fetch()['c'] ?? 0;
$totalProcessing = $pdo->query("SELECT COUNT(*) AS c FROM orders WHERE status = 'processing'")->fetch()['c'] ?? 0;
$totalDeliveries = $pdo->query("SELECT COUNT(*) AS c FROM orders WHERE status = 'out_for_delivery'")->fetch()['c'] ?? 0;

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">
    <i class="fas fa-user-tie me-2"></i>Manager Dashboard
</h2>

<div class="alert alert-warning">
    <strong>Vulnerabilities:</strong> Broken Access Control, IDOR, No CSRF, No audit trail. Managers can add/delete ALL products.<br>
    Signed in as: <code><?php echo htmlspecialchars($currentRole); ?></code>
</div>

<?php if ($message): ?>
    <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<?php if ($errorMsg): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($errorMsg); ?></div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card text-center border-primary border-2">
            <div class="card-body">
                <h3 class="text-primary"><?php echo $totalPending; ?></h3>
                <p class="mb-0">Pending Orders</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-center border-success border-2">
            <div class="card-body">
                <h3 class="text-success"><?php echo $totalProcessing; ?></h3>
                <p class="mb-0">In Processing</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-center border-warning border-2">
            <div class="card-body">
                <h3 class="text-warning"><?php echo $totalDeliveries; ?></h3>
                <p class="mb-0">Out for Delivery</p>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #ff758c 0%, #ff7eb3 100%); color: white;">
        <h5 class="mb-0"><i class="fas fa-broom me-2"></i>Sample Data</h5>
    </div>
    <div class="card-body">
        <form method="post" onsubmit="return confirm('Remove all sample products?');">
            <?php echo csrf_input(); ?>
            <input type="hidden" name="action" value="clear_sample_products">
            <button type="submit" class="btn btn-danger"><i class="fas fa-trash-alt me-2"></i>Remove Sample Products</button>
            <small class="text-muted ms-2">Deletes example products and empty sample categories.</small>
        </form>
    </div>
    <small class="text-muted d-block px-3">Vulnerability: No role verification beyond manager, no audit trail.</small>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #f7971e 0%, #ffd200 100%); color: white;">
        <h5 class="mb-0"><i class="fas fa-plus me-2"></i>Add New Product</h5>
    </div>
    <div class="card-body">
        <form method="post" class="row g-3">
            <?php echo csrf_input(); ?>
            <input type="hidden" name="action" value="add_product">
            <div class="col-md-6">
                <label class="form-label">Product Name</label>
                <input type="text" name="product_name" class="form-control" placeholder="e.g. Premium Laptop" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Price (₹)</label>
                <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Description</label>
                <input type="text" name="description" class="form-control" placeholder="Short description">
            </div>
            <div class="col-md-3">
                <label class="form-label">Stock Quantity</label>
                <input type="number" name="stock" class="form-control" placeholder="0" required>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-warning w-100">
                    <i class="fas fa-plus me-2"></i>Add Product
                </button>
            </div>
        </form>
        <small class="text-muted d-block mt-2">Vulnerability: No CSRF protection, no input validation, SQL injection possible.</small>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-box me-2"></i>All Products (Manager Access)</h5>
        <small class="text-muted">Managers can delete any product without confirmation.</small>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td>#<?php echo $product['id']; ?></td>
                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                            <td><span class="badge bg-primary"><?php echo htmlspecialchars($product['category_name']); ?></span></td>
                            <td><i class="fas fa-rupee-sign me-1"></i><?php echo number_format($product['price'], 2); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $product['stock'] < 10 ? 'danger' : 'success'; ?>">
                                    <?php echo $product['stock']; ?>
                                </span>
                            </td>
                            <td>
                                <a href="product-details.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-sm btn-outline-info me-1" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this product? No confirmation required due to vulnerability!');">
                                    <?php echo csrf_input(); ?>
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
        <h5 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Delivery Area Management</h5>
    </div>
    <div class="card-body">
        <p class="text-muted mb-3"><small>Assign delivery areas to delivery personnel. Orders will be auto-assigned based on city.</small></p>
        <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Assigned Area</th>
                        <th>Assign Area</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($deliveryBoys as $dboy): ?>
                        <tr>
                            <td>#<?php echo $dboy['id']; ?></td>
                            <td><?php echo htmlspecialchars($dboy['name']); ?></td>
                            <td><?php echo htmlspecialchars($dboy['email']); ?></td>
                            <td>
                                <?php if ($dboy['delivery_area']): ?>
                                    <span class="badge bg-success"><?php echo htmlspecialchars($dboy['delivery_area']); ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Not Assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" class="d-flex gap-2">
                                    <?php echo csrf_input(); ?>
                                    <input type="hidden" name="action" value="assign_delivery_area">
                                    <input type="hidden" name="user_id" value="<?php echo $dboy['id']; ?>">
                                    <input type="text" name="delivery_area" class="form-control form-control-sm" placeholder="e.g. Mumbai" value="<?php echo htmlspecialchars($dboy['delivery_area'] ?? ''); ?>">
                                    <button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-save"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <small class="text-muted d-block mt-2">Vulnerability: No validation, direct SQL update, no CSRF token.</small>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-shopping-bag me-2"></i>Recent Orders (Manager View)</h5>
        <div>
            <a href="auto-progress-orders.php" class="btn btn-sm btn-success me-2">
                <i class="fas fa-sync-alt me-1"></i>Auto-Progress Orders
            </a>
            <form method="post" class="d-inline">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="action" value="bulk_auto_assign_delivery">
                <button class="btn btn-sm btn-outline-warning me-2" type="submit" title="Bulk Auto-Assign">
                    <i class="fas fa-robot me-1"></i>Bulk Auto-Assign Delivery
                </button>
            </form>
            <small class="text-muted">No restrictions – managers can modify any order.</small>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User ID</th>
                        <th>Area</th>
                        <th>Assigned To</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Updated</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['id']; ?></td>
                            <td><?php echo $order['user_id']; ?></td>
                            <td><span class="badge bg-info"><?php echo htmlspecialchars($order['city'] ?? 'N/A'); ?></span></td>
                            <td>
                                <?php if ($order['delivery_boy_name']): ?>
                                    <span class="badge bg-success"><?php echo htmlspecialchars($order['delivery_boy_name']); ?></span>
                                <?php else: ?>
                                    <form method="post" class="d-inline">
                                        <?php echo csrf_input(); ?>
                                        <input type="hidden" name="action" value="auto_assign_delivery">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <button class="btn btn-sm btn-outline-warning" type="submit" title="Auto-assign"><i class="fas fa-robot"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td><i class="fas fa-rupee-sign me-1"></i><?php echo number_format($order['total_amount'], 2); ?></td>
                            <td><span class="badge bg-primary"><?php echo htmlspecialchars($order['status']); ?></span></td>
                            <td><span class="badge bg-success"><?php echo htmlspecialchars($order['payment_status']); ?></span></td>
                            <td><?php echo $order['updated_at'] ?: $order['created_at']; ?></td>
                            <td>
                                <form method="post" class="d-flex gap-2">
                                    <?php echo csrf_input(); ?>
                                    <input type="hidden" name="action" value="update_order">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <select name="status" class="form-select form-select-sm">
                                        <option value="processing">Processing</option>
                                        <option value="packed">Packed</option>
                                        <option value="shipped">Shipped</option>
                                        <option value="out_for_delivery">Out for Delivery</option>
                                        <option value="delivered">Delivered</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
