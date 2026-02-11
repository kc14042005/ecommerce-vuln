<?php
// Connect to database
$conn = mysqli_connect("localhost", "root", "", "ecommerce_vuln_db");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Create admin user with proper password hash
$username = 'admin';
$name = 'Administrator';
$email = 'admin@vulnshop.com';
$password = 'admin123';
$role = 'admin';

// Hash the password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Insert or update admin user
$sql = "INSERT INTO users (username, name, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE username=username";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "sssss", $username, $name, $email, $password_hash, $role);

if (mysqli_stmt_execute($stmt)) {
    echo "Admin user created/updated successfully!";
} else {
    echo "Error: " . mysqli_error($conn);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>