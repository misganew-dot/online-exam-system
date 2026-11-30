<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(['instructor', 'admin']);

$pageTitle = 'Manage Questions';

$userId = (int) ($_SESSION['user_id'] ?? 0);
$role = (string) ($_SESSION['role'] ?? 'instructor');
$examId = isset($_GET['exam_id']) ? (int) $_GET['exam_id'] : 0;
$editQuestionId = isset($_GET['edit_id']) ? (int) $_GET['edit_id'] : 0;

if ($role === 'admin') {
    $examsStmt = $pdo->query('SELECT exam_id, title FROM examinations ORDER BY created_at DESC');
    $exams = $examsStmt->fetchAll();
} else {
    $examsStmt = $pdo->prepare('SELECT exam_id, title FROM examinations WHERE instructor_id = :uid ORDER BY created_at DESC');
    $examsStmt->execute([':uid' => $userId]);
    $exams = $examsStmt->fetchAll();
}

if ($examId <= 0 && !empty($exams)) {
    $examId = (int) $exams[0]['exam_id'];
}

$selectedExam = null;
foreach ($exams as $ex) {
    if ((int) $ex['exam_id'] === $examId) {
        $selectedExam = $ex;
        break;
    }
}

$errors = [];
$success = '';

// Helper to recalculate total_marks on examinations
$recalcExamMarks = static function (PDO $pdo, int $eid): void {
    $sumStmt = $pdo->prepare('SELECT COALESCE(SUM(marks), 0) FROM questions WHERE exam_id = :eid');
    $sumStmt->execute([':eid' => $eid]);
    $total = (float) $sumStmt->fetchColumn();

    $upd = $pdo->prepare('UPDATE examinations SET total_marks = :total WHERE exam_id = :eid');
    $upd->execute([':total' => $total, ':eid' => $eid]);
};

// Handle Delete Question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete' && $selectedExam) {
    $qid = (int) ($_POST['question_id'] ?? 0);
    if ($qid > 0) {
        $del = $pdo->prepare('DELETE FROM questions WHERE question_id = :qid AND exam_id = :eid');
        $del->execute([':qid' => $qid, ':eid' => $examId]);
        $recalcExamMarks($pdo, $examId);
        $success = 'Question deleted successfully.';
    }
}

// Handle Add or Update Question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['add', 'update'], true) && $selectedExam) {
    $action = (string) $_POST['action'];
    $qid = (int) ($_POST['question_id'] ?? 0);
    $questionText = trim((string) ($_POST['question_text'] ?? ''));
    $optionA = trim((string) ($_POST['option_a'] ?? ''));
    $optionB = trim((string) ($_POST['option_b'] ?? ''));
    $optionC = trim((string) ($_POST['option_c'] ?? ''));
    $optionD = trim((string) ($_POST['option_d'] ?? ''));
    $correctOption = strtoupper(trim((string) ($_POST['correct_option'] ?? '')));
    $marks = (float) ($_POST['marks'] ?? 1);

    if ($questionText === '') {
        $errors[] = 'Question text is required.';
    }
    if ($optionA === '' || $optionB === '' || $optionC === '' || $optionD === '') {
        $errors[] = 'All four options (A, B, C, D) are required.';
    }
    if (!in_array($correctOption, ['A', 'B', 'C', 'D'], true)) {
        $errors[] = 'Please select a valid correct answer (A, B, C, or D).';
    }
    if ($marks <= 0) {
        $errors[] = 'Marks must be greater than 0.';
    }

    if (empty($errors)) {
        if ($action === 'update' && $qid > 0) {
            $upd = $pdo->prepare(
                'UPDATE questions
                 SET question_text = :qtext, option_a = :oa, option_b = :ob, option_c = :oc, option_d = :od,
                     correct_option = :correct, marks = :marks
                 WHERE question_id = :qid AND exam_id = :eid'
            );
            $upd->execute([
                ':qtext'   => $questionText,
                ':oa'      => $optionA,
                ':ob'      => $optionB,
                ':oc'      => $optionC,
                ':od'      => $optionD,
                ':correct' => $correctOption,
                ':marks'   => $marks,
                ':qid'     => $qid,
                ':eid'     => $examId,
            ]);
            $recalcExamMarks($pdo, $examId);
            $success = 'Question updated successfully.';
            $editQuestionId = 0;
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option, marks)
                 VALUES (:eid, :qtext, :oa, :ob, :oc, :od, :correct, :marks)'
            );
            $ins->execute([
                ':eid'     => $examId,
                ':qtext'   => $questionText,
                ':oa'      => $optionA,
                ':ob'      => $optionB,
                ':oc'      => $optionC,
                ':od'      => $optionD,
                ':correct' => $correctOption,
                ':marks'   => $marks,
            ]);
            $recalcExamMarks($pdo, $examId);
            $success = 'Question added successfully.';
        }
    }
}

$questions = [];
$editingQuestion = null;

if ($selectedExam) {
    $qStmt = $pdo->prepare('SELECT * FROM questions WHERE exam_id = :eid ORDER BY question_id ASC');
    $qStmt->execute([':eid' => $examId]);
    $questions = $qStmt->fetchAll();

    if ($editQuestionId > 0) {
        foreach ($questions as $q) {
            if ((int) $q['question_id'] === $editQuestionId) {
                $editingQuestion = $q;
                break;
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Manage Questions</h1>
        <p>Add, edit, or remove multiple-choice questions for your examinations.</p>
    </div>
    <div class="form-actions">
        <a href="<?= e(BASE_URL) ?>/instructor/manage_exams.php" class="btn btn-secondary">Back to Exams</a>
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

<section class="card">
    <h2>Select Examination</h2>
    <?php if (empty($exams)): ?>
        <p>No examinations found. Please <a href="<?= e(BASE_URL) ?>/instructor/manage_exams.php">create an examination</a> first.</p>
    <?php else: ?>
        <form method="GET" action="" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <select name="exam_id" onchange="this.form.submit()">
                <?php foreach ($exams as $ex): ?>
                    <?php $eid = (int) $ex['exam_id']; ?>
                    <option value="<?= $eid ?>" <?= $eid === $examId ? 'selected' : '' ?>>
                        <?= e((string) $ex['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    <?php endif; ?>
</section>

<?php if ($selectedExam): ?>
<section class="card">
    <h2><?= $editingQuestion ? 'Edit Question #' . (int) $editingQuestion['question_id'] : 'Add New Question' ?></h2>
    <form method="POST" action="?exam_id=<?= $examId ?>">
        <input type="hidden" name="action" value="<?= $editingQuestion ? 'update' : 'add' ?>">
        <?php if ($editingQuestion): ?>
            <input type="hidden" name="question_id" value="<?= (int) $editingQuestion['question_id'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="question_text">Question Text</label>
            <textarea id="question_text" name="question_text" rows="3" required><?= e((string) ($editingQuestion['question_text'] ?? '')) ?></textarea>
        </div>

        <div class="grid-2" style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
            <div class="form-group">
                <label for="option_a">Option A</label>
                <input type="text" id="option_a" name="option_a" value="<?= e((string) ($editingQuestion['option_a'] ?? '')) ?>" required>
            </div>
            <div class="form-group">
                <label for="option_b">Option B</label>
                <input type="text" id="option_b" name="option_b" value="<?= e((string) ($editingQuestion['option_b'] ?? '')) ?>" required>
            </div>
            <div class="form-group">
                <label for="option_c">Option C</label>
                <input type="text" id="option_c" name="option_c" value="<?= e((string) ($editingQuestion['option_c'] ?? '')) ?>" required>
            </div>
            <div class="form-group">
                <label for="option_d">Option D</label>
                <input type="text" id="option_d" name="option_d" value="<?= e((string) ($editingQuestion['option_d'] ?? '')) ?>" required>
            </div>
        </div>

        <div class="grid-2" style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
            <div class="form-group">
                <label for="correct_option">Correct Answer</label>
                <?php $currCorrect = strtoupper((string) ($editingQuestion['correct_option'] ?? 'A')); ?>
                <select id="correct_option" name="correct_option" required>
                    <option value="A" <?= $currCorrect === 'A' ? 'selected' : '' ?>>Option A</option>
                    <option value="B" <?= $currCorrect === 'B' ? 'selected' : '' ?>>Option B</option>
                    <option value="C" <?= $currCorrect === 'C' ? 'selected' : '' ?>>Option C</option>
                    <option value="D" <?= $currCorrect === 'D' ? 'selected' : '' ?>>Option D</option>
                </select>
            </div>
            <div class="form-group">
                <label for="marks">Marks</label>
                <input type="number" id="marks" name="marks" step="0.5" min="0.5" value="<?= e((string) ($editingQuestion['marks'] ?? '1')) ?>" required>
            </div>
        </div>

        <div class="form-actions" style="display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary">
                <?= $editingQuestion ? 'Update Question' : 'Add Question' ?>
            </button>
            <?php if ($editingQuestion): ?>
                <a href="?exam_id=<?= $examId ?>" class="btn btn-secondary">Cancel Edit</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <h2>Existing Questions (<?= count($questions) ?>)</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Question &amp; Options</th>
                    <th>Correct</th>
                    <th>Marks</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($questions)): ?>
                    <tr><td colspan="5">No questions added yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($questions as $idx => $q): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <strong><?= e((string) $q['question_text']) ?></strong><br>
                                <small>
                                    A) <?= e((string) $q['option_a']) ?> |
                                    B) <?= e((string) $q['option_b']) ?> |
                                    C) <?= e((string) $q['option_c']) ?> |
                                    D) <?= e((string) $q['option_d']) ?>
                                </small>
                            </td>
                            <td><span class="badge badge-success"><?= e((string) $q['correct_option']) ?></span></td>
                            <td><?= e((string) $q['marks']) ?></td>
                            <td style="white-space:nowrap;">
                                <a href="?exam_id=<?= $examId ?>&amp;edit_id=<?= (int) $q['question_id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                                <form method="POST" action="?exam_id=<?= $examId ?>" style="display:inline;" onsubmit="return confirm('Delete this question?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="question_id" value="<?= (int) $q['question_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<?php
require_once __DIR__ . '/../includes/footer.php';