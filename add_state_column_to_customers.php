<?php
// Manual script to add state column to customers table
// Save this file and run it by visiting it in your browser
// Example: http://localhost/car%20rental%20system/add_state_column_to_customers.php

include 'includes/db_connect.php';

echo "<h2>Adding State Column to Customers Table</h2>";

// Add state column to customers table
$sql = "ALTER TABLE customers ADD COLUMN state VARCHAR(50) DEFAULT NULL";

if ($conn->query($sql) === TRUE) {
    echo "<p style='color: green;'>Success: State column added to customers table successfully!</p>";
} else {
    // Check if the error is because the column already exists
    if (strpos($conn->error, 'Duplicate column name') !== false) {
        echo "<p style='color: blue;'>Info: State column already exists in customers table.</p>";
    } else {
        echo "<p style='color: red;'>Error adding state column: " . $conn->error . "</p>";
    }
}

$conn->close();

echo "<p><a href='register_customer.php'>Go to Register Customer</a></p>";
?>