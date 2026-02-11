<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$pdo = get_db_connection();
$userId = $_SESSION['user_id'];

$errors = [];
$success = '';

// VULNERABILITY: Session Fixation - Session ID not regenerated after login
// The session ID remains the same, allowing session fixation attacks

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid request token.';
    }
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_email' && empty($errors)) {
        $newEmail = trim($_POST['email'] ?? '');
        
        if (empty($newEmail) || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address.';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET email = :email WHERE id = :id');
            $stmt->execute(['email' => $newEmail, 'id' => $userId]);
            $_SESSION['user_email'] = $newEmail;
            $success = 'Email updated successfully.';
        }
    } elseif ($action === 'update_name' && empty($errors)) {
        $newName = trim($_POST['name'] ?? '');
        
        if (empty($newName)) {
            $errors[] = 'Name cannot be empty.';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET name = :name WHERE id = :id');
            $stmt->execute(['name' => $newName, 'id' => $userId]);
            $_SESSION['user_name'] = $newName;
            $success = 'Name updated successfully.';
        }
    } elseif ($action === 'update_font' && empty($errors)) {
        $font = trim($_POST['font_family'] ?? '');
        $allowedFonts = ['Inter','Roboto','Poppins','Montserrat','Nunito','Open Sans'];
        if (!in_array($font, $allowedFonts)) {
            $errors[] = 'Invalid font selection.';
        } else {
            set_setting('font_family', $font);
            $success = 'Font updated successfully.';
        }
    }
}

// Get user info
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();

include __DIR__ . '/header.php';
?>

<style>
.settings-header {
    background: linear-gradient(135deg, #3a7bd5 0%, #00d2ff 100%);
    color: white;
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(58, 123, 213, 0.3);
}

.settings-card {
    border-radius: 15px;
    border: none;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    margin-bottom: 1.5rem;
}

.settings-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(58, 123, 213, 0.15);
}

.settings-card .card-header {
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    border-radius: 15px 15px 0 0 !important;
    padding: 1.25rem 1.5rem;
}

.session-info {
    background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
    color: white;
    border-radius: 15px;
    padding: 1.5rem;
}

.session-info code {
    background: rgba(255, 255, 255, 0.1);
    padding: 0.25rem 0.5rem;
    border-radius: 5px;
}
</style>

<div class="settings-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-10">
            <h1 class="mb-2">
                <i class="fas fa-cog me-3"></i>User Settings
            </h1>
            <p class="lead mb-0">Manage your account preferences and security settings</p>
        </div>
        <div class="col-md-2 text-end">
            <div class="badge bg-light text-dark fs-6">
                <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($user['username']); ?>
            </div>
        </div>
    </div>
</div>

<div class="alert alert-warning ai-glow">
    <div class="d-flex">
        <div class="flex-shrink-0">
            <i class="fas fa-exclamation-triangle fa-2x"></i>
        </div>
        <div class="flex-grow-1 ms-3">
            <h5 class="alert-heading"><i class="fas fa-bug me-2"></i>Security Vulnerabilities Detected</h5>
            <p class="mb-0">This application intentionally contains security flaws for educational purposes:</p>
            <ul class="mb-0 mt-2">
                <li><strong>Session Fixation:</strong> Session ID is not regenerated after login</li>
                <li><strong>CSRF:</strong> Forms lack CSRF token protection</li>
            </ul>
        </div>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success ai-glow">
        <div class="d-flex">
            <div class="flex-shrink-0">
                <i class="fas fa-check-circle fa-2x"></i>
            </div>
            <div class="flex-grow-1 ms-3">
                <h5 class="alert-heading">Success!</h5>
                <p class="mb-0"><?php echo htmlspecialchars($success); ?></p>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger ai-glow">
        <div class="d-flex">
            <div class="flex-shrink-0">
                <i class="fas fa-exclamation-circle fa-2x"></i>
            </div>
            <div class="flex-grow-1 ms-3">
                <h5 class="alert-heading">Please fix the following errors:</h5>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="card settings-card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-envelope me-2"></i>Update Email</h5>
            </div>
            <div class="card-body">
                <form method="post" action="user-settings.php">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="action" value="update_email">
                    <div class="mb-3">
                        <label for="email" class="form-label">New Email Address</label>
                        <input type="email" 
                               name="email" 
                               id="email" 
                               class="form-control" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" 
                               required>
                        <div class="form-text">Enter a valid email address for account notifications</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-save me-2"></i>Update Email
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card settings-card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user-edit me-2"></i>Update Name</h5>
            </div>
            <div class="card-body">
                <form method="post" action="user-settings.php">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="action" value="update_name">
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" 
                               name="name" 
                               id="name" 
                               class="form-control" 
                               value="<?php echo htmlspecialchars($user['name']); ?>" 
                               required>
                        <div class="form-text">Enter your full name as it should appear on your profile</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-save me-2"></i>Update Name
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php $currentFont = get_setting('font_family', 'Inter'); ?>
<div class="row">
    <div class="col-md-6">
        <div class="card settings-card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-font me-2"></i>Appearance</h5>
            </div>
            <div class="card-body">
                <form method="post" action="user-settings.php">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="action" value="update_font">
                    <div class="mb-3">
                        <label for="font_family" class="form-label">Font Family</label>
                        <select name="font_family" id="font_family" class="form-select">
                            <?php foreach (['Inter','Roboto','Poppins','Montserrat','Nunito','Open Sans'] as $f): ?>
                                <option value="<?php echo $f; ?>" <?php echo $currentFont === $f ? 'selected' : ''; ?>><?php echo $f; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Choose the site-wide font</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-save me-2"></i>Update Font
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="session-info">
    <div class="row">
        <div class="col-md-12">
            <h5 class="mb-3"><i class="fas fa-key me-2"></i>Session Information</h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <p class="mb-1"><strong><i class="fas fa-id-card me-2"></i>Session ID:</strong></p>
                    <code><?php echo session_id(); ?></code>
                </div>
                <div class="col-md-3 mb-3">
                    <p class="mb-1"><strong><i class="fas fa-user me-2"></i>Username:</strong></p>
                    <p class="mb-0"><?php echo htmlspecialchars($user['username']); ?></p>
                </div>
                <div class="col-md-3 mb-3">
                    <p class="mb-1"><strong><i class="fas fa-hashtag me-2"></i>User ID:</strong></p>
                    <p class="mb-0"><?php echo $user['id']; ?></p>
                </div>
            </div>
            <div class="alert alert-light mb-0">
                <small>
                    <i class="fas fa-info-circle me-1"></i>
                    <strong>Security Note:</strong> Session ID does not change after login (Session Fixation vulnerability)
                </small>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>

