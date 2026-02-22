<?php
// Include database connection
include 'includes/db_connect.php';
session_start();

// Get rental ID from URL
$rental_id = isset($_GET['rental_id']) ? intval($_GET['rental_id']) : 0;

// Check if customer is logged in
$customer_id = isset($_SESSION['customer_id']) ? intval($_SESSION['customer_id']) : 0;
if ($customer_id <= 0) {
    // Redirect to login if not logged in
    header("Location: customer_login.php");
    exit();
}

// Initialize variables
$rental = null;
$customer = null;
$car = null;

if ($rental_id > 0) {
    // Fetch rental details
    $stmt = $conn->prepare("SELECT * FROM rentals WHERE id = ?");
    $stmt->bind_param("i", $rental_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $rental = $result->fetch_assoc();
    $stmt->close();
    
    if ($rental) {
        // Check if this rental belongs to the current customer
        if ($rental['customer_id'] != $customer_id) {
            // Redirect to browse page if customer is not authorized
            header("Location: browse.php");
            exit();
        }
        // Fetch customer details
        $stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->bind_param("i", $rental['customer_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $customer = $result->fetch_assoc();
        $stmt->close();
        
        // Fetch car details
        $stmt = $conn->prepare("SELECT * FROM cars WHERE id = ?");
        $stmt->bind_param("i", $rental['car_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $car = $result->fetch_assoc();
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation - Car Rental System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .confirmation-container {
            max-width: 750px;
            margin: 40px auto;
            background: white;
            padding: 50px;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
            text-align: center;
            animation: fadeInUp 0.8s ease;
        }
        
        .success-icon {
            width: 90px;
            height: 90px;
            background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            color: white;
            font-size: 45px;
            box-shadow: 0 10px 25px rgba(40, 167, 69, 0.3);
        }
        
        .section-card {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 15px;
            margin: 30px 0;
            text-align: left;
            border-left: 5px solid #667eea;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .section-title {
            margin-top: 0;
            color: #2c3e50;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
            font-size: 22px;
        }
        
        .detail-grid {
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
            text-align: right;
            font-size: 16px;
        }
        
        .actions {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 40px;
        }
        
        .btn-print {
            background: linear-gradient(90deg, #6c757d 0%, #495057 100%);
        }
        
        .btn-download-text {
            background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
        }
        
        .btn-download-html {
            background: linear-gradient(90deg, #007bff 0%, #00d4ff 100%);
        }
        
        .btn-return {
            background: linear-gradient(90deg, #ffa726 0%, #ff7043 100%);
        }
        
        .btn-home {
            background: linear-gradient(90deg, #2c3e50 0%, #4a6491 100%);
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
            .confirmation-container {
                margin: 25px;
                padding: 30px;
            }
            
            .detail-grid {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .actions .btn {
                width: 100%;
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
                    <li><a href="browse.php">Booking</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="banner">
        <div class="container">
            <h1>Booking Confirmation</h1>
            <p>Your reservation has been successfully confirmed</p>
        </div>
    </section>

    <section class="cars-section">
        <div class="container">
            <?php if ($rental && $customer && $car): ?>
                <div class="confirmation-container">
                    <div class="success-icon">✓</div>
                    <h2 style="color: #28a745;">Booking Successful!</h2>
                    <p style="font-size: 18px; margin-bottom: 40px;">Thank you for your booking. Here are your booking details:</p>
                    
                    <div class="section-card">
                        <h3 class="section-title">Booking Reference</h3>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <span class="detail-label">Reference ID:</span>
                                <span class="detail-value">#<?php echo $rental['id']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Booking Date:</span>
                                <span class="detail-value"><?php echo date('F j, Y', strtotime($rental['booking_date'])); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="section-card">
                        <h3 class="section-title">Customer Details</h3>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <span class="detail-label">Name:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Email:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($customer['email']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Phone:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($customer['phone']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Driving License:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($customer['driving_license_number']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Address:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($customer['address']); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="section-card">
                        <h3 class="section-title">Car Details</h3>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <span class="detail-label">Vehicle:</span>
                                <span class="detail-value"><?php echo $car['year'] . ' ' . $car['make'] . ' ' . $car['model']; ?></span>
                            </div>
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
                    
                    <div class="section-card">
                        <h3 class="section-title">Rental Period</h3>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <span class="detail-label">Pickup Date:</span>
                                <span class="detail-value"><?php echo date('F j, Y', strtotime($rental['pickup_date'])); ?></span>
                            </div>
                            <?php if (isset($rental['pickup_time'])): ?>
                            <div class="detail-item">
                                <span class="detail-label">Pickup Time:</span>
                                <span class="detail-value"><?php echo date('g:i A', strtotime($rental['pickup_time'])); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="detail-item">
                                <span class="detail-label">Return Date:</span>
                                <span class="detail-value"><?php echo date('F j, Y', strtotime($rental['return_date'])); ?></span>
                            </div>
                            <?php if (isset($rental['return_time'])): ?>
                            <div class="detail-item">
                                <span class="detail-label">Return Time:</span>
                                <span class="detail-value"><?php echo date('g:i A', strtotime($rental['return_time'])); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php 
                            // Calculate hours if time fields exist
                            if (isset($rental['pickup_time']) && isset($rental['return_time'])) {
                                $pickup_datetime = new DateTime($rental['pickup_date'] . ' ' . $rental['pickup_time']);
                                $return_datetime = new DateTime($rental['return_date'] . ' ' . $rental['return_time']);
                                
                                $interval = $pickup_datetime->diff($return_datetime);
                                $hours = ($interval->days * 24) + $interval->h + ($interval->i / 60);
                                
                                echo '<div class="detail-item">';
                                echo '<span class="detail-label">Total Hours:</span>';
                                echo '<span class="detail-value">' . number_format($hours, 2) . ' hours</span>';
                                echo '</div>';
                            }
                            ?>
                            
                            <div class="detail-item">
                                <span class="detail-label">Total Cost:</span>
                                <span class="detail-value" style="font-weight: bold; color: #e8491d; font-size: 18px;">₹<?php echo number_format($rental['total_cost'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="section-card" style="border-left-color: #ffa726; background: #fff3cd;">
                        <h3 class="section-title">Important Note</h3>
                        <p>This car must be returned with:</p>
                        <ul style="text-align: left; margin: 15px 0; padding-left: 20px; font-size: 16px;">
                            <li>Original Driving License</li>
                            <li>Aadhar Card (Xerox copy)</li>
                        </ul>
                        <p style="font-weight: bold; color: #d35400; font-size: 16px;">These documents will be returned to you when you return the car.</p>
                    </div>
                    
                    <div class="actions">
                        <button class="btn btn-print" onclick="window.print()" style="padding: 16px 30px; font-size: 17px;">Print Receipt</button>
                        <a href="download_bill.php?rental_id=<?php echo $rental['id']; ?>" class="btn btn-download-text" style="padding: 16px 30px; font-size: 17px;">Download Bill (Text)</a>
                        <a href="download_bill.php?rental_id=<?php echo $rental['id']; ?>&format=html" class="btn btn-download-html" style="padding: 16px 30px; font-size: 17px;">Download Bill (HTML)</a>
                        <a href="return_car.php?rental_id=<?php echo $rental['id']; ?>" class="btn btn-return" style="padding: 16px 30px; font-size: 17px;">Return Car</a>
                        <a href="browse.php" class="btn btn-home" style="padding: 16px 30px; font-size: 17px;">Back to Home</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="confirmation-container">
                    <h2 style="color: #dc3545;">Invalid Booking Reference</h2>
                    <p style="font-size: 18px; margin: 20px 0;">Please check your booking details or contact support.</p>
                    <a href="browse.php" class="btn btn-home" style="margin-top: 25px; padding: 16px 30px; font-size: 17px;">Back to Home</a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <footer>
        <div class="container">
            <p>Car Rental System &copy; 2025 | Premium Vehicle Rentals</p>
        </div>
    </footer>
</body>
</html>