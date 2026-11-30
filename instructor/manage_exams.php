<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(['instructor', 'admin']);

$pageTitle = 'Manage Examinations';

$userId = (int) ($_SESSION['user_id'] ?? 0);
$role = (string) ($_SESSION['role'] ?? 'instructor');
$editExamId = isset($_GET['edit_id']) ? (int) $_GET['edit_id'] : 0;

$errors = [];
$success = '';

// Handle Delete Examination
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $delId = (int) ($_POST['exam_id'] ?? 0);
    if ($delId > 0) {
        if ($role === 'admin') {
            $delStmt = $pdo->prepare('DELETE FROM examinations WHERE exam_id = :eid');
            $delStmt->execute([':eid' => $delId]);
        } else {
            $delStmt = $pdo->prepare('DELETE FROM examinations WHERE exam_id = :eid AND instructor_id = :uid');
            $delStmt->execute([':eid' => $delId, ':uid' => $userId]);
        }
        $success = 'Examination deleted successfully.';
        if ($editExamId === $delId) {
            $editExamId = 0;
        }
    }
}

// Handle Create or Update Examination
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['create', 'update'], true)) {
    $action = (string) $_POST['action'];
    $targetExamId = (int) ($_POST['exam_id'] ?? 0);
    $title = trim((string) ($_POST['title'] ?? ''));
    $durationMinutes = (int) ($_POST['duration_minutes'] ?? 30);
    $passMarks = (float) ($_POST['pass_marks'] ?? 0);
    $status = strtolower(trim((string) ($_POST['status'] ?? 'draft')));

    if ($title === '') {
        $errors[] = 'Examination title is required.';
    }
    if ($durationMinutes <= 0) {
        $errors[] = 'Duration must be greater than 0 minutes.';
    }
    if ($passMarks < 0) {
        $errors[] = 'Pass marks cannot be negative.';
    }
    if (!in_array($status, ['draft', 'published'], true)) {
        $status = 'draft';
    }

    if (empty($errors)) {
        if ($action === 'update' && $targetExamId > 0) {
            // Preserve existing total_marks unless none exists
            $currStmt = $pdo->prepare('SELECT total_marks FROM examinations WHERE exam_id = :eid LIMIT 1');
            $currStmt->execute([':eid' => $targetExamId]);
            $currExam = $currStmt->fetch();
            $existingTotal = (float) ($currExam['total_marks'] ?? 0);

            if ($role === 'admin') {
                $updStmt = $pdo->prepare(
                    'UPDATE examinations
                     SET title = :title, duration_minutes = :duration, pass_marks = :pass_marks,
                         total_marks = :total_marks, status = :status
                     WHERE exam_id = :eid'
                );
                $updStmt->execute([
                    ':title'       => $title,
                    ':duration'    => $durationMinutes,
                    ':pass_marks'  => $passMarks,
                    ':total_marks' => $existingTotal,
                    ':status'      => $status,
                    ':eid'         => $targetExamId,
                ]);
            } else {
                $updStmt = $pdo->prepare(
                    'UPDATE examinations
                     SET title = :title, duration_minutes = :duration, pass_marks = :pass_marks,
                         total_marks = :total_marks, status = :status
                     WHERE exam_id = :eid AND instructor_id = :uid'
                );
                $updStmt->execute([
                    ':title'       => $title,
                    ':duration'    => $durationMinutes,
                    ':pass_marks'  => $passMarks,
                    ':total_marks' => $existingTotal,
                    ':status'      => $status,
                    ':eid'         => $targetExamId,
                    ':uid'         => $userId,
                ]);
            }

            $success = 'Examination updated successfully.';
            $editExamId = 0;
        } else {
            $insStmt = $pdo->prepare(
                'INSERT INTO examinations (instructor_id, title, duration_minutes, total_marks, pass_marks, status, created_at)
                 VALUES (:uid, :title, :duration, 0, :pass_marks, :status, NOW())'
            );
            $insStmt->execute([
                ':uid'        => $userId,
                ':title'      => $title,
                ':duration'   => $durationMinutes,
                ':pass_marks' => $passMarks,
                ':status'     => $status,
            ]);
            $success = 'Examination created successfully.';
        }
    }
}

// Fetch examinations list
if ($role === 'admin') {
    $examsStmt = $pdo->query(
        'SELECT e.*, u.full_name AS instructor_name,
                (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.exam_id) AS question_count
         FROM examinations e
         LEFT JOIN users u ON u.user_id = e.instructor_id
         ORDER BY e.exam_id DESC'
    );
    $exams = $examsStmt->fetchAll();
} else {
    $examsStmt = $pdo->prepare(
        'SELECT e.*, u.full_name AS instructor_name,
                (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.exam_id) AS question_count
         FROM examinations e
         LEFT JOIN users u ON u.user_id = e.instructor_id
         WHERE e.instructor_id = :uid
         ORDER BY e.exam_id DESC'
    );
    $examsStmt->execute([':uid' => $userId]);
    $exams = $examsStmt->fetchAll();
}

$editingExam = null;
if ($editExamId > 0) {
    foreach ($exams as $ex) {
        if ((int) $ex['exam_id'] === $editExamId) {
            $editingExam = $ex;
            break;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Manage Examinations</h1>
        <p>Create, edit, publish, or manage your examinations and questions.</p>
    </div>
    <div class="form-actions">
        <a href="<?= e(BASE_URL) ?>/instructor/manage_questions.php" class="btn btn-secondary">Manage Questions</a>
        <a href="<?= e(BASE_URL) ?>/instructor/dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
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
    <h2><?= $editingExam ? 'Edit Examination #' . (int) $editingExam['exam_id'] : 'Create New Examination' ?></h2>
    <form method="POST" action="<?= e(BASE_URL) ?>/instructor/manage_exams.php">
        <input type="hidden" name="action" value="<?= $editingExam ? 'update' : 'create' ?>">
        <?php if ($editingExam): ?>
            <input type="hidden" name="exam_id" value="<?= (int) $editingExam['exam_id'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="title">Examination Title</label>
            <input type="text" id="title" name="title" value="<?= e((string) ($editingExam['title'] ?? '')) ?>" required>
        </div>

        <div class="grid-3" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:15px;">
            <div class="form-group">
                <label for="duration_minutes">Duration (Minutes)</label>
                <input type="number" id="duration_minutes" name="duration_minutes" min="1" value="<?= e((string) ($editingExam['duration_minutes'] ?? $editingExam['duration'] ?? '30')) ?>" required>
            </div>

            <div class="form-group">
                <label for="pass_marks">Pass Marks</label>
                <input type="number" id="pass_marks" name="pass_marks" step="0.5" min="0" value="<?= e((string) ($editingExam['pass_marks'] ?? '5')) ?>" required>
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <?php $currStatus = strtolower((string) ($editingExam['status'] ?? 'draft')); ?>
                <select id="status" name="status" required>
                    <option value="draft" <?= $currStatus === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="published" <?= $currStatus === 'published' ? 'selected' : '' ?>>Published</option>
                </select>
            </div>
        </div>

        <div class="form-actions" style="display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary">
                <?= $editingExam ? 'Update Examination' : 'Create Examination' ?>
            </button>
            <?php if ($editingExam): ?>
                <a href="<?= e(BASE_URL) ?>/instructor/manage_exams.php" class="btn btn-secondary">Cancel Edit</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <h2>Examinations (<?= count($exams) ?>)</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Questions</th>
                    <th>Duration</th>
                    <th>Total Marks</th>
                    <th>Pass Marks</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($exams)): ?>
                    <tr>
                        <td colspan="7">No examinations created yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($exams as $ex): ?>
                        <?php
                        $eid = (int) $ex['exam_id'];
                        $st = strtolower((string) ($ex['status'] ?? 'draft'));
                        $isPublished = $st === 'published';
                        ?>
                        <tr>
                            <td><strong><?= e((string) $ex['title']) ?></strong></td>
                            <td><?= (int) ($ex['question_count'] ?? 0) ?></td>
                            <td><?= (int) ($ex['duration_minutes'] ?? $ex['duration'] ?? 30) ?> mins</td>
                            <td><?= e((string) ($ex['total_marks'] ?? 0)) ?></td>
                            <td><?= e((string) ($ex['pass_marks'] ?? 0)) ?></td>
                            <td>
                                <span class="badge <?= $isPublished ? 'badge-success' : 'badge-secondary' ?>">
                                    <?= e(strtoupper($st)) ?>
                                </span>
                            </td>
                            <td style="white-space:nowrap;">
                                <a href="<?= e(BASE_URL) ?>/instructor/manage_questions.php?exam_id=<?= $eid ?>" class="btn btn-secondary btn-sm">Questions</a>
                                <a href="<?= e(BASE_URL) ?>/instructor/manage_exams.php?edit_id=<?= $eid ?>" class="btn btn-primary btn-sm">Edit</a>
                                <form method="POST" action="<?= e(BASE_URL) ?>/instructor/manage_exams.php" style="display:inline;" onsubmit="return confirm('Delete this examination and all its questions?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="exam_id" value="<?= $eid ?>">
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

<?php
require_once __DIR__ . '/../includes/footer.php';