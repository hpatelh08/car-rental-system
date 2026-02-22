<?php
// Database initialization script
include 'includes/db_connect.php';

// Read the SQL file
$sql = file_get_contents('init_database.sql');

// Split the SQL file into individual statements
$statements = explode(';', $sql);

// Execute each statement
foreach ($statements as $statement) {
    $statement = trim($statement);
    if (!empty($statement)) {
        if (!$conn->query($statement)) {
            echo "Error executing statement: " . $conn->error . "\n";
        }
    }
}

echo "Database initialization completed successfully!";
?>