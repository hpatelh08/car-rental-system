<?php
session_start();
// Include database connection
include 'includes/db_connect.php';

// Initialize variables
$message = '';
$message_type = ''; // success or error

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $driving_license = trim($_POST['driving_license']);
    $state = isset($_POST['state']) ? trim($_POST['state']) : ''; // Get state from form
    
    // Basic validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($driving_license)) {
        $message = "All fields except address and state are required.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
        $message_type = "error";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM customers WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $message = "A customer with this email already exists.";
            $message_type = "error";
        } else {
            // Insert new customer with state
            $stmt = $conn->prepare("INSERT INTO customers (first_name, last_name, email, phone, address, driving_license_number, state) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $first_name, $last_name, $email, $phone, $address, $driving_license, $state);
            
            if ($stmt->execute()) {
                $customer_id = $conn->insert_id; // Get the ID of the newly inserted customer
                // Store customer info in session
                $_SESSION['customer_id'] = $customer_id;
                $_SESSION['customer_name'] = $first_name . ' ' . $last_name;
                $message = "Customer registered successfully!";
                $message_type = "success";
                // Redirect to dashboard after successful registration
                echo "<script>setTimeout(function(){ window.location.href = 'dashboard.php'; }, 2000);</script>";
            } else {
                $message = "Error registering customer. Please try again.";
                $message_type = "error";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Customer - Car Rental System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .registration-container {
            max-width: 650px;
            margin: 40px auto;
            background: white;
            padding: 50px;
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
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 15px 18px;
            border: 2px solid #eee;
            border-radius: 12px;
            font-size: 17px;
            transition: all 0.3s ease;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
        }
        
        .btn-register {
            background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
            width: 100%;
            padding: 16px;
            font-size: 19px;
        }
        
        .back-link {
            display: block;
            text-align: center;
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
            .registration-container {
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
                    <li><a href="dashboard.php">Dashboard</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="banner">
        <div class="container">
            <h1>Register New Customer</h1>
            <p>Create your account to start renting cars with ease</p>
        </div>
    </section>

    <section class="cars-section">
        <div class="container">
            <div class="registration-container">
                <?php if (!empty($message)): ?>
                    <div style="padding: 20px; border-radius: 12px; margin-bottom: 30px; 
                        <?php echo $message_type == 'success' ? 'background: linear-gradient(90deg, #d4edda 0%, #a2dca5 100%); color: #155724; border: 1px solid #c3e6cb; box-shadow: 0 5px 15px rgba(212, 237, 218, 0.3);' : 'background: linear-gradient(90deg, #f8d7da 0%, #f1b0b7 100%); color: #721c24; border: 1px solid #f5c6cb; box-shadow: 0 5px 15px rgba(248, 215, 218, 0.3);'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="first_name">First Name:</label>
                        <input type="text" name="first_name" id="first_name" required 
                               value="<?php echo isset($first_name) ? htmlspecialchars($first_name) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name:</label>
                        <input type="text" name="last_name" id="last_name" required 
                               value="<?php echo isset($last_name) ? htmlspecialchars($last_name) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" name="email" id="email" required 
                               value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone:</label>
                        <input type="text" name="phone" id="phone" required 
                               value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address:</label>
                        <textarea name="address" id="address"><?php echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="driving_license">Driving License Number:</label>
                        <input type="text" name="driving_license" id="driving_license" required 
                               value="<?php echo isset($driving_license) ? htmlspecialchars($driving_license) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="state">State (Gujarat):</label>
                        <select name="state" id="state">
                            <option value="">-- Select State --</option>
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
                    
                    <input type="submit" value="Register Customer" class="btn btn-register">
                </form>
                
                <a href="browse.php" class="back-link">Back to Booking</a>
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