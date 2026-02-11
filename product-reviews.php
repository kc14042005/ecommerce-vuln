<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$pdo = get_db_connection();
$userId = $_SESSION['user_id'];

// VULNERABILITY: SQL Injection - Direct concatenation
$productId = $_GET['product_id'] ?? 0;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = (int)($_POST['rating'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $comment = trim($_POST['comment'] ?? '');
    
    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Rating must be between 1 and 5.';
    }
    if (empty($comment)) {
        $errors[] = 'Comment is required.';
    }
    
    if (empty($errors)) {
        // VULNERABILITY: Stored XSS - User input stored without sanitization
        // The comment and title are stored as-is and will be displayed without escaping
        $stmt = $pdo->prepare('INSERT INTO reviews (product_id, user_id, rating, title, comment, created_at)
                               VALUES (:pid, :uid, :rating, :title, :comment, NOW())');
        $stmt->execute([
            'pid' => $productId,
            'uid' => $userId,
            'rating' => $rating,
            'title' => $title,
            'comment' => $comment,
        ]);
        
        set_flash('success', 'Review submitted successfully!');
        redirect('product-details.php?id=' . $productId);
    }
}

// Get product info
try {
    $sql = "SELECT * FROM products WHERE id = $productId";
    $result = $pdo->query($sql);
    $product = $result->fetch();
} catch (PDOException $e) {
    $product = null;
}

if (!$product) {
    set_flash('error', 'Product not found.');
    redirect('products.php');
}

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">
    <i class="fas fa-star me-2"></i>Write a Review
</h2>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-body">
                <h5><?php echo htmlspecialchars($product['name']); ?></h5>
                <p class="text-muted"><?php echo htmlspecialchars($product['short_description'] ?? ''); ?></p>
            </div>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="post" action="product-reviews.php?product_id=<?php echo $productId; ?>">
            <div class="mb-3">
                <label for="rating" class="form-label">Rating <span class="text-danger">*</span></label>
                <select name="rating" id="rating" class="form-select" required>
                    <option value="">Select rating</option>
                    <option value="5">5 - Excellent</option>
                    <option value="4">4 - Very Good</option>
                    <option value="3">3 - Good</option>
                    <option value="2">2 - Fair</option>
                    <option value="1">1 - Poor</option>
                </select>
            </div>
            
            <div class="mb-3">
                <label for="title" class="form-label">Review Title</label>
                <input type="text" 
                       name="title" 
                       id="title" 
                       class="form-control" 
                       placeholder="Enter review title (optional)"
                       value="<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>">
            </div>
            
            <div class="mb-3">
                <label for="comment" class="form-label">Your Review <span class="text-danger">*</span></label>
                <textarea name="comment" 
                          id="comment" 
                          class="form-control" 
                          rows="5" 
                          placeholder="Write your review here..."
                          required><?php echo isset($comment) ? htmlspecialchars($comment) : ''; ?></textarea>
                <small class="text-muted">VULNERABILITY: This input is vulnerable to Stored XSS. Try: &lt;script&gt;alert('XSS')&lt;/script&gt;</small>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-paper-plane me-2"></i>Submit Review
            </button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>

