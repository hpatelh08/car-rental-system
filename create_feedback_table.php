<?php
// Script to create feedback table in the database
include 'includes/db_connect.php';

echo "<h2>Creating Feedback Table</h2>";

// Create feedback table
$sql = "CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100),
    customer_email VARCHAR(100),
    feedback_text TEXT,
    rating INT DEFAULT 5,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "<p style='color: green;'>Success: Feedback table created successfully!</p>";
} else {
    echo "<p style='color: red;'>Error creating feedback table: " . $conn->error . "</p>";
}

$conn->close();

echo "<p><a href='browse.php#feedback'>Go to Feedback Section</a></p>";
?>