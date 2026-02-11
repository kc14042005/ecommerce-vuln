<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

if (isset($_GET['item_id'])) {
    $itemId = (int)$_GET['item_id'];
    $userId = $_SESSION['user_id'];
    
    $pdo = get_db_connection();
    
    // VULNERABILITY: IDOR - No check if item belongs to user
    // Move item from cart to wishlist (ensure it's a cart item, not buy_now)
    $stmt = $pdo->prepare('UPDATE cart SET item_type = "wishlist", quantity = 1, updated_at = NOW() WHERE id = :id AND item_type = "cart"');
    $stmt->execute(['id' => $itemId]);
    
    set_flash('success', 'Item moved to wishlist.');
    redirect('cart.php');
}

redirect('cart.php');