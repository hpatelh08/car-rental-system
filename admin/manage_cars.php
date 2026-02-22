<?php
// Include database connection
include '../includes/db_connect.php';

// Check if admin is logged in (in a real app, you would use proper session checking)
session_start();

// Handle form submissions for adding/editing cars
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_car'])) {
        // Add new car
        $make = trim($_POST['make']);
        $model = trim($_POST['model']);
        $year = intval($_POST['year']);
        $color = trim($_POST['color']);
        $license_plate = trim($_POST['license_plate']);
        $hourly_rate = floatval($_POST['hourly_rate']); // Changed to hourly_rate
        $state = isset($_POST['state']) ? trim($_POST['state']) : ''; // New field for state
        
        if (empty($make) || empty($model) || empty($license_plate) || $hourly_rate <= 0) {
            $message = "Make, model, license plate, and hourly rate (greater than 0) are required.";
            $message_type = "error";
        } else {
            // Check if hourly_rate column exists in the database
            $checkColumnSql = "SHOW COLUMNS FROM cars LIKE 'hourly_rate'";
            $columnResult = $conn->query($checkColumnSql);
            
            if ($columnResult && $columnResult->num_rows > 0) {
                // hourly_rate column exists
                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, hourly_rate) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssissd", $make, $model, $year, $color, $license_plate, $hourly_rate);
            } else {
                // hourly_rate column doesn't exist, use rental_rate_per_day
                $stmt = $conn->prepare("INSERT INTO cars (make, model, year, color, license_plate, rental_rate_per_day) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssissd", $make, $model, $year, $color, $license_plate, $hourly_rate);
            }
            
            if (isset($stmt)) {
                if ($stmt->execute()) {
                    $message = "Car added successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error adding car. Please try again.";
                    $message_type = "error";
                }
                $stmt->close();
            }
        }
    } elseif (isset($_POST['edit_car'])) {
        // Edit existing car
        $id = intval($_POST['id']);
        $make = trim($_POST['make']);
        $model = trim($_POST['model']);
        $year = intval($_POST['year']);
        $color = trim($_POST['color']);
        $license_plate = trim($_POST['license_plate']);
        $hourly_rate = floatval($_POST['hourly_rate']); // Changed to hourly_rate
        $state = isset($_POST['state']) ? trim($_POST['state']) : ''; // New field for state
        
        if (empty($make) || empty($model) || empty($license_plate) || $hourly_rate <= 0) {
            $message = "Make, model, license plate, and hourly rate (greater than 0) are required.";
            $message_type = "error";
        } else {
            // Check if hourly_rate column exists in the database
            $checkColumnSql = "SHOW COLUMNS FROM cars LIKE 'hourly_rate'";
            $columnResult = $conn->query($checkColumnSql);
            
            if ($columnResult && $columnResult->num_rows > 0) {
                // hourly_rate column exists
                $stmt = $conn->prepare("UPDATE cars SET make=?, model=?, year=?, color=?, license_plate=?, hourly_rate=? WHERE id=?");
                $stmt->bind_param("ssissdi", $make, $model, $year, $color, $license_plate, $hourly_rate, $id);
            } else {
                // hourly_rate column doesn't exist, use rental_rate_per_day
                $stmt = $conn->prepare("UPDATE cars SET make=?, model=?, year=?, color=?, license_plate=?, rental_rate_per_day=? WHERE id=?");
                $stmt->bind_param("ssissdi", $make, $model, $year, $color, $license_plate, $hourly_rate, $id);
            }
            
            if (isset($stmt)) {
                if ($stmt->execute()) {
                    $message = "Car updated successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error updating car. Please try again.";
                    $message_type = "error";
                }
                $stmt->close();
            }
        }
    } elseif (isset($_POST['delete_car'])) {
        // Delete car
        $id = intval($_POST['id']);
        
        // Check if car has active rentals
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM rentals WHERE car_id = ? AND status IN ('booked', 'active')");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['count'] > 0) {
            $message = "Cannot delete car with active bookings.";
            $message_type = "error";
        } else {
            $stmt = $conn->prepare("DELETE FROM cars WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $message = "Car deleted successfully!";
                $message_type = "success";
            } else {
                $message = "Error deleting car. Please try again.";
                $message_type = "error";
            }
            $stmt->close();
        }
    }
}

// Fetch all cars
$cars = [];
$result = $conn->query("SELECT * FROM cars ORDER BY make, model");
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $cars[] = $row;
    }
}

// Check if hourly_rate column exists
$hourlyRateColumnExists = false;
$checkColumnSql = "SHOW COLUMNS FROM cars LIKE 'hourly_rate'";
$columnResult = $conn->query($checkColumnSql);
if ($columnResult && $columnResult->num_rows > 0) {
    $hourlyRateColumnExists = true;
}

// Check if state column exists
$stateColumnExists = false;
$checkStateColumnSql = "SHOW COLUMNS FROM cars LIKE 'state'";
$stateColumnResult = $conn->query($checkStateColumnSql);
if ($stateColumnResult && $stateColumnResult->num_rows > 0) {
    $stateColumnExists = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Cars - Admin Panel</title>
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
            <h2>Manage Cars</h2>
            
            <?php if (!empty($message)): ?>
                <div style="padding: 10px; border-radius: 5px; margin-bottom: 20px; 
                    <?php echo $message_type == 'success' ? 'background-color: #d4edda; color: #155724;' : 'background-color: #f8d7da; color: #721c24;'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Add/Edit Car Form -->
            <div style="background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 30px;">
                <h3 id="form-title">Add New Car</h3>
                <form method="POST" action="" id="car-form">
                    <input type="hidden" name="id" id="car-id">
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 15px;">
                        <div>
                            <label for="make"><strong>Make:</strong></label>
                            <input type="text" name="make" id="make" required style="width: 100%; padding: 8px; margin-top: 5px;">
                        </div>
                        
                        <div>
                            <label for="model"><strong>Model:</strong></label>
                            <input type="text" name="model" id="model" required style="width: 100%; padding: 8px; margin-top: 5px;">
                        </div>
                        
                        <div>
                            <label for="year"><strong>Year:</strong></label>
                            <input type="number" name="year" id="year" min="1900" max="2030" style="width: 100%; padding: 8px; margin-top: 5px;">
                        </div>
                        
                        <div>
                            <label for="color"><strong>Color:</strong></label>
                            <input type="text" name="color" id="color" style="width: 100%; padding: 8px; margin-top: 5px;">
                        </div>
                        
                        <div>
                            <label for="license_plate"><strong>License Plate:</strong></label>
                            <input type="text" name="license_plate" id="license_plate" required style="width: 100%; padding: 8px; margin-top: 5px;">
                        </div>
                        
                        <div>
                            <label for="hourly_rate"><strong>Rental Rate (₹/hour):</strong></label>
                            <input type="number" name="hourly_rate" id="hourly_rate" step="0.01" min="0" style="width: 100%; padding: 8px; margin-top: 5px;" placeholder="Enter hourly rate">
                        </div>
                        
                        <?php if ($stateColumnExists): ?>
                        <div>
                            <label for="state"><strong>State (Gujarat):</strong></label>
                            <select name="state" id="state" style="width: 100%; padding: 8px; margin-top: 5px;">
                                <option value="">-- Select State --</option>
                                <option value="Ahmedabad">Ahmedabad</option>
                                <option value="Amreli">Amreli</option>
                                <option value="Anand">Anand</option>
                                <option value="Aravalli">Aravalli</option>
                                <option value="Banaskantha">Banaskantha</option>
                                <option value="Bharuch">Bharuch</option>
                                <option value="Bhavnagar">Bhavnagar</option>
                                <option value="Botad">Botad</option>
                                <option value="Chhota Udaipur">Chhota Udaipur</option>
                                <option value="Dahod">Dahod</option>
                                <option value="Dang">Dang</option>
                                <option value="Devbhoomi Dwarka">Devbhoomi Dwarka</option>
                                <option value="Gandhinagar">Gandhinagar</option>
                                <option value="Gir Somnath">Gir Somnath</option>
                                <option value="Jamnagar">Jamnagar</option>
                                <option value="Junagadh">Junagadh</option>
                                <option value="Kheda">Kheda</option>
                                <option value="Kutch">Kutch</option>
                                <option value="Mahisagar">Mahisagar</option>
                                <option value="Mehsana">Mehsana</option>
                                <option value="Morbi">Morbi</option>
                                <option value="Narmada">Narmada</option>
                                <option value="Navsari">Navsari</option>
                                <option value="Panchmahal">Panchmahal</option>
                                <option value="Patan">Patan</option>
                                <option value="Porbandar">Porbandar</option>
                                <option value="Rajkot">Rajkot</option>
                                <option value="Sabarkantha">Sabarkantha</option>
                                <option value="Surat">Surat</option>
                                <option value="Surendranagar">Surendranagar</option>
                                <option value="Tapi">Tapi</option>
                                <option value="Vadodara">Vadodara</option>
                                <option value="Valsad">Valsad</option>
                            </select>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <input type="submit" name="add_car" value="Add Car" class="btn" id="submit-btn">
                        <button type="button" id="cancel-btn" class="btn" style="background: #6c757d; display: none;">Cancel</button>
                    </div>
                </form>
            </div>
            
            <!-- Cars List -->
            <h3>Existing Cars</h3>
            <?php if (count($cars) > 0): ?>
                <div class="car-grid">
                    <?php foreach ($cars as $car): ?>
                        <div class="car-card">
                            <h3><?php echo $car['year'] . ' ' . $car['make'] . ' ' . $car['model']; ?></h3>
                            <div class="car-details">
                                <p><strong>Color:</strong> <?php echo $car['color']; ?></p>
                                <p><strong>License Plate:</strong> <?php echo $car['license_plate']; ?></p>
                                <?php if ($stateColumnExists && isset($car['state'])): ?>
                                <p><strong>State:</strong> <?php echo $car['state']; ?></p>
                                <?php endif; ?>
                                <p><strong>Rental Rate:</strong> ₹<?php echo number_format($hourlyRateColumnExists ? $car['hourly_rate'] : $car['rental_rate_per_day'], 2); ?> per hour</p>
                                <p><strong>Status:</strong> <?php echo $car['availability'] ? 'Available' : 'Rented'; ?></p>
                            </div>
                            <div style="display: flex; gap: 10px; margin-top: 15px;">
                                <button class="btn" style="background: #ffc107;" onclick="editCar(<?php echo $car['id']; ?>, '<?php echo addslashes($car['make']); ?>', '<?php echo addslashes($car['model']); ?>', <?php echo $car['year']; ?>, '<?php echo addslashes($car['color']); ?>', '<?php echo addslashes($car['license_plate']); ?>', <?php echo $hourlyRateColumnExists ? $car['hourly_rate'] : $car['rental_rate_per_day']; ?><?php if ($stateColumnExists && isset($car['state'])): ?>, '<?php echo addslashes($car['state']); ?>'<?php endif; ?>)">Edit</button>
                                
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this car?')">
                                    <input type="hidden" name="id" value="<?php echo $car['id']; ?>">
                                    <input type="submit" name="delete_car" value="Delete" class="btn" style="background: #dc3545;">
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>No cars found in the system.</p>
            <?php endif; ?>
            
            <p style="text-align: center; margin-top: 30px;">
                <a href="dashboard.php" class="btn" style="background: #35424a;">Back to Dashboard</a>
            </p>
        </div>
    </section>

    <footer>
        <p>Car Rental System &copy; 2025</p>
    </footer>
    
    <script>
        function editCar(id, make, model, year, color, licensePlate, hourlyRate<?php if ($stateColumnExists): ?>, state<?php endif; ?>) {
            // Fill form with car data
            document.getElementById('car-id').value = id;
            document.getElementById('make').value = make;
            document.getElementById('model').value = model;
            document.getElementById('year').value = year;
            document.getElementById('color').value = color;
            document.getElementById('license_plate').value = licensePlate;
            document.getElementById('hourly_rate').value = hourlyRate;
            <?php if ($stateColumnExists): ?>
            if (state) {
                document.getElementById('state').value = state;
            }
            <?php endif; ?>
            
            // Change form title and button
            document.getElementById('form-title').textContent = 'Edit Car';
            document.getElementById('submit-btn').name = 'edit_car';
            document.getElementById('submit-btn').value = 'Update Car';
            document.getElementById('cancel-btn').style.display = 'inline-block';
        }
        
        document.getElementById('cancel-btn').addEventListener('click', function() {
            // Reset form
            document.getElementById('car-form').reset();
            document.getElementById('car-id').value = '';
            
            // Reset form title and button
            document.getElementById('form-title').textContent = 'Add New Car';
            document.getElementById('submit-btn').name = 'add_car';
            document.getElementById('submit-btn').value = 'Add Car';
            this.style.display = 'none';
        });
    </script>
</body>
</html>