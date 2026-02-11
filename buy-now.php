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

        try { $pdo->exec("ALTER TABLE cart MODIFY COLUMN item_type ENUM('cart','wishlist','save_for_later','buy_now') NOT NULL DEFAULT 'cart'"); } catch (Exception $e) {}

        $stmt = $pdo->prepare('DELETE FROM cart WHERE user_id = :uid AND product_id = :pid AND (item_type = "buy_now" OR item_type = "")');
        $stmt->execute(['uid' => $userId, 'pid' => $productId]);

        $stmt = $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity, item_type, created_at) VALUES (:uid, :pid, :qty, "buy_now", NOW()) ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), updated_at = NOW()');
        $stmt->execute(['uid' => $userId, 'pid' => $productId, 'qty' => min((int)$prow['stock'], $quantity)]);

        redirect('checkout.php');
    }
}

redirect('products.php');
?>
