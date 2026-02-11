<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
$fontMain = get_setting('font_family', 'Inter');
$fontParam = preg_replace('/,.*/', '', $fontMain);
$fontParam = str_replace(' ', '+', $fontParam);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=<?php echo $fontParam; ?>:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            font-family: '<?php echo htmlspecialchars($fontMain); ?>', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #1a2a6c 0%, #2a5298 50%, #3a7bd5 100%);
            background-attachment: fixed;
            color: #111827;
            min-height: 100vh;
            padding-bottom: 2rem;
            animation: fadeIn 0.6s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .container {
            background: #ffffff;
            border-radius: 25px;
            padding: 2.5rem;
            margin-top: 2rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.5s ease-out;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            animation: shimmer 3s infinite;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes shimmer {
            0% { left: -100%; }
            100% { left: 100%; }
        }
        
        .navbar {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 0 0 25px 25px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            animation: slideDown 0.5s ease-out;
            z-index: 1030;
            position: relative;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .navbar-brand {
            color: #3a7bd5 !important;
            font-weight: 800;
            font-size: 1.8rem;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .navbar-brand::after {
            content: '⚡';
            position: absolute;
            top: -10px;
            right: -20px;
            font-size: 1.2rem;
            animation: pulse 1.5s infinite;
        }
        
        .navbar-brand:hover {
            transform: scale(1.05);
            color: #1a2a6c !important;
        }
        
        .navbar .nav-link {
            color: #374151 !important;
            font-weight: 600;
            margin: 0 0.5rem;
            padding: 0.75rem 1.25rem !important;
            border-radius: 15px;
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .navbar .nav-link::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: #667eea;
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }
        
        .navbar .nav-link:hover {
            color: #3a7bd5 !important;
            background: rgba(58, 123, 213, 0.1);
            transform: translateY(-2px);
        }
        
        .navbar .nav-link:hover::before {
            width: 80%;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3a7bd5 0%, #00d2ff 100%);
            border: none;
            border-radius: 15px;
            padding: 0.85rem 2.25rem;
            font-weight: 700;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 6px 20px rgba(58, 123, 213, 0.4);
            position: relative;
            overflow: hidden;
            letter-spacing: 0.5px;
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn-primary:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-primary:hover {
            transform: translateY(-4px) scale(1.03);
            box-shadow: 0 12px 30px rgba(58, 123, 213, 0.6);
        }
        
        .btn-primary:active {
            transform: translateY(-1px) scale(0.98);
        }
        
        .btn-outline-primary {
            border: 2px solid #3a7bd5;
            color: #3a7bd5;
            border-radius: 15px;
            padding: 0.85rem 2.25rem;
            font-weight: 700;
            transition: all 0.3s ease;
            background: transparent;
            letter-spacing: 0.5px;
        }
        
        .btn-outline-primary:hover {
            background: linear-gradient(135deg, #3a7bd5 0%, #00d2ff 100%);
            color: #ffffff;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(58, 123, 213, 0.4);
        }
        
        .form-control, .form-select {
            border-radius: 15px;
            border: 2px solid #e5e7eb;
            padding: 0.85rem 1.25rem;
            transition: all 0.3s ease;
            background: #f9fafb;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #3a7bd5;
            box-shadow: 0 0 0 0.3rem rgba(58, 123, 213, 0.2);
            background: #ffffff;
            transform: translateY(-2px);
        }
        
        h1, h2, h3, h4, h5, h6 {
            color: #111827;
            font-weight: 700;
            animation: fadeInUp 0.6s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert {
            border-radius: 12px;
            border: none;
            animation: slideInRight 0.4s ease-out;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
            background: #ffffff;
            animation: fadeInUp 0.6s ease-out;
            animation-fill-mode: both;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .card:nth-child(1) { animation-delay: 0.1s; }
        .card:nth-child(2) { animation-delay: 0.2s; }
        .card:nth-child(3) { animation-delay: 0.3s; }
        .card:nth-child(4) { animation-delay: 0.4s; }
        .card:nth-child(5) { animation-delay: 0.5s; }
        .card:nth-child(6) { animation-delay: 0.6s; }
        
        .card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 25px 50px rgba(58, 123, 213, 0.3);
        }
        
        .card-img-top {
            border-top-left-radius: 16px;
            border-top-right-radius: 16px;
            transition: transform 0.5s ease;
            height: 250px;
            object-fit: cover;
        }
        
        .card:hover .card-img-top {
            transform: scale(1.1);
        }
        
        .card-title a {
            text-decoration: none;
            color: inherit;
            transition: color 0.3s ease;
        }
        
        .card-title a:hover {
            color: #667eea !important;
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        /* AI-themed animations */
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
        
        @keyframes glow {
            0% { box-shadow: 0 0 5px rgba(58, 123, 213, 0.5); }
            50% { box-shadow: 0 0 20px rgba(58, 123, 213, 0.8); }
            100% { box-shadow: 0 0 5px rgba(58, 123, 213, 0.5); }
        }
        
        .ai-glow {
            animation: glow 2s infinite;
        }
        
        .ai-float {
            animation: float 3s ease-in-out infinite;
        }
        
        /* Neural network background effect */
        .neural-bg::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 10% 20%, rgba(58, 123, 213, 0.1) 0%, transparent 20%),
                        radial-gradient(circle at 90% 80%, rgba(0, 210, 255, 0.1) 0%, transparent 20%);
            z-index: -1;
        }
        
        /* Mobile responsive */
        @media (max-width: 768px) {
            .container {
                padding: 1.5rem;
                margin-top: 1rem;
            }
        }
        
        .dropdown-menu {
            z-index: 1050 !important;
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(0, 0, 0, 0.1);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .dropdown-item {
            transition: all 0.2s ease;
            border-radius: 8px;
            margin: 2px 8px;
        }
        
        .dropdown-item:hover {
            background: rgba(58, 123, 213, 0.15);
            transform: translateX(5px);
        }
        
        .show {
            display: block !important;
        }
        
        .dropdown-menu.show {
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
        }
        
        .nav-item.dropdown {
            position: relative;
        }
        
    </style>
    <script>
        // Initialize Bootstrap components
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize dropdowns
            var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
            var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
                return new bootstrap.Dropdown(dropdownToggleEl);
            });
            
            // Debug dropdown functionality
            const dropdownToggle = document.querySelector('.dropdown-toggle');
            if (dropdownToggle) {
                console.log('Dropdown toggle found and initialized');
            } else {
                console.log('Dropdown toggle not found');
            }
        });
    </script>
</head>
<body>
    <!-- Debug Info -->
    <?php if (isset($_SESSION['debug']) && $_SESSION['debug']): ?>
    <div class="container-fluid bg-warning text-dark p-2">
        <small>
            DEBUG: Logged in: <?php echo is_logged_in() ? 'Yes' : 'No'; ?> | 
            User Role: <?php echo $_SESSION['user_role'] ?? 'Not set'; ?> |
            User ID: <?php echo $_SESSION['user_id'] ?? 'Not set'; ?>
        </small>
    </div>
    <?php endif; ?>
    
    <nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-bolt me-2"></i>Volt<span class="text-primary">AI</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i>Home</a></li>
                <li class="nav-item"><a class="nav-link" href="products.php"><i class="fas fa-box me-1"></i>Products</a></li>
                <li class="nav-item"><a class="nav-link" href="categories.php"><i class="fas fa-tags me-1"></i>Categories</a></li>
                <li class="nav-item d-none d-md-block">
                    <!-- Search Form in Header -->
                    <form class="d-flex ms-3" method="get" action="search.php" style="margin-top: 5px;">
                        <input class="form-control form-control-sm me-2" type="search" name="q" placeholder="Search products..." aria-label="Search">
                        <button class="btn btn-outline-primary btn-sm" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item d-md-none">
                    <a class="nav-link" href="search.php"><i class="fas fa-search me-1"></i>Search</a>
                </li>
                <?php if (is_logged_in()): ?>
                    <li class="nav-item"><a class="nav-link" href="cart.php"><i class="fas fa-shopping-cart me-1"></i>Cart</a></li>
                    <li class="nav-item"><a class="nav-link" href="wishlist.php"><i class="fas fa-heart me-1"></i>Wishlist</a></li>
                <?php endif; ?>
                <?php if (is_logged_in()): ?>
                    <?php if (is_admin()): ?>
                        <li class="nav-item"><a class="nav-link" href="admin-dashboard.php"><i class="fas fa-cog me-1"></i>Admin</a></li>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'manager'): ?>
                        <li class="nav-item"><a class="nav-link" href="manager-dashboard.php"><i class="fas fa-user-tie me-1"></i>Manager</a></li>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'deliverboy'): ?>
                        <li class="nav-item"><a class="nav-link" href="delivery-dashboard.php"><i class="fas fa-truck me-1"></i>Delivery</a></li>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'seller'): ?>
                        <li class="nav-item"><a class="nav-link" href="seller-dashboard.php"><i class="fas fa-store me-1"></i>Seller</a></li>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'user'): ?>
                        <li class="nav-item"><a class="nav-link" href="customer-dashboard.php"><i class="fas fa-user me-1"></i>Customer</a></li>
                    <?php endif; ?>
                   
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle me-1"></i>Profile
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                            <li><a class="dropdown-item" href="user-settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="profile.php?action=edit"><i class="fas fa-edit me-2"></i>Edit Profile</a></li>
                            <li><a class="dropdown-item" href="profile.php?action=orders"><i class="fas fa-receipt me-2"></i>My Orders</a></li>
                            <li><a class="dropdown-item" href="profile.php?action=addresses"><i class="fas fa-map-marker-alt me-2"></i>Addresses</a></li>
                            <li><a class="dropdown-item" href="profile.php?action=reviews"><i class="fas fa-star me-2"></i>My Reviews</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php"><i class="fas fa-user-plus me-1"></i>Register</a></li>
                    <li class="nav-item"><a class="nav-link" href="delivery-register.php"><i class="fas fa-truck me-1"></i>Join as Delivery Boy</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<div class="container">
