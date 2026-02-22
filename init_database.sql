-- Car Rental System Database Schema

-- Create cars table
CREATE TABLE IF NOT EXISTS cars (
    id INT AUTO_INCREMENT PRIMARY KEY,
    make VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year INT,
    color VARCHAR(30),
    license_plate VARCHAR(20) UNIQUE,
    rental_rate_per_day DECIMAL(10,2),
    hourly_rate DECIMAL(10,2) DEFAULT NULL,
    availability BOOLEAN DEFAULT TRUE,
    image_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create customers table
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(20),
    address TEXT,
    driving_license_number VARCHAR(50),
    state VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create rentals table
CREATE TABLE IF NOT EXISTS rentals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    car_id INT,
    bike_id INT,
    pickup_date DATE,
    return_date DATE,
    pickup_time TIME DEFAULT NULL,
    return_time TIME DEFAULT NULL,
    total_cost DECIMAL(10,2),
    status ENUM('booked', 'active', 'completed', 'cancelled') DEFAULT 'booked',
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (car_id) REFERENCES cars(id),
    FOREIGN KEY (bike_id) REFERENCES bikes(id)
);

-- Create bikes table
CREATE TABLE IF NOT EXISTS bikes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    make VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year INT,
    color VARCHAR(30),
    license_plate VARCHAR(20) UNIQUE,
    hourly_rate DECIMAL(10,2) DEFAULT NULL,
    available_from DATE DEFAULT NULL,
    available_to DATE DEFAULT NULL,
    state VARCHAR(50) DEFAULT NULL,
    availability BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create admins table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE,
    password VARCHAR(255),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample data into cars table
INSERT INTO cars (make, model, year, color, license_plate, rental_rate_per_day, hourly_rate, availability) VALUES
('Toyota', 'Camry', 2022, 'White', 'ABC123', 45.00, 5.63, TRUE),
('Honda', 'Civic', 2021, 'Blue', 'XYZ789', 40.00, 5.00, TRUE),
('Ford', 'Mustang', 2023, 'Red', 'MUS123', 65.00, 8.13, TRUE),
('BMW', 'X5', 2022, 'Black', 'BMW456', 80.00, 10.00, TRUE),
('Tesla', 'Model 3', 2023, 'Silver', 'TES789', 70.00, 8.75, TRUE),
('Audi', 'A4', 2021, 'Gray', 'AUD123', 60.00, 7.50, TRUE);

-- Insert sample data into customers table
INSERT INTO customers (first_name, last_name, email, phone, address, driving_license_number) VALUES
('John', 'Doe', 'john.doe@email.com', '123-456-7890', '123 Main St, City, State', 'DL123456'),
('Jane', 'Smith', 'jane.smith@email.com', '098-765-4321', '456 Oak Ave, Town, State', 'DL789012'),
('Robert', 'Johnson', 'robert.johnson@email.com', '555-123-4567', '789 Pine Rd, Village, State', 'DL345678');

-- Insert sample data into admins table
INSERT INTO admins (username, password, email) VALUES
('admin', 'admin123', 'admin@carrental.com');

-- Sample rental records
INSERT INTO rentals (customer_id, car_id, pickup_date, return_date, total_cost, status) VALUES
(1, 2, '2025-12-20', '2025-12-25', 200.00, 'booked'),
(2, 1, '2025-12-18', '2025-12-22', 180.00, 'active');