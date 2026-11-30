<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(['instructor', 'admin']);

$pageTitle = 'Examination Results';

$userId = (int) ($_SESSION['user_id'] ?? 0);
$role = (string) ($_SESSION['role'] ?? 'instructor');
$selectedExamId = isset($_GET['exam_id']) ? (int) $_GET['exam_id'] : 0;

if ($role === 'admin') {
    $examsStmt = $pdo->query('SELECT exam_id, title FROM examinations ORDER BY created_at DESC');
    $exams = $examsStmt->fetchAll();

    $sql = 'SELECT r.*, u.full_name AS student_name, u.student_code, u.email AS student_email,
                   e.title AS exam_title, e.pass_marks
            FROM results r
            INNER JOIN users u ON u.user_id = r.student_id
            INNER JOIN examinations e ON e.exam_id = r.exam_id';
    $params = [];

    if ($selectedExamId > 0) {
        $sql .= ' WHERE r.exam_id = :exam_id';
        $params[':exam_id'] = $selectedExamId;
    }

    $sql .= ' ORDER BY r.result_id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
} else {
    $examsStmt = $pdo->prepare('SELECT exam_id, title FROM examinations WHERE instructor_id = :uid ORDER BY created_at DESC');
    $examsStmt->execute([':uid' => $userId]);
    $exams = $examsStmt->fetchAll();

    $sql = 'SELECT r.*, u.full_name AS student_name, u.student_code, u.email AS student_email,
                   e.title AS exam_title, e.pass_marks
            FROM results r
            INNER JOIN users u ON u.user_id = r.student_id
            INNER JOIN examinations e ON e.exam_id = r.exam_id
            WHERE e.instructor_id = :uid';
    $params = [':uid' => $userId];

    if ($selectedExamId > 0) {
        $sql .= ' AND r.exam_id = :exam_id';
        $params[':exam_id'] = $selectedExamId;
    }

    $sql .= ' ORDER BY r.result_id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
}

$selectedExamTitle = 'All Examinations';
foreach ($exams as $ex) {
    if ((int) $ex['exam_id'] === $selectedExamId) {
        $selectedExamTitle = (string) $ex['title'];
        break;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
@media print {
    header, nav, .navbar, .form-actions, .btn, footer, .no-print {
        display: none !important;
    }
    body, .container, .card {
        background: #ffffff !important;
        box-shadow: none !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }
    .print-header {
        display: block !important;
        margin-bottom: 16px;
        border-bottom: 1px solid #ccc;
        padding-bottom: 8px;
    }
}
.print-header {
    display: none;
}
</style>

<div class="print-header">
    <h2>Online Examination Management System — Examination Results Report</h2>
    <p><strong>Instructor:</strong> <?= e((string) ($_SESSION['full_name'] ?? 'Instructor')) ?> | <strong>Filter:</strong> <?= e($selectedExamTitle) ?></p>
    <p><strong>Printed Date:</strong> <?= e(date('Y-m-d H:i')) ?></p>
</div>

<div class="page-header">
    <div>
        <h1>Examination Results</h1>
        <p>View submitted student scores, percentages, and pass/fail status.</p>
    </div>
    <div class="form-actions no-print">
        <button type="button" class="btn btn-primary" onclick="window.print();">Print / Save as PDF</button>
        <a href="<?= e(BASE_URL) ?>/instructor/dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>
</div>

<section class="card no-print">
    <h2>Filter by Examination</h2>
    <form method="GET" action="" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <select name="exam_id" onchange="this.form.submit()">
            <option value="0">All Examinations</option>
            <?php foreach ($exams as $ex): ?>
                <?php $eid = (int) $ex['exam_id']; ?>
                <option value="<?= $eid ?>" <?= $eid === $selectedExamId ? 'selected' : '' ?>>
                    <?= e((string) $ex['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn btn-secondary">Filter</button></noscript>
    </form>
</section>

<section class="card">
    <h2>Submissions (<?= count($results) ?>)</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Student ID</th>
                    <th>Examination</th>
                    <th>Score</th>
                    <th>Status</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($results)): ?>
                    <tr>
                        <td colspan="6">No exam submissions found yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($results as $row): ?>
                        <?php
                        $scoreVal = (float) ($row['score'] ?? $row['obtained_marks'] ?? 0);
                        $totalVal = (float) ($row['total_marks'] ?? 0);
                        $passVal = (float) ($row['pass_marks'] ?? 0);
                        $statusLabel = (string) ($row['status'] ?? $row['result_status'] ?? ($scoreVal >= $passVal ? 'PASS' : 'FAIL'));
                        $passed = strtolower($statusLabel) === 'pass' || $scoreVal >= $passVal;
                        $submittedAt = (string) ($row['submitted_at'] ?? $row['created_at'] ?? '—');
                        ?>
                        <tr>
                            <td>
                                <strong><?= e((string) $row['student_name']) ?></strong><br>
                                <small><?= e((string) $row['student_email']) ?></small>
                            </td>
                            <td><?= e((string) ($row['student_code'] ?? '—')) ?></td>
                            <td><?= e((string) $row['exam_title']) ?></td>
                            <td><?= e((string) $scoreVal) ?> / <?= e((string) $totalVal) ?></td>
                            <td>
                                <span class="badge <?= $passed ? 'badge-success' : 'badge-danger' ?>">
                                    <?= e(strtoupper($statusLabel)) ?>
                                </span>
                            </td>
                            <td><?= e($submittedAt) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php
require_once __DIR__ . '/../includes/footer.php';