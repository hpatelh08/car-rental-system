<?php
// Manual script to add state column to cars table
// Save this file and run it by visiting it in your browser
// Example: http://localhost/car%20rental%20system/manual_add_state.php

include 'includes/db_connect.php';

echo "<h2>Adding State Column to Cars Table</h2>";

// Add state column to cars table
$sql = "ALTER TABLE cars ADD COLUMN state VARCHAR(50) DEFAULT NULL";

if ($conn->query($sql) === TRUE) {
    echo "<p style='color: green;'>Success: State column added to cars table successfully!</p>";
} else {
    // Check if the error is because the column already exists
    if (strpos($conn->error, 'Duplicate column name') !== false) {
        echo "<p style='color: blue;'>Info: State column already exists in cars table.</p>";
    } else {
        echo "<p style='color: red;'>Error adding state column: " . $conn->error . "</p>";
    }
}

$conn->close();

echo "<p><a href='admin/manage_cars.php'>Go to Manage Cars</a></p>";
?>