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
    // Get the wishlist item details
    $stmt = $pdo->prepare('SELECT * FROM cart WHERE id = :id AND user_id = :uid AND item_type = "wishlist"');
    $stmt->execute(['id' => $itemId, 'uid' => $userId]);
    $wishlistItem = $stmt->fetch();
    
    if ($wishlistItem) {
        // Check if there's already a cart item for the same product
        $stmt = $pdo->prepare('SELECT * FROM cart WHERE user_id = :uid AND product_id = :pid AND item_type = "cart"');
        $stmt->execute(['uid' => $userId, 'pid' => $wishlistItem['product_id']]);
        $existingCartItem = $stmt->fetch();
        
        if ($existingCartItem) {
            // If cart item exists, update its quantity and delete the wishlist item
            $newQuantity = $existingCartItem['quantity'] + 1;
            $stmt = $pdo->prepare('UPDATE cart SET quantity = :qty, updated_at = NOW() WHERE id = :id');
            $stmt->execute(['qty' => $newQuantity, 'id' => $existingCartItem['id']]);
            
            // Delete the wishlist item
            $stmt = $pdo->prepare('DELETE FROM cart WHERE id = :id');
            $stmt->execute(['id' => $itemId]);
            
            set_flash('success', 'Item moved to cart. Quantity updated.');
        } else {
            // If no cart item exists, update the wishlist item to become a cart item
            $stmt = $pdo->prepare('UPDATE cart SET item_type = "cart", quantity = 1, updated_at = NOW() WHERE id = :id');
            $stmt->execute(['id' => $itemId]);
            
            set_flash('success', 'Item moved to cart.');
        }
    } else {
        set_flash('error', 'Item not found or not in wishlist.');
    }
    
    redirect('wishlist.php');
}

redirect('wishlist.php');