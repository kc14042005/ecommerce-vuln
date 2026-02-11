<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/config.php';

// Redirect to login if not logged in
if (!is_logged_in()) {
    redirect('login.php');
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

?>
<?php include __DIR__ . '/header.php'; ?>
<?php

if (isset($_GET['page'])) {
    $page = $_GET['page'];
    include($page);     // Dangerous
}
if (isset($_GET['host'])) {
    $host = $_GET['host'];
    $output = shell_exec("ping -n 4 $host");  // Vulnerable
}
?>

<div class="row">
    <div class="col-md-12">
        <h1 class="mb-3">
            <i class="fas fa-home me-2"></i>Welcome to <?php echo APP_NAME; ?>
        </h1>
        <p class="lead">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!</p>
    </div>
</div>

<?php if (!empty($output)): ?>
<div class="row mt-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header"><i class="fas fa-terminal me-2"></i>Ping Output</div>
            <div class="card-body">
                <pre class="mb-0" style="white-space: pre-wrap;"><?php echo htmlspecialchars($output); ?></pre>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row mt-4">
    <div class="col-md-12">
        <h2 class="mb-4">
            <i class="fas fa-star me-2"></i>Featured Products
        </h2>
        <?php
        $pdo = get_db_connection();
        // Get latest 6 products
        $stmt = $pdo->query('SELECT p.*, c.name AS category_name
                             FROM products p
                             JOIN product_categories c ON p.category_id = c.id
                             ORDER BY p.created_at DESC
                             LIMIT 6');
        $featuredProducts = $stmt->fetchAll();
        ?>
        <div class="row">
            <?php foreach ($featuredProducts as $product): ?>
                <?php
                // Get primary image for this product
                $imgStmt = $pdo->prepare('SELECT image_url FROM product_images WHERE product_id = :pid AND is_primary = 1 LIMIT 1');
                $imgStmt->execute(['pid' => $product['id']]);
                $primaryImage = $imgStmt->fetch();
                $imageUrl = $primaryImage ? $primaryImage['image_url'] : 'https://via.placeholder.com/400x300?text=No+Image';
                ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <img src="<?php echo htmlspecialchars($imageUrl); ?>" 
                             class="card-img-top" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             style="height: 250px; object-fit: cover;">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                            <h6 class="card-subtitle mb-2 text-muted">
                                <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($product['category_name']); ?>
                            </h6>
                            <?php if (!empty($product['short_description'])): ?>
                                <p class="card-text flex-grow-1"><?php echo nl2br(htmlspecialchars(substr($product['short_description'], 0, 100))); ?>...</p>
                            <?php endif; ?>
                            <div class="mt-auto">
                                <p class="card-text fw-bold fs-4 text-primary mb-3">
                                    <i class="fas fa-rupee-sign me-1"></i><?php echo number_format($product['price'], 2); ?>
                                </p>
                                <a href="product-details.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-primary w-100">
                                    <i class="fas fa-eye me-2"></i>View Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($featuredProducts)): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        <p class="mb-0">No products available yet. <a href="products.php">Browse all products</a></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php if (!empty($featuredProducts)): ?>
            <div class="text-center mt-4">
                <a href="products.php" class="btn btn-outline-primary btn-lg">
                    <i class="fas fa-th me-2"></i>View All Products
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>

