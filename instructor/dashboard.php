<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(['instructor', 'admin']);

$pageTitle = 'Instructor Dashboard';
require_once __DIR__ . '/../includes/header.php';

$instructorId = (int) ($_SESSION['user_id'] ?? 0);
$role = (string) ($_SESSION['role'] ?? 'instructor');

if ($role === 'admin') {
    $totalExams = (int) $pdo->query('SELECT COUNT(*) FROM examinations')->fetchColumn();
    $publishedExams = (int) $pdo->query("SELECT COUNT(*) FROM examinations WHERE status = 'published'")->fetchColumn();
    $totalQuestions = (int) $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();
    $totalSubmissions = (int) $pdo->query('SELECT COUNT(*) FROM results')->fetchColumn();

    $examsStmt = $pdo->query(
        'SELECT exam_id, title, exam_date, duration_minutes, total_marks, status
         FROM examinations
         ORDER BY created_at DESC
         LIMIT 8'
    );
} else {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM examinations WHERE instructor_id = :uid');
    $stmt->execute([':uid' => $instructorId]);
    $totalExams = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM examinations WHERE instructor_id = :uid AND status = 'published'");
    $stmt->execute([':uid' => $instructorId]);
    $publishedExams = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM questions q
         INNER JOIN examinations e ON e.exam_id = q.exam_id
         WHERE e.instructor_id = :uid'
    );
    $stmt->execute([':uid' => $instructorId]);
    $totalQuestions = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM results r
         INNER JOIN examinations e ON e.exam_id = r.exam_id
         WHERE e.instructor_id = :uid'
    );
    $stmt->execute([':uid' => $instructorId]);
    $totalSubmissions = (int) $stmt->fetchColumn();

    $examsStmt = $pdo->prepare(
        'SELECT exam_id, title, exam_date, duration_minutes, total_marks, status
         FROM examinations
         WHERE instructor_id = :uid
         ORDER BY created_at DESC
         LIMIT 8'
    );
    $examsStmt->execute([':uid' => $instructorId]);
}

$recentExams = $examsStmt->fetchAll();
?>

<div class="page-header">
    <div>
        <h1>Instructor Dashboard</h1>
        <p>Create examinations, manage questions, and review student results.</p>
    </div>
    <div class="form-actions">
        <a href="<?= e(BASE_URL) ?>/instructor/manage_exams.php" class="btn btn-primary">Manage Exams</a>
        <a href="<?= e(BASE_URL) ?>/instructor/manage_questions.php" class="btn btn-secondary">Manage Questions</a>
        <a href="<?= e(BASE_URL) ?>/instructor/results.php" class="btn btn-secondary">View Results</a>
    </div>
</div>

<section class="stats-grid" aria-label="Instructor Statistics">
    <div class="stat-card">
        <div class="stat-label">Total Exams</div>
        <div class="stat-value"><?= e((string) $totalExams) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Published Exams</div>
        <div class="stat-value"><?= e((string) $publishedExams) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Questions</div>
        <div class="stat-value"><?= e((string) $totalQuestions) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Student Submissions</div>
        <div class="stat-value"><?= e((string) $totalSubmissions) ?></div>
    </div>
</section>

<section class="card">
    <h2>Recent Examinations</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Date</th>
                    <th>Duration</th>
                    <th>Total Marks</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentExams)): ?>
                    <tr>
                        <td colspan="5">No examinations found yet. Click "Manage Exams" to create one.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentExams as $ex): ?>
                        <tr>
                            <td><?= e((string) $ex['title']) ?></td>
                            <td><?= e((string) $ex['exam_date']) ?></td>
                            <td><?= e((string) $ex['duration_minutes']) ?> mins</td>
                            <td><?= e((string) $ex['total_marks']) ?></td>
                            <td>
                                <?php $st = (string) $ex['status']; ?>
                                <span class="badge <?= $st === 'published' ? 'badge-success' : ($st === 'closed' ? 'badge-danger' : 'badge-info') ?>">
                                    <?= e(strtoupper($st)) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php
require_once __DIR__ . '/../includes/footer.php';