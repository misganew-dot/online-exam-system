<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(['student']);

$pageTitle = 'Student Dashboard';
$studentId = (int) ($_SESSION['user_id'] ?? 0);

// Fetch published examinations and question counts
$examsStmt = $pdo->query(
    "SELECT e.*,
            (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.exam_id) AS question_count
     FROM examinations e
     WHERE LOWER(COALESCE(e.status, 'published')) IN ('published', 'active', 'open')
     ORDER BY e.exam_id DESC"
);
$exams = $examsStmt->fetchAll();

// Fetch exams already taken by this student
$takenStmt = $pdo->prepare('SELECT * FROM results WHERE student_id = :sid');
$takenStmt->execute([':sid' => $studentId]);
$takenRows = $takenStmt->fetchAll();

$takenByExam = [];
foreach ($takenRows as $tr) {
    $eid = (int) ($tr['exam_id'] ?? 0);
    if ($eid > 0) {
        $takenByExam[$eid] = $tr;
    }
}

$totalAvailable = count($exams);
$totalCompleted = count($takenByExam);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Student Dashboard</h1>
        <p>Welcome, <?= e((string) ($_SESSION['full_name'] ?? 'Student')) ?>! View available examinations and check your results.</p>
    </div>
    <div class="form-actions">
        <a href="<?= e(BASE_URL) ?>/student/my_results.php" class="btn btn-secondary">My Results (<?= $totalCompleted ?>)</a>
    </div>
</div>

<section class="stats-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:15px; margin-bottom:20px;">
    <div class="card">
        <h3>Available Exams</h3>
        <p style="font-size:1.6rem; font-weight:bold; margin:8px 0 0;"><?= $totalAvailable ?></p>
    </div>
    <div class="card">
        <h3>Completed Exams</h3>
        <p style="font-size:1.6rem; font-weight:bold; margin:8px 0 0;"><?= $totalCompleted ?></p>
    </div>
</section>

<section class="card">
    <h2>Available Examinations</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Examination</th>
                    <th>Questions</th>
                    <th>Duration</th>
                    <th>Total Marks</th>
                    <th>Pass Marks</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($exams)): ?>
                    <tr>
                        <td colspan="6">No published examinations available at the moment.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($exams as $exam): ?>
                        <?php
                        $eid = (int) $exam['exam_id'];
                        $qCount = (int) ($exam['question_count'] ?? 0);
                        $duration = (int) ($exam['duration_minutes'] ?? $exam['duration'] ?? 30);
                        $totalMarks = (float) ($exam['total_marks'] ?? 0);
                        $passMarks = (float) ($exam['pass_marks'] ?? 0);
                        $alreadyTaken = isset($takenByExam[$eid]);
                        ?>
                        <tr>
                            <td><strong><?= e((string) $exam['title']) ?></strong></td>
                            <td><?= $qCount ?></td>
                            <td><?= $duration ?> mins</td>
                            <td><?= e((string) $totalMarks) ?></td>
                            <td><?= e((string) $passMarks) ?></td>
                            <td>
                                <?php if ($alreadyTaken): ?>
                                    <span class="badge badge-success">Completed</span>
                                    <a href="<?= e(BASE_URL) ?>/student/my_results.php" class="btn btn-secondary btn-sm">View Result</a>
                                <?php elseif ($qCount <= 0): ?>
                                    <span class="badge badge-secondary">No Questions</span>
                                <?php else: ?>
                                    <a href="<?= e(BASE_URL) ?>/student/take_exam.php?exam_id=<?= $eid ?>" class="btn btn-primary btn-sm">Start Exam</a>
                                <?php endif; ?>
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