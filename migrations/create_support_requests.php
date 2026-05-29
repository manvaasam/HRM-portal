<?php
require_once __DIR__ . '/../includes/db.php';

try {
    // 1. Create support_requests table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS support_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            request_code VARCHAR(50) UNIQUE NOT NULL,
            employee_id INT NOT NULL,
            manager_id INT NULL,
            title VARCHAR(255) NOT NULL,
            category VARCHAR(100) NOT NULL,
            priority ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
            description TEXT NOT NULL,
            status ENUM('Pending', 'In Progress', 'Resolved', 'Approved') DEFAULT 'Pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            closed_at TIMESTAMP NULL,
            closed_by_id INT NULL,
            closed_by_type ENUM('admin', 'employee') NULL,
            closure_notes TEXT NULL,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
            FOREIGN KEY (manager_id) REFERENCES employees(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "Created table 'support_requests' successfully.\n";

    // 2. Create support_request_messages table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS support_request_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            request_id INT NOT NULL,
            sender_id INT NOT NULL,
            sender_type ENUM('admin', 'employee') NOT NULL,
            message TEXT NOT NULL,
            attachment_path VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (request_id) REFERENCES support_requests(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "Created table 'support_request_messages' successfully.\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>
