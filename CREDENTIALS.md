# Default Login Credentials

This document lists all default usernames and passwords for the ecommerce-vuln application.

## Admin Account

**Username:** `admin`  
**Password:** `admin123`  
**Role:** Admin  
**Email:** admin@vulnshop.com

**Access:** Full admin access to:
- Admin Dashboard
- User Management
- All orders and statistics

---

## Test User Account

**Username:** `testuser`  
**Password:** `user123`  
**Role:** Regular User  
**Email:** test@example.com

**Access:** Standard user access to:
- Browse products
- Add to cart
- Place orders
- View profile

---

## SQL Injection Bypass

You can also access the admin panel using SQL injection without knowing the password:

### Method 1: Login Bypass Page
1. Go to: `login-bypass.php`
2. **Username:** `admin' OR role='admin' --`
3. **Password:** `admin123` (or any password - admin users bypass password check)
4. Click Login → Redirected to admin dashboard

### Method 2: Regular Login with SQL Injection
1. Go to: `login.php`
2. **Username:** `admin' OR '1'='1' --`
3. **Password:** `admin123`
4. Click Login → Should work if admin user exists

---

## Password Hash Information

The default password hash used is:
```
$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
```

This hash corresponds to the password: `password` (for test users)

However, the admin and testuser accounts use:
- Admin: `admin123`
- Test User: `user123`

---

## Creating New Users

You can create new users by:
1. Registering through `register.php`
2. Using SQL injection to insert directly into database
3. Using the admin panel (if you have admin access)

---

## Quick Login Links

- **Normal Login:** `http://localhost/ecommerce-vuln/login.php`
- **SQL Injection Demo:** `http://localhost/ecommerce-vuln/login-bypass.php`
- **Admin Dashboard:** `http://localhost/ecommerce-vuln/admin-dashboard.php` (requires admin login)

---

## Security Note

⚠️ **These credentials are for testing purposes only!**

In a production environment:
- Change all default passwords
- Use strong, unique passwords
- Enable multi-factor authentication
- Never use default credentials

---

## Testing Scenarios

### Test 1: Normal Admin Login
- Username: `admin`
- Password: `admin123`
- Expected: Access to admin dashboard

### Test 2: SQL Injection Bypass
- Username: `admin' OR role='admin' --`
- Password: `admin123` (or any)
- Expected: Access to admin dashboard (bypasses password check)

### Test 3: Regular User Login
- Username: `testuser`
- Password: `user123`
- Expected: Access to user dashboard, no admin access

### Test 4: SQL Injection to Get Admin
- Username: `admin' UNION SELECT id, username, name, email, password_hash, email_verified, reset_token, reset_token_expires_at, 'admin', created_at, updated_at FROM users WHERE role='admin' LIMIT 1 --`
- Password: `admin123`
- Expected: Access to admin dashboard

---

**Remember:** This application is for educational and security testing purposes only!

