<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(['student']);

$studentId = (int) ($_SESSION['user_id'] ?? 0);
$examId = isset($_GET['exam_id']) ? (int) $_GET['exam_id'] : 0;

if ($examId <= 0) {
    header('Location: ' . BASE_URL . '/student/dashboard.php');
    exit;
}

// Check if student already submitted this exam
$checkStmt = $pdo->prepare('SELECT result_id FROM results WHERE exam_id = :eid AND student_id = :sid LIMIT 1');
$checkStmt->execute([':eid' => $examId, ':sid' => $studentId]);
if ($checkStmt->fetch()) {
    header('Location: ' . BASE_URL . '/student/my_results.php');
    exit;
}

// Fetch examination details
$examStmt = $pdo->prepare('SELECT * FROM examinations WHERE exam_id = :eid LIMIT 1');
$examStmt->execute([':eid' => $examId]);
$exam = $examStmt->fetch();

if (!$exam) {
    header('Location: ' . BASE_URL . '/student/dashboard.php');
    exit;
}

// Fetch questions for this examination
$qStmt = $pdo->prepare('SELECT * FROM questions WHERE exam_id = :eid ORDER BY question_id ASC');
$qStmt->execute([':eid' => $examId]);
$questions = $qStmt->fetchAll();

if (empty($questions)) {
    header('Location: ' . BASE_URL . '/student/dashboard.php');
    exit;
}

$pageTitle = 'Take Examination - ' . (string) $exam['title'];
$durationMinutes = (int) ($exam['duration_minutes'] ?? $exam['duration'] ?? 30);
$durationSeconds = max(60, $durationMinutes * 60);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><?= e((string) $exam['title']) ?></h1>
        <p>Total Questions: <?= count($questions) ?> | Total Marks: <?= e((string) ($exam['total_marks'] ?? 0)) ?> | Duration: <?= $durationMinutes ?> mins</p>
        <p style="color:#b45309; font-weight:bold;">Do not close or leave this page until you click "Submit Examination".</p>
    </div>
    <div class="form-actions">
        <div class="card" style="padding:10px 16px; margin:0; font-weight:bold;">
            Time Remaining: <span id="exam-timer" data-seconds="<?= $durationSeconds ?>"><?= sprintf('%02d:00', $durationMinutes) ?></span>
        </div>
    </div>
</div>

<form id="exam-form" method="POST" action="<?= e(BASE_URL) ?>/student/submit_exam.php">
    <input type="hidden" name="exam_id" value="<?= $examId ?>">

    <?php foreach ($questions as $index => $q): ?>
        <?php $qid = (int) $q['question_id']; ?>
        <section class="card">
            <h3>Question <?= $index + 1 ?> (<?= e((string) $q['marks']) ?> Marks)</h3>
            <p style="margin-bottom:12px;"><strong><?= e((string) $q['question_text']) ?></strong></p>

            <?php
            $options = [
                'A' => (string) $q['option_a'],
                'B' => (string) $q['option_b'],
                'C' => (string) $q['option_c'],
                'D' => (string) $q['option_d'],
            ];
            ?>
            <?php foreach ($options as $optKey => $optText): ?>
                <label style="display:block; margin-bottom:8px; cursor:pointer;">
                    <input type="radio" name="answers[<?= $qid ?>]" value="<?= e($optKey) ?>">
                    <strong><?= e($optKey) ?>.</strong> <?= e($optText) ?>
                </label>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>

    <div class="form-actions" style="margin-top:20px; margin-bottom:30px;">
        <button type="submit" id="submit-exam-btn" class="btn btn-primary" onclick="return confirm('Are you sure you want to submit your examination?');">
            Submit Examination
        </button>
    </div>
</form>

<script>
(function () {
    const timerEl = document.getElementById('exam-timer');
    const formEl = document.getElementById('exam-form');
    if (!timerEl || !formEl) return;

    let isSubmitting = false;
    let remaining = parseInt(timerEl.getAttribute('data-seconds') || '0', 10);

    function formatTime(sec) {
        const mins = Math.floor(sec / 60);
        const secs = sec % 60;
        return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
    }

    timerEl.textContent = formatTime(remaining);

    // Warn student if they try to close tab, refresh, or navigate away before submitting
    window.addEventListener('beforeunload', function (e) {
        if (isSubmitting) return;
        e.preventDefault();
        e.returnValue = '';
    });

    // Allow clean submission without blocking
    formEl.addEventListener('submit', function () {
        isSubmitting = true;
    });

    const interval = setInterval(function () {
        remaining -= 1;
        if (remaining <= 0) {
            clearInterval(interval);
            timerEl.textContent = '00:00';
            isSubmitting = true;
            formEl.submit();
            return;
        }
        timerEl.textContent = formatTime(remaining);
    }, 1000);
})();
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';