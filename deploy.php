<?php
/**
 * CarkCom Deployment Script
 * Run this script to prepare your application for production deployment
 */

echo "🚀 CarkCom Production Deployment Script\n";
echo "=====================================\n\n";

// Check if running in web browser or CLI
$isCli = php_sapi_name() === 'cli';

function logMessage($message, $isCli = false) {
    if ($isCli) {
        echo $message . "\n";
    } else {
        echo "<p>" . htmlspecialchars($message) . "</p>";
    }
}

// 1. Security Check
logMessage("🔒 Checking security configuration...", $isCli);

$configFile = __DIR__ . '/config/config.php';
if (file_exists($configFile)) {
    $configContent = file_get_contents($configFile);
    if (strpos($configContent, 'APP_ENV', 'development') !== false) {
        logMessage("⚠️  WARNING: App is still in development mode!", $isCli);
    }
    if (strpos($configContent, "'root'") !== false && strpos($configContent, "DB_USER") !== false) {
        logMessage("⚠️  WARNING: Still using 'root' database user!", $isCli);
    }
} else {
    logMessage("❌ ERROR: config.php not found!", $isCli);
}

// 2. File Permissions Check
logMessage("📁 Checking file permissions...", $isCli);

$directories = ['uploads/', 'logs/'];
foreach ($directories as $dir) {
    if (is_dir($dir)) {
        if (is_writable($dir)) {
            logMessage("✅ $dir is writable", $isCli);
        } else {
            logMessage("❌ $dir is not writable!", $isCli);
        }
    } else {
        logMessage("⚠️  $dir does not exist", $isCli);
    }
}

// 3. Remove Development Files
logMessage("🧹 Cleaning development files...", $isCli);

$devFiles = [
    'debug_category.php',
    'debug_product.php',
    'setup_database.bat',
    'check_categories.php',
    'check_products.php',
    'check_images.php',
    'fix_images.php',
    'fix_others_category.php'
];

$removed = 0;
foreach ($devFiles as $file) {
    if (file_exists($file)) {
        if (unlink($file)) {
            logMessage("✅ Removed: $file", $isCli);
            $removed++;
        } else {
            logMessage("❌ Could not remove: $file", $isCli);
        }
    }
}

if ($removed === 0) {
    logMessage("✅ No development files to remove", $isCli);
}

// 4. Database Connection Test
logMessage("🗄️  Testing database connection...", $isCli);

try {
    require_once 'config/config.php';
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Test basic query
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();
    logMessage("✅ Database connection successful", $isCli);
    logMessage("📊 Found $userCount users in database", $isCli);
    
    // Check for default admin password
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin' AND password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'");
    $defaultPasswordCount = $stmt->fetchColumn();
    if ($defaultPasswordCount > 0) {
        logMessage("⚠️  WARNING: Default admin password still in use!", $isCli);
    }
    
} catch (Exception $e) {
    logMessage("❌ Database connection failed: " . $e->getMessage(), $isCli);
}

// 5. Check Essential Directories
logMessage("📂 Checking essential directories...", $isCli);

$essentialDirs = ['admin', 'assets', 'config', 'database', 'includes', 'pages'];
foreach ($essentialDirs as $dir) {
    if (is_dir($dir)) {
        logMessage("✅ $dir exists", $isCli);
    } else {
        logMessage("❌ $dir is missing!", $isCli);
    }
}

// 6. Generate .htaccess for production
logMessage("🔧 Creating production .htaccess...", $isCli);

$htaccessContent = "
# CarkCom Production .htaccess
# Security Headers
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection \"1; mode=block\"
    Header always set Referrer-Policy \"strict-origin-when-cross-origin\"
</IfModule>

# URL Rewriting
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php?page=$1 [QSA,L]

# Hide .htaccess file
<Files .htaccess>
    Order allow,deny
    Deny from all
</Files>

# Disable directory listing
Options -Indexes

# PHP Settings (if allowed)
php_flag display_errors Off
php_value error_log logs/php_errors.log
";

if (file_put_contents('.htaccess', $htaccessContent)) {
    logMessage("✅ Production .htaccess created", $isCli);
} else {
    logMessage("⚠️  Could not create .htaccess (may already exist)", $isCli);
}

// 7. Final Recommendations
logMessage("\n📋 Deployment Recommendations:", $isCli);
logMessage("1. Change default admin password immediately", $isCli);
logMessage("2. Set up SSL certificate for HTTPS", $isCli);
logMessage("3. Configure regular backups", $isCli);
logMessage("4. Set up monitoring and logging", $isCli);
logMessage("5. Test all functionality before going live", $isCli);

logMessage("\n🎉 Deployment script completed!", $isCli);

if (!$isCli) {
    echo "<hr>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ol>";
    echo "<li>Update your production database credentials in config/config.php</li>";
    echo "<li>Change the default admin password</li>";
    echo "<li>Set up your domain and SSL certificate</li>";
    echo "<li>Test all functionality</li>";
    echo "</ol>";
}
?>
