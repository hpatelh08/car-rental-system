<?php
// Include database connection
include 'includes/db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Rental System - Welcome</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .header h1 {
            color: white;
            font-size: 2.8rem;
            margin: 0 0 15px 0;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }
        
        .header p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.2rem;
            margin: 0;
            max-width: 600px;
            line-height: 1.6;
        }
        
        .highlight {
            color: #ffd43b;
        }
        
        .login-container {
            display: flex;
            justify-content: center;
            gap: 50px;
            flex-wrap: wrap;
            max-width: 1200px;
            width: 100%;
        }
        
        .card {
            background: white;
            padding: 50px 40px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            width: 350px;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 1px solid #eee;
            position: relative;
            overflow: hidden;
            flex: 1;
            max-width: 350px;
        }
        
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
        }
        
        .customer-card::before {
            background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
        }
        
        .admin-card::before {
            background: linear-gradient(90deg, #007bff 0%, #6f42c1 100%);
        }
        
        .card:hover {
            transform: translateY(-15px) scale(1.02);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.25);
        }
        
        .card h2 {
            margin: 0 0 25px 0;
            color: #2c3e50;
            font-size: 2rem;
            font-weight: 700;
        }
        
        .card p {
            color: #666;
            margin-bottom: 40px;
            font-size: 1.1rem;
            line-height: 1.7;
        }
        
        .btn {
            display: block;
            width: 100%;
            padding: 16px;
            margin: 15px 0;
            border: none;
            border-radius: 50px;
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            text-decoration: none;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 6px 15px rgba(0,0,0,0.15);
            position: relative;
            overflow: hidden;
        }
        
        .btn::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(-100%);
            transition: transform 0.4s ease;
        }
        
        .btn:hover::after {
            transform: translateX(100%);
        }
        
        .btn-login {
            background: linear-gradient(90deg, #007bff 0%, #00d4ff 100%);
            color: white;
        }
        
        .btn-signup {
            background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
            color: white;
        }
        
        .btn-admin {
            background: linear-gradient(90deg, #6c757d 0%, #495057 100%);
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.25);
        }
        
        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                align-items: center;
                gap: 30px;
            }
            
            .card {
                width: 90%;
                max-width: 350px;
                padding: 40px 30px;
            }
            
            .header h1 {
                font-size: 2.2rem;
            }
            
            .header p {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><span class="highlight">Car</span> Rental System</h1>
        <p>Experience seamless car rentals with our modern fleet and exceptional customer service</p>
    </div>
    
    <div class="login-container">
        <!-- Customer Login Card -->
        <div class="card customer-card">
            <h2>Customer Portal</h2>
            <p>Access your account to browse our premium fleet, manage bookings, and view your rental history with ease.</p>
            <a href="customer_login.php" class="btn btn-login">Customer Login</a>
            <a href="register_customer.php" class="btn btn-signup">Create Account</a>
        </div>
        
        <!-- Admin Login Card -->
        <div class="card admin-card">
            <h2>Administrator Portal</h2>
            <p>Manage vehicles, customers, bookings, and system settings with full administrative access and advanced controls.</p>
            <a href="admin/login.php" class="btn btn-admin">Admin Login</a>
        </div>
    </div>
</body>
</html>