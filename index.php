<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    redirect_to_dashboard((string) $_SESSION['role']);
}

$errors = [];
$email = '';
$registered = isset($_GET['registered']) && $_GET['registered'] === '1';
$loggedOut = isset($_GET['logged_out']) && $_GET['logged_out'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'SELECT user_id, full_name, email, student_code, password_hash, role, is_active
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            $errors[] = 'Invalid email or password.';
        } elseif ((int) $user['is_active'] !== 1) {
            $errors[] = 'Your account is inactive. Please contact the administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['full_name'] = (string) $user['full_name'];
            $_SESSION['role'] = (string) $user['role'];
            $_SESSION['student_code'] = $user['student_code'] !== null ? (string) $user['student_code'] : null;

            redirect_to_dashboard((string) $_SESSION['role']);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Online Examination Management System</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/style.css">
</head>
<body>
    <main class="auth-wrapper">
        <section class="auth-card">
            <h1>Online Exam System</h1>
            <p class="subtitle">Sign in to access your dashboard.</p>

            <?php if ($registered): ?>
                <div class="alert alert-success" role="status">
                    Registration successful! Please log in with your credentials.
                </div>
            <?php endif; ?>

            <?php if ($loggedOut): ?>
                <div class="alert alert-info" role="status">
                    You have been logged out safely.
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" role="alert">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(BASE_URL) ?>/index.php" id="loginForm" novalidate>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" required maxlength="150" autocomplete="email" placeholder="you@example.com">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Sign In</button>
            </form>

            <p class="auth-footer">
                New student? <a href="<?= e(BASE_URL) ?>/register.php">Create an account</a>
            </p>
        </section>
    </main>
    <script src="<?= e(BASE_URL) ?>/js/validation.js"></script>
</body>
</html>