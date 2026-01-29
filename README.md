# CarkCom E-commerce Platform

A complete e-commerce platform built with PHP and MySQL.

## Getting Started

### 1. Setup Database

1. Open phpMyAdmin or your MySQL client
2. Create a new database named `carkcom`
3. Import the database schema from `database/schema.sql`
4. The default admin user will be created with:
   - Username: `admin`
   - Email: `admin@carkcom.com`
   - Password: `password`

### 2. Configure Database

1. Open `config/config.php`
2. Update the database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'carkcom');
   define('DB_USER', 'root');        // Change to your MySQL username
   define('DB_PASS', '');            // Change to your MySQL password
   ```

### 3. Web Server Setup

1. Place the project files in your web server directory (e.g., `htdocs/CarkCom`)
2. Ensure your web server is running (Apache/NginX with PHP)
3. Access the application: `http://localhost/CarkCom`

### 4. Admin Dashboard

1. Navigate to `http://localhost/CarkCom/index.php?page=admin`
2. Login with the default admin credentials:
   - Username: `admin`
   - Password: `password`

## Project Structure

```
CarkCom/
├── admin/                  # Admin panel files
│   ├── dashboard.php      # Admin dashboard
│   ├── products.php       # Product management
│   ├── orders.php         # Order management
│   ├── users.php          # User management
│   ├── categories.php     # Category management
│   └── settings.php       # System settings
├── config/                # Configuration files
│   └── config.php        # Main configuration
├── database/              # Database files
│   └── schema.sql         # Database schema
├── includes/              # Common includes
│   ├── header.php         # Header template
│   ├── footer.php         # Footer template
│   └── functions.php      # Helper functions
├── pages/                 # Frontend pages
│   ├── home.php           # Homepage
│   ├── products.php       # Products listing
│   ├── product.php        # Product details
│   ├── cart.php           # Shopping cart
│   ├── checkout.php       # Checkout process
│   ├── account.php        # User account
│   ├── login.php          # Login page
│   └── register.php       # Registration page
├── uploads/               # File uploads
├── index.php              # Main entry point
└── README.md              # This file
```

## Features

### Admin Panel
- Dashboard with statistics
- Product management (CRUD)
- Order management and tracking
- User management
- Category management
- System settings
- Revenue reports

### Frontend
- Product catalog
- Shopping cart
- User authentication
- Order tracking
- Account management
- Responsive design

## Database Tables

- `users` - User accounts and roles
- `categories` - Product categories
- `products` - Product information
- `orders` - Order details
- `order_items` - Order line items
- `cart` - Shopping cart items
- `reviews` - Product reviews
- `settings` - System configuration

## Security Features

- Prepared statements for SQL injection prevention
- Input sanitization
- Password hashing with bcrypt
- Session security
- CSRF protection (to be implemented)

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/NginX)
- PHP extensions: PDO, MySQLi, GD, JSON

## Default Credentials

**Admin Account:**
- Username: `admin`
- Password: `password`

**Database:**
- Name: `carkcom`
- Default user: `root` (change in production)

## License

This project is for educational purposes. Use at your own risk.
