<?php
/**
 * CarkCom Production Configuration
 * Copy this to config/config.php for production deployment
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'carkcom');
define('DB_USER', 'carkcom_user');  // Change to your production database user
define('DB_PASS', 'your_secure_password');  // Change to your secure password
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', 'utf8mb4_unicode_ci');

// Application Configuration
define('APP_NAME', 'CarkCom');
define('APP_URL', 'https://yourdomain.com');  // Change to your domain
define('APP_ENV', 'production'); // production, development

// Security Configuration
define('ENCRYPTION_KEY', 'generate-a-unique-32-character-key-here');
define('SESSION_LIFETIME', 7200); // 2 hours in seconds
define('HASH_COST', 12); // bcrypt cost factor

// Email Configuration
define('SMTP_HOST', 'localhost');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@yourdomain.com');
define('SMTP_PASSWORD', 'your-email-password');
define('SMTP_ENCRYPTION', 'tls'); // tls, ssl

// Production Settings
define('DEBUG_MODE', false);
define('ERROR_LOGGING', true);
define('MAINTENANCE_MODE', false);

// Security Headers
define('FORCE_HTTPS', true);
define('SECURE_COOKIES', true);

// File Upload Settings
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Cache Settings
define('ENABLE_CACHE', true);
define('CACHE_DURATION', 3600); // 1 hour

// Rate Limiting
define('RATE_LIMIT_REQUESTS', 100);
define('RATE_LIMIT_WINDOW', 3600); // 1 hour
?>
