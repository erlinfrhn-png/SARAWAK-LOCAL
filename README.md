
# Sarawak Lokal

Sarawak Lokal is a web-based application developed for the Web Application Development project.

## Technologies Used
- HTML
- CSS
- JavaScript
- PHP
- MySQL
- Bootstrap
- XAMPP
- PHPMailer

## Project Features
- User Registration and Login
- Email OTP Verification
- Product Browsing
- Shopping Cart
- Checkout and Payment
- Order Management
- Admin Dashboard
- Product and Category Management
- Sales Reporting
- Audit Logs

## Installation Guide

1. Install XAMPP.
2. Clone or download this repository.
3. Place the project folder inside `htdocs`.
4. Start Apache and MySQL.
5. Open phpMyAdmin.
6. Create a database named `sarawak_local`.
7. Import `database/sarawak_lokal_handover.sql`.
8. Copy `config/db.example.php` and rename the copy to `db.php`.
9. Configure your local database credentials.
10. Open http://localhost/sarawak-local/

## Project Structure

- admin/ - Admin management
- assets/ - Project assets
- config/ - Database configuration
- css/ - Stylesheets
- database/ - SQL database
- images/ - Product images
- includes/ - Shared PHP files
- js/ - JavaScript files
- queries/ - Database queries
- reports/ - Project documentation
- evidence/ - Testing screenshots
- testing/ - Test cases and results

## Contributors

Sarawak Lokal Project Group

## Notes

This project is developed for academic purposes.

## Testing Documentation

Testing evidence is organized into 11 categories
under the `testing/evidence/` directory.

The evidence includes:
- Database Security
- Shopping Cart
- Checkout
- Payment
- Stock Validation
- Concurrent Transactions
- Security Testing
- Payment Results
- Email Notifications
- Transaction Testing
- Database-related Testing