<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

$pdo = get_db_connection();

// Ensure schema supports additional roles and tracking
try {
    $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('user','admin','manager','deliverboy','seller') NOT NULL DEFAULT 'user'");
} catch (PDOException $e) {
    // ignore if already altered
}

try {
    $pdo->exec("ALTER TABLE users ADD COLUMN suspected TINYINT(1) NOT NULL DEFAULT 0");
} catch (PDOException $e) {
    // ignore
}

try {
    $pdo->exec("ALTER TABLE users ADD COLUMN plain_password VARCHAR(255) DEFAULT NULL");
} catch (PDOException $e) {
    // ignore
}

// Keep default accounts readable for demo
$pdo->exec("UPDATE users SET plain_password = 'admin123' WHERE username = 'admin' AND (plain_password IS NULL OR plain_password = '')");
$pdo->exec("UPDATE users SET plain_password = 'user123' WHERE username = 'testuser' AND (plain_password IS NULL OR plain_password = '')");

try {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'security_level' LIMIT 1");
    $stmt->execute();
    $currentSecurityLevel = $stmt->fetch()['setting_value'] ?? 'low';
} catch (Exception $e) {
    $currentSecurityLevel = 'low';
}

$adminMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_user') {
        $username = $_POST['new_username'] ?? '';
        $name = $_POST['new_name'] ?? '';
        $email = $_POST['new_email'] ?? '';
        $password = $_POST['new_password'] ?? 'Password123';
        $role = $_POST['new_role'] ?? 'user';

        $hash = addslashes(password_hash($password, PASSWORD_DEFAULT));
        $username = addslashes($username);
        $name = addslashes($name);
        $email = addslashes($email);
        $role = addslashes($role);
        $plain = addslashes($password);

        $sql = "INSERT INTO users (username, name, email, password_hash, plain_password, role, created_at) 
                VALUES ('$username', '$name', '$email', '$hash', '$plain', '$role', NOW())";
        $pdo->exec($sql);
        $adminMessage = "User '$username' created with role '$role' and password '$password'.";
    } elseif ($action === 'delete_user') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $pdo->exec("DELETE FROM users WHERE id = $userId");
        $adminMessage = "User ID $userId deleted.";
    } elseif ($action === 'toggle_suspect') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $suspected = (int)($_POST['suspected'] ?? 0);
        $pdo->exec("UPDATE users SET suspected = $suspected WHERE id = $userId");
        $adminMessage = "User ID $userId marked as " . ($suspected ? 'suspected' : 'safe') . '.';
    } elseif ($action === 'run_ping') {
        $target = $_POST['ping_target'] ?? '';
        $output = shell_exec('ping ' . $target);
        $adminMessage = $output ? substr($output, 0, 500) : 'Ping executed.';
    } elseif ($action === 'upload_file') {
        $message = '';
        $uploadOk = 1;
        $original_name = $_FILES['fileToUpload']['name'] ?? '';
        $target_dir = __DIR__ . '/uploads/';
        if (!is_dir($target_dir)) {
            @mkdir($target_dir, 0777, true);
        }
        $target_file = $target_dir . basename($original_name);
        $fileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowedTypes = array('jpg', 'png', 'jpeg', 'gif', 'pdf', 'txt', 'php');
        if (!in_array($fileType, $allowedTypes)) {
            $message = 'Invalid file type.';
            $uploadOk = 0;
        }
        if ($uploadOk) {
            if (move_uploaded_file($_FILES['fileToUpload']['tmp_name'], $target_file)) {
                $adminMessage = 'Uploaded: ' . htmlspecialchars($original_name);
            } else {
                $adminMessage = 'Upload failed.';
            }
        } else {
            $adminMessage = $message;
        }
    }

}
// Get statistics
$totalUsers = $pdo->query('SELECT COUNT(*) as count FROM users')->fetch()['count'];
$totalProducts = $pdo->query('SELECT COUNT(*) as count FROM products')->fetch()['count'];
$totalOrders = $pdo->query('SELECT COUNT(*) as count FROM orders')->fetch()['count'];
$totalRevenue = $pdo->query('SELECT SUM(total_amount) as total FROM orders WHERE payment_status = "paid"')->fetch()['total'] ?? 0;

// Get recent orders
$recentOrders = $pdo->query('SELECT o.*, u.name as user_name 
                             FROM orders o 
                             JOIN users u ON o.user_id = u.id 
                             ORDER BY o.created_at DESC 
                             LIMIT 10')->fetchAll();

$allUsers = $pdo->query('SELECT * FROM users ORDER BY role, created_at DESC')->fetchAll();
$roleCounts = [
    'admin' => 0,
    'manager' => 0,
    'deliverboy' => 0,
    'seller' => 0,
    'user' => 0,
];

foreach ($allUsers as $usr) {
    $role = $usr['role'];
    if (!isset($roleCounts[$role])) {
        $roleCounts[$role] = 0;
    }
    $roleCounts[$role]++;
}

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">
    <i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard
</h2>

<div class="alert alert-success mb-4">
    <i class="fas fa-check-circle me-2"></i>
    <strong>Success!</strong> You have accessed the admin panel.
    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
        <br>Your role: <strong><?php echo htmlspecialchars($_SESSION['user_role']); ?></strong>
        <br>User ID: <strong><?php echo $_SESSION['user_id']; ?></strong>
    <?php endif; ?>
</div>

<?php if ($adminMessage): ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle me-2"></i><?php echo htmlspecialchars($adminMessage); ?>
    </div>
<?php endif; ?>

    </div>
    
                    </button>
                </form>
                <div class="mt-3">
                    <small class="text-muted">
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card text-center border-primary border-2">
            <div class="card-body">
                <h4 class="text-primary"><?php echo $roleCounts['admin'] ?? 0; ?></h4>
                <p class="mb-0">Admins</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center border-success border-2">
            <div class="card-body">
                <h4 class="text-success"><?php echo $roleCounts['manager'] ?? 0; ?></h4>
                <p class="mb-0">Managers</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center border-warning border-2">
            <div class="card-body">
                <h4 class="text-warning"><?php echo $roleCounts['deliverboy'] ?? 0; ?></h4>
                <p class="mb-0">Delivery Boys</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center border-danger border-2">
            <div class="card-body">
                <h4 class="text-danger"><?php echo $roleCounts['seller'] ?? 0; ?></h4>
                <p class="mb-0">Sellers</p>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h3 class="text-primary"><?php echo $totalUsers; ?></h3>
                <p class="mb-0">Total Users</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h3 class="text-success"><?php echo $totalProducts; ?></h3>
                <p class="mb-0">Total Products</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h3 class="text-info"><?php echo $totalOrders; ?></h3>
                <p class="mb-0">Total Orders</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h3 class="text-warning">
                    <i class="fas fa-rupee-sign me-1"></i><?php echo number_format($totalRevenue, 2); ?>
                </h3>
                <p class="mb-0">Total Revenue</p>
            </div>
        </div>
    </div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-users me-2"></i>Manage Accounts (Admins / Managers / Delivery / Sellers)</h5>
        <small class="text-muted">Vulnerable: No validation, plain-text passwords, delete without confirmation</small>
    </div>
    <div class="card-body">
        <div class="table-responsive mb-4">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Plain Password</th>
                        <th>Suspected</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allUsers as $usr): ?>
                        <tr class="<?php echo $usr['suspected'] ? 'table-warning' : ''; ?>">
                            <td><?php echo $usr['id']; ?></td>
                            <td><?php echo htmlspecialchars($usr['username'] ?? $usr['email']); ?></td>
                            <td><span class="badge bg-<?php echo $usr['role'] === 'admin' ? 'danger' : 'primary'; ?>"><?php echo htmlspecialchars($usr['role']); ?></span></td>
                            <td><?php echo htmlspecialchars($usr['name']); ?></td>
                            <td><?php echo htmlspecialchars($usr['email']); ?></td>
                            <td><code><?php echo htmlspecialchars($usr['plain_password'] ?? 'Unknown'); ?></code></td>
                            <td><?php echo $usr['suspected'] ? '<span class="badge bg-warning text-dark">Suspected</span>' : '<span class="badge bg-success">Clean</span>'; ?></td>
                            <td>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="action" value="toggle_suspect">
                                    <input type="hidden" name="user_id" value="<?php echo $usr['id']; ?>">
                                    <input type="hidden" name="suspected" value="<?php echo $usr['suspected'] ? 0 : 1; ?>">
                                    <button class="btn btn-sm btn-outline-warning" type="submit">
                                        <i class="fas fa-exclamation-triangle me-1"></i><?php echo $usr['suspected'] ? 'Clear' : 'Mark'; ?>
                                    </button>
                                </form>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?php echo $usr['id']; ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">
                                        <i class="fas fa-trash me-1"></i>Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="border-top pt-3">
            <h5 class="mb-3"><i class="fas fa-user-plus me-2"></i>Add New Account (Managers / Delivery / Sellers)</h5>
            <form method="post" class="row g-3">
                <input type="hidden" name="action" value="add_user">
                <div class="col-md-4">
                    <label class="form-label">Username</label>
                    <input type="text" name="new_username" class="form-control" placeholder="e.g. manager007" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="new_name" class="form-control" placeholder="Full Name" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Email</label>
                    <input type="email" name="new_email" class="form-control" placeholder="email@example.com" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Password</label>
                    <input type="text" name="new_password" class="form-control" placeholder="Plain password" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Role</label>
                    <select name="new_role" class="form-select">
                        <option value="admin">Admin</option>
                        <option value="manager">Manager</option>
                        <option value="deliverboy">Delivery Boy</option>
                        <option value="seller">Seller</option>
                        <option value="user">Standard User</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">
                        <i class="fas fa-save me-2"></i>Create Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Recent Orders</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['id']; ?></td>
                            <td><?php echo htmlspecialchars($order['user_name']); ?></td>
                            <td><i class="fas fa-rupee-sign me-1"></i><?php echo number_format($order['total_amount'], 2); ?></td>
                            <td><span class="badge bg-primary"><?php echo htmlspecialchars($order['status']); ?></span></td>
                            <td><span class="badge bg-success"><?php echo htmlspecialchars($order['payment_status']); ?></span></td>
                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

 

<?php include __DIR__ . '/footer.php'; ?>

