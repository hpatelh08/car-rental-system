<?php
// Include database connection
include 'includes/db_connect.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php");
    exit();
}

$customer_id = $_SESSION['customer_id'];

// Get customer details to get their state
$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer_result = $stmt->get_result();
$customer = $customer_result->fetch_assoc();
$stmt->close();

// Fetch available cars and bikes from database filtered by customer's state
// Get current date
$current_date = date('Y-m-d');

// Query to fetch available cars that are within their availability dates and match customer's state
$car_sql = "SELECT *, 'car' as vehicle_type FROM cars WHERE availability = 1 AND (available_from IS NULL OR available_from <= '$current_date') AND (available_to IS NULL OR available_to >= '$current_date') AND (state = ? OR state IS NULL OR state = '')";
$car_stmt = $conn->prepare($car_sql);
$customer_state = $customer['state'] ?? '';
$car_stmt->bind_param("s", $customer_state);
$car_stmt->execute();
$car_result = $car_stmt->get_result();
$car_stmt->close();

// Query to fetch available bikes that are within their availability dates and match customer's state
$bike_sql = "SELECT *, 'bike' as vehicle_type FROM bikes WHERE availability = 1 AND (available_from IS NULL OR available_from <= '$current_date') AND (available_to IS NULL OR available_to >= '$current_date') AND (state = ? OR state IS NULL OR state = '')";
$bike_stmt = $conn->prepare($bike_sql);
$bike_stmt->bind_param("s", $customer_state);
$bike_stmt->execute();
$bike_result = $bike_stmt->get_result();
$bike_stmt->close();

// Combine car and bike results
$vehicles = array();
while ($car = $car_result->fetch_assoc()) {
    $vehicles[] = $car;
}
while ($bike = $bike_result->fetch_assoc()) {
    $vehicles[] = $bike;
}

// Fetch rented cars for current customer only (for return option)
$customer_id = isset($_SESSION['customer_id']) ? intval($_SESSION['customer_id']) : 0;
if ($customer_id > 0) {
    $rented_sql = "SELECT r.*, c.make, c.model, c.year, c.license_plate FROM rentals r 
                   JOIN cars c ON r.car_id = c.id 
                   WHERE r.customer_id = ? AND (r.status = 'booked' OR r.status = 'active')";
    $stmt = $conn->prepare($rented_sql);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $rented_result = $stmt->get_result();
    $stmt->close();
} else {
    // No customer logged in, so no rented cars to show
    $rented_result = $conn->query("SELECT * FROM rentals WHERE 1=0"); // Empty result
}

// Handle feedback submission
$message = '';
$feedback_messages = [];

// Check for error messages
if (isset($_GET['error']) && $_GET['error'] == 'car_not_available') {
    $message = "Sorry, the car you selected is no longer available. Please choose another car.";
}

// Check if feedback table exists
$table_check = $conn->query("SHOW TABLES LIKE 'feedback'");
if ($table_check->num_rows > 0) {
    // Handle feedback submission
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_feedback'])) {
        $customer_name = trim($_POST['customer_name']);
        $customer_email = trim($_POST['customer_email']);
        $feedback_text = trim($_POST['feedback_text']);
        
        if (empty($customer_name) || empty($feedback_text)) {
            $message = "Name and feedback are required.";
        } else {
            // Insert feedback into database
            $stmt = $conn->prepare("INSERT INTO feedback (customer_name, customer_email, feedback_text) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $customer_name, $customer_email, $feedback_text);
            
            if ($stmt->execute()) {
                $message = "Thank you for your feedback!";
            } else {
                $message = "Error submitting feedback. Please try again.";
            }
            $stmt->close();
        }
    }

    // Fetch feedback from database
    $feedback_result = $conn->query("SELECT * FROM feedback ORDER BY created_at DESC LIMIT 5");
    if ($feedback_result && $feedback_result->num_rows > 0) {
        while($row = $feedback_result->fetch_assoc()) {
            $feedback_messages[] = $row;
        }
    }
} else {
    // Simulate some feedback messages if table doesn't exist
    $feedback_messages = [
        ["customer_name" => "John Doe", "feedback_text" => "Great service! The car was clean and well-maintained.", "created_at" => date('Y-m-d H:i:s')],
        ["customer_name" => "Jane Smith", "feedback_text" => "Smooth booking process and friendly staff. Will rent again!", "created_at" => date('Y-m-d H:i:s', strtotime('-1 day'))],
        ["customer_name" => "Robert Johnson", "feedback_text" => "The car exceeded my expectations. Highly recommended!", "created_at" => date('Y-m-d H:i:s', strtotime('-2 days'))]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Rental System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;500;600;700&display=swap" rel="stylesheet">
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
                    <li><a href="browse.php" class="current">Booking</a></li>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <?php if ($table_check && $table_check->num_rows > 0): ?>
                    <li><a href="#feedback">Feedback</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <section class="banner">
        <div class="container">
            <h1>Rent Your Dream Vehicle</h1>
            <p>Quality cars and bikes at affordable prices with flexible rental options</p>
        </div>
    </section>

    <?php if (!empty($message)): ?>
        <div style="padding: 20px; border-radius: 12px; margin: 20px auto; max-width: 800px; 
            <?php echo strpos($message, 'Sorry') !== false ? 'background: linear-gradient(90deg, #f8d7da 0%, #f1b0b7 100%); color: #721c24; border: 1px solid #f5c6cb; box-shadow: 0 5px 15px rgba(248, 215, 218, 0.3);' : 'background: linear-gradient(90deg, #d4edda 0%, #a2dca5 100%); color: #155724; border: 1px solid #c3e6cb; box-shadow: 0 5px 15px rgba(212, 237, 218, 0.3);'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($rented_result->num_rows > 0): ?>
    <section class="cars-section">
        <div class="container">
            <h2>Your Current Rentals</h2>
            <div class="car-grid">
                <?php
                while($row = $rented_result->fetch_assoc()) {
                    echo '<div class="car-card">';
                    echo '<h3>' . $row['year'] . ' ' . $row['make'] . ' ' . $row['model'] . '</h3>';
                    echo '<div class="car-details">';
                    echo '<p><strong>License Plate:</strong> ' . $row['license_plate'] . '</p>';
                    echo '<p><strong>Rental Period:</strong> ' . date('M j, Y', strtotime($row['pickup_date'])) . ' to ' . date('M j, Y', strtotime($row['return_date'])) . '</p>';
                    echo '<p><strong>Booking ID:</strong> #' . $row['id'] . '</p>';
                    echo '</div>';
                    echo '<a href="return_car.php?rental_id=' . $row['id'] . '" class="btn" style="background: linear-gradient(90deg, #ffa726 0%, #ff7043 100%);">Return Car</a>';
                    echo '</div>';
                }
                ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="cars-section">
        <div class="container">
            <h2>Available Vehicles in <?php echo !empty($customer['state']) ? htmlspecialchars($customer['state']) : 'Your State'; ?></h2>
            <div class="car-grid">
                <?php
                if (count($vehicles) > 0) {
                    // Check if hourly_rate column exists for cars
                    $checkColumnSql = "SHOW COLUMNS FROM cars LIKE 'hourly_rate'";
                    $columnResult = $conn->query($checkColumnSql);
                    $hourlyRateColumnExists = ($columnResult && $columnResult->num_rows > 0);
                    
                    foreach($vehicles as $row) {
                        echo '<div class="car-card">';
                        // Check if image exists, otherwise use placeholder
                        $image_path = !empty($row['image_path']) && file_exists($row['image_path']) ? $row['image_path'] : ($row['vehicle_type'] == 'bike' ? 'assets/default-bike.png' : 'assets/default-car.png');
                        echo '<img src="' . $image_path . '" alt="' . $row['make'] . ' ' . $row['model'] . '">';
                        echo '<h3>' . $row['year'] . ' ' . $row['make'] . ' ' . $row['model'] . ' (' . ucfirst($row['vehicle_type']) . ')</h3>';
                        echo '<div class="car-details">';
                        echo '<p><strong>Color:</strong> <span>' . $row['color'] . '</span></p>';
                        echo '<p><strong>License Plate:</strong> <span>' . $row['license_plate'] . '</span></p>';
                        echo '<p><strong>Rental Rate:</strong> <span>₹' . ($hourlyRateColumnExists ? $row['hourly_rate'] : $row['rental_rate_per_day']) . ' per ' . ($hourlyRateColumnExists ? 'hour' : 'day') . '</span></p>';
                                                
                                                // Display state if it exists
                                                if (!empty($row['state'])) {
                                                    echo '<p><strong>State:</strong> <span>' . $row['state'] . '</span></p>';
                                                }
                                                
                                                // Display availability dates if they exist
                                                if (!empty($row['available_from']) || !empty($row['available_to'])) {
                                                    echo '<p><strong>Available:</strong> ';
                                                    if (!empty($row['available_from']) && !empty($row['available_to'])) {
                                                        echo '<span>' . date('M j, Y', strtotime($row['available_from'])) . ' to ' . date('M j, Y', strtotime($row['available_to'])) . '</span>';
                                                    } elseif (!empty($row['available_from'])) {
                                                        echo '<span>From ' . date('M j, Y', strtotime($row['available_from'])) . '</span>';
                                                    } elseif (!empty($row['available_to'])) {
                                                        echo '<span>Until ' . date('M j, Y', strtotime($row['available_to'])) . '</span>';
                                                    }
                                                    echo '</p>';
                                                }
                        echo '</div>';
                        echo '<a href="booking.php?' . $row['vehicle_type'] . '_id=' . $row['id'] . '" class="btn">Rent This ' . ucfirst($row['vehicle_type']) . '</a>';
                        echo '</div>';
                    }
                } else {
                    echo '<div class="car-card" style="grid-column: 1 / -1; text-align: center; padding: 50px;">';
                    echo '<h3>No Vehicles Available</h3>';
                    echo '<p>No vehicles available in your state at the moment. Please check back later.</p>';
                    echo '</div>';
                }
                ?>
            </div>
        </div>
    </section>

    <?php if ($table_check && $table_check->num_rows > 0): ?>
    <!-- Feedback Section -->
    <section id="feedback" class="cars-section">
        <div class="container">
            <h2>Customer Feedback</h2>
            <p style="text-align: center; margin-bottom: 50px; font-size: 20px; color: #666;">See what our customers are saying about our service</p>
            
            <?php if (!empty($message)): ?>
                <div style="padding: 20px; border-radius: 12px; margin-bottom: 40px; 
                    <?php echo strpos($message, 'Thank you') !== false ? 'background: linear-gradient(90deg, #d4edda 0%, #a2dca5 100%); color: #155724; border: 1px solid #c3e6cb; box-shadow: 0 5px 15px rgba(212, 237, 218, 0.3);' : 'background: linear-gradient(90deg, #f8d7da 0%, #f1b0b7 100%); color: #721c24; border: 1px solid #f5c6cb; box-shadow: 0 5px 15px rgba(248, 215, 218, 0.3);'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="car-grid">
                <?php if (count($feedback_messages) > 0): ?>
                    <?php foreach ($feedback_messages as $feedback): ?>
                    <div class="car-card">
                        <p style="font-style: italic; margin-bottom: 25px; font-size: 17px; line-height: 1.7;">"<?php echo htmlspecialchars($feedback['feedback_text']); ?>"</p>
                        <div style="display: flex; align-items: center; padding-top: 20px; border-top: 1px solid #eee;">
                            <div style="width: 60px; height: 60px; background: linear-gradient(90deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 24px; margin-right: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                                <?php echo substr($feedback['customer_name'], 0, 1); ?>
                            </div>
                            <div>
                                <p style="margin: 0; font-weight: 600; font-size: 18px;"><?php echo htmlspecialchars($feedback['customer_name']); ?></p>
                                <p style="margin: 0; font-size: 15px; color: #666;"><?php echo date('M j, Y', strtotime($feedback['created_at'])); ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="car-card" style="grid-column: 1 / -1; text-align: center; padding: 50px;">
                        <h3>No Feedback Yet</h3>
                        <p>Be the first to share your experience!</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="car-card" style="grid-column: 1 / -1; margin-top: 40px; border: 2px dashed #667eea;">
                <h3 style="margin-bottom: 25px; text-align: center;">Share Your Experience</h3>
                <p style="text-align: center; margin-bottom: 30px;">We'd love to hear from you!</p>
                <form method="POST" action="#feedback" style="max-width: 650px; margin: 0 auto;">
                    <div style="margin-bottom: 25px;">
                        <input type="text" name="customer_name" style="width: 100%; padding: 16px; border: 2px solid #eee; border-radius: 12px; font-size: 17px; transition: all 0.3s ease;" placeholder="Your Name" required>
                    </div>
                    <div style="margin-bottom: 25px;">
                        <input type="email" name="customer_email" style="width: 100%; padding: 16px; border: 2px solid #eee; border-radius: 12px; font-size: 17px; transition: all 0.3s ease;" placeholder="Your Email (optional)">
                    </div>
                    <div style="margin-bottom: 30px;">
                        <textarea name="feedback_text" rows="6" style="width: 100%; padding: 16px; border: 2px solid #eee; border-radius: 12px; font-size: 17px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; resize: vertical; min-height: 140px; transition: all 0.3s ease;" placeholder="Tell us about your experience with our car rental service..." required></textarea>
                    </div>
                    <input type="submit" name="submit_feedback" value="Submit Feedback" class="btn" style="width: 100%; padding: 16px; font-size: 19px;">
                </form>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <footer>
        <div class="container">
            <p>Car Rental System &copy; 2025 | Premium Vehicle Rentals</p>
        </div>
    </footer>
</body>
</html>