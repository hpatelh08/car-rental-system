<?php
session_start();

echo "<h2>Simple Session Test</h2>";

// Check if we have a counter in session
if (!isset($_SESSION['counter'])) {
    $_SESSION['counter'] = 0;
}

// Increment counter
$_SESSION['counter']++;

echo "<p>Page visits: " . $_SESSION['counter'] . "</p>";
echo "<p>Session ID: " . session_id() . "</p>";

echo "<pre>";
echo "Full session data:\n";
print_r($_SESSION);
echo "</pre>";

echo "<a href='simple_session_test.php'>Refresh Page</a>";
?>