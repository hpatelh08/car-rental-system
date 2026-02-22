<?php
session_start();

// Simulate login process
if (isset($_GET['login'])) {
    // Set session variables like customer_login.php would
    $_SESSION['customer_id'] = 999;
    $_SESSION['customer_name'] = "Simulated User";
    echo "<h2>Login Simulation Complete</h2>";
    echo "<p>Session variables have been set.</p>";
    echo "<a href='test_login_simulation.php'>Check Session</a> | ";
    echo "<a href='add_car_for_rent.php'>Go to Add Car Page</a>";
} else {
    echo "<h2>Session Test</h2>";
    echo "<pre>";
    print_r($_SESSION);
    echo "</pre>";
    
    echo "<p>customer_id set: " . (isset($_SESSION['customer_id']) ? "YES" : "NO") . "</p>";
    echo "<p>customer_name set: " . (isset($_SESSION['customer_name']) ? "YES" : "NO") . "</p>";
    
    echo "<hr>";
    echo "<a href='test_login_simulation.php?login=1'>Simulate Login</a> | ";
    echo "<a href='add_car_for_rent.php'>Go to Add Car Page</a>";
}
?>