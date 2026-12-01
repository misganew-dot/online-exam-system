<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/registration_helper.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    redirect_to_dashboard((string) $_SESSION['role']);
}

$errors = [];
$fullName = '';
$email = '';
$studentCode = '';

$closeReason = null;
$registrationAllowed = isStudentRegistrationOpen($pdo, $closeReason);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$registrationAllowed) {
        $errors[] = $closeReason ?? 'Student registration is currently closed by the administrator.';
    } else {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $studentCode = strtoupper(trim((string) ($_POST['student_code'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($fullName === '' || mb_strlen($fullName) < 2) {
            $errors[] = 'Please enter your full name (at least 2 characters).';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if ($studentCode === '' || !preg_match('/^STU-\d{4}-\d{3,}$/', $studentCode)) {
            $errors[] = 'Student code must follow format STU-YYYY-NNN (e.g., STU-2026-001).';
        }

        if (
            strlen($password) < 8 ||
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/\d/', $password)
        ) {
            $errors[] = 'Password must be at least 8 characters and include uppercase, lowercase, and a number.';
        }

        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $checkStmt = $pdo->prepare(
                'SELECT user_id, email, student_code
                 FROM users
                 WHERE email = :email OR student_code = :code
                 LIMIT 1'
            );
            $checkStmt->execute([
                ':email' => $email,
                ':code'  => $studentCode,
            ]);
            $existing = $checkStmt->fetch();

            if ($existing) {
                if (strcasecmp((string) $existing['email'], $email) === 0) {
                    $errors[] = 'An account with this email already exists.';
                }
                if ((string) $existing['student_code'] === $studentCode) {
                    $errors[] = 'This student code is already registered.';
                }
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                try {
                    $insertStmt = $pdo->prepare(
                        'INSERT INTO users (full_name, email, student_code, password_hash, role, is_active)
                         VALUES (:full_name, :email, :student_code, :password_hash, :role, 1)'
                    );
                    $insertStmt->execute([
                        ':full_name'     => $fullName,
                        ':email'         => $email,
                        ':student_code'  => $studentCode,
                        ':password_hash' => $passwordHash,
                        ':role'          => 'student',
                    ]);

                    header('Location: ' . BASE_URL . '/index.php?registered=1');
                    exit;
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $errors[] = 'This email address or student code is already registered.';
                    } else {
                        throw $e;
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - Online Exam System</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/style.css">
</head>
<body>
    <main class="auth-wrapper">
        <section class="auth-card">
            <h1>Student Registration</h1>
            <p class="subtitle">Create a student account to take online examinations.</p>

            <?php if (!$registrationAllowed): ?>
                <div class="alert alert-error" role="alert">
                    <?= e($closeReason ?? 'Student registration is currently closed by the administrator.') ?>
                </div>
                <p class="auth-footer">
                    Already have an account? <a href="<?= e(BASE_URL) ?>/index.php">Sign in here</a>
                </p>
            <?php else: ?>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(BASE_URL) ?>/register.php" id="registerForm" novalidate>
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" value="<?= e($fullName) ?>" required maxlength="120" autocomplete="name" placeholder="Abebe Bikila">
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" value="<?= e($email) ?>" required maxlength="150" autocomplete="email" placeholder="student@example.com">
                    </div>

                    <div class="form-group">
                        <label for="student_code">Student Code</label>
                        <input type="text" id="student_code" name="student_code" value="<?= e($studentCode) ?>" required pattern="^STU-\d{4}-\d{3,}$" maxlength="40" placeholder="STU-2026-001">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Min 8 chars, A-Z, a-z, 0-9">
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password" placeholder="Re-enter password">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Register</button>
                </form>

                <p class="auth-footer">
                    Already have an account? <a href="<?= e(BASE_URL) ?>/index.php">Sign in here</a>
                </p>
            <?php endif; ?>
        </section>
    </main>
    <script src="<?= e(BASE_URL) ?>/js/validation.js"></script>
</body>
</html>
