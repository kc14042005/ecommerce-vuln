<?php
require_once __DIR__ . '/functions.php';

// Simple email function using PHP's mail() function
function send_registration_otp_email($to, $subject, $message) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: noreply@ecommerce-vuln.local' . "\r\n";
    
    // In a real application, you would use this:
    // return mail($to, $subject, $message, $headers);
    
    // For this vulnerable app, we'll just simulate email sending
    // and display the email content for demonstration purposes
    return true;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($username)) {
        $errors[] = 'Username is required.';
    }
    
    if (empty($name)) {
        $errors[] = 'Name is required.';
    }
    
    if (empty($email)) {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }
    
    // Check if username or email already exists
    if (empty($errors)) {
        $pdo = get_db_connection();
        
        if (find_user_by_username($username)) {
            $errors[] = 'Username already exists.';
        } else {
            // Check if email already exists
            $pdo = get_db_connection();
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = 'Email already exists.';
            } else {
                if (create_user($username, $name, $email, $password)) {
                    set_flash('success', 'Registration successful! Please login.');
                    redirect('login.php');
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

include __DIR__ . '/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="text-center mb-4">
            <h2 class="mb-2">Create Account</h2>
            <p class="text-muted">Join us today</p>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="post" action="register.php" class="needs-validation" novalidate>
            <div class="mb-3">
                <label for="username" class="form-label">
                    <i class="fas fa-user me-2"></i>Username <span class="text-danger">*</span>
                </label>
                <input type="text" 
                       name="username" 
                       id="username" 
                       class="form-control" 
                       placeholder="Choose a username" 
                       required 
                       autocomplete="username"
                       value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>">
            </div>
            
            <div class="mb-3">
                <label for="name" class="form-label">
                    <i class="fas fa-id-card me-2"></i>Full Name <span class="text-danger">*</span>
                </label>
                <input type="text" 
                       name="name" 
                       id="name" 
                       class="form-control" 
                       placeholder="Enter your full name" 
                       required 
                       value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>">
            </div>
            
            <div class="mb-3">
                <label for="email" class="form-label">
                    <i class="fas fa-envelope me-2"></i>Email Address <span class="text-danger">*</span>
                </label>
                <input type="email" 
                       name="email" 
                       id="email" 
                       class="form-control" 
                       placeholder="Enter your email" 
                       required 
                       autocomplete="email"
                       value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">
                    <i class="fas fa-lock me-2"></i>Password <span class="text-danger">*</span>
                </label>
                <input type="password" 
                       name="password" 
                       id="password" 
                       class="form-control" 
                       placeholder="Enter your password (min 6 characters)" 
                       required 
                       autocomplete="new-password"
                       minlength="6">
            </div>
            
            <div class="mb-3">
                <label for="confirm_password" class="form-label">
                    <i class="fas fa-lock me-2"></i>Confirm Password <span class="text-danger">*</span>
                </label>
                <input type="password" 
                       name="confirm_password" 
                       id="confirm_password" 
                       class="form-control" 
                       placeholder="Confirm your password" 
                       required 
                       autocomplete="new-password">
            </div>
            
            <button type="submit" class="btn btn-primary w-100 mb-3">
                <i class="fas fa-user-plus me-2"></i>Register
            </button>
        </form>
        
        <div class="text-center mt-4">
            <div class="border-top pt-3">
                <p class="mb-0">Already have an account? 
                    <a href="login.php" class="text-decoration-none" style="color: #667eea; font-weight: 500;">
                        <i class="fas fa-sign-in-alt me-1"></i>Login here
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
