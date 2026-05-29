<?php
require_once __DIR__ . '/../includes/db.php';

try {
    // Check if tasks.created_by_type exists
    $stmt = $pdo->query("SHOW COLUMNS FROM tasks LIKE 'created_by_type'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE tasks ADD COLUMN created_by_type ENUM('admin', 'employee') DEFAULT 'admin' AFTER created_by");
        echo "Added created_by_type to tasks table.\n";
    } else {
        echo "created_by_type already exists in tasks table.\n";
    }

    // Check if objectives.created_by_type exists
    $stmt2 = $pdo->query("SHOW COLUMNS FROM objectives LIKE 'created_by_type'");
    if (!$stmt2->fetch()) {
        $pdo->exec("ALTER TABLE objectives ADD COLUMN created_by_type ENUM('admin', 'employee') DEFAULT 'admin' AFTER created_by");
        echo "Added created_by_type to objectives table.\n";
    } else {
        echo "created_by_type already exists in objectives table.\n";
    }
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
