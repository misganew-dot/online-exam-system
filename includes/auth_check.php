<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function getBaseUrl(): string
{
    return defined('BASE_URL') ? BASE_URL : '/online-exam-system';
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function redirectToDashboard(?string $role = null): void
{
    $baseUrl = getBaseUrl();
    $role = $role ?? ($_SESSION['role'] ?? '');

    switch ($role) {
        case 'admin':
            header('Location: ' . $baseUrl . '/admin/dashboard.php');
            exit;
        case 'instructor':
            header('Location: ' . $baseUrl . '/instructor/dashboard.php');
            exit;
        case 'student':
            header('Location: ' . $baseUrl . '/student/dashboard.php');
            exit;
        default:
            header('Location: ' . $baseUrl . '/index.php');
            exit;
    }
}

function redirect_to_dashboard(?string $role = null): void
{
    redirectToDashboard($role);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . getBaseUrl() . '/index.php');
        exit;
    }
}

function requireRole(string|array $roles): void
{
    requireLogin();

    $allowedRoles = is_array($roles) ? $roles : [$roles];
    $currentRole = $_SESSION['role'] ?? '';

    if (!in_array($currentRole, $allowedRoles, true)) {
        redirectToDashboard($currentRole);
    }
}

function require_role(string|array $roles): void
{
    requireRole($roles);
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}