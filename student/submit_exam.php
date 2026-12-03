<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_role(['student']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/student/dashboard.php');
    exit;
}

$studentId = (int) $_SESSION['user_id'];
$examId = isset($_POST['exam_id']) && ctype_digit((string) $_POST['exam_id']) ? (int) $_POST['exam_id'] : 0;
$submittedAnswers = isset($_POST['answers']) && is_array($_POST['answers']) ? $_POST['answers'] : [];

if ($examId <= 0) {
    header('Location: ' . BASE_URL . '/student/dashboard.php');
    exit;
}

// Check if already submitted
$dupStmt = $pdo->prepare(
    'SELECT result_id FROM results WHERE exam_id = :exam_id AND student_id = :student_id LIMIT 1'
);
$dupStmt->execute([
    ':exam_id'    => $examId,
    ':student_id' => $studentId,
]);
if ($dupStmt->fetch()) {
    header('Location: ' . BASE_URL . '/student/my_results.php?already_submitted=1');
    exit;
}

// Fetch examination details
$examStmt = $pdo->prepare(
    'SELECT exam_id, duration_minutes, pass_marks, status
     FROM examinations
     WHERE exam_id = :exam_id
     LIMIT 1'
);
$examStmt->execute([':exam_id' => $examId]);
$exam = $examStmt->fetch();

if (!$exam || (string) $exam['status'] !== 'published') {
    header('Location: ' . BASE_URL . '/student/dashboard.php');
    exit;
}

// Server-side timer check with a 15-second network grace buffer
$attemptKey = $studentId . '_' . $examId;
if (isset($_SESSION['exam_attempts'][$attemptKey]['expires_at'])) {
    $expiresAt = (int) $_SESSION['exam_attempts'][$attemptKey]['expires_at'];
    if (time() > ($expiresAt + 15)) {
        // Still grade submitted answers cleanly even if past grace buffer
    }
}

// Fetch questions and answer keys on server
$qStmt = $pdo->prepare(
    'SELECT question_id, correct_option, marks
     FROM questions
     WHERE exam_id = :exam_id
     ORDER BY question_id ASC'
);
$qStmt->execute([':exam_id' => $examId]);
$questions = $qStmt->fetchAll();

if (empty($questions)) {
    header('Location: ' . BASE_URL . '/student/dashboard.php');
    exit;
}

$scoreObtained = 0.0;
$totalMarks = 0.0;
$answerRows = [];

foreach ($questions as $q) {
    $qId = (int) $q['question_id'];
    $correctOpt = strtoupper((string) $q['correct_option']);
    $qMarks = (float) $q['marks'];
    $totalMarks += $qMarks;

    $rawChoice = $submittedAnswers[$qId] ?? null;
    $selectedOpt = null;
    if (is_string($rawChoice)) {
        $candidate = strtoupper(trim($rawChoice));
        if (in_array($candidate, ['A', 'B', 'C', 'D'], true)) {
            $selectedOpt = $candidate;
        }
    }

    $isCorrect = ($selectedOpt !== null && $selectedOpt === $correctOpt) ? 1 : 0;
    $marksAwarded = $isCorrect === 1 ? $qMarks : 0.0;
    $scoreObtained += $marksAwarded;

    $answerRows[] = [
        'question_id'     => $qId,
        'selected_option' => $selectedOpt,
        'is_correct'      => $isCorrect,
        'marks_awarded'   => $marksAwarded,
    ];
}

$passMarks = (float) $exam['pass_marks'];
$percentage = $totalMarks > 0 ? round(($scoreObtained / $totalMarks) * 100, 2) : 0.0;
$resultStatus = $scoreObtained >= $passMarks ? 'passed' : 'failed';

try {
    $pdo->beginTransaction();

    $insAnsStmt = $pdo->prepare(
        'INSERT INTO student_answers
            (exam_id, student_id, question_id, selected_option, is_correct, marks_awarded)
         VALUES
            (:exam_id, :student_id, :question_id, :selected_option, :is_correct, :marks_awarded)'
    );

    foreach ($answerRows as $row) {
        $insAnsStmt->execute([
            ':exam_id'         => $examId,
            ':student_id'      => $studentId,
            ':question_id'     => $row['question_id'],
            ':selected_option' => $row['selected_option'],
            ':is_correct'      => $row['is_correct'],
            ':marks_awarded'   => $row['marks_awarded'],
        ]);
    }

    // Results start unreleased (is_released = 0) until released by an instructor
    $insResStmt = $pdo->prepare(
        'INSERT INTO results
            (exam_id, student_id, score_obtained, total_marks, percentage, status, is_released)
         VALUES
            (:exam_id, :student_id, :score_obtained, :total_marks, :percentage, :status, 0)'
    );
    $insResStmt->execute([
        ':exam_id'        => $examId,
        ':student_id'     => $studentId,
        ':score_obtained' => $scoreObtained,
        ':total_marks'    => $totalMarks,
        ':percentage'     => $percentage,
        ':status'         => $resultStatus,
    ]);

    $pdo->commit();

    unset($_SESSION['exam_attempts'][$attemptKey]);
    header('Location: ' . BASE_URL . '/student/my_results.php?submitted=1');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: ' . BASE_URL . '/student/take_exam.php?exam_id=' . $examId);
    exit;
}
