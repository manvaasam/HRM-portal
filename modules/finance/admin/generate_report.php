<?php
// modules/finance/admin/generate_report.php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

if (!isAdminLoggedIn()) {
    die("Unauthorized access.");
}

$type = $_GET['type'] ?? 'all';
$period = $_GET['period'] ?? 'month';
$start_date = $_GET['start'] ?? '';
$end_date = $_GET['end'] ?? '';

// Calculate Date Range
$from = '';
$to = date('Y-m-d');

switch ($period) {
    case 'today':
        $from = date('Y-m-d');
        break;
    case 'week':
        $from = date('Y-m-d', strtotime('-7 days'));
        break;
    case 'month':
        $from = date('Y-m-01');
        break;
    case '6months':
        $from = date('Y-m-d', strtotime('-6 months'));
        break;
    case 'year':
        $from = date('Y-01-01');
        break;
    case 'custom':
        $from = $start_date;
        $to = $end_date;
        break;
}

// Build Query
$sql = "SELECT * FROM transactions WHERE transaction_date BETWEEN ? AND ?";
$params = [$from, $to];

if ($type !== 'all') {
    $sql .= " AND type = ?";
    $params[] = $type;
}

$sql .= " ORDER BY transaction_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Totals
$totalIncome = 0;
$totalExpense = 0;
foreach ($transactions as $t) {
    if ($t['type'] === 'income') $totalIncome += $t['amount'];
    else $totalExpense += $t['amount'];
}
$netProfit = $totalIncome - $totalExpense;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Report - <?= ucfirst($period) ?></title>
    <link rel="shortcut icon" type="image/x-icon" href="<?= url('assets/images/manvaasam.jpeg') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #333; margin: 0; padding: 40px; background: #f5f5f5; }
        .report-paper { background: white; width: 210mm; min-height: 297mm; padding: 20mm 25mm; margin: 0 auto; box-shadow: 0 0 20px rgba(0,0,0,0.1); border-radius: 5px; box-sizing: border-box; position: relative; }
        
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #1e8731; padding-bottom: 20px; margin-bottom: 30px; }
        .logo-section { display: flex; align-items: center; gap: 15px; }
        .logo-section img { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; }
        .logo-section h1 { color: #1e8731; margin: 0; font-size: 24px; text-transform: uppercase; letter-spacing: 1px; line-height: 1; }
        .logo-section p { margin: 5px 0 0; color: #666; font-size: 13px; }
        
        .report-title { text-align: center; margin-bottom: 40px; }
        .report-title h2 { margin: 0; font-size: 22px; color: #1a1a1a; }
        .report-title p { color: #888; font-size: 14px; margin-top: 5px; }
        
        .summary-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 40px; }
        .summary-box { padding: 20px; border-radius: 10px; text-align: center; border: 1px solid #eee; }
        .summary-box h4 { margin: 0; font-size: 12px; color: #888; text-transform: uppercase; margin-bottom: 10px; }
        .summary-box p { margin: 0; font-size: 20px; font-weight: 700; }
        .income-box { background: #f0fdf4; border-color: #bcf0da; color: #1e8731; }
        .expense-box { background: #fef2f2; border-color: #fecaca; color: #ef4444; }
        .profit-box { background: #f8fafc; border-color: #e2e8f0; color: #1e293b; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 40px; }
        th { background: #f8fafc; text-align: left; padding: 12px 15px; font-size: 12px; font-weight: 700; color: #475569; text-transform: uppercase; border-bottom: 2px solid #e2e8f0; }
        td { padding: 12px 15px; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
        .type-tag { padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
        .tag-income { background: #dcfce7; color: #166534; }
        .tag-expense { background: #fee2e2; color: #991b1b; }
        
        .footer { position: absolute; bottom: 25mm; left: 25mm; right: 25mm; border-top: 1px solid #eee; padding-top: 20px; font-size: 11px; color: #aaa; display: flex; justify-content: space-between; }
        
        .no-print { position: fixed; top: 20px; right: 20px; z-index: 1000; display: flex; gap: 10px; }
        .btn-print { padding: 10px 20px; background: #1e8731; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        
        @media print {
            body { background: white; padding: 0; }
            .report-paper { box-shadow: none; margin: 0; width: 100%; padding: 0; min-height: auto; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button class="btn-print" onclick="window.print()">
            <i class="fas fa-print"></i> Print Report
        </button>
        <button class="btn-print" style="background: #64748b;" onclick="window.close()">
            <i class="fas fa-times"></i> Close
        </button>
    </div>

    <div class="report-paper">
        <div class="header">
            <div class="logo-section">
                <img src="<?= url('assets/images/manvaasam.jpeg') ?>" alt="Logo">
                <div>
                    <h1>Manvaasam</h1>
                    <p>Human Resource Management Portal</p>
                </div>
            </div>
            <div style="text-align: right;">
                <p style="font-weight: 700; color: #1e8731;">FINANCIAL REPORT</p>
                <p>Generated on: <?= date('d M Y, h:i A') ?></p>
            </div>
        </div>

        <div class="report-title">
            <h2><?= $type === 'all' ? 'Income & Expense Statement' : ucfirst($type) . ' Report' ?></h2>
            <p>Period: <?= date('d M Y', strtotime($from)) ?> — <?= date('d M Y', strtotime($to)) ?></p>
        </div>

        <div class="summary-grid">
            <div class="summary-box income-box">
                <h4>Total Income</h4>
                <p>₹<?= number_format($totalIncome, 2) ?></p>
            </div>
            <div class="summary-box expense-box">
                <h4>Total Expense</h4>
                <p>₹<?= number_format($totalExpense, 2) ?></p>
            </div>
            <div class="summary-box profit-box">
                <h4>Net Profit</h4>
                <p>₹<?= number_format($netProfit, 2) ?></p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Category</th>
                    <th style="text-align: right;">Amount</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: #aaa; font-style: italic;">No transactions found for this period.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $t): ?>
                    <tr>
                        <td><?= date('d M Y', strtotime($t['transaction_date'])) ?></td>
                        <td>
                            <span class="type-tag tag-<?= $t['type'] ?>"><?= $t['type'] ?></span>
                        </td>
                        <td><?= htmlspecialchars($t['category']) ?></td>
                        <td style="text-align: right; font-weight: 600; color: <?= $t['type'] === 'income' ? '#166534' : '#991b1b' ?>;">
                            <?= $t['type'] === 'income' ? '+' : '-' ?> ₹<?= number_format($t['amount'], 2) ?>
                        </td>
                        <td style="color: #666; font-size: 12px;"><?= htmlspecialchars($t['description'] ?: '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="footer">
            <span>&copy; <?= date('Y') ?> Manvaasam HRM Portal. All rights reserved.</span>
            <span>Confidential Financial Document</span>
        </div>
    </div>

    <script>
        // Optional: Auto-trigger print
        // window.onload = () => window.print();
    </script>
</body>
</html>
