<?php
// Centralized session start and basic helpers
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function is_admin(): bool
{
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function require_admin(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
    if (!is_admin()) {
        if (function_exists('set_flash')) {
            set_flash('error', 'Admin access required.');
        }
        header('Location: index.php');
        exit;
    }
}

function require_auth(): void
{
    if (!isset($_SESSION['admin-dashboard'])) {
        http_response_code(401);
        exit('Authentication required');
    }
}

function require_role(string $role): void
{
    require_auth();
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== $role) {
        http_response_code(403);
        exit('Forbidden');
    }
}

function require_owner_or_role(int $ownerId, ?string $role = null): void
{
    require_auth();
    $me = (int)($_SESSION['user_id'] ?? 0);
    if ($me === $ownerId) {
        return;
    }
    if ($role !== null && isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role) {
        return;
    }
    http_response_code(403);
    exit('Forbidden');
}

function get_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(get_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(): bool
{
    if (!isset($_POST['csrf_token'], $_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token']);
}

