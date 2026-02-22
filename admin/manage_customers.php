<?php
// Include database connection
include '../includes/db_connect.php';

// Check if admin is logged in (in a real app, you would use proper session checking)
session_start();

// Handle form submissions for editing customers
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_customer'])) {
    // Edit existing customer
    $id = intval($_POST['id']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $driving_license = trim($_POST['driving_license']);
    
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($driving_license)) {
        $message = "All fields except address are required.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare("UPDATE customers SET first_name=?, last_name=?, email=?, phone=?, address=?, driving_license_number=? WHERE id=?");
        $stmt->bind_param("ssssssi", $first_name, $last_name, $email, $phone, $address, $driving_license, $id);
        
        if ($stmt->execute()) {
            $message = "Customer updated successfully!";
            $message_type = "success";
        } else {
            $message = "Error updating customer. Please try again.";
            $message_type = "error";
        }
        $stmt->close();
    }
}

// Fetch all customers
$customers = [];
$result = $conn->query("SELECT * FROM customers ORDER BY first_name, last_name");
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers - Admin Panel</title>
    <link rel="stylesheet" href="../css/style.css">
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
                    <li class="current"><a href="dashboard.php">Admin</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="cars-section">
        <div class="container">
            <h2>Manage Customers</h2>
            
            <?php if (!empty($message)): ?>
                <div style="padding: 10px; border-radius: 5px; margin-bottom: 20px; 
                    <?php echo $message_type == 'success' ? 'background-color: #d4edda; color: #155724;' : 'background-color: #f8d7da; color: #721c24;'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Customers List -->
            <h3>Registered Customers</h3>
            <?php if (count($customers) > 0): ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 5px; overflow: hidden;">
                        <thead>
                            <tr style="background: #35424a; color: white;">
                                <th style="padding: 12px; text-align: left;">Name</th>
                                <th style="padding: 12px; text-align: left;">Email</th>
                                <th style="padding: 12px; text-align: left;">Phone</th>
                                <th style="padding: 12px; text-align: left;">License</th>
                                <th style="padding: 12px; text-align: left;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer): ?>
                                <tr style="border-bottom: 1px solid #ddd;">
                                    <td style="padding: 12px;"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></td>
                                    <td style="padding: 12px;"><?php echo htmlspecialchars($customer['email']); ?></td>
                                    <td style="padding: 12px;"><?php echo htmlspecialchars($customer['phone']); ?></td>
                                    <td style="padding: 12px;"><?php echo htmlspecialchars($customer['driving_license_number']); ?></td>
                                    <td style="padding: 12px;">
                                        <button class="btn" style="background: #ffc107; padding: 5px 10px;" onclick="editCustomer(<?php echo $customer['id']; ?>, '<?php echo addslashes($customer['first_name']); ?>', '<?php echo addslashes($customer['last_name']); ?>', '<?php echo addslashes($customer['email']); ?>', '<?php echo addslashes($customer['phone']); ?>', '<?php echo addslashes($customer['address']); ?>', '<?php echo addslashes($customer['driving_license_number']); ?>')">Edit</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>No customers found in the system.</p>
            <?php endif; ?>
            
            <!-- Edit Customer Form (Hidden by default) -->
            <div id="edit-form-container" style="background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-top: 30px; display: none;">
                <h3>Edit Customer</h3>
                <form method="POST" action="" id="customer-form">
                    <input type="hidden" name="id" id="customer-id">
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 15px;">
                        <div>
                            <label for="first_name"><strong>First Name:</strong></label>
                            <input type="text" name="first_name" id="first_name" required style="width: 100%; padding: 8px; margin-top: 5px;">
                        </div>
                        
                        <div>
                            <label for="last_name"><strong>Last Name:</strong></label>
                            <input type="text" name="last_name" id="last_name" required style="width: 100%; padding: 8px; margin-top: 5px;">
                        </div>
                        
                        <div>
                            <label for="email"><strong>Email:</strong></label>
                            <input type="email" name="email" id="email" required style="width: 100%; padding: 8px; margin-top: 5px;">
                        </div>
                        
                        <div>
                            <label for="phone"><strong>Phone:</strong></label>
                            <input type="text" name="phone" id="phone" required style="width: 100%; padding: 8px; margin-top: 5px;">
                        </div>
                        
                        <div style="grid-column: span 2;">
                            <label for="address"><strong>Address:</strong></label>
                            <textarea name="address" id="address" style="width: 100%; padding: 8px; margin-top: 5px; height: 80px;"></textarea>
                        </div>
                        
                        <div>
                            <label for="driving_license"><strong>Driving License:</strong></label>
                            <input type="text" name="driving_license" id="driving_license" required style="width: 100%; padding: 8px; margin-top: 5px;">
                        </div>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <input type="submit" name="edit_customer" value="Update Customer" class="btn">
                        <button type="button" id="cancel-btn" class="btn" style="background: #6c757d;">Cancel</button>
                    </div>
                </form>
            </div>
            
            <p style="text-align: center; margin-top: 30px;">
                <a href="dashboard.php" class="btn" style="background: #35424a;">Back to Dashboard</a>
            </p>
        </div>
    </section>

    <footer>
        <p>Car Rental System &copy; 2025</p>
    </footer>
    
    <script>
        function editCustomer(id, firstName, lastName, email, phone, address, drivingLicense) {
            // Show the edit form
            document.getElementById('edit-form-container').style.display = 'block';
            
            // Fill form with customer data
            document.getElementById('customer-id').value = id;
            document.getElementById('first_name').value = firstName;
            document.getElementById('last_name').value = lastName;
            document.getElementById('email').value = email;
            document.getElementById('phone').value = phone;
            document.getElementById('address').value = address;
            document.getElementById('driving_license').value = drivingLicense;
            
            // Scroll to the form
            document.getElementById('edit-form-container').scrollIntoView({ behavior: 'smooth' });
        }
        
        document.getElementById('cancel-btn').addEventListener('click', function() {
            // Hide the edit form
            document.getElementById('edit-form-container').style.display = 'none';
        });
    </script>
</body>
</html>