<?php
// Bug 1 Fix: Real server-side assessment validation
// Replaced the old "simulate check" JS-only logic with proper server-side answer checking.
// Pass threshold = 70%. Module only marked complete if employee passes.
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireEmployee();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$training_id = (int)($_POST['training_id'] ?? 0);
$module_id   = (int)($_POST['module_id'] ?? 0);
$employee_id = $_SESSION['emp_id'] ?? 0;
$answers     = $_POST['answers'] ?? []; // Array: [question_id => selected_option]

if (!$training_id || !$module_id || !$employee_id) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters.']);
    exit();
}

if (empty($answers) || !is_array($answers)) {
    echo json_encode(['success' => false, 'message' => 'No answers submitted. Please answer all questions.']);
    exit();
}

try {
    // Fetch all questions for this module
    $stmt = $pdo->prepare("SELECT id, correct_option FROM training_questions WHERE module_id = ?");
    $stmt->execute([$module_id]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($questions)) {
        // No questions in this assessment — allow pass through (should not happen after Bug 8 fix)
        echo json_encode(['success' => true, 'passed' => true, 'score' => 100, 'message' => 'Assessment passed (no questions configured).']);
        exit();
    }

    $total      = count($questions);
    $correct    = 0;
    $wrong_ids  = [];

    foreach ($questions as $q) {
        $qid = (int)$q['id'];
        $submitted_answer = strtoupper(trim($answers[$qid] ?? ''));
        $correct_answer   = strtoupper(trim($q['correct_option']));

        if ($submitted_answer === $correct_answer) {
            $correct++;
        } else {
            $wrong_ids[] = $qid;
        }
    }

    // Calculate score
    $score    = round(($correct / $total) * 100);
    $pass_threshold = 70; // 70% required to pass
    $passed   = ($score >= $pass_threshold);

    if ($passed) {
        // Mark the module as completed in training_progress
        $stmt = $pdo->prepare("SELECT id FROM training_progress WHERE training_id = ? AND employee_id = ? AND module_id = ?");
        $stmt->execute([$training_id, $employee_id, $module_id]);
        $exists = $stmt->fetch();

        if ($exists) {
            $stmt = $pdo->prepare("UPDATE training_progress SET status = 'completed', score = ?, completed_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$score, $exists['id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO training_progress (training_id, employee_id, module_id, status, score, completed_at) VALUES (?, ?, ?, 'completed', ?, CURRENT_TIMESTAMP)");
            $stmt->execute([$training_id, $employee_id, $module_id, $score]);
        }

        // Check if all modules are now completed — if so, mark overall training done
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM training_modules WHERE training_id = ?");
        $stmt->execute([$training_id]);
        $total_modules = $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM training_progress WHERE training_id = ? AND employee_id = ? AND module_id > 0 AND status = 'completed'");
        $stmt->execute([$training_id, $employee_id]);
        $completed_modules = $stmt->fetchColumn();

        if ($total_modules > 0 && $total_modules == $completed_modules) {
            $stmt = $pdo->prepare("UPDATE training_progress SET status = 'completed', completed_at = COALESCE(completed_at, CURRENT_TIMESTAMP) WHERE training_id = ? AND employee_id = ? AND (module_id IS NULL OR module_id = 0)");
            $stmt->execute([$training_id, $employee_id]);
        }

        echo json_encode([
            'success'  => true,
            'passed'   => true,
            'score'    => $score,
            'correct'  => $correct,
            'total'    => $total,
            'message'  => "Great job! You scored {$score}% ({$correct}/{$total} correct). Assessment passed!"
        ]);

    } else {
        // Failed — do NOT mark module as completed
        echo json_encode([
            'success'   => true,
            'passed'    => false,
            'score'     => $score,
            'correct'   => $correct,
            'total'     => $total,
            'wrong_ids' => $wrong_ids,
            'message'   => "You scored {$score}% ({$correct}/{$total} correct). You need {$pass_threshold}% to pass. Please try again."
        ]);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
