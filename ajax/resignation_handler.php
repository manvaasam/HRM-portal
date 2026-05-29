<?php
// ajax/resignation_handler.php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isEmployeeLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$emp_id = $_SESSION['emp_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = $_POST['reason'] ?? '';
    $last_working_day = $_POST['last_working_day'] ?? '';
    $feedback = trim($_POST['feedback'] ?? '');

    // Validation
    if (empty($reason) || empty($last_working_day) || empty($feedback)) {
        echo json_encode(['success' => false, 'message' => 'All fields are mandatory.']);
        exit;
    }

    if (strlen($feedback) < 20) {
        echo json_encode(['success' => false, 'message' => 'Please provide more detailed feedback (min 20 characters).']);
        exit;
    }

    try {
        // Prevent duplicate active resignation requests
        $active_check = $pdo->prepare("SELECT id FROM resignations WHERE emp_id_fk = ? AND status IN ('Pending', 'Approved')");
        $active_check->execute([$emp_id]);
        if ($active_check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'You already have an active resignation request.']);
            exit;
        }

        // Double check eligibility
        $stmt = $pdo->prepare("SELECT join_date, resignation_period_days FROM employees WHERE id = ?");
        $stmt->execute([$emp_id]);
        $emp_data = $stmt->fetch();

        if ($emp_data && $emp_data['join_date']) {
            $custom_period = (int)($emp_data['resignation_period_days'] ?? 180);
            $now = new DateTime();
            $joined = new DateTime($emp_data['join_date']);
            $interval = $now->diff($joined);
            if ($interval->days < $custom_period) {
                echo json_encode(['success' => false, 'message' => "You are not eligible to resign yet. A service period of $custom_period days is required."]);
                exit;
            }
        }


        // Insert resignation
        $insert = $pdo->prepare("INSERT INTO resignations (emp_id_fk, reason, last_working_day, feedback) VALUES (?, ?, ?, ?)");
        if ($insert->execute([$emp_id, $reason, $last_working_day, $feedback])) {
            // Notify Admins
            $admins = $pdo->query("SELECT id FROM admins")->fetchAll();
            foreach ($admins as $admin) {
                createNotification(
                    $admin['id'],
                    'Admin',
                    'New Resignation Request',
                    "An employee has submitted a resignation request.",
                    'admin/offboarding'
                );
            }
        }

        echo json_encode(['success' => true, 'message' => 'Resignation request submitted.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
