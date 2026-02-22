<?php
// Database update script to add state column to cars table
include 'includes/db_connect.php';

// Add state column to cars table
$sql = "ALTER TABLE cars ADD COLUMN state VARCHAR(50) DEFAULT NULL";

if ($conn->query($sql) === TRUE) {
    echo "State column added to cars table successfully!";
} else {
    echo "Error adding state column: " . $conn->error;
}

$conn->close();
?>