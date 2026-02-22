<?php
session_start();

// Debug script to test authentication flow
echo "<h2>Debug Authentication Flow</h2>";

echo "<h3>Current Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h3>Session Variables Check:</h3>";
echo "customer_id set: " . (isset($_SESSION['customer_id']) ? "YES" : "NO") . "<br>";
echo "customer_name set: " . (isset($_SESSION['customer_name']) ? "YES" : "NO") . "<br>";

// Test setting session variables
if (!isset($_SESSION['customer_id'])) {
    echo "<p><strong>Setting test session variables...</strong></p>";
    $_SESSION['customer_id'] = 123;
    $_SESSION['customer_name'] = "Test User";
    echo "<p>Test variables set. Refresh the page to see if they persist.</p>";
} else {
    echo "<p><strong>Session variables are already set!</strong></p>";
    echo "<p>customer_id: " . $_SESSION['customer_id'] . "</p>";
    echo "<p>customer_name: " . $_SESSION['customer_name'] . "</p>";
}

echo "<hr>";
echo "<a href='debug_auth.php'>Refresh Page</a> | ";
echo "<a href='clear_session.php'>Clear Session</a>";
?>