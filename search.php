<?php
require_once __DIR__ . '/functions.php';

$pdo = get_db_connection();

// VULNERABILITY: Reflected XSS - User input from URL parameter displayed without escaping
$query = $_GET['q'] ?? '';

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">
    <i class="fas fa-search me-2"></i>Search Results
</h2>

<!-- Search Form -->
<div class="row mb-4">
    <div class="col-md-6">
        <form method="get" action="search.php" class="d-flex">
            <input type="text" 
                   name="q" 
                   class="form-control me-2" 
                   placeholder="Search products..." 
                   value="<?php echo htmlspecialchars($query); ?>">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i>
            </button>
        </form>
    </div>
</div>

<?php if (empty($query)): ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle me-2"></i>Please enter a search query.
    </div>
<?php else: ?>
    <?php
   
    echo "<p>Your search: $query</p>";
    ?>
    
    <?php
    try {
        // VULNERABILITY: SQL Injection - Direct concatenation
        $sql = "SELECT p.*, c.name AS category_name
                FROM products p
                JOIN product_categories c ON p.category_id = c.id
                WHERE p.name LIKE '%$query%' OR p.description LIKE '%$query%'
                ORDER BY p.created_at DESC
                LIMIT 20";
        $stmt = $pdo->query($sql);
        $products = $stmt->fetchAll();

              //Secure query (prevent SQL Injection)
        $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name
                               FROM products p
                               JOIN product_categories c ON p.category_id = c.id
                               WHERE p.name LIKE :kw OR p.description LIKE :kw
                               ORDER BY p.created_at DESC
                               LIMIT 20");
        $kw = '%' . $query . '%';
        $stmt->execute(['kw' => $kw]);
        $products = $stmt->fetchAll();
        
    } catch (PDOException $e) {
        $products = [];
    }
    ?>
    
    <?php if (empty($products)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>No products found.
        </div>
    <?php else: ?>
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
    <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>

