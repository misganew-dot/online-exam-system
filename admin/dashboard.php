<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(['admin']);

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';

$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalStudents = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$totalInstructors = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'instructor'")->fetchColumn();
$totalExams = (int) $pdo->query('SELECT COUNT(*) FROM examinations')->fetchColumn();
$totalResults = (int) $pdo->query('SELECT COUNT(*) FROM results')->fetchColumn();

$recentUsersStmt = $pdo->query(
    'SELECT user_id, full_name, email, student_code, role, is_active, created_at
     FROM users
     ORDER BY created_at DESC
     LIMIT 8'
);
$recentUsers = $recentUsersStmt->fetchAll();
?>

<div class="page-header">
    <div>
        <h1>Administrator Dashboard</h1>
        <p>System overview, user management, and examination monitoring.</p>
    </div>
    <div class="form-actions">
        <a href="<?= e(BASE_URL) ?>/admin/manage_users.php" class="btn btn-primary">Manage Users</a>
        <a href="<?= e(BASE_URL) ?>/instructor/results.php" class="btn btn-secondary">View All Results</a>
    </div>
</div>

<section class="stats-grid" aria-label="System Statistics">
    <div class="stat-card">
        <div class="stat-label">Total Users</div>
        <div class="stat-value"><?= e((string) $totalUsers) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Students</div>
        <div class="stat-value"><?= e((string) $totalStudents) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Instructors</div>
        <div class="stat-value"><?= e((string) $totalInstructors) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Examinations</div>
        <div class="stat-value"><?= e((string) $totalExams) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Completed Submissions</div>
        <div class="stat-value"><?= e((string) $totalResults) ?></div>
    </div>
</section>

<section class="card">
    <h2>Recently Registered Users</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Student Code</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentUsers)): ?>
                    <tr>
                        <td colspan="6">No users found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentUsers as $u): ?>
                        <tr>
                            <td><?= e((string) $u['full_name']) ?></td>
                            <td><?= e((string) $u['email']) ?></td>
                            <td><?= e((string) ($u['student_code'] ?? '—')) ?></td>
                            <td><span class="badge badge-info"><?= e(strtoupper((string) $u['role'])) ?></span></td>
                            <td>
                                <?php if ((int) $u['is_active'] === 1): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e((string) $u['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php
require_once __DIR__ . '/../includes/footer.php';