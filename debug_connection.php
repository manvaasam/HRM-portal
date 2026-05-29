<?php
/**
 * STANDALONE DATABASE DEBUGGER
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>HRM Standalone Debugger</h1>";

// 1. Path Check
$env_path = __DIR__ . '/.env';
echo "<h3>1. File Check</h3>";
if (file_exists($env_path)) {
    echo "✅ Found .env file at: $env_path<br>";
    $content = file_get_contents($env_path);
    echo "File size: " . strlen($content) . " bytes<br>";
} else {
    echo "❌ .env file NOT FOUND at: $env_path<br>";
    echo "Check if you uploaded it to the correct folder.";
    exit;
}

// 2. Simple Loader Simulation
echo "<h3>2. Reading Variables</h3>";
$vars = [];
$lines = file($env_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
foreach ($lines as $line) {
    if (strpos(trim($line), '#') === 0) continue;
    if (strpos($line, '=') !== false) {
        list($name, $value) = explode('=', $line, 2);
        $vars[trim($name)] = trim($value);
    }
}

$host = $vars['DB_HOST_PROD'] ?? $vars['DB_HOST'] ?? '127.0.0.1';
$name = $vars['DB_NAME_PROD'] ?? $vars['DB_NAME'] ?? '';
$user = $vars['DB_USER_PROD'] ?? $vars['DB_USER'] ?? '';
$pass = $vars['DB_PASS_PROD'] ?? $vars['DB_PASS'] ?? '';
$port = $vars['DB_PORT_PROD'] ?? $vars['DB_PORT'] ?? '3306';

// Split port if in host
if (strpos($host, ':') !== false) {
    list($host, $port) = explode(':', $host);
}

echo "Attempting connection to:<br>";
echo "Host: $host<br>";
echo "Port: $port<br>";
echo "User: $user<br>";
echo "DB: $name<br>";

// 3. Connection Test
echo "<h3>3. Result</h3>";
try {
    $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<h2 style='color:green;'>🎉 CONNECTION SUCCESSFUL!</h2>";
    echo "The .env file and credentials are working perfectly.";
} catch (Exception $e) {
    echo "<h2 style='color:red;'>❌ CONNECTION FAILED!</h2>";
    echo "<pre style='background:#fee; padding:15px; border:1px solid red;'>" . $e->getMessage() . "</pre>";
}
?>
