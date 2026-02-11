<?php
require_once __DIR__ . '/functions.php';

// Simple email function using PHP's mail() function
function send_password_reset_email($to, $subject, $message) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: noreply@ecommerce-vuln.local' . "\r\n";
    
    // In a real application, you would use this:
    // return mail($to, $subject, $message, $headers);
    
    // For this vulnerable app, we'll just simulate email sending
    // and display the email content for demonstration purposes
    return true;
}

$message = '';
$email_sent_info = '';
$user_sent_info = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    if ($identifier) {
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
            if ($byEmail) {
                $email_sent_info = "Reset link prepared for your email.";
            } else {
                $user_sent_info = "Reset link prepared for this username.";
            }
        } else {
            $message = $byEmail ? 'No user found with this email address.' : 'No user found with this username.';
        }
    }
}

include __DIR__ . '/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <h2 class="mb-4 text-center">Forgot Password</h2>
        
        <?php if ($message): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i><?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($email_sent_info): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i><?php echo $email_sent_info; ?>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Reset Link</h5>
                    <p class="card-text">Proceed to reset password for <strong><?php echo htmlspecialchars($identifier); ?></strong></p>
                    <a href="reset-password.php?email=<?php echo urlencode($identifier); ?>" class="btn btn-primary">Reset Password</a>
                </div>
            </div>
        <?php elseif ($user_sent_info): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i><?php echo $user_sent_info; ?>
            </div>
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Reset Link</h5>
                    <p class="card-text">Proceed to reset using username: <strong><?php echo htmlspecialchars($identifier); ?></strong></p>
                    <a href="reset-password.php?user=<?php echo urlencode($identifier); ?>" class="btn btn-primary">Reset Password</a>
                </div>
            </div>
        <?php else: ?>
            <form method="post" action="forgot-password.php">
                <div class="mb-3">
                    <label for="identifier" class="form-label">Email Address or Username</label>
                    <input type="text" name="identifier" id="identifier" class="form-control" required>
                </div>
                
                <button type="submit" class="btn btn-primary w-100">Send Reset OTP</button>
            </form>
        <?php endif; ?>
        
        <div class="text-center mt-3">
            <a href="login.php">Back to Login</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
