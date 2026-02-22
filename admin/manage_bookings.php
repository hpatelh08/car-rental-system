<?php
// Include database connection
include '../includes/db_connect.php';

// Check if admin is logged in (in a real app, you would use proper session checking)
session_start();

// Handle form submissions for updating booking status
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $id = intval($_POST['id']);
    $status = $_POST['status'];
    
    // Update booking status
    $stmt = $conn->prepare("UPDATE rentals SET status=? WHERE id=?");
    $stmt->bind_param("si", $status, $id);
    
    if ($stmt->execute()) {
        $message = "Booking status updated successfully!";
        $message_type = "success";
        
        // If booking is cancelled, make car available again
        if ($status == 'cancelled') {
            // Get car_id for this rental
            $car_stmt = $conn->prepare("SELECT car_id FROM rentals WHERE id = ?");
            $car_stmt->bind_param("i", $id);
            $car_stmt->execute();
            $car_result = $car_stmt->get_result();
            $car_row = $car_result->fetch_assoc();
            
            if ($car_row) {
                // Update car availability
                $update_stmt = $conn->prepare("UPDATE cars SET availability = 1 WHERE id = ?");
                $update_stmt->bind_param("i", $car_row['car_id']);
                $update_stmt->execute();
                $update_stmt->close();
            }
            $car_stmt->close();
        }
        // If booking is completed, make car available again
        elseif ($status == 'completed') {
            // Get car_id for this rental
            $car_stmt = $conn->prepare("SELECT car_id FROM rentals WHERE id = ?");
            $car_stmt->bind_param("i", $id);
            $car_stmt->execute();
            $car_result = $car_stmt->get_result();
            $car_row = $car_result->fetch_assoc();
            
            if ($car_row) {
                // Update car availability
                $update_stmt = $conn->prepare("UPDATE cars SET availability = 1 WHERE id = ?");
                $update_stmt->bind_param("i", $car_row['car_id']);
                $update_stmt->execute();
                $update_stmt->close();
            }
            $car_stmt->close();
        }
    } else {
        $message = "Error updating booking status. Please try again.";
        $message_type = "error";
    }
    $stmt->close();
}

// Fetch all bookings with customer and car details
$bookings = [];
$sql = "SELECT r.*, c.first_name, c.last_name, c.email, cars.make, cars.model, cars.year, cars.license_plate 
        FROM rentals r 
        JOIN customers c ON r.customer_id = c.id 
        JOIN cars ON r.car_id = cars.id 
        ORDER BY r.booking_date DESC";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Admin Panel</title>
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
            <h2>Manage Bookings</h2>
            
            <?php if (!empty($message)): ?>
                <div style="padding: 10px; border-radius: 5px; margin-bottom: 20px; 
                    <?php echo $message_type == 'success' ? 'background-color: #d4edda; color: #155724;' : 'background-color: #f8d7da; color: #721c24;'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Bookings List -->
            <h3>All Bookings</h3>
            <?php if (count($bookings) > 0): ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 5px; overflow: hidden;">
                        <thead>
                            <tr style="background: #35424a; color: white;">
                                <th style="padding: 12px; text-align: left;">Booking ID</th>
                                <th style="padding: 12px; text-align: left;">Customer</th>
                                <th style="padding: 12px; text-align: left;">Car</th>
                                <th style="padding: 12px; text-align: left;">Dates</th>
                                <th style="padding: 12px; text-align: left;">Total Cost</th>
                                <th style="padding: 12px; text-align: left;">Status</th>
                                <th style="padding: 12px; text-align: left;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
                                <tr style="border-bottom: 1px solid #ddd;">
                                    <td style="padding: 12px;">#<?php echo $booking['id']; ?></td>
                                    <td style="padding: 12px;">
                                        <?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?><br>
                                        <small><?php echo htmlspecialchars($booking['email']); ?></small>
                                    </td>
                                    <td style="padding: 12px;">
                                        <?php echo $booking['year'] . ' ' . $booking['make'] . ' ' . $booking['model']; ?><br>
                                        <small><?php echo htmlspecialchars($booking['license_plate']); ?></small>
                                    </td>
                                    <td style="padding: 12px;">
                                        <strong>Pickup:</strong> <?php echo date('M j, Y', strtotime($booking['pickup_date'])); ?><br>
                                        <strong>Return:</strong> <?php echo date('M j, Y', strtotime($booking['return_date'])); ?>
                                    </td>
                                    <td style="padding: 12px;">₹<?php echo number_format($booking['total_cost'], 2); ?></td>
                                    <td style="padding: 12px;">
                                        <?php
                                        $status_class = '';
                                        switch ($booking['status']) {
                                            case 'booked':
                                                $status_class = 'background: #ffc107; color: #000;';
                                                break;
                                            case 'active':
                                                $status_class = 'background: #17a2b8; color: #fff;';
                                                break;
                                            case 'completed':
                                                $status_class = 'background: #28a745; color: #fff;';
                                                break;
                                            case 'cancelled':
                                                $status_class = 'background: #dc3545; color: #fff;';
                                                break;
                                        }
                                        ?>
                                        <span style="padding: 5px 10px; border-radius: 3px; <?php echo $status_class; ?>">
                                            <?php echo ucfirst($booking['status']); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px;">
                                        <?php if ($booking['status'] == 'booked'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="id" value="<?php echo $booking['id']; ?>">
                                                <select name="status" style="padding: 5px; margin-bottom: 5px;">
                                                    <option value="booked" <?php echo $booking['status'] == 'booked' ? 'selected' : ''; ?>>Booked</option>
                                                    <option value="active" <?php echo $booking['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="completed" <?php echo $booking['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                    <option value="cancelled" <?php echo $booking['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                </select>
                                                <input type="submit" name="update_status" value="Update" class="btn" style="padding: 5px 10px; background: #ffc107;">
                                            </form>
                                        <?php elseif ($booking['status'] == 'active'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="id" value="<?php echo $booking['id']; ?>">
                                                <select name="status" style="padding: 5px; margin-bottom: 5px;">
                                                    <option value="active" <?php echo $booking['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="completed" <?php echo $booking['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                </select>
                                                <input type="submit" name="update_status" value="Update" class="btn" style="padding: 5px 10px; background: #ffc107;">
                                            </form>
                                        <?php else: ?>
                                            <span><?php echo ucfirst($booking['status']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>No bookings found in the system.</p>
            <?php endif; ?>
            
            <p style="text-align: center; margin-top: 30px;">
                <a href="dashboard.php" class="btn" style="background: #35424a;">Back to Dashboard</a>
            </p>
        </div>
    </section>

    <footer>
        <p>Car Rental System &copy; 2025</p>
    </footer>
</body>
</html>