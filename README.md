# Car Rental System

A web-based car rental system built with HTML, CSS, JavaScript, and PHP.

## Features

- Browse available cars
- Register as a customer
- Book cars for rental
- Admin panel for managing cars, customers, and bookings
- Responsive design

## Project Structure

```
car-rental-system/
│
├── assets/                 # Images and other static assets
│   └── default-car.png     # Placeholder image for cars
│
├── css/
│   └── style.css           # Main stylesheet
│
├── includes/
│   └── db_connect.php      # Database connection file
│
├── admin/
│   ├── login.php           # Admin login page
│   ├── dashboard.php       # Admin dashboard
│   ├── manage_cars.php     # Manage cars
│   ├── manage_customers.php # Manage customers
│   ├── manage_bookings.php # Manage bookings
│   └── logout.php          # Admin logout
│
├── index.php               # Homepage
├── booking.php             # Car booking page
├── register_customer.php   # Customer registration
├── customer_login.php      # Customer login
├── confirmation.php        # Booking confirmation
├── init_database.sql       # Database initialization script
└── README.md              # This file
```

## Setup Instructions

1. **Database Setup**
   - Create a MySQL database named `car_rental`
   - Execute the SQL script in `init_database.sql` to create tables and sample data
   - Update database credentials in `includes/db_connect.php` if needed

2. **Web Server**
   - Place the project files in your web server's document root
   - Ensure PHP and MySQL are installed and configured
   - Access the application through your web browser

3. **Default Admin Credentials**
   - Username: `admin`
   - Password: `admin123`

## How to Use

### For Customers
1. Visit the homepage to browse available cars
2. Click "Book Now" or "Rent This Car" to start booking
3. Register as a new customer or log in if you already have an account
4. Complete the booking form with rental dates
5. Review and confirm your booking

### For Admins
1. Navigate to the Admin section
2. Log in with admin credentials
3. Use the dashboard to manage:
   - Cars (add, edit, delete)
   - Customers (view, edit)
   - Bookings (view, update status)

## Security Notes

This is a demonstration project. In a production environment, you should:
- Use prepared statements for all database queries (already implemented)
- Hash passwords before storing them
- Implement proper session management
- Add input validation and sanitization
- Use HTTPS for secure communication
- Implement CSRF protection
- Add rate limiting for login attempts

## Technologies Used

- HTML5
- CSS3
- JavaScript
- PHP 7+
- MySQL

## Author

This car rental system was created as a demonstration project.