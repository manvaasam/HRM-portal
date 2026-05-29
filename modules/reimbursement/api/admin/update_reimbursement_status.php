<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';
require_once '../../../../includes/mailer.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';
$admin_remark = $_POST['admin_remark'] ?? '';

if (!$id || !in_array($status, ['approved', 'rejected'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status or ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE reimbursements SET status = ?, admin_remark = ? WHERE id = ?");
    $stmt->execute([$status, $admin_remark, $id]);

    // --- EMAIL AUTOMATION: Notify Employee ---
    $claim_stmt = $pdo->prepare("SELECT r.*, e.email, e.first_name 
                                FROM reimbursements r 
                                JOIN employees e ON r.employee_id = e.id 
                                WHERE r.id = ?");
    $claim_stmt->execute([$id]);
    $claim = $claim_stmt->fetch();

    if ($claim && !empty($claim['email'])) {
        $subject = "Reimbursement Claim Update - " . ucfirst($status);
        $body = "
            <div style='font-family: Arial, sans-serif; color: #333;'>
                <h2>Reimbursement Claim Update</h2>
                <p>Hi <b>{$claim['first_name']}</b>,</p>
                <p>Your reimbursement claim for <b>₹{$claim['amount']}</b> ({$claim['expense_type']}) has been <b>$status</b>.</p>
                " . ($admin_remark ? "<p><b>Admin Remark:</b> $admin_remark</p>" : "") . "
                <p>Please check your dashboard for more details.</p>
                <br>
                <p>Regards,<br>Finance Team</p>
            </div>";
        sendEmail($claim['email'], $subject, $body);
    }

    echo json_encode(['success' => true, 'message' => 'Reimbursement status updated successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
