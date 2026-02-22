<?php
session_start();
include 'includes/db_connect.php';

// Initialize variables
$customer_state = '';
$customer_id = isset($_SESSION['customer_id']) ? intval($_SESSION['customer_id']) : 0;
$is_logged_in = $customer_id > 0;

// Get customer details if logged in
if ($is_logged_in) {
    $stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $customer_result = $stmt->get_result();
        $customer = $customer_result->fetch_assoc();
        $customer_state = $customer['state'] ?? '';
        $stmt->close();
    }
}

// Fetch available cars
$vehicles = array();

// Get cars
$car_sql = "SELECT *, 'car' as vehicle_type FROM cars WHERE availability = TRUE ORDER BY make, model";
$car_result = $conn->query($car_sql);

if ($car_result) {
    while ($car = $car_result->fetch_assoc()) {
        $vehicles[] = $car;
    }
}

// Get bikes
$bike_sql = "SELECT *, 'bike' as vehicle_type FROM bikes WHERE availability = TRUE ORDER BY make, model";
$bike_result = $conn->query($bike_sql);

if ($bike_result) {
    while ($bike = $bike_result->fetch_assoc()) {
        $vehicles[] = $bike;
    }
}

// Get customer's current rentals if logged in
$current_rentals = array();
if ($is_logged_in) {
    $rental_sql = "SELECT r.*, c.make, c.model, c.year, c.license_plate FROM rentals r 
                   JOIN cars c ON r.car_id = c.id 
                   WHERE r.customer_id = ? AND r.status IN ('booked', 'active')";
    $stmt = $conn->prepare($rental_sql);
    if ($stmt) {
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $rental_result = $stmt->get_result();
        while ($rental = $rental_result->fetch_assoc()) {
            $current_rentals[] = $rental;
        }
        $stmt->close();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Vehicles - Car Rental System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
        }
        
        header {
            background: #35424a;
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        header .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        header h1 {
            font-size: 26px;
        }
        
        header h1 .highlight {
            color: #667eea;
        }
        
        header nav ul {
            list-style: none;
            display: flex;
            gap: 30px;
        }
        
        header nav a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        header nav a:hover {
            color: #667eea;
        }
        
        .banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 20px;
            text-align: center;
        }
        
        .banner h1 {
            font-size: 36px;
            margin-bottom: 15px;
        }
        
        .banner p {
            font-size: 18px;
            opacity: 0.9;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .section {
            padding: 40px 0;
        }
        
        .section h2 {
            font-size: 28px;
            margin-bottom: 10px;
            color: #35424a;
        }
        
        .section-subtitle {
            color: #666;
            font-size: 16px;
            margin-bottom: 30px;
        }
        
        .vehicle-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .vehicle-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            display: flex;
            flex-direction: column;
        }
        
        .vehicle-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .vehicle-image {
            width: 100%;
            height: 200px;
            background: #f0f0f0;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: #999;
        }
        
        .vehicle-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .vehicle-info {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .vehicle-info h3 {
            font-size: 18px;
            margin-bottom: 12px;
            color: #35424a;
        }
        
        .vehicle-details {
            font-size: 14px;
            color: #666;
            margin-bottom: 15px;
            flex: 1;
        }
        
        .vehicle-details p {
            margin: 8px 0;
            display: flex;
            justify-content: space-between;
        }
        
        .vehicle-details strong {
            color: #35424a;
        }
        
        .vehicle-badge {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            width: 100%;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state h3 {
            font-size: 24px;
            margin-bottom: 15px;
            color: #35424a;
        }
        
        footer {
            background: #35424a;
            color: white;
            text-align: center;
            padding: 30px;
            margin-top: auto;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }
        
        .alert.info {
            background: #e7f3ff;
            color: #004085;
            border-color: #0056b3;
        }
        
        .alert.warning {
            background: #fff3cd;
            color: #856404;
            border-color: #ffc107;
        }
        
        .alert.success {
            background: #d4edda;
            color: #155724;
            border-color: #28a745;
        }
        
        .login-prompt {
            background: linear-gradient(135deg, #fff5e1 0%, #ffe0b2 100%);
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            margin: 30px 0;
        }
        
        .login-prompt h3 {
            margin-bottom: 15px;
            color: #35424a;
            font-size: 20px;
        }
        
        .login-prompt p {
            margin-bottom: 20px;
            color: #666;
        }
        
        .button-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .button-group a {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.3s;
        }
        
        .button-group a:hover {
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            header .container {
                flex-direction: column;
                gap: 15px;
            }
            
            header nav ul {
                flex-wrap: wrap;
                gap: 15px;
            }
            
            .banner h1 {
                font-size: 24px;
            }
            
            .vehicle-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1><span class="highlight">Car</span> Rental System</h1>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="browse.php">Browse</a></li>
                    <li><a href="<?php echo $is_logged_in ? 'dashboard.php' : 'customer_login.php'; ?>">
                        <?php echo $is_logged_in ? 'Dashboard' : 'Login'; ?>
                    </a></li>
                    <?php if (!$is_logged_in): ?>
                    <li><a href="register_customer.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <div class="banner">
        <div class="container">
            <h1>🚗 Browse Our Fleet</h1>
            <p>Find the perfect vehicle for your next journey</p>
        </div>
    </div>

    <div class="container">
        <?php if (!$is_logged_in): ?>
            <div class="alert info">
                <strong>ℹ️ Info:</strong> You're browsing as a guest. <a href="customer_login.php" style="color: #0056b3; font-weight: 600;">Login</a> or <a href="register_customer.php" style="color: #0056b3; font-weight: 600;">register</a> to book a vehicle.
            </div>
        <?php endif; ?>

        <!-- Current Rentals -->
        <?php if ($is_logged_in && count($current_rentals) > 0): ?>
        <div class="section">
            <h2>📋 Your Current Rentals</h2>
            <div class="vehicle-grid">
                <?php foreach ($current_rentals as $rental): ?>
                <div class="vehicle-card">
                    <div class="vehicle-info">
                        <span class="vehicle-badge">🚗 Active Rental</span>
                        <h3><?php echo htmlspecialchars($rental['year'] . ' ' . $rental['make'] . ' ' . $rental['model']); ?></h3>
                        <div class="vehicle-details">
                            <p><strong>License Plate:</strong> <?php echo htmlspecialchars($rental['license_plate']); ?></p>
                            <p><strong>Pickup Date:</strong> <?php echo date('M d, Y', strtotime($rental['pickup_date'])); ?></p>
                            <p><strong>Return Date:</strong> <?php echo date('M d, Y', strtotime($rental['return_date'])); ?></p>
                            <p><strong>Booking ID:</strong> #<?php echo htmlspecialchars($rental['id']); ?></p>
                        </div>
                        <a href="return_car.php?rental_id=<?php echo $rental['id']; ?>" class="btn btn-secondary">Return Vehicle</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Available Vehicles -->
        <div class="section">
            <h2>🚗 Available Vehicles</h2>
            <p class="section-subtitle">Choose from our premium collection of cars and bikes</p>
            
            <?php if (count($vehicles) > 0): ?>
                <div class="vehicle-grid">
                    <?php foreach ($vehicles as $vehicle): ?>
                    <div class="vehicle-card">
                        <div class="vehicle-image">
                            <?php 
                            $image_path = !empty($vehicle['image_path']) && file_exists($vehicle['image_path']) 
                                ? $vehicle['image_path'] 
                                : ($vehicle['vehicle_type'] == 'bike' ? 'assets/default-bike.png' : 'assets/default-car.png');
                            ?>
                            <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?>" onerror="this.src='assets/default-car.png';">
                        </div>
                        <div class="vehicle-info">
                            <span class="vehicle-badge"><?php echo $vehicle['vehicle_type'] == 'bike' ? '🏍️ Bike' : '🚗 Car'; ?></span>
                            <h3><?php echo htmlspecialchars($vehicle['year'] . ' ' . $vehicle['make'] . ' ' . $vehicle['model']); ?></h3>
                            <div class="vehicle-details">
                                <p>
                                    <strong>Color:</strong> 
                                    <span><?php echo htmlspecialchars($vehicle['color'] ?? 'N/A'); ?></span>
                                </p>
                                <p>
                                    <strong>License Plate:</strong> 
                                    <span><?php echo htmlspecialchars($vehicle['license_plate']); ?></span>
                                </p>
                                <p>
                                    <strong>Rate:</strong> 
                                    <span>₹<?php echo number_format($vehicle['hourly_rate'] ?? $vehicle['rental_rate_per_day'] ?? 0, 2); ?>/<?php echo isset($vehicle['hourly_rate']) ? 'hour' : 'day'; ?></span>
                                </p>
                                <?php if (!empty($vehicle['state'])): ?>
                                <p>
                                    <strong>Location:</strong> 
                                    <span><?php echo htmlspecialchars($vehicle['state']); ?></span>
                                </p>
                                <?php endif; ?>
                            </div>
                            <?php if ($is_logged_in): ?>
                                <a href="booking.php?<?php echo $vehicle['vehicle_type']; ?>_id=<?php echo $vehicle['id']; ?>" class="btn">
                                    Book <?php echo ucfirst($vehicle['vehicle_type']); ?>
                                </a>
                            <?php else: ?>
                                <a href="customer_login.php" class="btn">
                                    Login to Book
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h3>No Vehicles Available</h3>
                    <p>Sorry, no vehicles are currently available. Please check back soon!</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Login Prompt for Guests -->
        <?php if (!$is_logged_in): ?>
        <div class="login-prompt">
            <h3>Ready to Book a Vehicle?</h3>
            <p>Sign in to your account or create a new one to start booking amazing cars and bikes today!</p>
            <div class="button-group">
                <a href="customer_login.php">🔓 Login</a>
                <a href="register_customer.php">📝 Register</a>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; 2025 Car Rental System | All Rights Reserved | Safe & Secure</p>
    </footer>
</body>
</html>
