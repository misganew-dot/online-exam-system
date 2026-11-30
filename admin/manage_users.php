<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('admin');

$pageTitle = 'Manage Users';
$errors = [];
$success = '';

// Handle Add / Edit / Toggle / Delete User
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_user') {
        $fullName    = trim($_POST['full_name'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $studentCode = trim($_POST['student_code'] ?? '');
        $role        = $_POST['role'] ?? 'student';
        $password    = $_POST['password'] ?? '';

        if ($fullName === '' || $email === '' || $password === '') {
            $errors[] = 'Full name, email, and password are required.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (!in_array($role, ['admin', 'instructor', 'student'], true)) {
            $errors[] = 'Invalid user role selected.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }

        if (empty($errors)) {
            $check = $pdo->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
            $check->execute([':email' => $email]);
            if ($check->fetch()) {
                $errors[] = 'A user with this email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (full_name, email, student_code, password_hash, role, is_active)
                    VALUES (:full_name, :email, :student_code, :password_hash, :role, 1)
                ");
                $stmt->execute([
                    ':full_name'     => $fullName,
                    ':email'         => $email,
                    ':student_code'  => $studentCode !== '' ? $studentCode : null,
                    ':password_hash' => $hash,
                    ':role'          => $role
                ]);
                $success = 'New user added successfully.';
            }
        }
    } elseif ($action === 'toggle_status') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        if ($userId === (int) $_SESSION['user_id']) {
            $errors[] = 'You cannot deactivate your own admin account.';
        } elseif ($userId > 0) {
            $stmt = $pdo->prepare("UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE user_id = :id");
            $stmt->execute([':id' => $userId]);
            $success = 'User account status updated.';
        }
    } elseif ($action === 'delete_user') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        if ($userId === (int) $_SESSION['user_id']) {
            $errors[] = 'You cannot delete your own admin account.';
        } elseif ($userId > 0) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = :id");
            $stmt->execute([':id' => $userId]);
            $success = 'User deleted successfully.';
        }
    }
}

// Search & Filter Users
$search = trim($_GET['search'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');

$sql = "SELECT user_id, full_name, email, student_code, role, is_active, created_at FROM users WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (full_name LIKE :search1 OR email LIKE :search2 OR student_code LIKE :search3)";
    $params[':search1'] = "%$search%";
    $params[':search2'] = "%$search%";
    $params[':search3'] = "%$search%";
}

if (in_array($roleFilter, ['admin', 'instructor', 'student'], true)) {
    $sql .= " AND role = :role";
    $params[':role'] = $roleFilter;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Manage Users</h1>
        <p class="subtitle">Create and manage Admin, Instructor, and Student accounts.</p>
    </div>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Add User Form -->
<div class="card">
    <h2>Add New User</h2>
    <form method="POST" action="">
        <input type="hidden" name="action" value="add_user">
        <div class="form-grid">
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" required>
            </div>
            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="student_code">Student/Staff ID (Optional)</label>
                <input type="text" id="student_code" name="student_code" placeholder="e.g., INS-2026-01">
            </div>
            <div class="form-group">
                <label for="role">Role *</label>
                <select id="role" name="role" required>
                    <option value="instructor">Instructor</option>
                    <option value="student">Student</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" placeholder="e.g., dku@2026" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Create User</button>
    </form>
</div>

<!-- Users List -->
<div class="card">
    <h2>All Registered Users (<?= count($users) ?>)</h2>
    <form method="GET" action="" class="filter-bar" style="display:flex; gap:10px; margin-bottom:15px;">
        <input type="text" name="search" placeholder="Search name, email, or ID..." value="<?= e($search) ?>">
        <select name="role">
            <option value="">All Roles</option>
            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
            <option value="instructor" <?= $roleFilter === 'instructor' ? 'selected' : '' ?>>Instructor</option>
            <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Student</option>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>ID Code</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="6">No users found.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= e($u['full_name']) ?></td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= e($u['student_code'] ?? '-') ?></td>
                            <td><span class="badge"><?= e(strtoupper($u['role'])) ?></span></td>
                            <td><?= $u['is_active'] ? 'Active' : 'Inactive' ?></td>
                            <td>
                                <?php if ((int)$u['user_id'] !== (int)$_SESSION['user_id']): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                        <button type="submit" class="btn btn-sm">
                                            <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this user?');">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <em>Current Admin</em>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>