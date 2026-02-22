<?php
// Include database connection
include '../includes/db_connect.php';

// Initialize variables
$username = '';
$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    // Basic validation
    if (empty($username) || empty($password)) {
        $message = "Please enter both username and password.";
    } else {
        // Check credentials (in a real application, you would hash passwords)
        $stmt = $conn->prepare("SELECT id, username FROM admins WHERE username = ? AND password = ?");
        $stmt->bind_param("ss", $username, $password);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            // Login successful - in a real app, you would use sessions
            session_start();
            $_SESSION['admin_id'] = $row['id'];
            $_SESSION['admin_username'] = $row['username'];
            header("Location: dashboard.php");
            exit();
        } else {
            $message = "Invalid username or password.";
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
    <title>Admin Login - Car Rental System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .admin-login-container {
            max-width: 550px;
            margin: 40px auto;
            background: white;
            padding: 50px;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
            text-align: center;
            animation: fadeInUp 0.8s ease;
        }
        
        .admin-icon {
            width: 90px;
            height: 90px;
            background: linear-gradient(90deg, #6c757d 0%, #495057 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            color: white;
            font-size: 45px;
            box-shadow: 0 10px 25px rgba(108, 117, 125, 0.3);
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
            background: linear-gradient(90deg, #6c757d 0%, #495057 100%);
            width: 100%;
            padding: 16px;
            font-size: 19px;
        }
        
        .demo-credentials {
            max-width: 500px;
            margin: 30px auto;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .demo-credentials h4 {
            margin-top: 0;
            color: #2c3e50;
            font-size: 20px;
        }
        
        .demo-credentials p {
            margin: 10px 0;
            font-size: 17px;
        }
        
        .demo-credentials strong {
            color: #495057;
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
            .admin-login-container {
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
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="../browse.php">Booking</a></li>
                    <li><a href="../customer_login.php">Customer Login</a></li>
                    <li class="current"><a href="login.php">Admin</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="banner">
        <div class="container">
            <h1>Admin Login</h1>
            <p>Access the administrative panel to manage the system</p>
        </div>
    </section>

    <section class="cars-section">
        <div class="container">
            <div class="admin-login-container">
                <div class="admin-icon">🔒</div>
                <h2>Administrator Access</h2>
                <p style="margin-bottom: 40px; color: #666; font-size: 18px;">Enter your credentials to access the admin panel</p>
                
                <?php if (!empty($message)): ?>
                    <div style="padding: 20px; border-radius: 12px; margin-bottom: 30px; 
                        background: linear-gradient(90deg, #f8d7da 0%, #f1b0b7 100%); 
                        color: #721c24; 
                        border: 1px solid #f5c6cb; 
                        box-shadow: 0 5px 15px rgba(248, 215, 218, 0.3);">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input type="text" name="username" id="username" required 
                               value="<?php echo htmlspecialchars($username); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input type="password" name="password" id="password" required>
                    </div>
                    
                    <input type="submit" value="Login" class="btn btn-login">
                </form>
                
                <!-- Demo credentials -->
                <div class="demo-credentials">
                    <h4>Demo Credentials</h4>
                    <p><strong>Username:</strong> admin</p>
                    <p><strong>Password:</strong> admin123</p>
                </div>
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