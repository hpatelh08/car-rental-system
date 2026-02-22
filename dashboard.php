<?php
session_start();
// Include database connection
include 'includes/db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php");
    exit();
}

$customer_id = $_SESSION['customer_id'];
$customer_name = $_SESSION['customer_name'];

// Get customer details
$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer_result = $stmt->get_result();
$customer = $customer_result->fetch_assoc();
$stmt->close();

// Handle vehicle type selection for adding vehicle
$vehicle_type = '';
if (isset($_GET['add_vehicle'])) {
    $vehicle_type = $_GET['add_vehicle'];
}

// Handle vehicle submission
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['vehicle_type'])) {
    $vehicle_type = $_POST['vehicle_type'];
    
    if ($vehicle_type == 'car') {
        $make = trim($_POST['make']);
        $model = trim($_POST['model']);
        $year = intval($_POST['year']);
        $color = trim($_POST['color']);
        $license_plate = trim($_POST['license_plate']);
        $hourly_rate = floatval($_POST['hourly_rate']);
        $available_from = $_POST['available_from'];
        $available_to = $_POST['available_to'];
        $state = trim($_POST['state']);
        
        // Basic validation
        if (empty($make) || empty($model) || empty($year) || empty($color) || empty($license_plate) || empty($hourly_rate)) {
            $message = "All fields are required.";
            $message_type = "error";
        } elseif ($year < 1900 || $year > date('Y') + 1) {
            $message = "Please enter a valid year.";
            $message_type = "error";
        } elseif (empty($hourly_rate) || $hourly_rate <= 0) {
            $message = "Hourly rate must be greater than zero.";
            $message_type = "error";
        } else {
            // Check if license plate already exists
            $stmt = $conn->prepare("SELECT id FROM cars WHERE license_plate = ?");
            $stmt->bind_param("s", $license_plate);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $message = "A car with this license plate already exists.";
                $message_type = "error";
            } else {
                // Insert car into database
                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, hourly_rate, available_from, available_to, state, availability, customer_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)");
                $stmt->bind_param("ssissdsssi", $make, $model, $year, $color, $license_plate, $hourly_rate, $available_from, $available_to, $state, $customer_id);
                
                if ($stmt->execute()) {
                    $message = "Car added successfully!";
                    $message_type = "success";
                    // Clear form values
                    $make = '';
                    $model = '';
                    $year = '';
                    $color = '';
                    $license_plate = '';
                    $hourly_rate = '';
                    $available_from = '';
                    $available_to = '';
                    $state = '';
                } else {
                    $message = "Error adding car. Please try again.";
                    $message_type = "error";
                }
                $stmt->close();
            }
        }
    } elseif ($vehicle_type == 'bike') {
        $make = trim($_POST['make']);
        $model = trim($_POST['model']);
        $year = intval($_POST['year']);
        $color = trim($_POST['color']);
        $license_plate = trim($_POST['license_plate']);
        $hourly_rate = floatval($_POST['hourly_rate']);
        $available_from = $_POST['available_from'];
        $available_to = $_POST['available_to'];
        $state = trim($_POST['state']);
        
        // Basic validation
        if (empty($make) || empty($model) || empty($year) || empty($color) || empty($license_plate) || empty($hourly_rate)) {
            $message = "All fields are required.";
            $message_type = "error";
        } elseif ($year < 1900 || $year > date('Y') + 1) {
            $message = "Please enter a valid year.";
            $message_type = "error";
        } elseif (empty($hourly_rate) || $hourly_rate <= 0) {
            $message = "Hourly rate must be greater than zero.";
            $message_type = "error";
        } else {
            // Check if license plate already exists
            $stmt = $conn->prepare("SELECT id FROM bikes WHERE license_plate = ?");
            $stmt->bind_param("s", $license_plate);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $message = "A bike with this license plate already exists.";
                $message_type = "error";
            } else {
                // Insert bike into database
                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, hourly_rate, available_from, available_to, state, availability, customer_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)");
                $stmt->bind_param("ssissdsssi", $make, $model, $year, $color, $license_plate, $hourly_rate, $available_from, $available_to, $state, $customer_id);
                
                if ($stmt->execute()) {
                    $message = "Bike added successfully!";
                    $message_type = "success";
                    // Clear form values
                    $make = '';
                    $model = '';
                    $year = '';
                    $color = '';
                    $license_plate = '';
                    $hourly_rate = '';
                    $available_from = '';
                    $available_to = '';
                    $state = '';
                } else {
                    $message = "Error adding bike. Please try again.";
                    $message_type = "error";
                }
                $stmt->close();
            }
        }
    }
}

// Get customer's vehicles (both cars and bikes)
// First get cars
$cars_stmt = $conn->prepare("SELECT *, 'car' as vehicle_type FROM cars WHERE customer_id = ?");
$cars_stmt->bind_param("i", $customer_id);
$cars_stmt->execute();
$cars_result = $cars_stmt->get_result();
$cars_stmt->close();

// Then get bikes
$bikes_stmt = $conn->prepare("SELECT *, 'bike' as vehicle_type FROM bikes WHERE customer_id = ?");
$bikes_stmt->bind_param("i", $customer_id);
$bikes_stmt->execute();
$bikes_result = $bikes_stmt->get_result();
$bikes_stmt->close();

// Combine results for display
$vehicles = array();
while ($car = $cars_result->fetch_assoc()) {
    $vehicles[] = $car;
}
while ($bike = $bikes_result->fetch_assoc()) {
    $vehicles[] = $bike;
}

// Get customer's rentals (orders) for both cars and bikes they own
// First get rentals for cars owned by the customer
$rentals_cars_stmt = $conn->prepare("SELECT r.*, c.make, c.model, c.year, c.license_plate, 'car' as vehicle_type FROM rentals r JOIN cars c ON r.car_id = c.id WHERE c.customer_id = ? AND r.car_id IS NOT NULL ORDER BY r.booking_date DESC");
$rentals_cars_stmt->bind_param("i", $customer_id);
$rentals_cars_stmt->execute();
$rentals_cars_result = $rentals_cars_stmt->get_result();
$rentals_cars_stmt->close();

// Then get rentals for bikes owned by the customer
$rentals_bikes_stmt = $conn->prepare("SELECT r.*, b.make, b.model, b.year, b.license_plate, 'bike' as vehicle_type FROM rentals r JOIN bikes b ON r.bike_id = b.id WHERE b.customer_id = ? AND r.bike_id IS NOT NULL ORDER BY r.booking_date DESC");
$rentals_bikes_stmt->bind_param("i", $customer_id);
$rentals_bikes_stmt->execute();
$rentals_bikes_result = $rentals_bikes_stmt->get_result();
$rentals_bikes_stmt->close();

// Combine results
$rentals_data = array();
while ($rental = $rentals_cars_result->fetch_assoc()) {
    $rentals_data[] = $rental;
}
while ($rental = $rentals_bikes_result->fetch_assoc()) {
    $rentals_data[] = $rental;
}

// Sort by booking date
usort($rentals_data, function($a, $b) {
    return strtotime($b['booking_date']) - strtotime($a['booking_date']);
});

// Get vehicles (cars and bikes) that need to be returned today
// First get cars
$return_cars_stmt = $conn->prepare("SELECT r.*, c.make, c.model, c.license_plate, 'car' as vehicle_type FROM rentals r JOIN cars c ON r.car_id = c.id WHERE c.customer_id = ? AND r.return_date = CURDATE() AND r.status = 'active' AND r.car_id IS NOT NULL");
$return_cars_stmt->bind_param("i", $customer_id);
$return_cars_stmt->execute();
$return_cars_result = $return_cars_stmt->get_result();
$return_cars_stmt->close();

// Then get bikes
$return_bikes_stmt = $conn->prepare("SELECT r.*, b.make, b.model, b.license_plate, 'bike' as vehicle_type FROM rentals r JOIN bikes b ON r.bike_id = b.id WHERE b.customer_id = ? AND r.return_date = CURDATE() AND r.status = 'active' AND r.bike_id IS NOT NULL");
$return_bikes_stmt->bind_param("i", $customer_id);
$return_bikes_stmt->execute();
$return_bikes_result = $return_bikes_stmt->get_result();
$return_bikes_stmt->close();

// Combine results
$return_today_data = array();
while ($return = $return_cars_result->fetch_assoc()) {
    $return_today_data[] = $return;
}
while ($return = $return_bikes_result->fetch_assoc()) {
    $return_today_data[] = $return;
}

// Get vehicles (cars and bikes) that are given today
// First get cars
$given_cars_stmt = $conn->prepare("SELECT r.*, c.make, c.model, c.license_plate, 'car' as vehicle_type FROM rentals r JOIN cars c ON r.car_id = c.id WHERE c.customer_id = ? AND r.pickup_date = CURDATE() AND r.status = 'active' AND r.car_id IS NOT NULL");
$given_cars_stmt->bind_param("i", $customer_id);
$given_cars_stmt->execute();
$given_cars_result = $given_cars_stmt->get_result();
$given_cars_stmt->close();

// Then get bikes
$given_bikes_stmt = $conn->prepare("SELECT r.*, b.make, b.model, b.license_plate, 'bike' as vehicle_type FROM rentals r JOIN bikes b ON r.bike_id = b.id WHERE b.customer_id = ? AND r.pickup_date = CURDATE() AND r.status = 'active' AND r.bike_id IS NOT NULL");
$given_bikes_stmt->bind_param("i", $customer_id);
$given_bikes_stmt->execute();
$given_bikes_result = $given_bikes_stmt->get_result();
$given_bikes_stmt->close();

// Combine results
$given_today_data = array();
while ($given = $given_cars_result->fetch_assoc()) {
    $given_today_data[] = $given;
}
while ($given = $given_bikes_result->fetch_assoc()) {
    $given_today_data[] = $given;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - Car Rental System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 20px 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #2c3e50;
            margin: 0;
            font-size: 2rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(90deg, #007bff 0%, #00d4ff 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
        }
        
        .logout-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover {
            background: #c82333;
            transform: translateY(-2px);
        }
        
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .welcome-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            text-align: center;
        }
        
        .welcome-card h2 {
            color: #2c3e50;
            margin-top: 0;
        }
        
        .options-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .option-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .option-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        
        .option-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }
        
        .option-card h3 {
            color: #2c3e50;
            margin: 0 0 15px 0;
        }
        
        .option-card p {
            color: #666;
            margin-bottom: 20px;
        }
        
        .btn-primary {
            display: inline-block;
            background: linear-gradient(90deg, #007bff 0%, #00d4ff 100%);
            color: white;
            padding: 12px 25px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,123,255,0.3);
        }
        
        .section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .section h2 {
            color: #2c3e50;
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
            margin-top: 0;
        }
        
        .vehicle-form {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
        }
        
        .btn-submit {
            background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
            width: 100%;
            padding: 15px;
            font-size: 18px;
            font-weight: 600;
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #007bff;
            text-decoration: none;
            font-weight: 600;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }
        
        tr:hover {
            background-color: #f8f9fa;
        }
        
        .message {
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 600;
        }
        
        .message.success {
            background: linear-gradient(90deg, #d4edda 0%, #a2dca5 100%);
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: linear-gradient(90deg, #f8d7da 0%, #f1b0b7 100%);
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .message.info {
            background: linear-gradient(90deg, #cce5ff 0%, #99ccff 100%);
            color: #004085;
            border: 1px solid #b8daff;
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .options-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1><span style="color: #007bff;">Car</span> Rental System</h1>
            <div class="user-info">
                <div class="user-avatar"><?php echo substr($customer['first_name'], 0, 1); ?></div>
                <div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></div>
                    <div style="font-size: 14px; color: #666;">Customer</div>
                </div>
                <a href="customer_logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <div class="welcome-card">
            <h2>Welcome, <?php echo htmlspecialchars($customer['first_name']); ?>!</h2>
            <p>Manage your vehicles, rentals, and bookings all in one place</p>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Display customer's vehicles -->
        <div class="section">
            <h2>Your Vehicles</h2>
            <?php if (count($vehicles) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Make & Model</th>
                            <th>Year</th>
                            <th>License Plate</th>
                            <th>Hourly Rate</th>
                            <th>Availability</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <tr>
                                <td><?php echo ucfirst($vehicle['vehicle_type']); ?></td>
                                <td><?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?></td>
                                <td><?php echo htmlspecialchars($vehicle['year']); ?></td>
                                <td><?php echo htmlspecialchars($vehicle['license_plate']); ?></td>
                                <td>₹<?php echo number_format($vehicle['hourly_rate'], 2); ?></td>
                                <td>
                                    <span style="padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: 600;
                                        <?php 
                                            if ($vehicle['availability']) echo 'background: #d4edda; color: #155724;';
                                            else echo 'background: #f8d7da; color: #721c24;';
                                        ?>">
                                        <?php echo $vehicle['availability'] ? 'Available' : 'Not Available'; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>You haven't added any vehicles yet.</p>
                <a href="?add_vehicle=car_bike" class="btn-primary" style="display: inline-block; margin-top: 15px;">Add Your First Vehicle</a>
            <?php endif; ?>
        </div>
        
        <?php if (empty($vehicle_type)): ?>
            <div class="options-grid">
                <div class="option-card" onclick="window.location.href='?add_vehicle=car_bike'">
                    <div class="option-icon">🚗</div>
                    <h3>Add Your Car/Bike on Rent</h3>
                    <p>List your vehicle for others to rent and start earning income</p>
                    <a href="?add_vehicle=car_bike" class="btn-primary">Add Vehicle</a>
                </div>
                
                <div class="option-card" onclick="window.location.href='#your-orders'">
                    <div class="option-icon">📋</div>
                    <h3>Your Orders</h3>
                    <p>View your rental history and current bookings</p>
                    <a href="#your-orders" class="btn-primary">View Orders</a>
                </div>
                
                <div class="option-card" onclick="window.location.href='#return-today'">
                    <div class="option-icon">↩️</div>
                    <h3>Return Car Today</h3>
                    <p>See which vehicles you need to return today</p>
                    <a href="#return-today" class="btn-primary">View Returns</a>
                </div>
                
                <div class="option-card" onclick="window.location.href='#given-today'">
                    <div class="option-icon">📤</div>
                    <h3>Today Given Cars/Bikes</h3>
                    <p>Vehicles you're giving out today</p>
                    <a href="#given-today" class="btn-primary">View Given</a>
                </div>
                
                <div class="option-card" onclick="window.location.href='browse.php'">
                    <div class="option-icon">🔍</div>
                    <h3>Book a Vehicle</h3>
                    <p>Browse and rent cars or bikes from your state</p>
                    <a href="browse.php" class="btn-primary">Start Booking</a>
                </div>
            </div>
            
            <div class="section" id="your-orders">
                <h2>Your Orders</h2>
                <?php if (count($rentals_data) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Vehicle</th>
                                <th>Pickup Date</th>
                                <th>Return Date</th>
                                <th>Total Cost</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rentals_data as $rental): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($rental['year'] . ' ' . $rental['make'] . ' ' . $rental['model']) . ' (' . ucfirst($rental['vehicle_type']) . ')'; ?></td>
                                    <td><?php echo date('M j, Y', strtotime($rental['pickup_date'])); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($rental['return_date'])); ?></td>
                                    <td>₹<?php echo number_format($rental['total_cost'], 2); ?></td>
                                    <td>
                                        <span style="padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: 600;
                                            <?php 
                                                if ($rental['status'] == 'completed') echo 'background: #d4edda; color: #155724;';
                                                elseif ($rental['status'] == 'active') echo 'background: #cce5ff; color: #004085;';
                                                elseif ($rental['status'] == 'booked') echo 'background: #fff3cd; color: #856404;';
                                                else echo 'background: #f8d7da; color: #721c24;';
                                            ?>">
                                            <?php echo ucfirst($rental['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No one has rented your vehicles yet.</p>
                <?php endif; ?>
            </div>
            
            <div class="section" id="return-today">
                <h2>Return Car Today</h2>
                <?php if (count($return_today_data) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Vehicle</th>
                                <th>License Plate</th>
                                <th>Pickup Date</th>
                                <th>Return Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($return_today_data as $return): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($return['year'] . ' ' . $return['make'] . ' ' . $return['model']) . ' (' . ucfirst($return['vehicle_type']) . ')'; ?></td>
                                    <td><?php echo htmlspecialchars($return['license_plate']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($return['pickup_date'])); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($return['return_date'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No vehicles need to be returned today.</p>
                <?php endif; ?>
            </div>
            
            <div class="section" id="given-today">
                <h2>Today Given Cars/Bikes</h2>
                <?php if (count($given_today_data) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Vehicle</th>
                                <th>License Plate</th>
                                <th>Pickup Date</th>
                                <th>Return Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($given_today_data as $given): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($given['year'] . ' ' . $given['make'] . ' ' . $given['model']) . ' (' . ucfirst($given['vehicle_type']) . ')'; ?></td>
                                    <td><?php echo htmlspecialchars($given['license_plate']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($given['pickup_date'])); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($given['return_date'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No vehicles are being given out today.</p>
                <?php endif; ?>
            </div>
        <?php elseif ($vehicle_type == 'car_bike'): ?>
            <div class="section">
                <h2>Add Your Car/Bike on Rent</h2>
                <p>Please select the type of vehicle you want to add:</p>
                
                <div style="display: flex; gap: 20px; margin: 30px 0;">
                    <div class="option-card" style="flex: 1;" onclick="window.location.href='?add_vehicle=car'">
                        <div class="option-icon">🚗</div>
                        <h3>Car</h3>
                        <p>Add a car for rent</p>
                        <button class="btn-primary" onclick="window.location.href='?add_vehicle=car'">Add Car</button>
                    </div>
                    
                    <div class="option-card" style="flex: 1;" onclick="window.location.href='?add_vehicle=bike'">
                        <div class="option-icon">🏍️</div>
                        <h3>Bike</h3>
                        <p>Add a bike for rent</p>
                        <button class="btn-primary" onclick="window.location.href='?add_vehicle=bike'">Add Bike</button>
                    </div>
                </div>
                
                <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
            </div>
        <?php elseif ($vehicle_type == 'car'): ?>
            <div class="section">
                <h2>Add Car for Rent</h2>
                <form method="POST" action="" class="vehicle-form">
                    <input type="hidden" name="vehicle_type" value="car">
                    
                    <div class="form-group">
                        <label for="make">Car Make:</label>
                        <input type="text" name="make" id="make" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="model">Car Model:</label>
                        <input type="text" name="model" id="model" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="year">Year:</label>
                        <input type="number" name="year" id="year" min="1900" max="<?php echo date('Y') + 1; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="color">Color:</label>
                        <input type="text" name="color" id="color" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="license_plate">License Plate:</label>
                        <input type="text" name="license_plate" id="license_plate" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="hourly_rate">Hourly Rate (₹):</label>
                        <input type="number" name="hourly_rate" id="hourly_rate" min="0" step="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="available_from">Available From:</label>
                        <input type="date" name="available_from" id="available_from">
                    </div>
                    
                    <div class="form-group">
                        <label for="available_to">Available To:</label>
                        <input type="date" name="available_to" id="available_to">
                    </div>
                    
                    <div class="form-group">
                        <label for="state">State (Gujarat Districts):</label>
                        <select name="state" id="state">
                            <option value="">-- Select District --</option>
                            <option value="Ahmedabad">Ahmedabad</option>
                            <option value="Amreli">Amreli</option>
                            <option value="Anand">Anand</option>
                            <option value="Aravalli">Aravalli</option>
                            <option value="Banaskantha">Banaskantha</option>
                            <option value="Bharuch">Bharuch</option>
                            <option value="Bhavnagar">Bhavnagar</option>
                            <option value="Botad">Botad</option>
                            <option value="Chhota Udaipur">Chhota Udaipur</option>
                            <option value="Dahod">Dahod</option>
                            <option value="Dang">Dang</option>
                            <option value="Devbhoomi Dwarka">Devbhoomi Dwarka</option>
                            <option value="Gandhinagar">Gandhinagar</option>
                            <option value="Gir Somnath">Gir Somnath</option>
                            <option value="Jamnagar">Jamnagar</option>
                            <option value="Junagadh">Junagadh</option>
                            <option value="Kheda">Kheda</option>
                            <option value="Kutch">Kutch</option>
                            <option value="Mahisagar">Mahisagar</option>
                            <option value="Mehsana">Mehsana</option>
                            <option value="Morbi">Morbi</option>
                            <option value="Narmada">Narmada</option>
                            <option value="Navsari">Navsari</option>
                            <option value="Panchmahal">Panchmahal</option>
                            <option value="Patan">Patan</option>
                            <option value="Porbandar">Porbandar</option>
                            <option value="Rajkot">Rajkot</option>
                            <option value="Sabarkantha">Sabarkantha</option>
                            <option value="Surat">Surat</option>
                            <option value="Surendranagar">Surendranagar</option>
                            <option value="Tapi">Tapi</option>
                            <option value="Vadodara">Vadodara</option>
                            <option value="Valsad">Valsad</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn-primary btn-submit">Add Car</button>
                </form>
                
                <a href="?add_vehicle=car_bike" class="back-link">← Back to Vehicle Type Selection</a>
            </div>
        <?php elseif ($vehicle_type == 'bike'): ?>
            <div class="section">
                <h2>Add Bike for Rent</h2>
                <form method="POST" action="" class="vehicle-form">
                    <input type="hidden" name="vehicle_type" value="bike">
                    
                    <div class="form-group">
                        <label for="make">Bike Make:</label>
                        <input type="text" name="make" id="make" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="model">Bike Model:</label>
                        <input type="text" name="model" id="model" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="year">Year:</label>
                        <input type="number" name="year" id="year" min="1900" max="<?php echo date('Y') + 1; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="color">Color:</label>
                        <input type="text" name="color" id="color" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="license_plate">License Plate:</label>
                        <input type="text" name="license_plate" id="license_plate" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="hourly_rate">Hourly Rate (₹):</label>
                        <input type="number" name="hourly_rate" id="hourly_rate" min="0" step="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="available_from">Available From:</label>
                        <input type="date" name="available_from" id="available_from">
                    </div>
                    
                    <div class="form-group">
                        <label for="available_to">Available To:</label>
                        <input type="date" name="available_to" id="available_to">
                    </div>
                    
                    <div class="form-group">
                        <label for="state">State (Gujarat Districts):</label>
                        <select name="state" id="state">
                            <option value="">-- Select District --</option>
                            <option value="Ahmedabad">Ahmedabad</option>
                            <option value="Amreli">Amreli</option>
                            <option value="Anand">Anand</option>
                            <option value="Aravalli">Aravalli</option>
                            <option value="Banaskantha">Banaskantha</option>
                            <option value="Bharuch">Bharuch</option>
                            <option value="Bhavnagar">Bhavnagar</option>
                            <option value="Botad">Botad</option>
                            <option value="Chhota Udaipur">Chhota Udaipur</option>
                            <option value="Dahod">Dahod</option>
                            <option value="Dang">Dang</option>
                            <option value="Devbhoomi Dwarka">Devbhoomi Dwarka</option>
                            <option value="Gandhinagar">Gandhinagar</option>
                            <option value="Gir Somnath">Gir Somnath</option>
                            <option value="Jamnagar">Jamnagar</option>
                            <option value="Junagadh">Junagadh</option>
                            <option value="Kheda">Kheda</option>
                            <option value="Kutch">Kutch</option>
                            <option value="Mahisagar">Mahisagar</option>
                            <option value="Mehsana">Mehsana</option>
                            <option value="Morbi">Morbi</option>
                            <option value="Narmada">Narmada</option>
                            <option value="Navsari">Navsari</option>
                            <option value="Panchmahal">Panchmahal</option>
                            <option value="Patan">Patan</option>
                            <option value="Porbandar">Porbandar</option>
                            <option value="Rajkot">Rajkot</option>
                            <option value="Sabarkantha">Sabarkantha</option>
                            <option value="Surat">Surat</option>
                            <option value="Surendranagar">Surendranagar</option>
                            <option value="Tapi">Tapi</option>
                            <option value="Vadodara">Vadodara</option>
                            <option value="Valsad">Valsad</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn-primary btn-submit">Add Bike</button>
                </form>
                
                <a href="?add_vehicle=car_bike" class="back-link">← Back to Vehicle Type Selection</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>