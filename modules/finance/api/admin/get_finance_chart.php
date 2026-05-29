<?php
// modules/finance/api/admin/get_finance_chart.php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$filter = $_GET['filter'] ?? '7days';

try {
    $labels = [];
    $income_data = [];
    $expense_data = [];
    $profit_data = [];
    $groupBy = "transaction_date";
    $interval = "7 DAY";
    $dateFormat = "%d %b";

    $where = "transaction_date >= DATE_SUB(CURDATE(), INTERVAL $interval)";
    $orderBy = "raw_date ASC";

    switch($filter) {
        case 'today':
            $where = "transaction_date = CURDATE()";
            $groupBy = "HOUR(created_at)";
            $dateFormat = "%H:00";
            break;
        case '7days':
            $interval = "7 DAY";
            break;
        case '30days':
            $interval = "30 DAY";
            break;
        case 'year':
            $interval = "1 YEAR";
            $groupBy = "DATE_FORMAT(transaction_date, '%Y-%m')";
            $dateFormat = "%b %Y";
            break;
    }

    $query = "
        SELECT 
            transaction_date as raw_date,
            DATE_FORMAT(transaction_date, '$dateFormat') as label,
            SUM(CASE WHEN type='income' THEN amount ELSE 0 END) as income,
            SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) as expense
        FROM transactions
        WHERE $where
        GROUP BY " . ($filter == 'year' ? "label" : ($filter == 'today' ? "HOUR(created_at)" : "transaction_date")) . "
        ORDER BY " . ($filter == 'today' ? "HOUR(created_at)" : "raw_date") . " ASC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($results as $row) {
        $labels[] = $row['label'];
        $income_data[] = (float)$row['income'];
        $expense_data[] = (float)$row['expense'];
        $profit_data[] = (float)$row['income'] - (float)$row['expense'];
    }

    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'datasets' => [
            [
                'label' => 'Income',
                'data' => $income_data,
                'type' => 'bar'
            ],
            [
                'label' => 'Expense',
                'data' => $expense_data,
                'type' => 'bar'
            ],
            [
                'label' => 'Net Profit',
                'data' => $profit_data,
                'type' => 'line',
                'borderColor' => '#1e293b',
                'borderWidth' => 3,
                'tension' => 0.4,
                'fill' => false,
                'pointRadius' => 4
            ]
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
