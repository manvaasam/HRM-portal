<?php
// modules/finance/api/admin/get_recent_transactions.php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $type = $_GET['type'] ?? 'all';
    $search = $_GET['search'] ?? '';
    $start_date = $_GET['start_date'] ?? '';
    $end_date = $_GET['end_date'] ?? '';
    $page = intval($_GET['page'] ?? 1);
    $limit = 10;
    $offset = ($page - 1) * $limit;

    $whereClauses = [];
    $params = [];

    if ($type !== 'all') {
        $whereClauses[] = "type = ?";
        $params[] = $type;
    }

    if (!empty($search)) {
        $whereClauses[] = "(category LIKE ? OR description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if (!empty($start_date)) {
        $whereClauses[] = "transaction_date >= ?";
        $params[] = $start_date;
    }

    if (!empty($end_date)) {
        $whereClauses[] = "transaction_date <= ?";
        $params[] = $end_date;
    }

    $whereSql = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

    // Get Total Count for Pagination
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM transactions $whereSql");
    $countStmt->execute($params);
    $totalTransactions = $countStmt->fetchColumn();
    $totalPages = ceil($totalTransactions / $limit);

    $stmt = $pdo->prepare("
        SELECT id, type, category, amount, description, transaction_date 
        FROM transactions 
        $whereSql
        ORDER BY transaction_date DESC, id DESC 
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute($params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'transactions' => $transactions,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_items' => $totalTransactions
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
