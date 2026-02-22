<?php
include 'includes/db_connect.php';

// Check if hourly_rate column exists
$checkColumnSql = "SHOW COLUMNS FROM cars LIKE 'hourly_rate'";
$columnResult = $conn->query($checkColumnSql);
$hourlyRateColumnExists = ($columnResult && $columnResult->num_rows > 0);

if ($hourlyRateColumnExists) {
    echo "Hourly rate column exists in the database.";
} else {
    echo "Hourly rate column does not exist in the database.";
}

echo "\n\n";

// Check if pickup_time column exists in rentals table
$checkColumnSql2 = "SHOW COLUMNS FROM rentals LIKE 'pickup_time'";
$columnResult2 = $conn->query($checkColumnSql2);
$pickupTimeColumnExists = ($columnResult2 && $columnResult2->num_rows > 0);

if ($pickupTimeColumnExists) {
    echo "Pickup time column exists in the rentals table.";
} else {
    echo "Pickup time column does not exist in the rentals table.";
}
?>