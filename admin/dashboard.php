<?php
// Include database connection
include '../includes/db_connect.php';

// Check if admin is logged in (in a real app, you would use proper session checking)
session_start();
/*
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
*/
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Car Rental System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <div id="branding">
                <h1><span class="highlight">Car</span> Rental System</h1>
            </div>
            <nav>
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="../browse.php">Booking</a></li>
                    <li><a href="../customer_login.php">Customer Login</a></li>
                    <li class="current"><a href="dashboard.php">Admin</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="cars-section">
        <div class="container">
            <h2>Admin Dashboard</h2>
            
            <div style="display: flex; flex-wrap: wrap; gap: 20px; margin: 20px 0;">
                <div style="flex: 1; min-width: 250px; background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                    <h3>Manage Cars</h3>
                    <p>Add, edit, or remove cars from the inventory.</p>
                    <a href="manage_cars.php" class="btn">Manage Cars</a>
                </div>
                
                <div style="flex: 1; min-width: 250px; background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                    <h3>Manage Bikes</h3>
                    <p>Add, edit, or remove bikes from the inventory.</p>
                    <a href="manage_bikes.php" class="btn">Manage Bikes</a>
                </div>
                
                <div style="flex: 1; min-width: 250px; background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                    <h3>View Bookings</h3>
                    <p>View and manage all car bookings.</p>
                    <a href="manage_bookings.php" class="btn">View Bookings</a>
                </div>
                
                <div style="flex: 1; min-width: 250px; background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                    <h3>Manage Customers</h3>
                    <p>View and manage customer information.</p>
                    <a href="manage_customers.php" class="btn">Manage Customers</a>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="logout.php" class="btn" style="background: #333;">Logout</a>
            </div>
        </div>
    </section>

    <footer>
        <p>Car Rental System &copy; 2025</p>
    </footer>
</body>
</html>