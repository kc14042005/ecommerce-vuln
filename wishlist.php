<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$pdo = get_db_connection();
$userId = $_SESSION['user_id'];

// Get wishlist items
$stmt = $pdo->prepare('SELECT c.*, p.name, p.price, p.slug
                       FROM cart c
                       JOIN products p ON c.product_id = p.id
                       WHERE c.user_id = :uid AND c.item_type = "wishlist"
                       ORDER BY c.created_at DESC');
$stmt->execute(['uid' => $userId]);
$wishlistItems = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">
    <i class="fas fa-heart me-2"></i>Wishlist
</h2>

<?php if (empty($wishlistItems)): ?>
    <div class="alert alert-info text-center">
        <i class="fas fa-info-circle me-2"></i>
        <p class="mb-0">Your wishlist is empty. <a href="products.php">Browse products</a></p>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($wishlistItems as $item): ?>
            <?php
            $imgStmt = $pdo->prepare('SELECT image_url FROM product_images WHERE product_id = :pid AND is_primary = 1 LIMIT 1');
            $imgStmt->execute(['pid' => $item['product_id']]);
            $primaryImage = $imgStmt->fetch();
            $imageUrl = $primaryImage ? $primaryImage['image_url'] : 'https://via.placeholder.com/400x300?text=No+Image';
            ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm">
                    <a href="product-details.php?id=<?php echo (int)$item['product_id']; ?>">
                        <img src="<?php echo htmlspecialchars($imageUrl); ?>" 
                             class="card-img-top" 
                             alt="<?php echo htmlspecialchars($item['name']); ?>" 
                             style="height: 280px; object-fit: cover;">
                    </a>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo htmlspecialchars($item['name']); ?></h5>
                        <p class="card-text fw-bold fs-4 text-primary mb-3">
                            <i class="fas fa-rupee-sign me-1"></i><?php echo number_format($item['price'], 2); ?>
                        </p>
                        <div class="mt-auto">
                            <a href="product-details.php?id=<?php echo (int)$item['product_id']; ?>" class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-eye me-2"></i>View Details
                            </a>
                            <a href="wishlist.php?remove=<?php echo $item['id']; ?>" class="btn btn-outline-danger w-100">
                                <i class="fas fa-trash me-2"></i>Remove
                            </a>
                            <a href="move-to-cart.php?item_id=<?php echo $item['id']; ?>" class="btn btn-outline-primary w-100 mt-2">
                                <i class="fas fa-cart-plus me-2"></i>Move to Cart
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
// Handle remove
if (isset($_GET['remove'])) {
    $itemId = (int)$_GET['remove'];
    $stmt = $pdo->prepare('DELETE FROM cart WHERE id = :id');
    $stmt->execute(['id' => $itemId]);
    set_flash('success', 'Item removed from wishlist.');
    redirect('wishlist.php');
}
?>

<?php include __DIR__ . '/footer.php'; ?>

