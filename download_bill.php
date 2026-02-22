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
$format = isset($_GET['format']) ? $_GET['format'] : 'text'; // 'text' or 'html'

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
            // Show error if customer is not authorized
            if ($format == 'html') {
                header('Content-Type: text/html');
                echo "<h1>Error: You are not authorized to download this bill.</h1>";
            } else {
                header('Content-Type: text/plain');
                echo "Error: You are not authorized to download this bill.";
            }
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

// If we have all the data, generate the bill
if ($rental && $customer && $car) {
    if ($format == 'html') {
        // Generate HTML bill
        generateHtmlBill($rental, $customer, $car);
    } else {
        // Generate text bill
        generateTextBill($rental, $customer, $car);
    }
} else {
    // If data is missing, show an error
    if ($format == 'html') {
        header('Content-Type: text/html');
        echo "<h1>Error: Unable to generate bill. Invalid booking reference.</h1>";
    } else {
        header('Content-Type: text/plain');
        echo "Error: Unable to generate bill. Invalid booking reference.";
    }
}

function generateTextBill($rental, $customer, $car) {
    // Set headers for text file download
    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="bill_' . $rental['id'] . '.txt"');
    
    // Check if hourly_rate column exists
    global $conn;
    $checkColumnSql = "SHOW COLUMNS FROM cars LIKE 'hourly_rate'";
    $columnResult = $conn->query($checkColumnSql);
    $hourlyRateColumnExists = ($columnResult && $columnResult->num_rows > 0);
    
    // Generate bill content
    $bill_content = "==========================================\n";
    $bill_content .= "           CAR RENTAL RECEIPT             \n";
    $bill_content .= "==========================================\n\n";
    
    $bill_content .= "Booking Reference: #" . $rental['id'] . "\n";
    $bill_content .= "Booking Date: " . date('F j, Y', strtotime($rental['booking_date'])) . "\n\n";
    
    $bill_content .= "------------------------------------------\n";
    $bill_content .= "CUSTOMER DETAILS\n";
    $bill_content .= "------------------------------------------\n";
    $bill_content .= "Name: " . $customer['first_name'] . ' ' . $customer['last_name'] . "\n";
    $bill_content .= "Email: " . $customer['email'] . "\n";
    $bill_content .= "Phone: " . $customer['phone'] . "\n";
    $bill_content .= "Address: " . $customer['address'] . "\n";
    $bill_content .= "Driving License: " . $customer['driving_license_number'] . "\n\n";
    
    $bill_content .= "------------------------------------------\n";
    $bill_content .= "CAR DETAILS\n";
    $bill_content .= "------------------------------------------\n";
    $bill_content .= "Vehicle: " . $car['year'] . ' ' . $car['make'] . ' ' . $car['model'] . "\n";
    $bill_content .= "Color: " . $car['color'] . "\n";
    $bill_content .= "License Plate: " . $car['license_plate'] . "\n";
    $bill_content .= "Rental Rate: ₹" . ($hourlyRateColumnExists ? $car['hourly_rate'] : $car['rental_rate_per_day']) . " per " . ($hourlyRateColumnExists ? 'hour' : 'day') . "\n\n";
    
    $bill_content .= "------------------------------------------\n";
    $bill_content .= "RENTAL PERIOD\n";
    $bill_content .= "------------------------------------------\n";
    $bill_content .= "Pickup Date: " . date('F j, Y', strtotime($rental['pickup_date'])) . "\n";
    if (isset($rental['pickup_time'])) {
        $bill_content .= "Pickup Time: " . date('g:i A', strtotime($rental['pickup_time'])) . "\n";
    }
    $bill_content .= "Return Date: " . date('F j, Y', strtotime($rental['return_date'])) . "\n";
    if (isset($rental['return_time'])) {
        $bill_content .= "Return Time: " . date('g:i A', strtotime($rental['return_time'])) . "\n";
    }
    
    // Calculate hours if time fields exist
    if (isset($rental['pickup_time']) && isset($rental['return_time'])) {
        $pickup_datetime = new DateTime($rental['pickup_date'] . ' ' . $rental['pickup_time']);
        $return_datetime = new DateTime($rental['return_date'] . ' ' . $rental['return_time']);
        
        $interval = $pickup_datetime->diff($return_datetime);
        $hours = ($interval->days * 24) + $interval->h + ($interval->i / 60);
        
        $bill_content .= "Total Hours: " . number_format($hours, 2) . " hours\n";
    }
    
    $bill_content .= "Total Cost: ₹" . number_format($rental['total_cost'], 2) . "\n\n";
    
    $bill_content .= "------------------------------------------\n";
    $bill_content .= "NOTE\n";
    $bill_content .= "------------------------------------------\n";
    $bill_content .= "This car must be returned with:\n";
    $bill_content .= "- Original Driving License\n";
    $bill_content .= "- Aadhar Card (Xerox copy)\n";
    $bill_content .= "These documents will be returned to you when you return the car.\n\n";
    
    $bill_content .= "==========================================\n";
    $bill_content .= "    Thank you for choosing our service!    \n";
    $bill_content .= "==========================================\n";
    
    // Output the bill content
    echo $bill_content;
}

function generateHtmlBill($rental, $customer, $car) {
    // Set headers for HTML file download
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="bill_' . $rental['id'] . '.html"');
    
    // Check if hourly_rate column exists
    global $conn;
    $checkColumnSql = "SHOW COLUMNS FROM cars LIKE 'hourly_rate'";
    $columnResult = $conn->query($checkColumnSql);
    $hourlyRateColumnExists = ($columnResult && $columnResult->num_rows > 0);
    
    // Generate HTML bill content
    $html_content = '<!DOCTYPE html>
<html>
<head>
    <title>Car Rental Bill #' . $rental['id'] . '</title>
    <style>
        body { 
            font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif; 
            max-width: 800px; 
            margin: 0 auto; 
            padding: 30px; 
            background: #f5f7fa;
            color: #333;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 3px solid #4a6491;
            padding-bottom: 20px;
            margin-bottom: 30px;
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .receipt-title {
            color: #2c3e50;
            margin: 0 0 10px 0;
            font-size: 28px;
        }
        .receipt-subtitle {
            color: #666;
            margin: 0 0 20px 0;
        }
        .section {
            background: white;
            margin-bottom: 25px;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-left: 4px solid #4a6491;
        }
        .section-title {
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 20px;
            color: #2c3e50;
            font-size: 20px;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
        }
        .details-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        .label {
            font-weight: 600;
            width: 40%;
            color: #555;
        }
        .total {
            font-size: 1.3em;
            font-weight: 700;
            color: #e8491d;
        }
        .note-section {
            background: #fff3cd;
            border-left: 4px solid #ffa726;
        }
        .footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 25px;
            border-top: 2px solid #eee;
            color: #666;
            font-size: 18px;
            font-weight: 600;
        }
        .highlight {
            color: #4a6491;
        }
    </style>
</head>
<body>
    <div class="receipt-header">
        <h1 class="receipt-title">CAR RENTAL RECEIPT</h1>
        <p class="receipt-subtitle">Booking Reference: #' . $rental['id'] . ' | Booking Date: ' . date('F j, Y', strtotime($rental['booking_date'])) . '</p>
    </div>
    
    <div class="section">
        <h2 class="section-title">Customer Details</h2>
        <table class="details-table">
            <tr>
                <td class="label">Name:</td>
                <td>' . htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) . '</td>
            </tr>
            <tr>
                <td class="label">Email:</td>
                <td>' . htmlspecialchars($customer['email']) . '</td>
            </tr>
            <tr>
                <td class="label">Phone:</td>
                <td>' . htmlspecialchars($customer['phone']) . '</td>
            </tr>
            <tr>
                <td class="label">Address:</td>
                <td>' . htmlspecialchars($customer['address']) . '</td>
            </tr>
            <tr>
                <td class="label">Driving License:</td>
                <td>' . htmlspecialchars($customer['driving_license_number']) . '</td>
            </tr>
        </table>
    </div>
    
    <div class="section">
        <h2 class="section-title">Car Details</h2>
        <table class="details-table">
            <tr>
                <td class="label">Vehicle:</td>
                <td>' . $car['year'] . ' ' . $car['make'] . ' ' . $car['model'] . '</td>
            </tr>
            <tr>
                <td class="label">Color:</td>
                <td>' . $car['color'] . '</td>
            </tr>
            <tr>
                <td class="label">License Plate:</td>
                <td>' . $car['license_plate'] . '</td>
            </tr>
            <tr>
                <td class="label">Rental Rate:</td>
                <td>₹' . ($hourlyRateColumnExists ? $car['hourly_rate'] : $car['rental_rate_per_day']) . ' per ' . ($hourlyRateColumnExists ? 'hour' : 'day') . '</td>
            </tr>
        </table>
    </div>
    
    <div class="section">
        <h2 class="section-title">Rental Period</h2>
        <table class="details-table">
            <tr>
                <td class="label">Pickup Date:</td>
                <td>' . date('F j, Y', strtotime($rental['pickup_date'])) . '</td>
            </tr>';
    
    if (isset($rental['pickup_time'])) {
        $html_content .= '
            <tr>
                <td class="label">Pickup Time:</td>
                <td>' . date('g:i A', strtotime($rental['pickup_time'])) . '</td>
            </tr>';
    }
    
    $html_content .= '
            <tr>
                <td class="label">Return Date:</td>
                <td>' . date('F j, Y', strtotime($rental['return_date'])) . '</td>
            </tr>';
    
    if (isset($rental['return_time'])) {
        $html_content .= '
            <tr>
                <td class="label">Return Time:</td>
                <td>' . date('g:i A', strtotime($rental['return_time'])) . '</td>
            </tr>';
    }
    
    // Calculate hours if time fields exist
    if (isset($rental['pickup_time']) && isset($rental['return_time'])) {
        $pickup_datetime = new DateTime($rental['pickup_date'] . ' ' . $rental['pickup_time']);
        $return_datetime = new DateTime($rental['return_date'] . ' ' . $rental['return_time']);
        
        $interval = $pickup_datetime->diff($return_datetime);
        $hours = ($interval->days * 24) + $interval->h + ($interval->i / 60);
        
        $html_content .= '
            <tr>
                <td class="label">Total Hours:</td>
                <td>' . number_format($hours, 2) . ' hours</td>
            </tr>';
    }
    
    $html_content .= '
            <tr>
                <td class="label total">Total Cost:</td>
                <td class="total">₹' . number_format($rental['total_cost'], 2) . '</td>
            </tr>
        </table>
    </div>
    
    <div class="section note-section">
        <h2 class="section-title">Important Note</h2>
        <p>This car must be returned with:</p>
        <ul>
            <li>Original Driving License</li>
            <li>Aadhar Card (Xerox copy)</li>
        </ul>
        <p><strong style="color: #d35400;">These documents will be returned to you when you return the car.</strong></p>
    </div>
    
    <div class="footer">
        <p>Thank you for choosing our car rental service!</p>
    </div>
</body>
</html>';
    
    // Output the HTML content
    echo $html_content;
}
?>