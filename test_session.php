<?php
session_start();

echo "Session contents:<br>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "Customer ID set: " . (isset($_SESSION['customer_id']) ? "Yes" : "No") . "<br>";
echo "Recent Customer ID set: " . (isset($_SESSION['recent_customer_id']) ? "Yes" : "No") . "<br>";

// Test setting a session variable
$_SESSION['test_var'] = 'test_value';
echo "Test variable set<br>";
?>
<a href="test_session.php">Refresh</a>