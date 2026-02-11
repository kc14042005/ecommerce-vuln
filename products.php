<?php
require_once __DIR__ . '/functions.php';

$pdo = get_db_connection();

// Pagination settings
$productsPerPage = 9;
$currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($currentPage - 1) * $productsPerPage;

$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Search term (safe for output and queries)
$search = $_GET['search'] ?? '';

// Get total count for pagination
if ($categoryId > 0) {
    $countStmt = $pdo->prepare('SELECT COUNT(*) as total FROM products WHERE category_id = :cid');
    $countStmt->execute(['cid' => $categoryId]);
    $totalProducts = (int)$countStmt->fetch()['total'];
    
    $stmt = $pdo->prepare('SELECT p.*, c.name AS category_name
                           FROM products p
                           JOIN product_categories c ON p.category_id = c.id
                           WHERE p.category_id = :cid
                           ORDER BY p.created_at DESC
                           LIMIT :limit OFFSET :offset');
    $stmt->bindValue(':cid', $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $productsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $products = $stmt->fetchAll();
} elseif (!empty($search)) {
    try {
        $countStmt = $pdo->prepare('SELECT COUNT(*) as total FROM products WHERE name LIKE :q OR description LIKE :q');
        $countStmt->execute(['q' => '%' . $search . '%']);
        $totalProducts = (int)$countStmt->fetch()['total'];

        $stmt = $pdo->prepare('SELECT p.*, c.name AS category_name
                               FROM products p
                               JOIN product_categories c ON p.category_id = c.id
                               WHERE p.name LIKE :q OR p.description LIKE :q
                               ORDER BY p.created_at DESC
                               LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':q', '%' . $search . '%', PDO::PARAM_STR);
        $stmt->bindValue(':limit', $productsPerPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $products = $stmt->fetchAll();
    } catch (PDOException $e) {
        $totalProducts = 0;
        $products = [];
        $totalPages = 0;
    }
} else {
    $countStmt = $pdo->query('SELECT COUNT(*) as total FROM products');
    $totalProducts = (int)$countStmt->fetch()['total'];
    
    $stmt = $pdo->prepare('SELECT p.*, c.name AS category_name
                           FROM products p
                           JOIN product_categories c ON p.category_id = c.id
                           ORDER BY p.created_at DESC
                           LIMIT :limit OFFSET :offset');
    $stmt->bindValue(':limit', $productsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $products = $stmt->fetchAll();
}

// Calculate total pages
$totalPages = isset($totalProducts) && $totalProducts > 0 ? ceil($totalProducts / $productsPerPage) : 0;

// Get category name if filtering
$categoryName = '';
if ($categoryId > 0) {
    $catStmt = $pdo->prepare('SELECT name FROM product_categories WHERE id = :id');
    $catStmt->execute(['id' => $categoryId]);
    $category = $catStmt->fetch();
    $categoryName = $category ? $category['name'] : '';
}

include __DIR__ . '/header.php';
?>

<h2 class="mb-3">
    <i class="fas fa-box me-2"></i>
                    <?php if ($categoryName): ?>
        Products - <?php echo htmlspecialchars($categoryName); ?>
    <?php elseif ($search): ?>
        Search Results for "<?php echo htmlspecialchars($search); ?>"
    <?php else: ?>
        All Products
    <?php endif; ?>
</h2>

<!-- Search Form -->
<div class="row mb-4">
    <div class="col-md-6">
        <form method="get" action="products.php" class="d-flex">
            <input type="text" 
                   name="search" 
                   class="form-control me-2" 
                   placeholder="Search products..." 
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i>
            </button>
        </form>
    </div>
</div>

<?php if ($categoryId > 0): ?>
    <div class="mb-3">
        <a href="products.php" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i>View All Products
        </a>
    </div>
<?php endif; ?>

<div class="row">
    <?php foreach ($products as $product): ?>
        <?php
        // Get primary image for this product
        $imgStmt = $pdo->prepare('SELECT image_url FROM product_images WHERE product_id = :pid AND is_primary = 1 LIMIT 1');
        $imgStmt->execute(['pid' => $product['id']]);
        $primaryImage = $imgStmt->fetch();
        $imageUrl = $primaryImage ? $primaryImage['image_url'] : 'https://via.placeholder.com/400x300?text=No+Image';
        ?>
        <div class="col-md-4 mb-4">
            <div class="card h-100 shadow-sm">
                <a href="product-details.php?id=<?php echo (int)$product['id']; ?>" style="text-decoration: none; color: inherit;">
                    <img src="<?php echo htmlspecialchars($imageUrl); ?>" 
                         class="card-img-top" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                         style="height: 280px; object-fit: cover; cursor: pointer;">
                </a>
                <div class="card-body d-flex flex-column">
                    <a href="product-details.php?id=<?php echo (int)$product['id']; ?>" 
                       style="text-decoration: none; color: inherit;">
                        <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                    </a>
                    <h6 class="card-subtitle mb-2 text-muted">
                        <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($product['category_name']); ?>
                    </h6>
                    <?php if (!empty($product['short_description'])): ?>
                        <p class="card-text flex-grow-1 small"><?php echo nl2br(htmlspecialchars(substr($product['short_description'], 0, 100))); ?><?php echo strlen($product['short_description']) > 100 ? '...' : ''; ?></p>
                    <?php endif; ?>
                    <div class="mt-auto">
                        <p class="card-text fw-bold fs-4 text-primary mb-3">
                            <i class="fas fa-rupee-sign me-1"></i><?php echo number_format($product['price'], 2); ?>
                        </p>
                        <a href="product-details.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-primary w-100">
                            <i class="fas fa-eye me-2"></i>View Details
                        </a>
                        <?php if (is_logged_in()): 
                            // Check if product is in wishlist
                            $wishlistStmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = :uid AND product_id = :pid AND item_type = "wishlist"');
                            $wishlistStmt->execute(['uid' => $_SESSION['user_id'], 'pid' => $product['id']]);
                            $inWishlist = $wishlistStmt->fetch();
                        ?>
                            <?php if ($inWishlist): ?>
                                <span class="badge bg-success mt-2 w-100">
                                    <i class="fas fa-heart me-1"></i>In Wishlist
                                </span>
                            <?php else: ?>
                                <form method="post" action="add-to-wishlist.php" class="mt-2">
                                    <?php echo csrf_input(); ?>
                                    <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                                    <button type="submit" class="btn btn-outline-secondary w-100">
                                        <i class="fas fa-heart me-1"></i>Add to Wishlist
                                    </button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (empty($products)): ?>
        <div class="col-12">
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle me-2"></i>
                <p class="mb-0">No products found. Please add products to the database.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($totalPages > 1): ?>
    <nav aria-label="Products pagination" class="mt-4">
        <ul class="pagination justify-content-center">
            <?php if ($currentPage > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?php echo $categoryId ? 'category=' . $categoryId . '&' : ''; ?><?php echo $search ? 'search=' . urlencode($search) . '&' : ''; ?>page=<?php echo $currentPage - 1; ?>">Previous</a>
                </li>
            <?php else: ?>
                <li class="page-item disabled">
                    <span class="page-link">Previous</span>
                </li>
            <?php endif; ?>
            
            <?php
            $startPage = max(1, $currentPage - 2);
            $endPage = min($totalPages, $currentPage + 2);
            
            for ($i = $startPage; $i <= $endPage; $i++):
            ?>
                <li class="page-item <?php echo $i === $currentPage ? 'active' : ''; ?>">
                    <a class="page-link" href="?<?php echo $categoryId ? 'category=' . $categoryId . '&' : ''; ?><?php echo $search ? 'search=' . urlencode($search) . '&' : ''; ?>page=<?php echo $i; ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>
            
            <?php if ($currentPage < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?php echo $categoryId ? 'category=' . $categoryId . '&' : ''; ?><?php echo $search ? 'search=' . urlencode($search) . '&' : ''; ?>page=<?php echo $currentPage + 1; ?>">Next</a>
                </li>
            <?php else: ?>
                <li class="page-item disabled">
                    <span class="page-link">Next</span>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
    <div class="text-center mt-2 text-muted">
        <small>Page <?php echo $currentPage; ?> of <?php echo $totalPages; ?> (<?php echo $totalProducts; ?> total products)</small>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>

