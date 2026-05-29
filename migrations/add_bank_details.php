<?php
require_once __DIR__ . '/../includes/db.php';

try {
    $sql = "ALTER TABLE employees 
            ADD COLUMN IF NOT EXISTS bank_name VARCHAR(100) NULL, 
            ADD COLUMN IF NOT EXISTS account_number VARCHAR(50) NULL, 
            ADD COLUMN IF NOT EXISTS ifsc_code VARCHAR(20) NULL, 
            ADD COLUMN IF NOT EXISTS upi_id VARCHAR(100) NULL, 
            ADD COLUMN IF NOT EXISTS holder_name VARCHAR(100) NULL";
            
    $pdo->exec($sql);
    echo "Migration successful: Bank detail columns added to employees table.";
} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage();
}
?>
