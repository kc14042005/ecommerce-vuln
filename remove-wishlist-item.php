<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

if (isset($_GET['id'])) {
    $itemId = (int)$_GET['id'];
    $userId = $_SESSION['user_id'];
    
    $pdo = get_db_connection();
    
    // VULNERABILITY: IDOR - No check if item belongs to user
    // Remove item from wishlist
    $stmt = $pdo->prepare('DELETE FROM cart WHERE id = :id AND item_type = "wishlist"');
    $stmt->execute(['id' => $itemId]);
    
    set_flash('success', 'Item removed from wishlist.');
}

redirect('profile.php?action=wishlist');