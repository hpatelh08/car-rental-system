<?php
// Include database connection
include 'includes/db_connect.php';

// Create bikes table
$sql = "CREATE TABLE IF NOT EXISTS bikes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    make VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year INT,
    color VARCHAR(30),
    license_plate VARCHAR(20) UNIQUE,
    hourly_rate DECIMAL(10,2) DEFAULT NULL,
    available_from DATE DEFAULT NULL,
    available_to DATE DEFAULT NULL,
    state VARCHAR(50) DEFAULT NULL,
    availability BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Bikes table created successfully or already exists.";
} else {
    echo "Error creating bikes table: " . $conn->error;
}

$conn->close();
?>