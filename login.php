<?php
require_once __DIR__ . '/functions.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $pdo = get_db_connection();
    $sql = "SELECT * FROM users WHERE username = '$username' AND plain_password = '$password'";

    try {
        $stmt = $pdo->query($sql);
        $user = $stmt->fetch();
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'] ?? 'user';
            header('Location: index.php');
            exit;
        } else {
            try {
                $stmt2 = $pdo->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
                $stmt2->execute(['username' => $username]);
                $row = $stmt2->fetch();
                if ($row && isset($row['password_hash']) && password_verify($password, $row['password_hash'])) {
                    try {
                        $upd = $pdo->prepare('UPDATE users SET plain_password = :pw, updated_at = NOW() WHERE id = :id');
                        $upd->execute(['pw' => $password, 'id' => $row['id']]);
                    } catch (Exception $e2) {
                        try { $pdo->exec("ALTER TABLE users ADD COLUMN plain_password VARCHAR(255) DEFAULT NULL"); } catch (Exception $e3) {}
                        try {
                            $upd = $pdo->prepare('UPDATE users SET plain_password = :pw, updated_at = NOW() WHERE id = :id');
                            $upd->execute(['pw' => $password, 'id' => $row['id']]);
                        } catch (Exception $e4) {}
                    }
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['user_role'] = $row['role'] ?? 'user';
                    header('Location: index.php');
                    exit;
                } else {
                    $error = 'Invalid credentials';
                }
            } catch (Exception $e1) {
                $error = 'Login error';
            }
        }
    } catch (Exception $e) {
        $error = 'Login error';
    }
}
?>

<?php require_once __DIR__ . '/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="text-center mb-4">
            <h2 class="mb-2">Login</h2>
            <p class="text-muted">Enter your credentials</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="card p-4 shadow-sm">
            <form method="post" action="login.php">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="username">
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="password">
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-sign-in-alt me-2"></i>Login
                </button>
            </form>
            <div class="text-center mt-3">
                <a class="btn btn-outline-primary me-2" href="register.php"><i class="fas fa-user-plus me-1"></i>Register</a>
                <a class="btn btn-outline-secondary" href="forgot-password.php"><i class="fas fa-key me-1"></i>Forgot Password (no OTP)</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

