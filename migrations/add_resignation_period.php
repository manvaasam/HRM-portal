<?php
require_once 'includes/db.php';

try {
    $pdo->exec("ALTER TABLE employees ADD COLUMN resignation_period_days INT DEFAULT 180");
    echo "Column 'resignation_period_days' added successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
