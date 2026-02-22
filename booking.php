<?php
include 'includes/db_connect.php';
session_start();

// Get car details if car_id is provided
$car = null;
$car_id = isset($_GET['car_id']) ? intval($_GET['car_id']) : (isset($_POST['car_id']) ? intval($_POST['car_id']) : 0);
// Get customer ID from session if available (check both login and registration sessions)
// Priority: logged-in customer takes precedence over recently registered customer
$customer_id = 0;
if (isset($_SESSION['customer_id'])) {
    $customer_id = intval($_SESSION['customer_id']);
} elseif (isset($_SESSION['recent_customer_id'])) {
    $customer_id = intval($_SESSION['recent_customer_id']);
}

// Get customer name from session if available (check both login and registration sessions)
// Priority: logged-in customer takes precedence over recently registered customer
$customer_name = '';
if (isset($_SESSION['customer_name'])) {
    $customer_name = $_SESSION['customer_name'];
} elseif (isset($_SESSION['recent_customer_name'])) {
    $customer_name = $_SESSION['recent_customer_name'];
}

// Ensure we have valid customer info
if ($customer_id > 0 && empty($customer_name)) {
    // If we have customer ID but no name, fetch it from database
    $stmt = $conn->prepare("SELECT first_name, last_name FROM customers WHERE id = ?");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $customer_name = $row['first_name'] . ' ' . $row['last_name'];
        // Update session with the fetched name
        if (isset($_SESSION['customer_id'])) {
            $_SESSION['customer_name'] = $customer_name;
        } else {
            $_SESSION['recent_customer_name'] = $customer_name;
        }
    }
    $stmt->close();
}

if ($car_id > 0) {
    // Check if car is still available
    $stmt = $conn->prepare("SELECT * FROM cars WHERE id = ? AND availability = 1");
    $stmt->bind_param("i", $car_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $car = $result->fetch_assoc();
    $stmt->close();
    
    // If car is not available, redirect to browse page
    if (!$car) {
        header("Location: browse.php?error=car_not_available");
        exit();
    }
}

// Handle booking submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $car) {
    // Use customer ID from session, not from POST data for security
    $customer_id = isset($_SESSION['customer_id']) ? intval($_SESSION['customer_id']) : (isset($_SESSION['recent_customer_id']) ? intval($_SESSION['recent_customer_id']) : 0);
    $pickup_date = $_POST['pickup_date'];
    $return_date = $_POST['return_date'];
    $pickup_time = $_POST['pickup_time']; // New field for pickup time
    $return_time = $_POST['return_time']; // New field for return time
    
    // Validate dates
    $pickup = new DateTime($pickup_date);
    $return = new DateTime($return_date);
    $today = new DateTime();
    
    if ($pickup < $today) {
        $message = "Pickup date cannot be in the past.";
    } elseif ($return < $pickup) {
        $message = "Return date must be after pickup date.";
    } else {
        // Double-check that the car is still available before booking
        $check_stmt = $conn->prepare("SELECT id FROM cars WHERE id = ? AND availability = 1");
        $check_stmt->bind_param("i", $car_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows == 0) {
            $message = "Sorry, this car is no longer available. Please select another car.";
            $check_stmt->close();
        } else {
            $check_stmt->close();
            
            // Calculate total cost based on hours
            $pickup_datetime = new DateTime($pickup_date . ' ' . $pickup_time);
            $return_datetime = new DateTime($return_date . ' ' . $return_time);
            
            $interval = $pickup_datetime->diff($return_datetime);
            $hours = ($interval->days * 24) + $interval->h + ($interval->i / 60); // Total hours including fractional
            
            // Check if hourly_rate column exists
            $checkColumnSql = "SHOW COLUMNS FROM cars LIKE 'hourly_rate'";
            $columnResult = $conn->query($checkColumnSql);
            $hourlyRateColumnExists = ($columnResult && $columnResult->num_rows > 0);
            
            if ($hourlyRateColumnExists) {
                $total_cost = $hours * $car['hourly_rate'];
            } else {
                // Fallback to daily rate calculation if hourly_rate column doesn't exist
                $days = ceil($hours / 24); // Round up to nearest day
                $total_cost = $days * $car['rental_rate_per_day'];
            }
            
            // Insert rental record
            $stmt = $conn->prepare("INSERT INTO rentals (customer_id, car_id, pickup_date, return_date, pickup_time, return_time, total_cost, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'booked')");
            $stmt->bind_param("iissssd", $customer_id, $car_id, $pickup_date, $return_date, $pickup_time, $return_time, $total_cost);
            
            if ($stmt->execute()) {
                // Update car availability
                $update_stmt = $conn->prepare("UPDATE cars SET availability = 0 WHERE id = ?");
                $update_stmt->bind_param("i", $car_id);
                $update_stmt->execute();
                $update_stmt->close();
                
                // Redirect to confirmation page
                header("Location: confirmation.php?rental_id=" . $stmt->insert_id);
                exit();
            } else {
                $message = "Error booking car. Please try again.";
            }
            $stmt->close();
        }
    }
}

// Fetch all customers for dropdown
$customers = [];
$customer_result = $conn->query("SELECT id, first_name, last_name FROM customers ORDER BY first_name, last_name");
if ($customer_result->num_rows > 0) {
    while($row = $customer_result->fetch_assoc()) {
        $customers[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book a Car - Car Rental System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .booking-container {
            max-width: 650px;
            margin: 40px auto;
            background: white;
            padding: 45px;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
            animation: fadeInUp 0.8s ease;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 17px;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 15px 18px;
            border: 2px solid #eee;
            border-radius: 12px;
            font-size: 17px;
            transition: all 0.3s ease;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
        }
        
        .time-group {
            display: flex;
            gap: 20px;
        }
        
        .time-group .form-group {
            flex: 1;
        }
        
        .car-info {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            border-left: 5px solid #667eea;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .car-info h3 {
            margin-top: 0;
            color: #2c3e50;
            font-size: 26px;
        }
        
        .car-details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px dashed #dee2e6;
        }
        
        .detail-item:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: #495057;
            font-size: 16px;
        }
        
        .detail-value {
            color: #212529;
            font-size: 16px;
        }
        
        .error-message {
            background: linear-gradient(90deg, #f8d7da 0%, #f1b0b7 100%);
            color: #721c24;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            border: 1px solid #f5c6cb;
            box-shadow: 0 5px 15px rgba(248, 215, 218, 0.3);
        }
        
        .register-link {
            display: block;
            text-align: center;
            margin-top: 25px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            font-size: 17px;
            transition: all 0.3s ease;
        }
        
        .register-link:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 768px) {
            .booking-container {
                margin: 25px;
                padding: 30px;
            }
            
            .time-group {
                flex-direction: column;
                gap: 0;
            }
            
            .car-details-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div id="branding">
                <h1><span class="highlight">Car</span> Rental System</h1>
            </div>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li class="current"><a href="booking.php">Booking</a></li>
                    <li><a href="dashboard.php">Dashboard</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="banner">
        <div class="container">
            <h1>Book Your Car</h1>
            <p>Select your rental dates and times for a seamless experience</p>
        </div>
    </section>

    <section class="cars-section">
        <div class="container">
            <div class="booking-container">
                <?php if (!empty($message)): ?>
                    <div class="error-message">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($car): ?>
                    <div class="car-info">
                        <h3><?php echo $car['year'] . ' ' . $car['make'] . ' ' . $car['model']; ?></h3>
                        <div class="car-details-grid">
                            <div class="detail-item">
                                <span class="detail-label">Color:</span>
                                <span class="detail-value"><?php echo $car['color']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">License Plate:</span>
                                <span class="detail-value"><?php echo $car['license_plate']; ?></span>
                            </div>
                            <?php 
                            // Check if hourly_rate column exists
                            $checkColumnSql = "SHOW COLUMNS FROM cars LIKE 'hourly_rate'";
                            $columnResult = $conn->query($checkColumnSql);
                            $hourlyRateColumnExists = ($columnResult && $columnResult->num_rows > 0);
                            ?>
                            <div class="detail-item">
                                <span class="detail-label">Rental Rate:</span>
                                <span class="detail-value">₹<?php echo $hourlyRateColumnExists ? $car['hourly_rate'] : $car['rental_rate_per_day']; ?> per <?php echo $hourlyRateColumnExists ? 'hour' : 'day'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="car_id" value="<?php echo $car['id']; ?>">
                        
                        <div class="form-group">
                            <label for="customer_name">Customer Name:</label>
                            <?php if (($customer_id > 0 && !empty($customer_name))): ?>
                                <input type="text" id="customer_name" value="<?php echo htmlspecialchars($customer_name); ?>" readonly style="background-color: #f8f9fa;">
                                <input type="hidden" name="customer_id" value="<?php echo $customer_id; ?>">
                            <?php else: ?>
                                <p style="color: #dc3545; font-weight: bold;">Please register as a customer first to book a car.</p>
                                <a href="register_customer.php" class="btn" style="background: linear-gradient(90deg, #28a745 0%, #20c997 100%); display: inline-block; padding: 12px 25px; text-decoration: none; border-radius: 12px; color: white; font-weight: 600; margin-top: 15px;">Register Now</a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="pickup_date">Pickup Date:</label>
                            <input type="date" name="pickup_date" id="pickup_date" required>
                        </div>
                        
                        <div class="time-group">
                            <div class="form-group">
                                <label for="pickup_time">Pickup Time:</label>
                                <input type="time" name="pickup_time" id="pickup_time" required value="09:00">
                            </div>
                            
                            <div class="form-group">
                                <label for="return_time">Return Time:</label>
                                <input type="time" name="return_time" id="return_time" required value="17:00">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="return_date">Return Date:</label>
                            <input type="date" name="return_date" id="return_date" required>
                        </div>
                        
                        <input type="submit" value="Book Car" class="btn" style="width: 100%; padding: 16px; font-size: 19px;">
                    </form>
                <?php else: ?>
                    <div style="text-align: center; padding: 50px;">
                        <h3>No Car Selected</h3>
                        <p>Please select a car to book from the <a href="browse.php">available cars</a>.</p>
                        
                        <h4 style="margin-top: 40px;">Or register as a new customer:</h4>
                        <form method="POST" action="register_customer.php">
                            <input type="submit" value="Register New Customer" class="btn" style="background: linear-gradient(90deg, #28a745 0%, #20c997 100%); padding: 16px; font-size: 19px;">
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <p>Car Rental System &copy; 2025 | Premium Vehicle Rentals</p>
        </div>
    </footer>
    
    <script>
        // Set minimum date for pickup to today
        document.getElementById('pickup_date').min = new Date().toISOString().split('T')[0];
        
        // Update return date minimum when pickup date changes
        document.getElementById('pickup_date').addEventListener('change', function() {
            document.getElementById('return_date').min = this.value;
        });
        
        // Set default times
        window.addEventListener('DOMContentLoaded', function() {
            if (!document.getElementById('pickup_time').value) {
                document.getElementById('pickup_time').value = '09:00';
            }
            if (!document.getElementById('return_time').value) {
                document.getElementById('return_time').value = '17:00';
            }
        });
    </script>
</body>
</html>