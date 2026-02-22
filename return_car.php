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
$message = '';
$message_type = '';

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
            $message = "You are not authorized to return this car.";
            $message_type = "error";
        }
        // Check if car is already returned
        elseif ($rental['status'] == 'completed' || $rental['status'] == 'cancelled') {
            $message = "This car has already been returned or the booking was cancelled.";
            $message_type = "error";
        } else {
            // Process car return
            if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_return'])) {
                // Update rental status to completed
                $stmt = $conn->prepare("UPDATE rentals SET status = 'completed' WHERE id = ?");
                $stmt->bind_param("i", $rental_id);
                
                if ($stmt->execute()) {
                    // Update car availability to true (available)
                    $update_stmt = $conn->prepare("UPDATE cars SET availability = 1 WHERE id = ?");
                    $update_stmt->bind_param("i", $rental['car_id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    $message = "Car returned successfully! The security deposit documents have been returned to the customer.";
                    $message_type = "success";
                    
                    // Refresh rental data
                    $stmt = $conn->prepare("SELECT * FROM rentals WHERE id = ?");
                    $stmt->bind_param("i", $rental_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $rental = $result->fetch_assoc();
                    $stmt->close();
                } else {
                    $message = "Error processing car return. Please try again.";
                    $message_type = "error";
                }
            }
            // Handle feedback submission
            elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_feedback'])) {
                $feedback = trim($_POST['feedback']);
                if (!empty($feedback)) {
                    // In a real application, you would save this to a database
                    $message = "Thank you for choosing our system! Your feedback has been recorded.";
                    $message_type = "success";
                    $show_feedback_form = false;
                } else {
                    $message = "Please provide your feedback before submitting.";
                    $message_type = "error";
                    $show_feedback_form = true;
                }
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
    } else {
        $message = "Invalid booking reference.";
        $message_type = "error";
    }
} else {
    $message = "No booking reference provided.";
    $message_type = "error";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Car - Car Rental System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .return-container {
            max-width: 750px;
            margin: 40px auto;
            background: white;
            padding: 50px;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
            text-align: center;
            animation: fadeInUp 0.8s ease;
        }
        
        .return-icon {
            width: 90px;
            height: 90px;
            background: linear-gradient(90deg, #ffa726 0%, #ff7043 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            color: white;
            font-size: 45px;
            box-shadow: 0 10px 25px rgba(255, 167, 38, 0.3);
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
        
        .btn-confirm {
            background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
        }
        
        .btn-cancel {
            background: linear-gradient(90deg, #6c757d 0%, #495057 100%);
        }
        
        .documents-note {
            background: #fff3cd;
            border-left: 5px solid #ffa726;
            padding: 25px;
            border-radius: 15px;
            margin: 30px 0;
            box-shadow: 0 5px 15px rgba(255, 243, 205, 0.3);
        }
        
        .feedback-form {
            background: #f8f9fa;
            padding: 35px;
            border-radius: 15px;
            margin-top: 40px;
            text-align: left;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .feedback-form textarea {
            width: 100%;
            padding: 18px;
            border: 2px solid #eee;
            border-radius: 12px;
            font-size: 17px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            resize: vertical;
            min-height: 140px;
            transition: all 0.3s ease;
        }
        
        .feedback-form textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
        }
        
        .thank-you-message {
            background: linear-gradient(90deg, #d4edda 0%, #a2dca5 100%);
            color: #155724;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 40px;
            box-shadow: 0 10px 25px rgba(212, 237, 218, 0.3);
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
            .return-container {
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
            <h1>Return Car</h1>
            <p>Complete your rental return process with ease</p>
        </div>
    </section>

    <section class="cars-section">
        <div class="container">
            <?php if (!empty($message)): ?>
                <div style="padding: 20px; border-radius: 12px; margin-bottom: 30px; 
                    <?php echo $message_type == 'success' ? 'background: linear-gradient(90deg, #d4edda 0%, #a2dca5 100%); color: #155724; border: 1px solid #c3e6cb; box-shadow: 0 5px 15px rgba(212, 237, 218, 0.3);' : 'background: linear-gradient(90deg, #f8d7da 0%, #f1b0b7 100%); color: #721c24; border: 1px solid #f5c6cb; box-shadow: 0 5px 15px rgba(248, 215, 218, 0.3);'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($rental && $customer && $car && $rental['status'] != 'completed' && $rental['status'] != 'cancelled' && !isset($show_feedback_form)): ?>
                <div class="return-container">
                    <div class="return-icon">↺</div>
                    <h2 style="color: #ffa726;">Car Return Process</h2>
                    <p style="font-size: 18px; margin: 20px 0 40px;">Please confirm the return of the following vehicle:</p>
                    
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
                            <div class="detail-item">
                                <span class="detail-label">Total Cost:</span>
                                <span class="detail-value" style="font-weight: bold; color: #e8491d; font-size: 18px;">₹<?php echo number_format($rental['total_cost'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="documents-note">
                        <h3 class="section-title">Documents to Return</h3>
                        <p style="font-size: 17px; margin: 15px 0 25px;">Please ensure the following documents are returned to the customer:</p>
                        <ul style="text-align: left; margin: 20px 0; padding-left: 25px; font-size: 17px;">
                            <li>Original Driving License</li>
                            <li>Aadhar Card (Xerox copy)</li>
                        </ul>
                        <p style="font-weight: bold; color: #d35400; font-size: 17px;">These documents were collected at the time of booking and must be returned upon car return.</p>
                    </div>
                    
                    <form method="POST" action="" style="margin-top: 40px;">
                        <input type="hidden" name="rental_id" value="<?php echo $rental['id']; ?>">
                        <div class="actions">
                            <input type="submit" name="confirm_return" value="Confirm Car Return" class="btn btn-confirm" style="padding: 16px 35px; font-size: 18px;">
                            <a href="browse.php" class="btn btn-cancel" style="padding: 16px 35px; font-size: 18px;">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php elseif (isset($show_feedback_form) && $show_feedback_form): ?>
                <div class="return-container">
                    <div class="thank-you-message">
                        <h2>Thank You for Choosing Our System!</h2>
                        <p style="font-size: 20px; margin: 20px 0;">We hope you had a great experience with our car rental service.</p>
                    </div>
                    
                    <div class="feedback-form">
                        <h3 style="margin-top: 0; color: #2c3e50; font-size: 24px;">We'd love to hear your feedback:</h3>
                        <form method="POST" action="">
                            <div style="margin-bottom: 25px;">
                                <textarea name="feedback" placeholder="Please share your experience with our service..."></textarea>
                            </div>
                            <div class="actions">
                                <input type="submit" name="submit_feedback" value="Submit Feedback" class="btn btn-confirm" style="padding: 15px 30px; font-size: 18px;">
                                <a href="browse.php" class="btn btn-cancel" style="padding: 15px 30px; font-size: 18px;">Back to Home</a>
                            </div>
                        </form>
                    </div>
                </div>
            <?php elseif ($rental && $rental['status'] == 'completed'): ?>
                <div class="return-container">
                    <div class="thank-you-message">
                        <h2>Car Already Returned</h2>
                        <p style="font-size: 18px; margin: 20px 0;">The car for booking #<?php echo $rental['id']; ?> has already been successfully returned.</p>
                        <p style="font-size: 18px; margin: 10px 0;">The security deposit documents have been returned to the customer.</p>
                    </div>
                    <a href="browse.php" class="btn btn-cancel" style="padding: 16px 35px; font-size: 18px;">Back to Home</a>
                </div>
            <?php else: ?>
                <div class="return-container">
                    <h2 style="color: #dc3545;">Invalid Booking Reference</h2>
                    <p style="font-size: 18px; margin: 20px 0;">Invalid booking reference or no booking found.</p>
                    <a href="browse.php" class="btn btn-cancel" style="margin-top: 25px; padding: 16px 35px; font-size: 18px;">Back to Home</a>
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