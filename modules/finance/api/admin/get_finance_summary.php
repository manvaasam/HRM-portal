<?php
// modules/finance/api/admin/get_finance_summary.php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $stmt = $pdo->query("
        SELECT 
            SUM(CASE WHEN type='income' THEN amount ELSE 0 END) as total_income,
            SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) as total_expense
        FROM transactions
    ");
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    $total_income = (float)($summary['total_income'] ?? 0);
    $total_expense = (float)($summary['total_expense'] ?? 0);
    $net_profit = $total_income - $total_expense;

    echo json_encode([
        'success' => true,
        'total_income' => $total_income,
        'total_expense' => $total_expense,
        'net_profit' => $net_profit,
        'currency' => '₹'
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
