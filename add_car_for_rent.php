<?php
session_start();
require_once 'includes/db_connect.php';

// Initialize form variables
$make = '';
$model = '';
$year = '';
$color = '';
$license_plate = '';
$hourly_rate = '';
$available_from = '';
$available_to = '';
$state = '';
$vehicle_type = 'car'; // Default to car

// Check if user is logged in
$user_logged_in = false;
if (isset($_SESSION['customer_id']) && !empty($_SESSION['customer_id'])) {
    $user_logged_in = true;
}

// Debug information removed

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!$user_logged_in) {
        $message = "Please log in or sign up before adding a vehicle for rent.";
        $message_type = "error";
    } else {
        $vehicle_type = isset($_POST['vehicle_type']) ? trim($_POST['vehicle_type']) : 'car';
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
            $message = "All fields are required. Please provide hourly rate.";
            $message_type = "error";
        } elseif ($year < 1900 || $year > date('Y') + 1) {
            $message = "Please enter a valid year.";
            $message_type = "error";
        } elseif (empty($hourly_rate) || $hourly_rate <= 0) {
            $message = "Hourly rate must be greater than zero.";
            $message_type = "error";
        } elseif (!empty($available_from) && !empty($available_to) && $available_from > $available_to) {
            $message = "Availability start date must be before end date.";
            $message_type = "error";
        } else {
            // Check if license plate already exists
            if ($vehicle_type == 'car') {
                $stmt = $conn->prepare("SELECT id FROM cars WHERE license_plate = ?");
            } else {
                $stmt = $conn->prepare("SELECT id FROM bikes WHERE license_plate = ?");
            }
            $stmt->bind_param("s", $license_plate);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $message = "A vehicle with this license plate already exists in our system.";
                $message_type = "error";
            } else {
                // Insert vehicle into database
                if ($vehicle_type == 'car') {
                    // Check if availability columns exist for cars
                    $check_sql = "SHOW COLUMNS FROM cars LIKE 'available_from'";
                    $column_result = $conn->query($check_sql);
                    $availability_columns_exist = ($column_result && $column_result->num_rows > 0);
                    
                    // Check if state column exists for cars
                    $check_state_sql = "SHOW COLUMNS FROM cars LIKE 'state'";
                    $state_column_result = $conn->query($check_state_sql);
                    $state_column_exists = ($state_column_result && $state_column_result->num_rows > 0);
                } else {
                    // For bikes, we assume all columns exist since we just created the table
                    $availability_columns_exist = true;
                    $state_column_exists = true;
                }
                
                if (!empty($hourly_rate)) {
                    if ($state_column_exists) {
                        if ($availability_columns_exist && !empty($available_from) && !empty($available_to)) {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, hourly_rate, available_from, available_to, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, hourly_rate, available_from, available_to, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissdssss", $make, $model, $year, $color, $license_plate, $hourly_rate, $available_from, $available_to, $state);
                        } elseif ($availability_columns_exist && !empty($available_from)) {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, hourly_rate, available_from, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, hourly_rate, available_from, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissdsss", $make, $model, $year, $color, $license_plate, $hourly_rate, $available_from, $state);
                        } elseif ($availability_columns_exist && !empty($available_to)) {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, hourly_rate, available_to, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, hourly_rate, available_to, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissdsss", $make, $model, $year, $color, $license_plate, $hourly_rate, $available_to, $state);
                        } else {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, hourly_rate, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, hourly_rate, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissds", $make, $model, $year, $color, $license_plate, $hourly_rate, $state);
                        }
                    } else {
                        if ($availability_columns_exist && !empty($available_from) && !empty($available_to)) {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, hourly_rate, available_from, available_to, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, hourly_rate, available_from, available_to, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissdssd", $make, $model, $year, $color, $license_plate, $hourly_rate, $available_from, $available_to);
                        } elseif ($availability_columns_exist && !empty($available_from)) {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, hourly_rate, available_from, availability) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, hourly_rate, available_from, availability) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissdsd", $make, $model, $year, $color, $license_plate, $hourly_rate, $available_from);
                        } elseif ($availability_columns_exist && !empty($available_to)) {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, hourly_rate, available_to, availability) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, hourly_rate, available_to, availability) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissdsd", $make, $model, $year, $color, $license_plate, $hourly_rate, $available_to);
                        } else {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, hourly_rate, availability) VALUES (?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, hourly_rate, availability) VALUES (?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissd", $make, $model, $year, $color, $license_plate, $hourly_rate);
                        }
                    }
                } else {
                    // This shouldn't happen since we require hourly rate, but just in case
                    if ($state_column_exists) {
                        if ($availability_columns_exist && !empty($available_from) && !empty($available_to)) {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, available_from, available_to, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, available_from, available_to, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissdsss", $make, $model, $year, $color, $license_plate, $available_from, $available_to, $state);
                        } elseif ($availability_columns_exist && !empty($available_from)) {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, available_from, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, available_from, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissdss", $make, $model, $year, $color, $license_plate, $available_from, $state);
                        } elseif ($availability_columns_exist && !empty($available_to)) {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, available_to, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, available_to, state, availability) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissdss", $make, $model, $year, $color, $license_plate, $available_to, $state);
                        } else {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, state, availability) VALUES (?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, state, availability) VALUES (?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissss", $make, $model, $year, $color, $license_plate, $state);
                        }
                    } else {
                        if ($availability_columns_exist && !empty($available_from) && !empty($available_to)) {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, available_from, available_to, availability) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, available_from, available_to, availability) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissdss", $make, $model, $year, $color, $license_plate, $available_from, $available_to);
                        } elseif ($availability_columns_exist && !empty($available_from)) {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, available_from, availability) VALUES (?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, available_from, availability) VALUES (?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissds", $make, $model, $year, $color, $license_plate, $available_from);
                        } elseif ($availability_columns_exist && !empty($available_to)) {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, available_to, availability) VALUES (?, ?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, available_to, availability) VALUES (?, ?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssissds", $make, $model, $year, $color, $license_plate, $available_to);
                        } else {
                            if ($vehicle_type == 'car') {
                                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, availability) VALUES (?, ?, ?, ?, ?, 1)");
                            } else {
                                $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, availability) VALUES (?, ?, ?, ?, ?, 1)");
                            }
                            $stmt->bind_param("ssiss", $make, $model, $year, $color, $license_plate);
                        }
                    }
                }
                
                if ($stmt->execute()) {
                    $message = ucfirst($vehicle_type) . " added successfully! Your " . $vehicle_type . " is now available for rental.";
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
                    $vehicle_type = 'car';
                } else {
                    $message = "Error adding " . $vehicle_type . ". Please try again.";
                    $message_type = "error";
                }
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Vehicle for Rent - Car Rental System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .add-car-container {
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
        
        .btn-add-car {
            background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            padding: 16px;
            font-size: 18px;
            border-radius: 12px;
            cursor: pointer;
            width: 100%;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 6px 15px rgba(40, 167, 69, 0.3);
            transition: all 0.3s ease;
        }
        
        .btn-add-car:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(40, 167, 69, 0.4);
        }
        
        .back-link {
            display: inline-block;
            margin-top: 25px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            font-size: 17px;
            transition: all 0.3s ease;
        }
        
        .back-link:hover {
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
            .add-car-container {
                margin: 25px;
                padding: 30px;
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
                    <li><a href="customer_login.php">Customer Login</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="banner">
        <div class="container">
            <h1>Add Your Vehicle for Rent</h1>
            <p>Join our platform and start earning rental income today</p>
        </div>
    </section>

    <section class="cars-section">
        <div class="container">
            <div class="add-car-container">
                <h2 style="text-align: center; margin-bottom: 30px; color: #2c3e50;">Vehicle Registration Form</h2>
                <p style="text-align: center; margin-bottom: 40px; color: #666; font-size: 18px;">Fill in your vehicle details to make it available for rental</p>
                
                <?php if (!empty($message)): ?>
                    <div style="padding: 20px; border-radius: 12px; margin-bottom: 30px; 
                        <?php echo $message_type == 'success' ? 'background: linear-gradient(90deg, #d4edda 0%, #a2dca5 100%); color: #155724; border: 1px solid #c3e6cb; box-shadow: 0 5px 15px rgba(212, 237, 218, 0.3);' : 'background: linear-gradient(90deg, #f8d7da 0%, #f1b0b7 100%); color: #721c24; border: 1px solid #f5c6cb; box-shadow: 0 5px 15px rgba(248, 215, 218, 0.3);'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!$user_logged_in): ?>
                    <div style="padding: 20px; border-radius: 12px; margin-bottom: 30px; background: linear-gradient(90deg, #fff3cd 0%, #ffeaa7 100%); color: #856404; border: 1px solid #ffeaa7; box-shadow: 0 5px 15px rgba(255, 243, 205, 0.3); text-align: center;">
                        <h3 style="margin-top: 0;">Authentication Required</h3>
                        <p>Please log in or sign up to add your car for rent</p>
                        <div style="margin-top: 20px;">
                            <a href="customer_login.php" style="display: inline-block; padding: 12px 25px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; margin: 0 10px; font-weight: 600;">Log In</a>
                            <a href="register_customer.php" style="display: inline-block; padding: 12px 25px; background: #28a745; color: white; text-decoration: none; border-radius: 8px; margin: 0 10px; font-weight: 600;">Sign Up</a>
                        </div>
                    </div>
                <?php else: ?>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="vehicle_type">Vehicle Type:</label>
                            <select name="vehicle_type" id="vehicle_type" required>
                                <option value="car" <?php echo (isset($_POST['vehicle_type']) && $_POST['vehicle_type'] == 'car') ? 'selected' : ''; ?>>Car</option>
                                <option value="bike" <?php echo (isset($_POST['vehicle_type']) && $_POST['vehicle_type'] == 'bike') ? 'selected' : ''; ?>>Bike</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="make">Vehicle Make:</label>
                            <input type="text" name="make" id="make" value="<?php echo htmlspecialchars($make); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="model">Vehicle Model:</label>
                            <input type="text" name="model" id="model" value="<?php echo htmlspecialchars($model); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="year">Year:</label>
                            <input type="number" name="year" id="year" min="1900" max="<?php echo date('Y') + 1; ?>" value="<?php echo htmlspecialchars($year); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="color">Color:</label>
                            <input type="text" name="color" id="color" value="<?php echo htmlspecialchars($color); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="license_plate">License Plate:</label>
                            <input type="text" name="license_plate" id="license_plate" value="<?php echo htmlspecialchars($license_plate); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="hourly_rate">Hourly Rate (₹):</label>
                            <input type="number" name="hourly_rate" id="hourly_rate" min="0" step="0.01" value="<?php echo htmlspecialchars($hourly_rate); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="state">State (Gujarat Districts):</label>
                            <select name="state" id="state">
                                <option value="">-- Select District --</option>
                                <option value="Ahmedabad" <?php echo (isset($state) && $state == 'Ahmedabad') ? 'selected' : ''; ?>>Ahmedabad</option>
                                <option value="Amreli" <?php echo (isset($state) && $state == 'Amreli') ? 'selected' : ''; ?>>Amreli</option>
                                <option value="Anand" <?php echo (isset($state) && $state == 'Anand') ? 'selected' : ''; ?>>Anand</option>
                                <option value="Aravalli" <?php echo (isset($state) && $state == 'Aravalli') ? 'selected' : ''; ?>>Aravalli</option>
                                <option value="Banaskantha" <?php echo (isset($state) && $state == 'Banaskantha') ? 'selected' : ''; ?>>Banaskantha</option>
                                <option value="Bharuch" <?php echo (isset($state) && $state == 'Bharuch') ? 'selected' : ''; ?>>Bharuch</option>
                                <option value="Bhavnagar" <?php echo (isset($state) && $state == 'Bhavnagar') ? 'selected' : ''; ?>>Bhavnagar</option>
                                <option value="Botad" <?php echo (isset($state) && $state == 'Botad') ? 'selected' : ''; ?>>Botad</option>
                                <option value="Chhota Udaipur" <?php echo (isset($state) && $state == 'Chhota Udaipur') ? 'selected' : ''; ?>>Chhota Udaipur</option>
                                <option value="Dahod" <?php echo (isset($state) && $state == 'Dahod') ? 'selected' : ''; ?>>Dahod</option>
                                <option value="Dang" <?php echo (isset($state) && $state == 'Dang') ? 'selected' : ''; ?>>Dang</option>
                                <option value="Devbhoomi Dwarka" <?php echo (isset($state) && $state == 'Devbhoomi Dwarka') ? 'selected' : ''; ?>>Devbhoomi Dwarka</option>
                                <option value="Gandhinagar" <?php echo (isset($state) && $state == 'Gandhinagar') ? 'selected' : ''; ?>>Gandhinagar</option>
                                <option value="Gir Somnath" <?php echo (isset($state) && $state == 'Gir Somnath') ? 'selected' : ''; ?>>Gir Somnath</option>
                                <option value="Jamnagar" <?php echo (isset($state) && $state == 'Jamnagar') ? 'selected' : ''; ?>>Jamnagar</option>
                                <option value="Junagadh" <?php echo (isset($state) && $state == 'Junagadh') ? 'selected' : ''; ?>>Junagadh</option>
                                <option value="Kheda" <?php echo (isset($state) && $state == 'Kheda') ? 'selected' : ''; ?>>Kheda</option>
                                <option value="Kutch" <?php echo (isset($state) && $state == 'Kutch') ? 'selected' : ''; ?>>Kutch</option>
                                <option value="Mahisagar" <?php echo (isset($state) && $state == 'Mahisagar') ? 'selected' : ''; ?>>Mahisagar</option>
                                <option value="Mehsana" <?php echo (isset($state) && $state == 'Mehsana') ? 'selected' : ''; ?>>Mehsana</option>
                                <option value="Morbi" <?php echo (isset($state) && $state == 'Morbi') ? 'selected' : ''; ?>>Morbi</option>
                                <option value="Narmada" <?php echo (isset($state) && $state == 'Narmada') ? 'selected' : ''; ?>>Narmada</option>
                                <option value="Navsari" <?php echo (isset($state) && $state == 'Navsari') ? 'selected' : ''; ?>>Navsari</option>
                                <option value="Panchmahal" <?php echo (isset($state) && $state == 'Panchmahal') ? 'selected' : ''; ?>>Panchmahal</option>
                                <option value="Patan" <?php echo (isset($state) && $state == 'Patan') ? 'selected' : ''; ?>>Patan</option>
                                <option value="Porbandar" <?php echo (isset($state) && $state == 'Porbandar') ? 'selected' : ''; ?>>Porbandar</option>
                                <option value="Rajkot" <?php echo (isset($state) && $state == 'Rajkot') ? 'selected' : ''; ?>>Rajkot</option>
                                <option value="Sabarkantha" <?php echo (isset($state) && $state == 'Sabarkantha') ? 'selected' : ''; ?>>Sabarkantha</option>
                                <option value="Surat" <?php echo (isset($state) && $state == 'Surat') ? 'selected' : ''; ?>>Surat</option>
                                <option value="Surendranagar" <?php echo (isset($state) && $state == 'Surendranagar') ? 'selected' : ''; ?>>Surendranagar</option>
                                <option value="Tapi" <?php echo (isset($state) && $state == 'Tapi') ? 'selected' : ''; ?>>Tapi</option>
                                <option value="Vadodara" <?php echo (isset($state) && $state == 'Vadodara') ? 'selected' : ''; ?>>Vadodara</option>
                                <option value="Valsad" <?php echo (isset($state) && $state == 'Valsad') ? 'selected' : ''; ?>>Valsad</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="available_from">Available From (Optional):</label>
                            <input type="date" name="available_from" id="available_from" value="<?php echo htmlspecialchars($available_from); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="available_to">Available To (Optional):</label>
                            <input type="date" name="available_to" id="available_to" value="<?php echo htmlspecialchars($available_to); ?>">
                        </div>
                        
                        <button type="submit" class="btn-add-car">Add Vehicle for Rent</button>
                    </form>
                <?php endif; ?>
                
                <a href="index.php" class="back-link">← Back to Home</a>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <p>Car Rental System &copy; 2025 | Premium Vehicle Rentals</p>
        </div>
    </footer>
</body>
</html>
