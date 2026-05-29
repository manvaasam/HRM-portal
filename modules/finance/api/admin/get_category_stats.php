<?php
// modules/finance/api/admin/get_category_stats.php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    // Expense breakdown by category
    $stmt = $pdo->query("
        SELECT category, SUM(amount) as total 
        FROM transactions 
        WHERE type = 'expense'
        GROUP BY category
    ");
    $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'expense_categories' => $expenses
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
