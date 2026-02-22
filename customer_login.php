<?php
session_start();
// Include database connection
include 'includes/db_connect.php';

// Initialize variables
$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $driving_license = trim($_POST['driving_license']);
    
    // Basic validation
    if (empty($email) || empty($driving_license)) {
        $message = "Email and Driving License are required.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
        $message_type = "error";
    } else {
        // Check if customer exists
        $stmt = $conn->prepare("SELECT id, first_name, last_name FROM customers WHERE email = ? AND driving_license_number = ?");
        $stmt->bind_param("ss", $email, $driving_license);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $customer = $result->fetch_assoc();
            $_SESSION['customer_id'] = $customer['id'];
            $_SESSION['customer_name'] = $customer['first_name'] . ' ' . $customer['last_name'];
            
            // Redirect to dashboard
            header("Location: dashboard.php");
            exit();
        } else {
            $message = "Invalid email or driving license number.";
            $message_type = "error";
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
    <title>Customer Login - Car Rental System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .login-container {
            max-width: 550px;
            margin: 40px auto;
            background: white;
            padding: 50px;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
            text-align: center;
            animation: fadeInUp 0.8s ease;
        }
        
        .login-icon {
            width: 90px;
            height: 90px;
            background: linear-gradient(90deg, #007bff 0%, #00d4ff 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            color: white;
            font-size: 45px;
            box-shadow: 0 10px 25px rgba(0, 123, 255, 0.3);
        }
        
        .form-group {
            margin-bottom: 25px;
            text-align: left;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 17px;
        }
        
        .form-group input {
            width: 100%;
            padding: 15px 18px;
            border: 2px solid #eee;
            border-radius: 12px;
            font-size: 17px;
            transition: all 0.3s ease;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
        }
        
        .btn-login {
            background: linear-gradient(90deg, #007bff 0%, #00d4ff 100%);
            width: 100%;
            padding: 16px;
            font-size: 19px;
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
            .login-container {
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
            <h1>Customer Login</h1>
            <p>Access your account to manage your bookings and rentals</p>
        </div>
    </section>

    <section class="cars-section">
        <div class="container">
            <div class="login-container">
                <div class="login-icon">👤</div>
                <h2>Sign In to Your Account</h2>
                <p style="margin-bottom: 40px; color: #666; font-size: 18px;">Enter your credentials to access your profile</p>
                
                <?php if (!empty($message)): ?>
                    <div style="padding: 20px; border-radius: 12px; margin-bottom: 30px; 
                        <?php echo $message_type == 'success' ? 'background: linear-gradient(90deg, #d4edda 0%, #a2dca5 100%); color: #155724; border: 1px solid #c3e6cb; box-shadow: 0 5px 15px rgba(212, 237, 218, 0.3);' : 'background: linear-gradient(90deg, #f8d7da 0%, #f1b0b7 100%); color: #721c24; border: 1px solid #f5c6cb; box-shadow: 0 5px 15px rgba(248, 215, 218, 0.3);'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email">Email Address:</label>
                        <input type="email" name="email" id="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="driving_license">Driving License Number:</label>
                        <input type="text" name="driving_license" id="driving_license" required>
                    </div>
                    
                    <input type="submit" value="Login" class="btn btn-login">
                </form>
                
                <a href="register_customer.php" class="register-link">Don't have an account? Register here</a>
                <a href="browse.php" class="register-link" style="margin-top: 15px;">Continue as Guest</a>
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