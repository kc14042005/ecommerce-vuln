<?php
require_once __DIR__ . '/functions.php';

$message = '';
$error = '';

// Pre-fill identifier from GET parameter if available
$email = trim($_GET['email'] ?? '');
$username = trim($_GET['user'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if ($identifier && $password && $confirmPassword) {
        if ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } else {
            $pdo = get_db_connection();
            $byEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? true : false;
            if ($byEmail) {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email');
                $stmt->execute(['email' => $identifier]);
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :username');
                $stmt->execute(['username' => $identifier]);
            }
            $user = $stmt->fetch();
            
            if ($user) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    $upd = $pdo->prepare('UPDATE users SET password_hash = :password_hash, plain_password = :plain, reset_token = NULL, reset_token_expires_at = NULL WHERE id = :id');
                    $upd->execute(['password_hash' => $hash, 'plain' => $password, 'id' => $user['id']]);
                } catch (Exception $e2) {
                    try { $pdo->exec("ALTER TABLE users ADD COLUMN plain_password VARCHAR(255) DEFAULT NULL"); } catch (Exception $e3) {}
                    $upd = $pdo->prepare('UPDATE users SET password_hash = :password_hash, plain_password = :plain, reset_token = NULL, reset_token_expires_at = NULL WHERE id = :id');
                    $upd->execute(['password_hash' => $hash, 'plain' => $password, 'id' => $user['id']]);
                }
                $message = 'Password reset successfully! You can now <a href="login.php">login</a> with your new password.';
            } else {
                $error = 'User not found.';
            }
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}

include __DIR__ . '/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <h2 class="mb-4 text-center">Reset Password</h2>
        
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="post" action="reset-password.php">
            <div class="mb-3">
                <label for="identifier" class="form-label">Email Address or Username</label>
                <input type="text" name="identifier" id="identifier" class="form-control" value="<?php echo htmlspecialchars($email ?: $username); ?>" required>
            </div>
            
            
            <div class="mb-3">
                <label for="password" class="form-label">New Password</label>
                <input type="password" name="password" id="password" class="form-control" required minlength="6">
            </div>
            
            <div class="mb-3">
                <label for="confirm_password" class="form-label">Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="6">
            </div>
            
            <button type="submit" class="btn btn-primary w-100">Reset Password</button>
        </form>
        
        <div class="text-center mt-3">
            <a href="login.php">Back to Login</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
