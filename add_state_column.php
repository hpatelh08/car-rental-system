<?php
// Database update script to add state column to cars table
include 'includes/db_connect.php';

// Add state column to cars table
$sql = "ALTER TABLE cars ADD COLUMN state VARCHAR(50) DEFAULT NULL";

if ($conn->query($sql) === TRUE) {
    echo "State column added to cars table successfully!";
} else {
    // Check if the error is because the column already exists
    if (strpos($conn->error, 'Duplicate column name') !== false) {
        echo "State column already exists in cars table.";
    } else {
        echo "Error adding state column: " . $conn->error;
    }
}

$conn->close();
?>