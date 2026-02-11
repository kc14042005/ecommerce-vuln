<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$currentRole = $_SESSION['user_role'] ?? 'user';
if (!in_array($currentRole, ['seller', 'admin'], true)) {
    set_flash('error', 'Seller access only (change session role to bypass).');
    redirect('login.php');
}

$pdo = get_db_connection();
$statusMsg = '';
$errorMsg = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update';
    
    if ($action === 'add_product') {
        // VULNERABILITY: No validation, no CSRF protection, SQL Injection
        $name = $_POST['product_name'] ?? '';
        $category = (int)($_POST['category_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $description = $_POST['description'] ?? '';
        $imageUrl = $_POST['image_url'] ?? '';
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
        $uploadedUrl = '';
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/products/';
            if (!is_dir($uploadDir)) { mkdir($uploadDir, 0777, true); }
            $fileName = basename($_FILES['image_file']['name']);
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $newFileName = uniqid() . '.' . $ext;
            $target = $uploadDir . $newFileName;
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target)) {
                $uploadedUrl = 'uploads/products/' . $newFileName;
            }
        }
        
        // VULNERABILITY: Direct SQL execution without prepared statements
        try {
            $pdo->exec("INSERT INTO products (name, slug, category_id, price, stock, description, created_at) 
                        VALUES ('$name', '$slug', $category, $price, $stock, '$description', NOW())");
            $productId = (int)$pdo->lastInsertId();
            $imageToSave = $uploadedUrl !== '' ? $uploadedUrl : $imageUrl;
            if ($imageToSave !== '') {
                $pdo->exec("INSERT INTO product_images (product_id, image_url, is_primary, created_at) VALUES ($productId, '$imageToSave', 1, NOW())");
                $statusMsg = "Product '$name' added with primary image.";
            } else {
                $statusMsg = "Product '$name' added successfully! No validation, no CSRF token.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Error adding product: " . $e->getMessage();
        }
    } elseif ($action === 'delete_product') {
        // VULNERABILITY: No confirmation, no ownership check, no CSRF
        $productId = (int)($_POST['product_id'] ?? 0);
        $pdo->exec("DELETE FROM products WHERE id = $productId");
        $statusMsg = "Product #$productId deleted. No confirmation, no audit trail.";
    } elseif ($action === 'update_product') {
        // VULNERABILITY: No validation, no ownership check
        $productId = (int)($_POST['product_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $pdo->exec("UPDATE products SET price = $price, stock = $stock, updated_at = NOW() WHERE id = $productId");
        $statusMsg = "Product #$productId updated. Price=$price, Stock=$stock";
    } elseif ($action === 'add_category') {
        $name = trim($_POST['category_name'] ?? '');
        $slug = trim($_POST['category_slug'] ?? '');
        if ($name !== '') {
            if ($slug === '') {
                $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
            }
            try {
                $pdo->exec("INSERT INTO product_categories (name, slug, description, created_at) VALUES ('$name', '$slug', '', NOW())");
                $statusMsg = "Category '$name' added.";
            } catch (PDOException $e) {
                $errorMsg = "Error adding category: " . $e->getMessage();
            }
        } else {
            $errorMsg = 'Category name is required.';
        }
    }
}

// Get all categories for the add product form
$categories = $pdo->query('SELECT * FROM product_categories ORDER BY name')->fetchAll();

// VULNERABILITY: Sellers can see and edit ALL products, not just theirs
$products = $pdo->query('SELECT p.*, c.name as category_name FROM products p 
                         JOIN product_categories c ON p.category_id = c.id 
                         ORDER BY p.updated_at DESC LIMIT 50')->fetchAll();

// Get seller statistics
$stats = [];

// Total products
$stmt = $pdo->query('SELECT COUNT(*) as total FROM products');
$stats['total_products'] = (int)$stmt->fetch()['total'];

// Low stock products
$stmt = $pdo->query('SELECT COUNT(*) as total FROM products WHERE stock < 10');
$stats['low_stock'] = (int)$stmt->fetch()['total'];

// Total categories
$stmt = $pdo->query('SELECT COUNT(*) as total FROM product_categories');
$stats['total_categories'] = (int)$stmt->fetch()['total'];

// Total reviews
$stmt = $pdo->query('SELECT COUNT(*) as total FROM reviews');
$stats['total_reviews'] = (int)$stmt->fetch()['total'];

// Recent products
$stmt = $pdo->query('SELECT p.*, c.name as category_name
                      FROM products p
                      JOIN product_categories c ON p.category_id = c.id
                      ORDER BY p.created_at DESC
                      LIMIT 10');
$recentProducts = $stmt->fetchAll();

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

/* Clean dashboard styles */
.dashboard-header {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(40, 167, 69, 0.3);
}

.card-clean {
    border-radius: 15px;
    border: none;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    margin-bottom: 1.5rem;
}

.card-clean:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(40, 167, 69, 0.15);
}

.card-clean .card-header {
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    border-radius: 15px 15px 0 0 !important;
    padding: 1.25rem 1.5rem;
}
</style>

<div class="dashboard-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h1 class="mb-2">
                <i class="fas fa-store me-3"></i>Seller Dashboard
            </h1>
            <p class="mb-0">Manage your products and inventory efficiently</p>
        </div>
        <div class="col-md-4 text-end">
            <div class="badge bg-light text-dark fs-6">
                <i class="fas fa-user me-1"></i>Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Seller'); ?>
            </div>
        </div>
    </div>
</div>

<div class="alert alert-warning">
    <div class="d-flex">
        <div class="flex-shrink-0">
            <i class="fas fa-exclamation-triangle fa-2x"></i>
        </div>
        <div class="flex-grow-1 ms-3">
            <h5 class="alert-heading">Security Vulnerabilities</h5>
            <p class="mb-0">This dashboard intentionally contains security flaws for educational purposes:</p>
            <ul class="mb-0 mt-2">
                <li>No CSRF protection on forms</li>
                <li>No validation or sanitization</li>
                <li>Sellers can view/edit/delete ALL products</li>
                <li>Direct SQL queries without prepared statements</li>
            </ul>
        </div>
    </div>
</div>

<?php if ($statusMsg): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($statusMsg); ?></div>
<?php endif; ?>

<?php if ($errorMsg): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($errorMsg); ?></div>
<?php endif; ?>

<div class="row mb-5">
    <div class="col-md-3 mb-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #56ab2f 0%, #a8e063 100%);">
            <div class="stat-number">
                <i class="fas fa-box me-2"></i><?php echo $stats['total_products']; ?>
            </div>
            <div class="stat-label">Total Products</div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #ff9966 0%, #ff5e62 100%);">
            <div class="stat-number">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $stats['low_stock']; ?>
            </div>
            <div class="stat-label">Low Stock</div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="stat-number">
                <i class="fas fa-tags me-2"></i><?php echo $stats['total_categories']; ?>
            </div>
            <div class="stat-label">Categories</div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
            <div class="stat-number">
                <i class="fas fa-star me-2"></i><?php echo $stats['total_reviews']; ?>
            </div>
            <div class="stat-label">Total Reviews</div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <h5 class="mb-0"><i class="fas fa-tags me-2"></i>Add Category</h5>
            </div>
            <div class="card-body">
                <form method="post" action="seller-dashboard.php" class="row g-3">
                    <input type="hidden" name="action" value="add_category">
                    <div class="col-12">
                        <label class="form-label">Category Name</label>
                        <input type="text" name="category_name" class="form-control" placeholder="e.g. Electronics" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Slug (optional)</label>
                        <input type="text" name="category_slug" class="form-control" placeholder="e.g. electronics">
                    </div>
                    <div class="col-12 d-grid">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-12">
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #56ab2f 0%, #a8e063 100%); color: white;">
                <h5 class="mb-0"><i class="fas fa-plus me-2"></i>Add New Product</h5>
            </div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data" class="row g-3">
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
                    <div class="col-md-6">
                        <label class="form-label">Primary Image URL</label>
                        <input type="url" name="image_url" class="form-control" placeholder="https://example.com/image.jpg">
                        <small class="text-muted">Paste AliExpress or external image URL</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Primary Image Upload</label>
                        <input type="file" name="image_file" class="form-control" accept="image/*">
                        <small class="text-muted">Or upload an image file</small>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-plus me-2"></i>Add Product
                        </button>
                    </div>
                </form>
                <small class="text-muted d-block mt-2">Vulnerability: No CSRF protection, no input validation, SQL injection possible.</small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <h4 class="mb-3 fw-bold"><i class="fas fa-box me-2" style="color: #28a745;"></i>All Products (Global Access)</h4>
        <?php if ($products): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead style="background: #f8f9fa;">
                        <tr>
                            <th>ID</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Quick Update</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><strong>#<?php echo (int)$product['id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><span class="badge bg-primary"><?php echo htmlspecialchars($product['category_name']); ?></span></td>
                                <td>
                                    <strong>₹<?php echo number_format($product['price'], 2); ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $product['stock'] < 10 ? 'danger' : 'success'; ?>">
                                        <?php echo (int)$product['stock']; ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="post" class="d-flex gap-1">
                                        <input type="hidden" name="action" value="update_product">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <input type="number" step="0.01" name="price" class="form-control form-control-sm" style="width: 80px;" value="<?php echo $product['price']; ?>" placeholder="Price">
                                        <input type="number" name="stock" class="form-control form-control-sm" style="width: 60px;" value="<?php echo $product['stock']; ?>" placeholder="Stock">
                                        <button class="btn btn-sm btn-outline-primary" type="submit"><i class="fas fa-save"></i></button>
                                    </form>
                                </td>
                                <td>
                                    <a href="product-details.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-sm btn-outline-info me-1" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this product? No confirmation required due to vulnerability!');">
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
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>No products yet. Start adding products to your inventory!
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
