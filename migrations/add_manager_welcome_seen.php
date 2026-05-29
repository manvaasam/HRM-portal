<?php
/**
 * Run once: php migrations/add_manager_welcome_seen.php
 * Adds manager_welcome_seen column for the "You're now a Manager" sidebar card.
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

ensureManagerColumns();
echo "manager_welcome_seen column is ready.\n";
