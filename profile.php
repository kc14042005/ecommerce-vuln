<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pdo = get_db_connection();
$userId = $_SESSION['user_id'];

$ssrf_result = null;
if (isset($_GET['url'])) {
    $url = trim((string)$_GET['url']);
    if (!preg_match('/^[a-z]+:\\/\\//i', $url)) {
        $url = 'http://' . $url;
    }
    $content = @file_get_contents($url);
    $ssrf_result = $content !== false ? $content : 'Fetch failed';
}

// Get action parameter
$action = $_GET['action'] ?? 'view';

// VULNERABILITY: IDOR - Direct access without checking if user owns the profile
$profileUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : $userId;


$requested_user_id = isset($_GET["user_id"]) ? $_GET["user_id"] : $_SESSION["user_id"];

try {
    // NO AUTHORIZATION CHECK — IDOR vulnerability
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$requested_user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}


$errors = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['action'] ?? '';
    
    if ($formAction === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        
        // Simple validation
        if (empty($name)) {
            $errors[] = 'Name is required.';
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required.';
        }
        
        // Handle profile picture upload
        $profilePictureUrl = null;
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/profiles/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileName = basename($_FILES['profile_picture']['name']);
            $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif','php'];
            
            // Validate file type
            if (!in_array($fileType, $allowedTypes)) {
                $errors[] = 'Only JPG, JPEG, PNG, and GIF files are allowed.';
            } 
            // Validate file size (max 2MB)
            elseif ($_FILES['profile_picture']['size'] > 2 * 1024 * 1024) {
                $errors[] = 'File size must be less than 2MB.';
            } 
            else {
                // Generate unique filename
                $newFileName = uniqid() . '_' . $userId . '.' . $fileType;
                $targetFilePath = $uploadDir . $newFileName;
                
                // Upload file
                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $targetFilePath)) {
                    $profilePictureUrl = 'uploads/profiles/' . $newFileName;
                } else {
                    $errors[] = 'Failed to upload profile picture.';
                }
            }
        }
        
        // VULNERABILITY: No CSRF protection
        // VULNERABILITY: Direct query without prepared statements (but we'll use prepared statements for security demo)
        if (empty($errors)) {
            try {
                if ($profilePictureUrl) {
                    // Update with profile picture
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, profile_picture = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $profilePictureUrl, $userId]);
                } else {
                    // Update without profile picture
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $userId]);
                }
                
                // Update session data
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                
                set_flash('success', 'Profile updated successfully.');
                redirect('profile.php?action=edit');
            } catch (PDOException $e) {
                $errors[] = 'Failed to update profile: ' . $e->getMessage();
            }
        }
    } elseif ($formAction === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Simple validation
        if (empty($currentPassword)) {
            $errors[] = 'Current password is required.';
        }
        
        if (empty($newPassword)) {
            $errors[] = 'New password is required.';
        } elseif (strlen($newPassword) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        }
        
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New passwords do not match.';
        }
        
        // VULNERABILITY: No CSRF protection
        if (empty($errors)) {
            try {
                // Get current password hash
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
                
                // VULNERABILITY: Using md5 instead of proper password hashing for demo
                if ($user && md5($currentPassword) === $user['password']) {
                    $newHash = md5($newPassword); // VULNERABILITY: Weak hashing
                    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$newHash, $userId]);
                    
                    set_flash('success', 'Password changed successfully.');
                    redirect('profile.php?action=edit');
                } else {
                    $errors[] = 'Current password is incorrect.';
                }
            } catch (PDOException $e) {
                $errors[] = 'Failed to change password.';
            }
        }
    } elseif ($formAction === 'add_address' || $formAction === 'edit_address') {
        $fullName = trim(($_POST['first_name'] ?? '') . ' ' . ($_POST['last_name'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $line1 = trim($_POST['line1'] ?? '');
        $line2 = trim($_POST['line2'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $postalCode = trim($_POST['postal_code'] ?? '');
        $country = 'India'; // Default country
        $isDefault = isset($_POST['is_default']);
        $addressId = (int)($_POST['address_id'] ?? 0);
        
        // Simple validation
        if (empty($fullName)) {
            $errors[] = 'Full name is required.';
        }
        
        if (empty($line1)) {
            $errors[] = 'Address line 1 is required.';
        }
        
        if (empty($city)) {
            $errors[] = 'City is required.';
        }
        
        if (empty($state)) {
            $errors[] = 'State is required.';
        }
        
        if (empty($postalCode)) {
            $errors[] = 'Postal code is required.';
        }
        
        if (empty($phone)) {
            $errors[] = 'Phone number is required.';
        }
        
        // VULNERABILITY: No CSRF protection
        if (empty($errors)) {
            try {
                if ($formAction === 'add_address') {
                    // Add new address
                    if ($isDefault) {
                        // Set all addresses to non-default first
                        $stmt = $pdo->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?');
                        $stmt->execute([$userId]);
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO addresses (user_id, full_name, phone, line1, line2, city, state, postal_code, country, is_default, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$userId, $fullName, $phone, $line1, $line2, $city, $state, $postalCode, $country, $isDefault ? 1 : 0]);
                    
                    set_flash('success', 'Address added successfully.');
                    redirect('profile.php?action=addresses');
                } else {
                    // Edit existing address
                    // Check if address belongs to user
                    $stmt = $pdo->prepare('SELECT * FROM addresses WHERE id = ? AND user_id = ?');
                    $stmt->execute([$addressId, $userId]);
                    $address = $stmt->fetch();
                    
                    if (!$address) {
                        set_flash('error', 'Address not found.');
                        redirect('profile.php?action=addresses');
                    }
                    
                    if ($isDefault) {
                        // Set all addresses to non-default first
                        $stmt = $pdo->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?');
                        $stmt->execute([$userId]);
                    }
                    
                    $stmt = $pdo->prepare("UPDATE addresses SET full_name = ?, phone = ?, line1 = ?, line2 = ?, city = ?, state = ?, postal_code = ?, country = ?, is_default = ? WHERE id = ? AND user_id = ?");
                    $stmt->execute([$fullName, $phone, $line1, $line2, $city, $state, $postalCode, $country, $isDefault ? 1 : 0, $addressId, $userId]);
                    
                    set_flash('success', 'Address updated successfully.');
                    redirect('profile.php?action=addresses');
                }
            } catch (PDOException $e) {
                $errors[] = 'Failed to save address: ' . $e->getMessage();
            }
        }
    } elseif ($formAction === 'edit_review') {
        $reviewId = (int)($_POST['review_id'] ?? 0);
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        
        // Simple validation
        if ($rating < 1 || $rating > 5) {
            $errors[] = 'Rating must be between 1 and 5.';
        }
        
        if (empty($comment)) {
            $errors[] = 'Comment is required.';
        }
        
        // VULNERABILITY: No CSRF protection
        if (empty($errors)) {
            try {
                // Check if review belongs to user
                $stmt = $pdo->prepare('SELECT * FROM reviews WHERE id = ? AND user_id = ?');
                $stmt->execute([$reviewId, $userId]);
                $review = $stmt->fetch();
                
                if (!$review) {
                    set_flash('error', 'Review not found.');
                    redirect('profile.php?action=reviews');
                }
                
                $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$rating, $comment, $reviewId, $userId]);
                
                set_flash('success', 'Review updated successfully.');
                redirect('profile.php?action=reviews');
            } catch (PDOException $e) {
                $errors[] = 'Failed to update review: ' . $e->getMessage();
            }
        }
    }
}

try {
    // VULNERABILITY: SQL Injection - Direct concatenation
    $sql = "SELECT * FROM users WHERE id = $profileUserId";
    $result = $pdo->query($sql);
    $user = $result->fetch();
} catch (PDOException $e) {
    $user = null;
}

if (!$user) {
    set_flash('error', 'User not found.');
    redirect('index.php');
}

// Get wishlist count for profile overview
$wishlistStmt = $pdo->prepare('SELECT COUNT(*) as count FROM cart WHERE user_id = :uid AND item_type = "wishlist"');
$wishlistStmt->execute(['uid' => $userId]);
$wishlistCount = (int)$wishlistStmt->fetch()['count'];

// Get recent orders for profile overview
$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = :uid ORDER BY created_at DESC LIMIT 10');
$stmt->execute(['uid' => $profileUserId]);
$orders = $stmt->fetchAll();

// Handle different actions
switch ($action) {
    case 'edit':
        // Edit profile logic
        $pageTitle = 'Edit Profile';
        break;
    case 'add_address':
        $pageTitle = 'Add New Address';
        break;
    case 'edit_address':
        $addressId = (int)($_GET['id'] ?? 0);
        if ($addressId > 0) {
            $stmt = $pdo->prepare('SELECT * FROM addresses WHERE id = ? AND user_id = ?');
            $stmt->execute([$addressId, $userId]);
            $editAddress = $stmt->fetch();
            if (!$editAddress) {
                set_flash('error', 'Address not found.');
                redirect('profile.php?action=addresses');
            }
        }
        $pageTitle = 'Edit Address';
        break;
    case 'delete_address':
        $addressId = (int)($_GET['id'] ?? 0);
        if ($addressId > 0) {
            // VULNERABILITY: No CSRF protection
            $stmt = $pdo->prepare('DELETE FROM addresses WHERE id = ? AND user_id = ?');
            $stmt->execute([$addressId, $userId]);
            set_flash('success', 'Address deleted successfully.');
        }
        redirect('profile.php?action=addresses');
        break;
    case 'set_default_address':
        $addressId = (int)($_GET['id'] ?? 0);
        if ($addressId > 0) {
            // Set all addresses to non-default first
            $stmt = $pdo->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?');
            $stmt->execute([$userId]);
            
            // Set selected address as default
            $stmt = $pdo->prepare('UPDATE addresses SET is_default = 1 WHERE id = ? AND user_id = ?');
            $stmt->execute([$addressId, $userId]);
            
            set_flash('success', 'Default address updated successfully.');
        }
        redirect('profile.php?action=addresses');
        break;
    case 'orders':
        // Pagination variables
        $perPage = 10;
        $currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $currentPage = max(1, $currentPage);
        
        // Get total count of orders
        $countStmt = $pdo->prepare('SELECT COUNT(*) as total FROM orders WHERE user_id = :uid');
        $countStmt->execute(['uid' => $profileUserId]);
        $totalOrders = (int)$countStmt->fetch()['total'];
        
        // Calculate total pages
        $totalPages = ceil($totalOrders / $perPage);
        $offset = ($currentPage - 1) * $perPage;
        
        // Get user orders with pagination and item count
        $stmt = $pdo->prepare('SELECT o.*, COUNT(oi.id) as item_count 
                          FROM orders o 
                          LEFT JOIN order_items oi ON o.id = oi.order_id 
                          WHERE o.user_id = :uid 
                          GROUP BY o.id 
                          ORDER BY o.created_at DESC 
                          LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':uid', $profileUserId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $orders = $stmt->fetchAll();
        $pageTitle = 'My Orders';
        break;
    case 'wishlist':
        // Get user wishlist items
        $stmt = $pdo->prepare('SELECT c.*, p.name, p.price, p.slug
                               FROM cart c
                               JOIN products p ON c.product_id = p.id
                               WHERE c.user_id = :uid AND c.item_type = "wishlist"
                               ORDER BY c.created_at DESC');
        $stmt->execute(['uid' => $profileUserId]);
        $wishlistItems = $stmt->fetchAll();
        $pageTitle = 'My Wishlist';
        break;
    case 'addresses':
        // Get user addresses
        $stmt = $pdo->prepare('SELECT * FROM addresses WHERE user_id = :uid ORDER BY is_default DESC, created_at DESC');
        $stmt->execute(['uid' => $profileUserId]);
        $addresses = $stmt->fetchAll();
        $pageTitle = 'My Addresses';
        break;
    case 'reviews':
        // Get user reviews
        $stmt = $pdo->prepare('SELECT r.*, p.name as product_name FROM reviews r JOIN products p ON r.product_id = p.id WHERE r.user_id = :uid ORDER BY r.created_at DESC');
        $stmt->execute(['uid' => $profileUserId]);
        $reviews = $stmt->fetchAll();
        $pageTitle = 'My Reviews';
        break;
    case 'edit_review':
        $reviewId = (int)($_GET['id'] ?? 0);
        if ($reviewId > 0) {
            $stmt = $pdo->prepare('SELECT r.*, p.name as product_name FROM reviews r JOIN products p ON r.product_id = p.id WHERE r.id = ? AND r.user_id = ?');
            $stmt->execute([$reviewId, $userId]);
            $editReview = $stmt->fetch();
            if (!$editReview) {
                set_flash('error', 'Review not found.');
                redirect('profile.php?action=reviews');
            }
        }
        $pageTitle = 'Edit Review';
        break;
    case 'delete_review':
        $reviewId = (int)($_GET['id'] ?? 0);
        if ($reviewId > 0) {
            // VULNERABILITY: No CSRF protection
            $stmt = $pdo->prepare('DELETE FROM reviews WHERE id = ? AND user_id = ?');
            $stmt->execute([$reviewId, $userId]);
            set_flash('success', 'Review deleted successfully.');
        }
        redirect('profile.php?action=reviews');
        break;
    default:
        // Default view - get recent orders with item count
        $stmt = $pdo->prepare('SELECT o.*, COUNT(oi.id) as item_count 
                          FROM orders o 
                          LEFT JOIN order_items oi ON o.id = oi.order_id 
                          WHERE o.user_id = :uid 
                          GROUP BY o.id 
                          ORDER BY o.created_at DESC 
                          LIMIT 10');
        $stmt->execute(['uid' => $profileUserId]);
        $orders = $stmt->fetchAll();
        
        // Initialize pagination variables for recent orders view
        $currentPage = 1;
        $totalPages = 1;
        $totalOrders = count($orders);
        
        $pageTitle = 'Profile';
        break;
}

include __DIR__ . '/header.php';
?>

<style>
.profile-header {
    background: linear-gradient(135deg, #3a7bd5 0%, #00d2ff 100%);
    color: white;
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(58, 123, 213, 0.3);
}

.profile-avatar {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    color: #3a7bd5;
    border: 5px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.stat-card {
    border-radius: 15px;
    padding: 1.5rem;
    color: white;
    border: none;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.order-table th {
    background-color: #f8f9fa;
    font-weight: 600;
}

.badge-status {
    font-size: 0.75rem;
    padding: 0.5em 0.75em;
    border-radius: 20px;
}

.rating-stars {
    margin: 10px 0;
}

.star-rating {
    transition: color 0.2s ease;
}
</style>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (has_flash('success')): ?>
    <div class="alert alert-success">
        <?php echo get_flash('success'); ?>
    </div>
<?php endif; ?>

<?php if ($ssrf_result !== null): ?>
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-globe me-2"></i>Fetched Content
        </div>
        <div class="card-body">
            <pre style="white-space: pre-wrap;"><?php echo htmlspecialchars($ssrf_result); ?></pre>
        </div>
    </div>
<?php endif; ?>

<div class="profile-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-2 text-center mb-3 mb-md-0">
            <div class="profile-avatar mx-auto">
                <?php if (!empty($user['profile_picture'])): ?>
                    <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture" class="rounded-circle" style="width: 120px; height: 120px; object-fit: cover;">
                <?php else: ?>
                    <i class="fas fa-user"></i>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-10">
            <h1 class="mb-2">
                <i class="fas fa-user-circle me-3"></i><?php echo htmlspecialchars($user['name']); ?>
                <span class="badge bg-light text-dark ms-3"><?php echo ucfirst(htmlspecialchars($user['role'])); ?></span>
            </h1>
            <p class="lead mb-1"><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($user['email']); ?></p>
            <p class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Member since <?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
        </div>
    </div>
</div>

<!-- Action Navigation Tabs -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?php echo $action === 'view' ? 'active' : ''; ?>" href="profile.php?action=view">
            <i class="fas fa-user me-1"></i>Profile
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $action === 'edit' ? 'active' : ''; ?>" href="profile.php?action=edit">
            <i class="fas fa-edit me-1"></i>Edit Profile
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $action === 'orders' ? 'active' : ''; ?>" href="profile.php?action=orders">
            <i class="fas fa-receipt me-1"></i>Orders
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $action === 'wishlist' ? 'active' : ''; ?>" href="profile.php?action=wishlist">
            <i class="fas fa-heart me-1"></i>Wishlist
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $action === 'addresses' ? 'active' : ''; ?>" href="profile.php?action=addresses">
            <i class="fas fa-map-marker-alt me-1"></i>Addresses
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $action === 'reviews' ? 'active' : ''; ?>" href="profile.php?action=reviews">
            <i class="fas fa-star me-1"></i>Reviews
        </a>
    </li>
</ul>

<?php if ($action === 'view'): ?>
    <!-- Profile Overview -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-0"><?php echo count($orders); ?></h3>
                        <p class="mb-0">Total Orders</p>
                    </div>
                    <i class="fas fa-shopping-cart fa-2x"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-0"><?php echo $wishlistCount; ?></h3>
                        <p class="mb-0">Wishlist Items</p>
                    </div>
                    <i class="fas fa-heart fa-2x"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-0">0</h3>
                        <p class="mb-0">Reviews</p>
                    </div>
                    <i class="fas fa-star fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Orders</h5>
                    <a href="profile.php?action=orders" class="btn btn-outline-primary btn-sm">View All Orders</a>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($orders)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No orders yet</h5>
                        <p class="text-muted">Start shopping to see your orders here</p>
                        <a href="products.php" class="btn btn-primary">Browse Products</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover order-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td><strong>#<?php echo $order['id']; ?></strong></td>
                                        <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                        <td><?php echo isset($order['item_count']) ? $order['item_count'] : 'N/A'; ?> item<?php echo (isset($order['item_count']) && $order['item_count'] != 1) ? 's' : ''; ?></td>
                                        <td><i class="fas fa-rupee-sign me-1"></i><?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td>
                                            <span class="badge-status bg-<?php 
                                                echo $order['status'] === 'delivered' ? 'success' : 
                                                     ($order['status'] === 'pending' ? 'warning' : 
                                                      ($order['status'] === 'cancelled' ? 'danger' : 'info')); 
                                            ?>">
                                                <?php echo ucfirst(htmlspecialchars($order['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($order['status'] === 'pending'): ?>
                                                <a href="cancel-order.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-danger me-1">
                                                    <i class="fas fa-times-circle me-1"></i>Cancel
                                                </a>
                                            <?php endif; ?>
                                            <a href="order-details.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary me-1">View Details</a>
                                            <a href="order-details.php?order_id=<?php echo $order['id']; ?>&print=1" target="_blank" class="btn btn-sm btn-outline-secondary">
                                                <i class="fas fa-print"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php elseif ($action === 'edit'): ?>
    <!-- Edit Profile Section -->
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Profile Information</h5>
                </div>
                <div class="card-body">
                    <form method="post" action="profile.php?action=edit" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Profile Picture</label>
                            <?php if (!empty($user['profile_picture'])): ?>
                                <div class="mb-2">
                                    <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Current Profile Picture" class="rounded" style="width: 100px; height: 100px; object-fit: cover;">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="profile_picture" class="form-control">
                            <div class="form-text">Upload a profile picture (JPG, PNG, max 2MB)</div>
                        </div>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="profile.php?action=view" class="btn btn-outline-secondary me-md-2">Cancel</a>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-lock me-2"></i>Change Password</h5>
                </div>
                <div class="card-body">
                    <form method="post" action="profile.php?action=edit">
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" placeholder="Enter current password">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Enter new password">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password">
                        </div>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary">Update Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php elseif ($action === 'add_address' || $action === 'edit_address'): ?>
    <!-- Add/Edit Address Section -->
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-map-marker-alt me-2"></i>
                        <?php echo $action === 'add_address' ? 'Add New Address' : 'Edit Address'; ?>
                    </h5>
                    <a href="profile.php?action=addresses" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Back to Addresses
                    </a>
                </div>
                <div class="card-body">
                    <?php if (has_flash('error')): ?>
                        <div class="alert alert-danger">
                            <?php echo get_flash('error'); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="post" action="profile.php?action=<?php echo $action; ?><?php echo isset($editAddress) ? '&id=' . $editAddress['id'] : ''; ?>">
                        <input type="hidden" name="action" value="<?php echo $action; ?>">
                        <?php if (isset($editAddress)): ?>
                            <input type="hidden" name="address_id" value="<?php echo $editAddress['id']; ?>">
                        <?php endif; ?>
    
                        <div class="row">
                            <?php
                            // Split full name into first and last name for editing
                            $firstName = '';
                            $lastName = '';
                            if (isset($editAddress['full_name'])) {
                                $nameParts = explode(' ', $editAddress['full_name'], 2);
                                $firstName = $nameParts[0];
                                $lastName = isset($nameParts[1]) ? $nameParts[1] : '';
                            }
                            ?>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">First Name *</label>
                                <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($firstName); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Last Name *</label>
                                <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($lastName); ?>" required>
                            </div>
                        </div>
    
                        <div class="mb-3">
                            <label class="form-label">Address Line 1 *</label>
                            <input type="text" name="line1" class="form-control" value="<?php echo htmlspecialchars($editAddress['line1'] ?? ''); ?>" placeholder="Street address" required>
                        </div>
    
                        <div class="mb-3">
                            <label class="form-label">Address Line 2</label>
                            <input type="text" name="line2" class="form-control" value="<?php echo htmlspecialchars($editAddress['line2'] ?? ''); ?>" placeholder="Apartment, suite, unit, etc. (optional)">
                        </div>
    
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">City *</label>
                                <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($editAddress['city'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">State *</label>
                                <input type="text" name="state" class="form-control" value="<?php echo htmlspecialchars($editAddress['state'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Postal Code *</label>
                                <input type="text" name="postal_code" class="form-control" value="<?php echo htmlspecialchars($editAddress['postal_code'] ?? ''); ?>" required>
                            </div>
                        </div>
    
                        <div class="mb-3">
                            <label class="form-label">Phone Number *</label>
                            <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($editAddress['phone'] ?? ''); ?>" required>
                        </div>
    
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_default" id="isDefault" <?php echo (isset($editAddress) && $editAddress['is_default']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="isDefault">
                                Set as default address
                            </label>
                        </div>
    
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="profile.php?action=addresses" class="btn btn-outline-secondary me-md-2">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <?php echo $action === 'add_address' ? 'Add Address' : 'Update Address'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php elseif ($action === 'orders'): ?>
    <!-- Orders Section -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>My Orders</h5>
            <div class="btn-group">
                <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                    Filter by Status
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="#">All Orders</a></li>
                    <li><a class="dropdown-item" href="#">Pending</a></li>
                    <li><a class="dropdown-item" href="#">Processing</a></li>
                    <li><a class="dropdown-item" href="#">Shipped</a></li>
                    <li><a class="dropdown-item" href="#">Delivered</a></li>
                    <li><a class="dropdown-item" href="#">Cancelled</a></li>
                </ul>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($orders)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No orders found</h5>
                    <p class="text-muted">You haven't placed any orders yet</p>
                    <a href="products.php" class="btn btn-primary">Start Shopping</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><strong>#<?php echo $order['id']; ?></strong></td>
                                    <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                    <td><?php echo isset($order['item_count']) ? $order['item_count'] : 'N/A'; ?> item<?php echo (isset($order['item_count']) && $order['item_count'] != 1) ? 's' : ''; ?></td>
                                    <td><i class="fas fa-rupee-sign me-1"></i><?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="badge-status bg-<?php 
                                            echo $order['status'] === 'delivered' ? 'success' : 
                                                 ($order['status'] === 'pending' ? 'warning' : 
                                                  ($order['status'] === 'cancelled' ? 'danger' : 'info')); 
                                        ?>">
                                            <?php echo ucfirst(htmlspecialchars($order['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                                Actions
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="order-details.php?order_id=<?php echo $order['id']; ?>"><i class="fas fa-eye me-2"></i>View Details</a></li>
                                                <li><a class="dropdown-item" href="order-details.php?order_id=<?php echo $order['id']; ?>&print=1" target="_blank"><i class="fas fa-print me-2"></i>Print Invoice</a></li>
                                                <?php if ($order['status'] === 'pending'): ?>
                                                    <li><a class="dropdown-item text-danger" href="cancel-order.php?order_id=<?php echo $order['id']; ?>"><i class="fas fa-times-circle me-2"></i>Cancel Order</a></li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <nav aria-label="Order pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($currentPage > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="profile.php?action=orders&page=<?php echo $currentPage - 1; ?>">Previous</a>
                            </li>
                        <?php else: ?>
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php
                        // Show page numbers
                        $startPage = max(1, $currentPage - 2);
                        $endPage = min($totalPages, $currentPage + 2);
                        
                        // Adjust if we're near the beginning or end
                        if ($startPage == 1) {
                            $endPage = min($totalPages, 5);
                        } elseif ($endPage == $totalPages) {
                            $startPage = max(1, $totalPages - 4);
                        }
                        
                        // Show first page and ellipsis if needed
                        if ($startPage > 1) {
                            echo '<li class="page-item"><a class="page-link" href="profile.php?action=orders&page=1">1</a></li>';
                            if ($startPage > 2) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                        }
                        
                        // Show page numbers
                        for ($i = $startPage; $i <= $endPage; $i++) {
                            if ($i == $currentPage) {
                                echo '<li class="page-item active"><a class="page-link" href="#">' . $i . '</a></li>';
                            } else {
                                echo '<li class="page-item"><a class="page-link" href="profile.php?action=orders&page=' . $i . '">' . $i . '</a></li>';
                            }
                        }
                        
                        // Show last page and ellipsis if needed
                        if ($endPage < $totalPages) {
                            if ($endPage < $totalPages - 1) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                            echo '<li class="page-item"><a class="page-link" href="profile.php?action=orders&page=' . $totalPages . '">' . $totalPages . '</a></li>';
                        }
                        ?>
                        
                        <?php if ($currentPage < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="profile.php?action=orders&page=<?php echo $currentPage + 1; ?>">Next</a>
                            </li>
                        <?php else: ?>
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
<?php elseif ($action === 'wishlist'): ?>
    <!-- Wishlist Section -->
    <div class="row">
        <div class="col-md-12">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-heart me-2"></i>My Wishlist</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($wishlistItems)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No items in wishlist</h5>
                            <p class="text-muted">Add products to your wishlist to view them here</p>
                            <a href="products.php" class="btn btn-primary">Browse Products</a>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($wishlistItems as $item): ?>
                                <?php
                                // Get product image
                                $imgStmt = $pdo->prepare('SELECT image_url FROM product_images WHERE product_id = :pid AND is_primary = 1 LIMIT 1');
                                $imgStmt->execute(['pid' => $item['product_id']]);
                                $primaryImage = $imgStmt->fetch();
                                $imageUrl = $primaryImage ? $primaryImage['image_url'] : 'https://via.placeholder.com/300x200?text=No+Image';
                                ?>
                                <div class="col-md-4 mb-3">
                                    <div class="card border-0 shadow-sm h-100">
                                        <img src="<?php echo htmlspecialchars($imageUrl); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($item['name']); ?>" style="height: 200px; object-fit: cover;">
                                        <div class="card-body d-flex flex-column">
                                            <h5 class="card-title"><?php echo htmlspecialchars($item['name']); ?></h5>
                                            <p class="card-text text-muted mb-2">
                                                <i class="fas fa-rupee-sign me-1"></i><?php echo number_format($item['price'], 2); ?>
                                            </p>
                                            <div class="mt-auto d-flex justify-content-between">
                                                <a href="product-details.php?id=<?php echo (int)$item['product_id']; ?>" class="btn btn-outline-primary btn-sm">View Product</a>
                                                <a href="remove-wishlist-item.php?id=<?php echo $item['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to remove this item from wishlist?')">
                                                    <i class="fas fa-trash me-1"></i>Remove
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php elseif ($action === 'addresses'): ?>
    <!-- Addresses Section -->
    <div class="row">
        <div class="col-md-12">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>My Addresses</h5>
                    <a href="profile.php?action=add_address" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus me-1"></i>Add New Address
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($addresses)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-map-marked-alt fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No addresses found</h5>
                            <p class="text-muted">Add your shipping addresses for faster checkout</p>
                            <a href="profile.php?action=add_address" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i>Add Address
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($addresses as $address): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="card border-2 <?php echo $address['is_default'] ? 'border-primary' : 'border-light'; ?>">
                                        <div class="card-body">
                                            <?php if ($address['is_default']): ?>
                                                <span class="badge bg-primary position-absolute top-0 start-50 translate-middle rounded-pill">Default</span>
                                            <?php endif; ?>
                                            <h6 class="card-title"><?php echo htmlspecialchars($address['full_name']); ?></h6>
                                            <p class="card-text text-muted mb-1">
                                                <?php echo htmlspecialchars($address['line1']); ?><br>
                                                <?php echo htmlspecialchars($address['line2']); ?><br>
                                                <?php echo htmlspecialchars($address['city']); ?>, 
                                                <?php echo htmlspecialchars($address['state']); ?> - 
                                                <?php echo htmlspecialchars($address['postal_code']); ?><br>
                                                Phone: <?php echo htmlspecialchars($address['phone']); ?>
                                            </p>
                                            <div class="d-flex justify-content-between">
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                                        Actions
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li><a class="dropdown-item" href="profile.php?action=edit_address&id=<?php echo $address['id']; ?>"><i class="fas fa-edit me-2"></i>Edit</a></li>
                                                        <li><a class="dropdown-item text-danger" href="profile.php?action=delete_address&id=<?php echo $address['id']; ?>" onclick="return confirm('Are you sure you want to delete this address?')"><i class="fas fa-trash me-2"></i>Delete</a></li>
                                                        <?php if (!$address['is_default']): ?>
                                                            <li><a class="dropdown-item" href="profile.php?action=set_default_address&id=<?php echo $address['id']; ?>"><i class="fas fa-check-circle me-2"></i>Set as Default</a></li>
                                                        <?php endif; ?>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php elseif ($action === 'reviews'): ?>
    <!-- Reviews Section -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fas fa-star me-2"></i>My Reviews</h5>
        </div>
        <div class="card-body">
            <?php if (empty($reviews)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-star-half-alt fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No reviews yet</h5>
                    <p class="text-muted">Share your thoughts on products you've purchased</p>
                    <a href="products.php" class="btn btn-primary">Browse Products</a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($reviews as $review): ?>
                        <div class="col-md-12 mb-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body">
                                    <div class="d-flex">
                                        <div class="flex-shrink-0 me-3">
                                            <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                                <i class="fas fa-box text-primary"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between">
                                                <h5 class="card-title mb-1"><?php echo htmlspecialchars($review['product_name']); ?></h5>
                                                <div class="text-warning">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star<?php echo $i > $review['rating'] ? '-half-alt' : ''; ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <p class="text-muted mb-2">Reviewed on <?php echo date('M j, Y', strtotime($review['created_at'])); ?></p>
                                            <p class="card-text mb-2"><?php echo htmlspecialchars($review['comment']); ?></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">Review ID: #<?php echo $review['id']; ?></small>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                                        Actions
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li><a class="dropdown-item" href="profile.php?action=edit_review&id=<?php echo $review['id']; ?>"><i class="fas fa-edit me-2"></i>Edit Review</a></li>
                                                        <li><a class="dropdown-item text-danger" href="profile.php?action=delete_review&id=<?php echo $review['id']; ?>" onclick="return confirm('Are you sure you want to delete this review?')"><i class="fas fa-trash me-2"></i>Delete Review</a></li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php elseif ($action === 'edit_review'): ?>
    <!-- Edit Review Section -->
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-star me-2"></i>
                        Edit Review
                    </h5>
                    <a href="profile.php?action=reviews" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Back to Reviews
                    </a>
                </div>
                <div class="card-body">
                    <?php if (has_flash('error')): ?>
                        <div class="alert alert-danger">
                            <?php echo get_flash('error'); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form method="post" action="profile.php?action=edit_review">
                        <input type="hidden" name="action" value="edit_review">
                        <input type="hidden" name="review_id" value="<?php echo $editReview['id']; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Product</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($editReview['product_name']); ?>" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Rating *</label>
                            <div class="rating-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star<?php echo $i > ($editReview['rating'] ?? 0) ? '-half-alt' : ''; ?> star-rating" 
                                       data-rating="<?php echo $i; ?>" 
                                       style="font-size: 2rem; color: <?php echo $i <= ($editReview['rating'] ?? 0) ? '#ffc107' : '#ddd'; ?>; cursor: pointer;"></i>
                                <?php endfor; ?>
                                <input type="hidden" name="rating" id="ratingInput" value="<?php echo $editReview['rating'] ?? 0; ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Review Comment *</label>
                            <textarea name="comment" class="form-control" rows="5" placeholder="Share your experience with this product..."><?php echo htmlspecialchars($editReview['comment']); ?></textarea>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="profile.php?action=reviews" class="btn btn-outline-secondary me-md-2">Cancel</a>
                            <button type="submit" class="btn btn-primary">Update Review</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Rating stars interaction
        document.querySelectorAll('.star-rating').forEach(star => {
            star.addEventListener('click', function() {
                const rating = this.getAttribute('data-rating');
                document.getElementById('ratingInput').value = rating;
                
                // Update star colors
                document.querySelectorAll('.star-rating').forEach(s => {
                    const starRating = s.getAttribute('data-rating');
                    s.style.color = starRating <= rating ? '#ffc107' : '#ddd';
                });
            });
        });
    </script>
<?php endif; ?>
<?php include __DIR__ . '/footer.php'; ?>

