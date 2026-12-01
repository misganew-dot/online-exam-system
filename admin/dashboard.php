<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/registration_helper.php';

require_role(['admin']);

$regMessage = '';
$regError = '';

$regSettings = getRegistrationSettings($pdo);
$isCurrentlyOpen = ((int) $regSettings['is_open'] === 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registration_action'])) {
    $action = (string) $_POST['registration_action'];

    $startAtRaw = trim((string) ($_POST['start_at'] ?? ''));
    $endAtRaw   = trim((string) ($_POST['end_at'] ?? ''));

    $startSql = null;
    $endSql   = null;

    if ($startAtRaw !== '') {
        $dtStart = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $startAtRaw);
        if ($dtStart === false) {
            $regError = 'Invalid opening date/time format.';
        } else {
            $startSql = $dtStart->format('Y-m-d H:i:s');
        }
    }

    if ($regError === '' && $endAtRaw !== '') {
        $dtEnd = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $endAtRaw);
        if ($dtEnd === false) {
            $regError = 'Invalid closing date/time format.';
        } else {
            $endSql = $dtEnd->format('Y-m-d H:i:s');
        }
    }

    if ($regError === '' && $startSql !== null && $endSql !== null && $endSql <= $startSql) {
        $regError = 'Closing time must be later than opening time.';
    }

    if ($regError === '') {
        if ($action === 'toggle') {
            $newState = $isCurrentlyOpen ? 0 : 1;
        } elseif ($action === 'save_schedule') {
            $newState = $isCurrentlyOpen ? 1 : 0;
        } else {
            $newState = $isCurrentlyOpen ? 1 : 0;
        }

        $updateStmt = $pdo->prepare(
            'UPDATE registration_settings
             SET is_open = :is_open, start_at = :start_at, end_at = :end_at
             WHERE id = 1'
        );
        $updateStmt->execute([
            ':is_open'  => $newState,
            ':start_at' => $startSql,
            ':end_at'   => $endSql,
        ]);

        $regSettings = getRegistrationSettings($pdo);
        $isCurrentlyOpen = ((int) $regSettings['is_open'] === 1);

        if ($action === 'toggle') {
            $regMessage = $isCurrentlyOpen
                ? 'Student registration is now OPEN.'
                : 'Student registration is now CLOSED.';
        } else {
            $regMessage = 'Registration schedule updated successfully.';
        }
    }
}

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

$startInputValue = !empty($regSettings['start_at'])
    ? date('Y-m-d\TH:i', strtotime((string) $regSettings['start_at']))
    : '';
$endInputValue = !empty($regSettings['end_at'])
    ? date('Y-m-d\TH:i', strtotime((string) $regSettings['end_at']))
    : '';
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
    <div class="page-header">
        <div>
            <h2>Student Registration Control</h2>
            <p>
                Current Status:
                <?php if ($isCurrentlyOpen): ?>
                    <span class="badge badge-success">Open</span>
                <?php else: ?>
                    <span class="badge badge-danger">Closed</span>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if ($regMessage !== ''): ?>
        <div class="alert alert-success" role="status"><?= e($regMessage) ?></div>
    <?php endif; ?>

    <?php if ($regError !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($regError) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(BASE_URL) ?>/admin/dashboard.php">
        <div class="form-group">
            <label for="start_at">Opening Time (Optional)</label>
            <input
                type="datetime-local"
                id="start_at"
                name="start_at"
                value="<?= e($startInputValue) ?>"
            >
        </div>

        <div class="form-group">
            <label for="end_at">Closing Time (Optional)</label>
            <input
                type="datetime-local"
                id="end_at"
                name="end_at"
                value="<?= e($endInputValue) ?>"
            >
        </div>

        <div class="form-actions">
            <button
                type="submit"
                name="registration_action"
                value="toggle"
                class="btn <?= $isCurrentlyOpen ? 'btn-danger' : 'btn-success' ?>"
            >
                <?= $isCurrentlyOpen ? 'Close Registration' : 'Open Registration' ?>
            </button>

            <button
                type="submit"
                name="registration_action"
                value="save_schedule"
                class="btn btn-secondary"
            >
                Save Schedule Only
            </button>
        </div>
    </form>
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
