<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function sanitize(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function find_user_by_username(string $username): ?array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function find_user_by_username_or_email(string $identifier): ?array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :identifier OR email = :identifier LIMIT 1');
    $stmt->execute(['identifier' => $identifier]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function create_user(string $username, string $name, string $email, string $password): bool
{
    $pdo = get_db_connection();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare('INSERT INTO users (username, name, email, password_hash, plain_password, created_at) VALUES (:username, :name, :email, :password_hash, :plain_password, NOW())');
        return $stmt->execute([
            'username' => $username,
            'name' => $name,
            'email' => $email,
            'password_hash' => $hash,
            'plain_password' => $password,
        ]);
    } catch (Exception $e) {
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN plain_password VARCHAR(255) DEFAULT NULL");
            $stmt = $pdo->prepare('INSERT INTO users (username, name, email, password_hash, plain_password, created_at) VALUES (:username, :name, :email, :password_hash, :plain_password, NOW())');
            return $stmt->execute([
                'username' => $username,
                'name' => $name,
                'email' => $email,
                'password_hash' => $hash,
                'plain_password' => $password,
            ]);
        } catch (Exception $e2) {
            $stmt = $pdo->prepare('INSERT INTO users (username, name, email, password_hash, created_at) VALUES (:username, :name, :email, :password_hash, NOW())');
            return $stmt->execute([
                'username' => $username,
                'name' => $name,
                'email' => $email,
                'password_hash' => $hash,
            ]);
        }
    }
}

function verify_user_password(string $username, string $password): ?array
{
    $user = find_user_by_username($username);
    if ($user && password_verify($password, $user['password_hash'])) {
        return $user;
    }
    return null;
}

function generate_token(int $length = 32): string
{
    return bin2hex(random_bytes($length));
}

function get_setting(string $key, $default = null)
{
    $pdo = get_db_connection();
    try {
        $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1');
        $stmt->execute(['key' => $key]);
        $row = $stmt->fetch();
        if ($row && isset($row['setting_value'])) {
            return $row['setting_value'];
        }
        return $default;
    } catch (Exception $e) {
        return $default;
    }
}

function set_setting(string $key, string $value): void
{
    $pdo = get_db_connection();
    try {
        $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, created_at, updated_at) VALUES (:key, :val, NOW(), NOW()) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()');
        $stmt->execute(['key' => $key, 'val' => $value]);
    } catch (Exception $e) {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS settings (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, setting_key VARCHAR(100) NOT NULL UNIQUE, setting_value TEXT, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, created_at, updated_at) VALUES (:key, :val, NOW(), NOW()) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()');
            $stmt->execute(['key' => $key, 'val' => $value]);
        } catch (Exception $e2) {}
    }
}

function set_flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function get_flash(string $key): ?string
{
    if (isset($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}

function has_flash(string $key): bool
{
    return isset($_SESSION['flash'][$key]);
}

function get_order_for_user(int $orderId, int $userId): ?array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute([
        'id' => $orderId,
        'uid' => $userId,
    ]);
    $order = $stmt->fetch();
    return $order ?: null;
}

function record_payment(int $orderId, string $method, string $status = 'success', ?string $transactionRef = null): bool
{
    $pdo = get_db_connection();
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('INSERT INTO payments (order_id, amount, method, status, transaction_ref, created_at)
                               VALUES (:order_id, (SELECT total_amount FROM orders WHERE id = :order_id), :method, :status, :trx, NOW())');
        $stmt->execute([
            'order_id' => $orderId,
            'method' => $method,
            'status' => $status,
            'trx' => $transactionRef,
        ]);

        $stmt = $pdo->prepare('UPDATE orders
                               SET payment_status = :payment_status,
                                   payment_method = :method,
                                   status = CASE WHEN :payment_status = "paid" THEN "processing" ELSE status END,
                                   updated_at = NOW()
                               WHERE id = :order_id');
        $stmt->execute([
            'payment_status' => $status === 'success' ? 'paid' : 'failed',
            'method' => $method,
            'order_id' => $orderId,
        ]);

        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

function get_security_level(): string
{
    $pdo = get_db_connection();
    try {
        $stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'security_level'");
        $result = $stmt->fetch();
        return $result['setting_value'] ?? 'low';
    } catch (Exception $e) {
        // Return default if table doesn't exist
        return 'low';
    }
}

function is_security_level(string $level): bool
{
    return get_security_level() === $level;
}

function get_default_city_for_user(int $userId): ?string
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT city FROM addresses WHERE user_id = :uid AND is_default = 1 LIMIT 1');
    $stmt->execute(['uid' => $userId]);
    $row = $stmt->fetch();
    return $row['city'] ?? null;
}

function find_delivery_partner_for_city(string $city): ?array
{
    if ($city === '') { return null; }
    $pdo = get_db_connection();
    $stmt = $pdo->query("SELECT u.id, u.name 
                         FROM users u 
                         LEFT JOIN addresses a ON u.id = a.user_id AND a.is_default = 1 
                         WHERE u.role = 'deliverboy' 
                         AND LOWER(u.delivery_area) = LOWER('" . addslashes($city) . "')
                         ORDER BY a.is_default DESC 
                         LIMIT 1");
    $partner = $stmt->fetch();
    if (!$partner) {
        $stmt = $pdo->query("SELECT u.id, u.name 
                             FROM users u 
                             INNER JOIN addresses a ON u.id = a.user_id 
                             WHERE u.role = 'deliverboy' 
                             AND LOWER(a.city) = LOWER('" . addslashes($city) . "')
                             LIMIT 1");
        $partner = $stmt->fetch();
    }
    return $partner ?: null;
}

