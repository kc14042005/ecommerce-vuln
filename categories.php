<?php
require_once __DIR__ . '/functions.php';

$pdo = get_db_connection();

// VULNERABILITY: SQL Injection - Direct concatenation
$categoryId = $_GET['id'] ?? 0;

if ($categoryId > 0) {
    try {
        // VULNERABILITY: SQL Injection
        $sql = "SELECT * FROM product_categories WHERE id = $categoryId";
        $result = $pdo->query($sql);
        $category = $result->fetch();
        
        if (!$category) {
            header('HTTP/1.0 404 Not Found');
            die('Category not found');
        }
        
        // Get products in this category
        $sql = "SELECT p.*, c.name AS category_name
                FROM products p
                JOIN product_categories c ON p.category_id = c.id
                WHERE p.category_id = $categoryId
                ORDER BY p.created_at DESC";
        $products = $pdo->query($sql)->fetchAll();
    } catch (PDOException $e) {
        header('HTTP/1.0 404 Not Found');
        die('Category not found');
    }
} else {
    // Get all categories
    $categories = $pdo->query('SELECT c.*, COUNT(p.id) as product_count
                               FROM product_categories c
                               LEFT JOIN products p ON c.id = p.category_id
                               GROUP BY c.id
                               ORDER BY c.name')->fetchAll();
}

include __DIR__ . '/header.php';
?>

<?php if ($categoryId > 0): ?>
    <h2 class="mb-4">
        <i class="fas fa-tag me-2"></i><?php echo htmlspecialchars($category['name']); ?>
    </h2>
    
    <?php if (!empty($category['description'])): ?>
        <p class="mb-4"><?php echo nl2br(htmlspecialchars($category['description'])); ?></p>
    <?php endif; ?>
    
    <div class="row">
        <?php foreach ($products as $product): ?>
            <?php
            $imgStmt = $pdo->prepare('SELECT image_url FROM product_images WHERE product_id = :pid AND is_primary = 1 LIMIT 1');
            $imgStmt->execute(['pid' => $product['id']]);
            $primaryImage = $imgStmt->fetch();
            $imageUrl = $primaryImage ? $primaryImage['image_url'] : 'https://via.placeholder.com/400x300?text=No+Image';
            ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm">
                    <a href="product-details.php?id=<?php echo (int)$product['id']; ?>">
                        <img src="<?php echo htmlspecialchars($imageUrl); ?>" 
                             class="card-img-top" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             style="height: 280px; object-fit: cover;">
                    </a>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                        <p class="card-text fw-bold fs-4 text-primary mb-3">
                            <i class="fas fa-rupee-sign me-1"></i><?php echo number_format($product['price'], 2); ?>
                        </p>
                        <a href="product-details.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-primary w-100">
                            <i class="fas fa-eye me-2"></i>View Details
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <div class="mt-3">
        <a href="categories.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Categories
        </a>
    </div>
<?php else: ?>
    <h2 class="mb-4">
        <i class="fas fa-tags me-2"></i>Product Categories
    </h2>
    
    <div class="row">
        <?php foreach ($categories as $category): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="fas fa-tag me-2"></i><?php echo htmlspecialchars($category['name']); ?>
                        </h5>
                        <?php if (!empty($category['description'])): ?>
                            <p class="card-text"><?php echo nl2br(htmlspecialchars(substr($category['description'], 0, 150))); ?>...</p>
                        <?php endif; ?>
                        <p class="text-muted">
                            <i class="fas fa-box me-1"></i><?php echo $category['product_count']; ?> products
                        </p>
                        <a href="categories.php?id=<?php echo (int)$category['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-arrow-right me-2"></i>View Products
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>

