<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
require_once '../../../includes/mailer.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$employee_id = $_SESSION['emp_id'] ?? $_SESSION['admin_id'];
$amount = $_POST['amount'] ?? 0;
$expense_type = $_POST['expense_type'] ?? '';
$expense_date = $_POST['expense_date'] ?? '';
$description = $_POST['description'] ?? '';

if (!$amount || !$expense_type || !$expense_date) {
    echo json_encode(['success' => false, 'message' => 'Please fill all required fields']);
    exit;
}

$bill_file_name = null;
if (isset($_FILES['bill_file']) && $_FILES['bill_file']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['bill_file'];
    $allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
    $max_size = 5 * 1024 * 1024; // 5MB

    if (!in_array($file['type'], $allowed_types)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and PDF allowed.']);
        exit;
    }

    if ($file['size'] > $max_size) {
        echo json_encode(['success' => false, 'message' => 'File size too large. Max 5MB.']);
        exit;
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $bill_file_name = time() . '_' . uniqid() . '.' . $ext;
    $upload_path = '../../../uploads/reimbursements/' . $bill_file_name;

    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
        exit;
    }
}

try {
    $stmt = $pdo->prepare("INSERT INTO reimbursements (employee_id, amount, expense_type, expense_date, description, bill_file, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->execute([$employee_id, $amount, $expense_type, $expense_date, $description, $bill_file_name]);

    // --- EMAIL AUTOMATION: Notify Admins ---
    $emp_stmt = $pdo->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
    $emp_stmt->execute([$employee_id]);
    $emp = $emp_stmt->fetch();
    $full_name = $emp ? ($emp['first_name'] . ' ' . $emp['last_name']) : 'Unknown Employee';

    // --- NOTIFICATION AUTOMATION: Notify Admins ---
    $admins = $pdo->query("SELECT id FROM admins")->fetchAll();
    foreach ($admins as $admin) {
        createNotification(
            $admin['id'],
            'Admin',
            'New Reimbursement Claim',
            "$full_name submitted a reimbursement claim of ₹$amount for $expense_type.",
            'modules/reimbursement/admin/index'
        );
    }

    $admin_emails = $pdo->query("SELECT email FROM admins WHERE email IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($admin_emails as $admin_email) {
        $subject = "New Reimbursement Claim - $full_name";
        $body = "
            <div style='font-family: Arial, sans-serif; color: #333;'>
                <h2>New Reimbursement Request Received</h2>
                <p>Hi Admin,</p>
                <p><b>$full_name</b> has submitted a new reimbursement claim.</p>
                <p><b>Amount:</b> ₹$amount</p>
                <p><b>Expense Type:</b> $expense_type</p>
                <p><b>Date:</b> $expense_date</p>
                <p><b>Description:</b> $description</p>
                <p>Please review it in the Finance section of the portal.</p>
            </div>";
        sendEmail($admin_email, $subject, $body);
    }

    echo json_encode(['success' => true, 'message' => 'Reimbursement claim submitted successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
