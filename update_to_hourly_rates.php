<?php
// Database update script to add hourly rate column and update existing data
include 'includes/db_connect.php';

echo "<h2>Updating Database for Hourly Rates</h2>";

// 1. Add hourly_rate column to cars table
$sql1 = "ALTER TABLE cars ADD COLUMN hourly_rate DECIMAL(10,2) DEFAULT NULL";
if ($conn->query($sql1) === TRUE) {
    echo "<p style='color: green;'>Success: Added hourly_rate column to cars table</p>";
} else {
    if (strpos($conn->error, 'Duplicate column name') !== false) {
        echo "<p style='color: blue;'>Info: hourly_rate column already exists</p>";
    } else {
        echo "<p style='color: red;'>Error adding hourly_rate column: " . $conn->error . "</p>";
    }
}

// 2. Add pickup_time and return_time columns to rentals table
$sql2 = "ALTER TABLE rentals ADD COLUMN pickup_time TIME DEFAULT NULL";
if ($conn->query($sql2) === TRUE) {
    echo "<p style='color: green;'>Success: Added pickup_time column to rentals table</p>";
} else {
    if (strpos($conn->error, 'Duplicate column name') !== false) {
        echo "<p style='color: blue;'>Info: pickup_time column already exists</p>";
    } else {
        echo "<p style='color: red;'>Error adding pickup_time column: " . $conn->error . "</p>";
    }
}

$sql3 = "ALTER TABLE rentals ADD COLUMN return_time TIME DEFAULT NULL";
if ($conn->query($sql3) === TRUE) {
    echo "<p style='color: green;'>Success: Added return_time column to rentals table</p>";
} else {
    if (strpos($conn->error, 'Duplicate column name') !== false) {
        echo "<p style='color: blue;'>Info: return_time column already exists</p>";
    } else {
        echo "<p style='color: red;'>Error adding return_time column: " . $conn->error . "</p>";
    }
}

// 3. Convert existing daily rates to hourly rates (assuming 8 hours per day)
echo "<h3>Converting existing daily rates to hourly rates...</h3>";
$updateSql = "UPDATE cars SET hourly_rate = rental_rate_per_day / 8 WHERE hourly_rate IS NULL AND rental_rate_per_day IS NOT NULL";
if ($conn->query($updateSql) === TRUE) {
    echo "<p style='color: green;'>Success: Converted daily rates to hourly rates (divided by 8)</p>";
} else {
    echo "<p style='color: red;'>Error converting rates: " . $conn->error . "</p>";
}

// 4. Set hourly_rate equal to rental_rate_per_day for any remaining NULL values
$updateSql2 = "UPDATE cars SET hourly_rate = rental_rate_per_day WHERE hourly_rate IS NULL";
if ($conn->query($updateSql2) === TRUE) {
    echo "<p style='color: green;'>Success: Set remaining hourly rates</p>";
} else {
    echo "<p style='color: red;'>Error setting remaining rates: " . $conn->error . "</p>";
}

$conn->close();

echo "<p><a href='admin/manage_cars.php'>Go to Manage Cars</a></p>";
echo "<p><a href='booking.php'>Go to Booking</a></p>";
?>