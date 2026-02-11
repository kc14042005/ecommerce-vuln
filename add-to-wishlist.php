<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid request. Please try again.');
        redirect('products.php');
    }
    $productId = (int)($_POST['product_id'] ?? 0);
    
    if ($productId > 0) {
        $pdo = get_db_connection();
        $userId = $_SESSION['user_id'];
        
        // Check if item already in wishlist
        $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = :uid AND product_id = :pid AND item_type = "wishlist"');
        $stmt->execute(['uid' => $userId, 'pid' => $productId]);
        $existing = $stmt->fetch();
        
        if (!$existing) {
            // Add new item to wishlist
            $stmt = $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity, item_type, created_at) VALUES (:uid, :pid, 1, "wishlist", NOW())');
            $stmt->execute(['uid' => $userId, 'pid' => $productId]);
        }
        
        set_flash('success', 'Product added to wishlist!');
        redirect('wishlist.php');
    }
}

redirect('products.php');
