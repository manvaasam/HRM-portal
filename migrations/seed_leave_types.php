<?php
/**
 * Seed default leave types. Run once: open in browser or php migrations/seed_leave_types.php
 */
require_once dirname(__DIR__) . '/includes/db.php';

ensureDefaultLeaveTypes();

$types = $pdo->query("SELECT name, status FROM leave_types ORDER BY name ASC")->fetchAll();
echo "Leave types ready:\n";
foreach ($types as $t) {
    echo "  - {$t['name']} ({$t['status']})\n";
}
