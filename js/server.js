const express = require('express');
const path = require('path');
const cors = require('cors');
const bodyParser = require('body-parser');
const dotenv = require('dotenv');

dotenv.config();

const app = express();
const PORT = process.env.PORT || 3000;

// Middleware
app.use(cors());
app.use(bodyParser.json());
app.use(bodyParser.urlencoded({ extended: true }));

// Static files
app.use('/css', express.static(path.join(__dirname, '../css')));
app.use('/js', express.static(path.join(__dirname, '../js')));
app.use('/assets', express.static(path.join(__dirname, '../assets')));

// Serve frontend pages
app.get('/', (req, res) => {
    res.sendFile(path.join(__dirname, '../fronted/index.php'));
});

app.get('/browse', (req, res) => {
    res.sendFile(path.join(__dirname, '../fronted/browse.php'));
});

app.get('/booking', (req, res) => {
    res.sendFile(path.join(__dirname, '../fronted/confirmation.php'));
});

app.get('/customer_login', (req, res) => {
    res.sendFile(path.join(__dirname, '../fronted/customer_login.php'));
});

app.get('/register', (req, res) => {
    res.sendFile(path.join(__dirname, '../fronted/register_customer.php'));
});

// Admin routes
app.get('/admin/login', (req, res) => {
    res.sendFile(path.join(__dirname, '../admin/login.php'));
});

app.get('/admin/dashboard', (req, res) => {
    res.sendFile(path.join(__dirname, '../admin/dashboard.php'));
});

// API routes (placeholder for future implementation)
app.get('/api/cars', (req, res) => {
    res.json({ message: 'API endpoint for cars' });
});

app.post('/api/booking', (req, res) => {
    res.json({ message: 'Booking API endpoint' });
});

// Error handling middleware
app.use((err, req, res, next) => {
    console.error(err.stack);
    res.status(500).json({ error: 'Internal Server Error' });
});

// 404 handler
app.use((req, res) => {
    res.status(404).json({ error: 'Route not found' });
});

app.listen(PORT, () => {
    console.log(`🚗 Car Rental Server is running at http://localhost:${PORT}`);
    console.log(`Environment: ${process.env.NODE_ENV || 'development'}`);
});