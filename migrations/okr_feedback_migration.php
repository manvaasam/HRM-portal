<?php
require_once 'includes/db.php';

$sql = "
CREATE TABLE IF NOT EXISTS okr_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    objective_id INT NOT NULL,
    feedback_by_type ENUM('admin', 'employee') NOT NULL,
    feedback_by_id INT NOT NULL,
    feedback_type ENUM('appreciation', 'correction', 'general') DEFAULT 'general',
    feedback_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (objective_id) REFERENCES objectives(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

try {
    $pdo->exec($sql);
    echo "okr_feedback table created successfully.\n";
} catch (PDOException $e) {
    echo "Error creating table: " . $e->getMessage() . "\n";
}
