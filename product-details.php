<?php
require_once __DIR__ . '/functions.php';

$pdo = get_db_connection();

// VULNERABILITY: SQL Injection - Direct concatenation
$productId = $_GET['id'] ?? 0;

try {
    // VULNERABILITY: SQL Injection - Direct SQL concatenation
    $sql = "SELECT p.*, c.name AS category_name
            FROM products p
            JOIN product_categories c ON p.category_id = c.id
            WHERE p.id = $productId";
    $result = $pdo->query($sql);
    $product = $result->fetch();
} catch (PDOException $e) {
    $product = null;
}

if (!$product) {
    header('HTTP/1.0 404 Not Found');
    die('Product not found');
}

// Get all images for this product
$imgStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = :pid ORDER BY is_primary DESC');
$imgStmt->execute(['pid' => $product['id']]);
$images = $imgStmt->fetchAll();

// Extract filenames from image URLs for display
$imageNames = [];
foreach ($images as $img) {
    $url = $img['image_url'];
    $filename = basename(parse_url($url, PHP_URL_PATH));
    $imageNames[] = [
        'url' => $url,
        'filename' => $filename,
        'is_primary' => $img['is_primary']
    ];
}

$primaryImage = !empty($imageNames) ? $imageNames[0]['url'] : 'https://via.placeholder.com/600x400?text=No+Image';
$primaryImageName = !empty($imageNames) ? $imageNames[0]['filename'] : 'no-image.jpg';

// Get reviews
$reviewStmt = $pdo->prepare('SELECT r.*, u.name AS user_name 
                             FROM reviews r 
                             JOIN users u ON r.user_id = u.id 
                             WHERE r.product_id = :pid 
                             ORDER BY r.created_at DESC 
                             LIMIT 10');
$reviewStmt->execute(['pid' => $product['id']]);
$reviews = $reviewStmt->fetchAll();

// Calculate average rating
$avgRating = 0;
if (!empty($reviews)) {
    $sum = array_sum(array_column($reviews, 'rating'));
    $avgRating = round($sum / count($reviews), 1);
}

include __DIR__ . '/header.php';
?>

<style>
.thumbnail {
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.thumbnail:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    border-color: #007bff !important;
}

.thumbnail.active {
    border-color: #007bff !important;
    box-shadow: 0 0 0 2px #007bff;
}

.cursor-pointer {
    cursor: pointer;
}
</style>

<script>
function changeImage(imageUrl, imageName) {
    // Update main image
    document.getElementById('mainImage').src = imageUrl;
    
    // Update image name display
    document.getElementById('imageNameDisplay').textContent = imageName;
    
    // Update active thumbnail styling
    var thumbnails = document.querySelectorAll('.thumbnail');
    thumbnails.forEach(function(thumb) {
        thumb.classList.remove('active');
        if (thumb.getAttribute('data-filename') === imageName) {
            thumb.classList.add('active');
        }
    });
}

// Set first thumbnail as active on page load
document.addEventListener('DOMContentLoaded', function() {
    var firstThumbnail = document.querySelector('.thumbnail');
    if (firstThumbnail) {
        firstThumbnail.classList.add('active');
    }
});
</script>

<div class="row">
    <div class="col-md-6 mb-4">
        <!-- Main Product Image -->
        <div class="card mb-3">
            <img src="<?php echo htmlspecialchars($primaryImage); ?>" 
                 class="card-img-top" 
                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                 id="mainImage"
                 style="height: 500px; object-fit: cover;">
            <div class="card-body text-center">
                <small class="text-muted">
                    <i class="fas fa-image me-1"></i>
                    <span id="imageNameDisplay"><?php echo htmlspecialchars($primaryImageName); ?></span>
                </small>
            </div>
        </div>
        
        <!-- Image Thumbnails Gallery -->
        <?php if (count($imageNames) > 1): ?>
            <div class="row">
                <?php foreach ($imageNames as $index => $img): ?>
                    <div class="col-3 mb-2">
                        <div class="border rounded p-1 cursor-pointer thumbnail" 
                             onclick="changeImage('<?php echo htmlspecialchars($img['url']); ?>', '<?php echo htmlspecialchars($img['filename']); ?>')"
                             data-filename="<?php echo htmlspecialchars($img['filename']); ?>">
                            <img src="<?php echo htmlspecialchars($img['url']); ?>" 
                                 class="img-fluid rounded" 
                                 alt="Thumbnail <?php echo $index + 1; ?>"
                                 style="height: 80px; object-fit: cover;">
                            <?php if ($img['is_primary']): ?>
                                <small class="badge bg-primary position-absolute" style="top: 5px; right: 5px;">Main</small>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="col-md-6">
        <h1 class="mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
        
        <div class="mb-3">
            <span class="badge bg-primary">
                <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($product['category_name']); ?>
            </span>
        </div>
        
        <?php if ($avgRating > 0): ?>
            <div class="mb-3">
                <span class="text-warning">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star<?php echo $i <= $avgRating ? '' : '-o'; ?>"></i>
                    <?php endfor; ?>
                </span>
                <span class="ms-2"><?php echo $avgRating; ?> (<?php echo count($reviews); ?> reviews)</span>
            </div>
        <?php endif; ?>
        
        <div class="mb-4">
            <h2 class="text-primary">
                <i class="fas fa-rupee-sign me-1"></i><?php echo number_format($product['price'], 2); ?>
            </h2>
        </div>
        
        <?php if (!empty($product['short_description'])): ?>
            <div class="mb-4">
                <h5>Description</h5>
                <p><?php echo nl2br(htmlspecialchars($product['short_description'])); ?></p>
            </div>
        <?php endif; ?>
        
<?php if (!empty($product['description'])): ?>
    <div class="mb-4">
        <h5>Full Description</h5>
        <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
    </div>
<?php endif; ?>

<div class="mb-4">
    <p><strong>Stock:</strong> <?php echo $product['stock']; ?> available</p>
</div>

<?php if (is_logged_in()): ?>
    <?php $city = get_default_city_for_user((int)($_SESSION['user_id'] ?? 0)); ?>
    <?php if ($city): ?>
        <?php $partner = find_delivery_partner_for_city($city); ?>
        <?php if ($partner): ?>
            <div class="alert alert-info">
                <i class="fas fa-user-circle me-2"></i>
                <strong>Delivery Partner for <?php echo htmlspecialchars($city); ?>:</strong> <?php echo htmlspecialchars($partner['name']); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
        
        <?php if (is_logged_in()): ?>
            <form method="post" action="add-to-cart.php" class="mb-3">
                <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                <div class="mb-3">
                    <label for="quantity" class="form-label">Quantity:</label>
                    <input type="number" 
                           name="quantity" 
                           id="quantity" 
                           class="form-control" 
                           value="1" 
                           min="1" 
                           max="<?php echo $product['stock']; ?>"
                           style="width: 100px;">
                    
                </div>
                <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                    <button type="submit" class="btn btn-primary btn-lg me-md-2 flex-fill">
                        <i class="fas fa-cart-plus me-2"></i>Add to Cart
                    </button>
                    <button type="submit" formaction="buy-now.php" class="btn btn-success btn-lg flex-fill">
                        <i class="fas fa-bolt me-2"></i>Buy Now
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                Please <a href="login.php">login</a> to add items to cart.
            </div>
        <?php endif; ?>

        <?php if (is_logged_in()): ?>
            <div class="mt-3">
                <form method="post" action="add-to-wishlist.php" class="d-inline">
                    <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                    <button type="submit" class="btn btn-outline-secondary">
                        <i class="fas fa-heart me-2"></i>Add to Wishlist
                    </button>
                </form>
            </div>
        <?php endif; ?>

        <?php if (is_logged_in()): ?>
            <div class="mt-4">
                <a href="product-reviews.php?product_id=<?php echo (int)$product['id']; ?>" class="btn btn-outline-primary">
                    <i class="fas fa-star me-2"></i>Write a Review
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($reviews)): ?>
    <div class="row mt-5">
        <div class="col-12">
            <h3 class="mb-4">
                <i class="fas fa-comments me-2"></i>Customer Reviews
            </h3>
            <?php foreach ($reviews as $review): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <h6 class="card-title"><?php echo htmlspecialchars($review['user_name']); ?></h6>
                            <div>
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star<?php echo $i <= $review['rating'] ? '' : '-o'; ?> text-warning"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <?php if (!empty($review['title'])): ?>
                            <!-- VULNERABILITY: Stored XSS - Title displayed without escaping -->
                            <h6><?php echo $review['title']; ?></h6>
                        <?php endif; ?>
                        <?php if (!empty($review['comment'])): ?>
                            <!-- VULNERABILITY: Stored XSS - Comment displayed without escaping -->
                            <p class="card-text"><?php echo nl2br($review['comment']); ?></p>
                        <?php endif; ?>
                        <small class="text-muted">
                            <i class="fas fa-clock me-1"></i><?php echo date('F j, Y', strtotime($review['created_at'])); ?>
                        </small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>


<?php include __DIR__ . '/footer.php'; ?>

