<?php
/**
 * Simple .env loader for custom PHP projects
 */
function loadEnv($path) {
    if (!file_exists($path)) {
        // Try one directory up if called from includes
        $path = dirname($path) . '/.env';
        if (!file_exists($path)) return false;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || strpos($line, '#') === 0) continue;

        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);

            // Force load into ENV and SERVER for reliability
            putenv("$name=$value");
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
    return true;
}

// Load .env automatically - searching based on this file's location
// This file is in 'includes/', so the .env is in '__DIR__/../.env'
$root_env = dirname(__DIR__) . '/.env';

if (!loadEnv($root_env)) {
    // Fallback for some hosting environments
    loadEnv($_SERVER['DOCUMENT_ROOT'] . '/.env');
    loadEnv($_SERVER['DOCUMENT_ROOT'] . '/employee/.env');
}



function env($key, $default = null) {
    // Check multiple sources for the variable
    $value = getenv($key);
    
    if ($value === false && isset($_ENV[$key])) {
        $value = $_ENV[$key];
    }
    
    if ($value === false && isset($_SERVER[$key])) {
        $value = $_SERVER[$key];
    }

    if ($value === false || $value === null) {
        return $default;
    }
    
    return $value;
}
