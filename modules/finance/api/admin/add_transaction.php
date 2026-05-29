<?php
// modules/finance/api/admin/add_transaction.php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$type = $_POST['type'] ?? '';
$category = $_POST['category'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);
$description = trim($_POST['description'] ?? '');
$transaction_date = $_POST['transaction_date'] ?? date('Y-m-d');

// Validation
if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid amount']);
    exit;
}

if (!in_array($type, ['income', 'expense'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid transaction type']);
    exit;
}

$allowed_categories = [
    'income' => ['client_payment', 'product_sale'],
    'expense' => ['salary', 'reimbursement', 'product_cost', 'subscription']
];

if (!in_array($category, $allowed_categories[$type])) {
    echo json_encode(['success' => false, 'message' => 'Invalid category for ' . $type]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO transactions (type, category, amount, description, transaction_date, created_by)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $type, 
        $category, 
        $amount, 
        $description, 
        $transaction_date, 
        $_SESSION['admin_id']
    ]);

    echo json_encode(['success' => true, 'message' => 'Transaction added successfully!']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
