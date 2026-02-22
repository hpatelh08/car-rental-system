<?php
session_start();
include 'includes/db_connect.php';

// Initialize variables
$message = '';
$message_type = '';
$show_form = true;

// Check and ensure state column exists in customers table
try {
    $checkStateColumn = $conn->query("SHOW COLUMNS FROM customers LIKE 'state'");
    if (!$checkStateColumn || $checkStateColumn->num_rows == 0) {
        // Add state column if it doesn't exist
        $addStateColumn = "ALTER TABLE customers ADD COLUMN state VARCHAR(50) DEFAULT NULL";
        $conn->query($addStateColumn);
    }
} catch (Exception $e) {
    // Silently fail if column already exists
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
    $last_name = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    $driving_license = isset($_POST['driving_license']) ? trim($_POST['driving_license']) : '';
    $state = isset($_POST['state']) ? trim($_POST['state']) : '';
    
    // Validation
    $errors = array();
    
    if (empty($first_name)) {
        $errors[] = "First name is required";
    }
    if (empty($last_name)) {
        $errors[] = "Last name is required";
    }
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    if (empty($phone)) {
        $errors[] = "Phone number is required";
    }
    if (empty($driving_license)) {
        $errors[] = "Driving license is required";
    }
    
    if (count($errors) > 0) {
        $message = "❌ " . implode("<br>❌ ", $errors);
        $message_type = "error";
    } else {
        // Check if email already exists
        $check_email_stmt = $conn->prepare("SELECT id FROM customers WHERE email = ?");
        
        if ($check_email_stmt) {
            $check_email_stmt->bind_param("s", $email);
            $check_email_stmt->execute();
            $result = $check_email_stmt->get_result();
            
            if ($result->num_rows > 0) {
                $message = "❌ This email is already registered. Please use a different email or login.";
                $message_type = "error";
            } else {
                // Insert new customer with proper error handling
                $insert_stmt = $conn->prepare("INSERT INTO customers (first_name, last_name, email, phone, address, driving_license_number, state) VALUES (?, ?, ?, ?, ?, ?, ?)");
                
                if ($insert_stmt === false) {
                    $message = "❌ Database error: " . htmlspecialchars($conn->error);
                    $message_type = "error";
                } else {
                    $insert_stmt->bind_param("sssssss", $first_name, $last_name, $email, $phone, $address, $driving_license, $state);
                    
                    if ($insert_stmt->execute()) {
                        $customer_id = $conn->insert_id;
                        $_SESSION['customer_id'] = $customer_id;
                        $_SESSION['customer_name'] = $first_name . ' ' . $last_name;
                        $_SESSION['customer_email'] = $email;
                        
                        $message = "✅ Registration Successful!";
                        $message_type = "success";
                        $show_form = false;
                    } else {
                        $message = "❌ Registration failed. Please try again. Error: " . htmlspecialchars($insert_stmt->error);
                        $message_type = "error";
                    }
                    $insert_stmt->close();
                }
            }
            $check_email_stmt->close();
        } else {
            $message = "❌ Database connection error. Please try again later.";
            $message_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration - Car Rental System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        header {
            background: rgba(0, 0, 0, 0.1);
            padding: 20px;
            text-align: center;
            color: white;
        }
        
        header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        header p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 50px;
            max-width: 600px;
            width: 100%;
            animation: slideUp 0.5s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .message {
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            font-weight: 600;
            line-height: 1.6;
        }
        
        .message.success {
            background: linear-gradient(135deg, #d4edda 0%, #a2dca5 100%);
            color: #155724;
            border: 3px solid #c3e6cb;
            text-align: center;
        }
        
        .message.error {
            background: linear-gradient(135deg, #f8d7da 0%, #f1b0b7 100%);
            color: #721c24;
            border: 3px solid #f5c6cb;
            text-align: left;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 15px;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s ease;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
        }
        
        .required {
            color: #dc3545;
        }
        
        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-register {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            margin-bottom: 15px;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(40, 167, 69, 0.3);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .success-content {
            text-align: center;
        }
        
        .success-icon {
            font-size: 80px;
            margin-bottom: 20px;
            animation: bounce 0.6s ease;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .success-content h2 {
            color: #155724;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .success-content p {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.6;
        }
        
        .details-box {
            background: #f5f5f5;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: left;
        }
        
        .details-box p {
            margin: 10px 0;
            font-size: 14px;
        }
        
        .details-box strong {
            color: #333;
        }
        
        footer {
            background: rgba(0, 0, 0, 0.1);
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: auto;
        }
        
        .grid-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .grid-form .form-group {
            margin-bottom: 0;
        }
        
        .form-group-full {
            grid-column: 1 / -1;
        }
    </style>
</head>
<body>
    <header>
        <h1>🚗 Car Rental System</h1>
        <p>Customer Registration Portal</p>
    </header>
    
    <div class="container">
        <div class="card">
            <?php if ($show_form): ?>
                <!-- Registration Form -->
                <?php if (!empty($message)): ?>
                    <div class="message <?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <h2 style="color: #333; margin-bottom: 30px; text-align: center;">📝 Register as Customer</h2>
                
                <form method="POST" action="">
                    <div class="grid-form">
                        <div class="form-group">
                            <label for="first_name">First Name <span class="required">*</span></label>
                            <input type="text" name="first_name" id="first_name" required 
                                   value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>"
                                   placeholder="Enter your first name">
                        </div>
                        
                        <div class="form-group">
                            <label for="last_name">Last Name <span class="required">*</span></label>
                            <input type="text" name="last_name" id="last_name" required 
                                   value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>"
                                   placeholder="Enter your last name">
                        </div>
                        
                        <div class="form-group form-group-full">
                            <label for="email">Email <span class="required">*</span></label>
                            <input type="email" name="email" id="email" required 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                   placeholder="Enter your email address">
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number <span class="required">*</span></label>
                            <input type="tel" name="phone" id="phone" required 
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                                   placeholder="Enter your phone number">
                        </div>
                        
                        <div class="form-group">
                            <label for="state">State (Gujarat) <span class="required">*</span></label>
                            <select name="state" id="state" required>
                                <option value="">-- Select State --</option>
                                <option value="Ahmedabad" <?php echo isset($_POST['state']) && $_POST['state'] == 'Ahmedabad' ? 'selected' : ''; ?>>Ahmedabad</option>
                                <option value="Surat" <?php echo isset($_POST['state']) && $_POST['state'] == 'Surat' ? 'selected' : ''; ?>>Surat</option>
                                <option value="Vadodara" <?php echo isset($_POST['state']) && $_POST['state'] == 'Vadodara' ? 'selected' : ''; ?>>Vadodara</option>
                                <option value="Rajkot" <?php echo isset($_POST['state']) && $_POST['state'] == 'Rajkot' ? 'selected' : ''; ?>>Rajkot</option>
                                <option value="Gandhinagar" <?php echo isset($_POST['state']) && $_POST['state'] == 'Gandhinagar' ? 'selected' : ''; ?>>Gandhinagar</option>
                                <option value="Jamnagar" <?php echo isset($_POST['state']) && $_POST['state'] == 'Jamnagar' ? 'selected' : ''; ?>>Jamnagar</option>
                                <option value="Junagadh" <?php echo isset($_POST['state']) && $_POST['state'] == 'Junagadh' ? 'selected' : ''; ?>>Junagadh</option>
                                <option value="Bhavnagar" <?php echo isset($_POST['state']) && $_POST['state'] == 'Bhavnagar' ? 'selected' : ''; ?>>Bhavnagar</option>
                                <option value="Anand" <?php echo isset($_POST['state']) && $_POST['state'] == 'Anand' ? 'selected' : ''; ?>>Anand</option>
                                <option value="Kheda" <?php echo isset($_POST['state']) && $_POST['state'] == 'Kheda' ? 'selected' : ''; ?>>Kheda</option>
                            </select>
                        </div>
                        
                        <div class="form-group form-group-full">
                            <label for="address">Address</label>
                            <textarea name="address" id="address" placeholder="Enter your address (optional)"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group form-group-full">
                            <label for="driving_license">Driving License Number <span class="required">*</span></label>
                            <input type="text" name="driving_license" id="driving_license" required 
                                   value="<?php echo isset($_POST['driving_license']) ? htmlspecialchars($_POST['driving_license']) : ''; ?>"
                                   placeholder="Enter your driving license number">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-register">✅ Register Now</button>
                </form>
                
                <p style="text-align: center; color: #666; margin-top: 20px;">
                    Already registered? <a href="customer_login.php" style="color: #667eea; text-decoration: none; font-weight: 600;">Login here</a>
                </p>
                
            <?php else: ?>
                <!-- Success Message -->
                <div class="success-content">
                    <div class="success-icon">✅</div>
                    <div class="message success" style="margin-bottom: 20px; text-align: center;">
                        <?php echo $message; ?>
                    </div>
                    
                    <h2>Welcome to Car Rental System!</h2>
                    <p>Your account has been created successfully. You can now book vehicles.</p>
                    
                    <div class="details-box">
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($_SESSION['customer_name'] ?? ''); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['customer_email'] ?? ''); ?></p>
                        <p><strong>Customer ID:</strong> <?php echo htmlspecialchars($_SESSION['customer_id'] ?? ''); ?></p>
                    </div>
                    
                    <p style="color: #666; margin-bottom: 20px;">You can now browse and book cars from our fleet.</p>
                    
                    <a href="browse.php" class="btn btn-register">🚗 Browse Cars</a>
                    <a href="index.php" class="btn btn-secondary">🏠 Back to Home</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <footer>
        <p>&copy; 2025 Car Rental System | All Rights Reserved</p>
    </footer>
</body>
</html>
