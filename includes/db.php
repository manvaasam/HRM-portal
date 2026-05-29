<?php
// includes/db.php - PDO Database connection
require_once __DIR__ . '/config.php';

$host      = DB_HOST;
$db_name   = DB_NAME;
$username  = DB_USER;
$password  = DB_PASS;

try {
    $pdo = new PDO("mysql:host=$host;port=" . DB_PORT . ";dbname=$db_name;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Set MySQL timezone to IST (+05:30)
    $pdo->exec("SET time_zone = '+05:30'");
} catch (PDOException $e) {
    // SECURITY: Do not leak DB details in production
    error_log("Database connection failed: " . $e->getMessage());
    die(json_encode(['error' => 'Database connection failed. Please contact administrator.']));
}

/**
 * Seed default leave types if table is empty
 */
function ensureDefaultLeaveTypes() {
    global $pdo;
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM leave_types")->fetchColumn();
        if ($count == 0) {
            $default_types = [
                ['name' => 'Casual Leave', 'status' => 'Active'],
                ['name' => 'Sick Leave', 'status' => 'Active'],
                ['name' => 'Exam Leave', 'status' => 'Active']
            ];
            $stmt = $pdo->prepare("INSERT INTO leave_types (name, status) VALUES (?, ?)");
            foreach ($default_types as $type) {
                $stmt->execute([$type['name'], $type['status']]);
            }
        }
    } catch (Exception $e) {
        error_log("Failed to seed default leave types: " . $e->getMessage());
    }
}

/**
 * Ensure manager_welcome_seen and other manager-related columns exist in the employees table
 */
function ensureManagerColumns() {
    global $pdo;
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM employees LIKE 'manager_welcome_seen'");
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE employees ADD COLUMN manager_welcome_seen TINYINT(1) DEFAULT 1 AFTER is_manager");
        }
    } catch (Exception $e) {
        error_log("Failed to ensure manager columns: " . $e->getMessage());
    }
}

// Helper: sanitize output
function sanitize($str) {
    if ($str === null) return '';
    return htmlspecialchars(strip_tags((string)$str), ENT_QUOTES, 'UTF-8');
}

// Helper: isActivePage
function isActivePage($pages, $exclude = null) {
    if (empty($pages)) return '';
    $uri = strtolower($_SERVER['REQUEST_URI']);
    $self = strtolower($_SERVER['PHP_SELF']);
    
    if (!is_array($pages)) {
        $pages = [$pages];
    }
    
    foreach ($pages as $page) {
        $page = strtolower($page);
        if (strpos($uri, $page) !== false || strpos($self, $page) !== false) {
            if ($exclude && (strpos($uri, strtolower($exclude)) !== false || strpos($self, strtolower($exclude)) !== false)) continue;
            return 'active';
        }
    }
    return '';
}

/**
 * Create a system notification
 */
function createNotification($user_id, $user_type, $title, $message, $link = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, user_type, title, message, link) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$user_id, $user_type, $title, $message, $link]);
    } catch (Exception $e) {
        return false;
    }
}
?>
