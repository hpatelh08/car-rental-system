<?php
session_start();

echo "<h2>Session Configuration Test</h2>";

echo "<h3>PHP Session Settings:</h3>";
echo "<p>session.save_path: " . ini_get('session.save_path') . "</p>";
echo "<p>session.cookie_domain: " . ini_get('session.cookie_domain') . "</p>";
echo "<p>session.cookie_path: " . ini_get('session.cookie_path') . "</p>";
echo "<p>session.name: " . session_name() . "</p>";
echo "<p>session.id: " . session_id() . "</p>";

echo "<h3>Current Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Test setting a value
$_SESSION['test_key'] = 'test_value_' . time();
echo "<p>Set test_key in session</p>";

echo "<hr>";
echo "<a href='session_config_test.php'>Refresh Page</a>";
?>