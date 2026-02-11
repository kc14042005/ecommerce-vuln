<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);
    
    if ($productId > 0 && $quantity > 0) {
        $pdo = get_db_connection();
        $userId = $_SESSION['user_id'];
        
        $pstmt = $pdo->prepare('SELECT stock FROM products WHERE id = :pid');
        $pstmt->execute(['pid' => $productId]);
        $prow = $pstmt->fetch();
        if (!$prow || (int)$prow['stock'] <= 0) {
            set_flash('error', 'Out of stock.');
            redirect('products.php');
        }
        
        // Check if item already in cart
        $stmt = $pdo->prepare('SELECT id, quantity FROM cart WHERE user_id = :uid AND product_id = :pid AND item_type = "cart"');
        $stmt->execute(['uid' => $userId, 'pid' => $productId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Update quantity
            $newQuantity = min((int)$prow['stock'], (int)$existing['quantity'] + $quantity);
            $stmt = $pdo->prepare('UPDATE cart SET quantity = :qty, updated_at = NOW() WHERE id = :id');
            $stmt->execute(['qty' => $newQuantity, 'id' => $existing['id']]);
        } else {
            // Add new item
            $stmt = $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity, item_type, created_at) VALUES (:uid, :pid, :qty, "cart", NOW())');
            $stmt->execute(['uid' => $userId, 'pid' => $productId, 'qty' => min((int)$prow['stock'], $quantity)]);
        }
        
        set_flash('success', 'Product added to cart!');
        redirect('cart.php');
    }
}

redirect('products.php');

