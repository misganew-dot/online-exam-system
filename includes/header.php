<?php
declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';

$pageTitle = $pageTitle ?? 'Online Examination Management System';
$currentRole = (string) ($_SESSION['role'] ?? '');
$currentName = (string) ($_SESSION['full_name'] ?? 'User');
$currentPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '';

function is_active_nav(string $path, string $currentPath): bool
{
    return $currentPath === BASE_URL . $path;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Online Exam System</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="<?= e(BASE_URL) ?>/index.php">
                Online Exam System
            </a>

            <nav class="main-nav" aria-label="Primary Navigation">
                <?php if ($currentRole === 'admin'): ?>
                    <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="<?= is_active_nav('/admin/dashboard.php', $currentPath) ? 'active' : '' ?>">Dashboard</a>
                    <a href="<?= e(BASE_URL) ?>/admin/manage_users.php" class="<?= is_active_nav('/admin/manage_users.php', $currentPath) ? 'active' : '' ?>">Users</a>
                    <a href="<?= e(BASE_URL) ?>/instructor/results.php" class="<?= is_active_nav('/instructor/results.php', $currentPath) ? 'active' : '' ?>">Results</a>
                <?php elseif ($currentRole === 'instructor'): ?>
                    <a href="<?= e(BASE_URL) ?>/instructor/dashboard.php" class="<?= is_active_nav('/instructor/dashboard.php', $currentPath) ? 'active' : '' ?>">Dashboard</a>
                    <a href="<?= e(BASE_URL) ?>/instructor/manage_exams.php" class="<?= is_active_nav('/instructor/manage_exams.php', $currentPath) ? 'active' : '' ?>">Exams</a>
                    <a href="<?= e(BASE_URL) ?>/instructor/manage_questions.php" class="<?= is_active_nav('/instructor/manage_questions.php', $currentPath) ? 'active' : '' ?>">Questions</a>
                    <a href="<?= e(BASE_URL) ?>/instructor/results.php" class="<?= is_active_nav('/instructor/results.php', $currentPath) ? 'active' : '' ?>">Results</a>
                <?php elseif ($currentRole === 'student'): ?>
                    <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="<?= is_active_nav('/student/dashboard.php', $currentPath) ? 'active' : '' ?>">Dashboard</a>
                    <a href="<?= e(BASE_URL) ?>/student/my_results.php" class="<?= is_active_nav('/student/my_results.php', $currentPath) ? 'active' : '' ?>">My Results</a>
                <?php endif; ?>
            </nav>

            <div class="user-menu">
                <span class="user-badge">
                    <?= e($currentName) ?> <em>(<?= e(strtoupper($currentRole)) ?>)</em>
                </span>
                <a href="<?= e(BASE_URL) ?>/logout.php" class="btn btn-outline btn-sm">Logout</a>
            </div>
        </div>
    </header>

    <main class="page-main">
        <div class="container">