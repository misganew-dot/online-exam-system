<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(['student']);

$pageTitle = 'My Results';
$studentId = (int) ($_SESSION['user_id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT r.*, e.title AS exam_title, e.pass_marks
     FROM results r
     INNER JOIN examinations e ON e.exam_id = r.exam_id
     WHERE r.student_id = :sid
     ORDER BY r.result_id DESC'
);
$stmt->execute([':sid' => $studentId]);
$results = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>My Results</h1>
        <p>Results are displayed once released by your instructor.</p>
    </div>
    <div class="form-actions">
        <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>
</div>

<?php if (isset($_GET['submitted'])): ?>
    <div class="alert alert-success" role="status">
        Your examination has been submitted. Your score will appear here once released by your instructor.
    </div>
<?php endif; ?>

<?php if (isset($_GET['already_submitted'])): ?>
    <div class="alert alert-info" role="status">
        You have already submitted this examination.
    </div>
<?php endif; ?>

<section class="card">
    <h2>Completed Examinations (<?= count($results) ?>)</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Examination</th>
                    <th>Score</th>
                    <th>Percentage</th>
                    <th>Status</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($results)): ?>
                    <tr>
                        <td colspan="5">You have not submitted any examinations yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($results as $row): ?>
                        <?php
                        $isReleased = (int) ($row['is_released'] ?? 0) === 1;
                        $submittedAt = (string) ($row['submitted_at'] ?? $row['created_at'] ?? '—');
                        ?>
                        <tr>
                            <td><strong><?= e((string) $row['exam_title']) ?></strong></td>
                            <?php if (!$isReleased): ?>
                                <td>—</td>
                                <td>—</td>
                                <td>
                                    <span class="badge badge-warning">PENDING RELEASE</span>
                                </td>
                            <?php else: ?>
                                <?php
                                $scoreVal = (float) ($row['score_obtained'] ?? $row['score'] ?? $row['obtained_marks'] ?? 0);
                                $totalVal = (float) ($row['total_marks'] ?? 0);
                                $passVal = (float) ($row['pass_marks'] ?? 0);
                                $percentage = $row['percentage'] ?? ($totalVal > 0 ? round(($scoreVal / $totalVal) * 100, 2) : 0);
                                $statusLabel = (string) ($row['status'] ?? $row['result_status'] ?? ($scoreVal >= $passVal ? 'passed' : 'failed'));
                                $passed = strtolower($statusLabel) === 'passed' || strtolower($statusLabel) === 'pass' || $scoreVal >= $passVal;
                                ?>
                                <td><?= e((string) $scoreVal) ?> / <?= e((string) $totalVal) ?></td>
                                <td><?= e((string) $percentage) ?>%</td>
                                <td>
                                    <span class="badge <?= $passed ? 'badge-success' : 'badge-danger' ?>">
                                        <?= e(strtoupper($passed ? 'PASSED' : 'FAILED')) ?>
                                    </span>
                                </td>
                            <?php endif; ?>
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
