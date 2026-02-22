<?php
// Include database connection
include '../includes/db_connect.php';
session_start();

// Initialize variables
$message = '';
$message_type = '';
$bikes_table_exists = true;

// Create bikes table if it doesn't exist
$create_bikes_table = "CREATE TABLE IF NOT EXISTS bikes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    make VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year INT,
    color VARCHAR(30),
    license_plate VARCHAR(20) UNIQUE,
    hourly_rate DECIMAL(10,2) DEFAULT NULL,
    state VARCHAR(50) DEFAULT NULL,
    availability BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!$conn->query($create_bikes_table)) {
    $bikes_table_exists = false;
    $message = "Error creating bikes table. Please contact admin.";
    $message_type = "error";
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $bikes_table_exists) {
    if (isset($_POST['add_bike'])) {
        $make = trim($_POST['make'] ?? '');
        $model = trim($_POST['model'] ?? '');
        $year = intval($_POST['year'] ?? 0);
        $color = trim($_POST['color'] ?? '');
        $license_plate = trim($_POST['license_plate'] ?? '');
        $hourly_rate = floatval($_POST['hourly_rate'] ?? 0);
        $state = trim($_POST['state'] ?? '');
        
        if (empty($make) || empty($model) || empty($license_plate) || $hourly_rate <= 0) {
            $message = "Make, model, license plate, and hourly rate (>0) are required.";
            $message_type = "error";
        } else {
            $stmt = $conn->prepare("INSERT INTO bikes (make, model, year, color, license_plate, hourly_rate, state) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssissds", $make, $model, $year, $color, $license_plate, $hourly_rate, $state);
                if ($stmt->execute()) {
                    $message = "✓ Bike added successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error: " . $stmt->error;
                    $message_type = "error";
                }
                $stmt->close();
            }
        }
    } elseif (isset($_POST['edit_bike'])) {
        $id = intval($_POST['id'] ?? 0);
        $make = trim($_POST['make'] ?? '');
        $model = trim($_POST['model'] ?? '');
        $year = intval($_POST['year'] ?? 0);
        $color = trim($_POST['color'] ?? '');
        $license_plate = trim($_POST['license_plate'] ?? '');
        $hourly_rate = floatval($_POST['hourly_rate'] ?? 0);
        $state = trim($_POST['state'] ?? '');
        
        if (empty($make) || empty($model) || empty($license_plate) || $hourly_rate <= 0) {
            $message = "Make, model, license plate, and hourly rate (>0) are required.";
            $message_type = "error";
        } else {
            $stmt = $conn->prepare("UPDATE bikes SET make=?, model=?, year=?, color=?, license_plate=?, hourly_rate=?, state=? WHERE id=?");
            if ($stmt) {
                $stmt->bind_param("ssissdsi", $make, $model, $year, $color, $license_plate, $hourly_rate, $state, $id);
                if ($stmt->execute()) {
                    $message = "✓ Bike updated successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error: " . $stmt->error;
                    $message_type = "error";
                }
                $stmt->close();
            }
        }
    } elseif (isset($_POST['delete_bike'])) {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM bikes WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $message = "✓ Bike deleted successfully!";
                $message_type = "success";
            } else {
                $message = "Error: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        }
    }
}

// Fetch all bikes
$bikes = [];
if ($bikes_table_exists) {
    $result = $conn->query("SELECT * FROM bikes ORDER BY make, model");
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $bikes[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bikes - Car Rental System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .message { padding: 15px; border-radius: 5px; margin-bottom: 20px; font-weight: 600; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .form-box { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { font-weight: 600; margin-bottom: 8px; }
        .form-group input, .form-group select { padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.15); }
        .btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; transition: all 0.3s; }
        .btn-primary { background: #28a745; color: white; }
        .btn-primary:hover { background: #218838; }
        .btn-secondary { background: #6c757d; color: white; margin-left: 10px; }
        .btn-secondary:hover { background: #5a6268; }
        .btn-edit { background: #ffc107; color: white; }
        .btn-edit:hover { background: #e0a800; }
        .btn-delete { background: #dc3545; color: white; }
        .btn-delete:hover { background: #c82333; }
        .bike-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .bike-card { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .bike-card h4 { margin: 0 0 15px 0; color: #333; }
        .bike-card p { margin: 8px 0; font-size: 14px; }
        .bike-card .actions { display: flex; gap: 10px; margin-top: 15px; }
        .bike-card .actions form { margin: 0; }
        header { background: #35424a; color: white; padding: 20px 0; }
        header .container { display: flex; justify-content: space-between; align-items: center; }
        header h1 { margin: 0; }
        header nav ul { list-style: none; display: flex; gap: 20px; margin: 0; }
        header nav a { color: white; text-decoration: none; }
        header nav a:hover { text-decoration: underline; }
        footer { background: #35424a; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        h2, h3 { color: #333; }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>🏍️ Manage Bikes</h1>
            <nav>
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="dashboard.php">Admin Dashboard</a></li>
                    <li><a href="manage_cars.php">Manage Cars</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <?php if (!empty($message)): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($bikes_table_exists): ?>
        <!-- Add/Edit Form -->
        <div class="form-box">
            <h3 id="form-title">➕ Add New Bike</h3>
            <form method="POST" action="" id="bike-form">
                <input type="hidden" name="id" id="bike-id">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="make">Make *</label>
                        <input type="text" name="make" id="make" required placeholder="e.g., Honda">
                    </div>
                    <div class="form-group">
                        <label for="model">Model *</label>
                        <input type="text" name="model" id="model" required placeholder="e.g., CB500X">
                    </div>
                    <div class="form-group">
                        <label for="year">Year</label>
                        <input type="number" name="year" id="year" min="1900" max="2030">
                    </div>
                    <div class="form-group">
                        <label for="color">Color</label>
                        <input type="text" name="color" id="color" placeholder="e.g., Black">
                    </div>
                    <div class="form-group">
                        <label for="license_plate">License Plate *</label>
                        <input type="text" name="license_plate" id="license_plate" required placeholder="e.g., DL01AB1234">
                    </div>
                    <div class="form-group">
                        <label for="hourly_rate">Hourly Rate (₹) *</label>
                        <input type="number" name="hourly_rate" id="hourly_rate" step="0.01" min="0" required placeholder="e.g., 150">
                    </div>
                    <div class="form-group">
                        <label for="state">State (Gujarat)</label>
                        <select name="state" id="state">
                            <option value="">-- Select State --</option>
                            <option value="Ahmedabad">Ahmedabad</option>
                            <option value="Surat">Surat</option>
                            <option value="Vadodara">Vadodara</option>
                            <option value="Rajkot">Rajkot</option>
                            <option value="Gandhinagar">Gandhinagar</option>
                            <option value="Jamnagar">Jamnagar</option>
                            <option value="Junagadh">Junagadh</option>
                            <option value="Bhavnagar">Bhavnagar</option>
                            <option value="Anand">Anand</option>
                            <option value="Kheda">Kheda</option>
                        </select>
                    </div>
                </div>
                
                <div style="margin-top: 20px;">
                    <button type="submit" name="add_bike" class="btn btn-primary" id="submit-btn">Add Bike</button>
                    <button type="button" id="cancel-btn" class="btn btn-secondary" style="display: none;">Cancel</button>
                </div>
            </form>
        </div>

        <!-- Bikes List -->
        <h3>🏍️ All Bikes (<?php echo count($bikes); ?>)</h3>
        <?php if (count($bikes) > 0): ?>
            <div class="bike-grid">
                <?php foreach ($bikes as $bike): ?>
                    <div class="bike-card">
                        <h4><?php echo htmlspecialchars($bike['year'] . ' ' . $bike['make'] . ' ' . $bike['model']); ?></h4>
                        <p><strong>Color:</strong> <?php echo htmlspecialchars($bike['color'] ?? 'N/A'); ?></p>
                        <p><strong>License Plate:</strong> <?php echo htmlspecialchars($bike['license_plate']); ?></p>
                        <?php if (!empty($bike['state'])): ?>
                        <p><strong>State:</strong> <?php echo htmlspecialchars($bike['state']); ?></p>
                        <?php endif; ?>
                        <p><strong>Rate:</strong> ₹<?php echo number_format($bike['hourly_rate'] ?? 0, 2); ?>/hour</p>
                        <p><strong>Status:</strong> <span style="color: <?php echo ($bike['availability'] ?? false) ? 'green' : 'red'; ?>;">
                            <?php echo ($bike['availability'] ?? false) ? '✓ Available' : '✗ Rented'; ?>
                        </span></p>
                        
                        <div class="actions">
                            <button class="btn btn-edit" onclick="editBike(<?php echo json_encode($bike); ?>)">Edit</button>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this bike?');">
                                <input type="hidden" name="id" value="<?php echo $bike['id']; ?>">
                                <button type="submit" name="delete_bike" class="btn btn-delete">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="padding: 30px; text-align: center; background: #f5f5f5; border-radius: 5px;">
                <p>No bikes in the system yet. Add one using the form above! 🏍️</p>
            </div>
        <?php endif; ?>

        <?php else: ?>
            <div class="message error">
                ⚠️ Bikes table could not be created. Please check your database connection.
            </div>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 30px;">
            <a href="dashboard.php" class="btn btn-primary">← Back to Dashboard</a>
        </div>
    </div>

    <footer>
        <p>Car Rental System &copy; 2025 | All Rights Reserved</p>
    </footer>

    <script>
        function editBike(bike) {
            document.getElementById('bike-id').value = bike.id;
            document.getElementById('make').value = bike.make;
            document.getElementById('model').value = bike.model;
            document.getElementById('year').value = bike.year || '';
            document.getElementById('color').value = bike.color || '';
            document.getElementById('license_plate').value = bike.license_plate;
            document.getElementById('hourly_rate').value = bike.hourly_rate;
            document.getElementById('state').value = bike.state || '';
            
            document.getElementById('form-title').textContent = '✏️ Edit Bike';
            const submitBtn = document.getElementById('submit-btn');
            submitBtn.name = 'edit_bike';
            submitBtn.value = 'Update Bike';
            submitBtn.textContent = 'Update Bike';
            document.getElementById('cancel-btn').style.display = 'inline-block';
            
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        document.getElementById('cancel-btn').addEventListener('click', function() {
            document.getElementById('bike-form').reset();
            document.getElementById('bike-id').value = '';
            document.getElementById('form-title').textContent = '➕ Add New Bike';
            const submitBtn = document.getElementById('submit-btn');
            submitBtn.name = 'add_bike';
            submitBtn.value = 'Add Bike';
            submitBtn.textContent = 'Add Bike';
            this.style.display = 'none';
        });
    </script>
</body>
</html>
