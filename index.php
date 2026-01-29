<?php
/**
 * CarkCom Main Entry Point
 */

require_once 'config/config.php';

// Handle theme selection POST request before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['theme']) && isset($_GET['page']) && $_GET['page'] === 'userthemes') {
    $theme = sanitizeInput($_POST['theme']);
    
    // Validate theme options
    $validThemes = ['default', 'deepblack', 'elegant', 'silver', 'scifi'];
    if (in_array($theme, $validThemes)) {
        // Save theme preference to session
        $_SESSION['user_theme'] = $theme;
        
        // Redirect to prevent form resubmission
        header("Location: index.php?page=userthemes&success=1");
        exit;
    }
}

// Basic routing
$page = isset($_GET['page']) ? sanitizeInput($_GET['page']) : 'home';
$action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : 'index';

// Include header
include_once 'includes/header.php';

// Route to appropriate page
switch ($page) {
    case '':
    case 'home':
        include_once 'pages/home.php';
        break;
    case 'products':
        include_once 'pages/products.php';
        break;
    case 'product':
        include_once 'pages/product.php';
        break;
    case 'cart':
        include_once 'pages/cart.php';
        break;
    case 'checkout':
        include_once 'pages/checkout.php';
        break;
    case 'account':
        include_once 'pages/account.php';
        break;
    case 'about':
        include_once 'pages/about.php';
        break;
    case 'contact':
        include_once 'pages/contact.php';
        break;
    case 'login':
        include_once 'pages/login.php';
        break;
    case 'register':
        include_once 'pages/register.php';
        break;
    case 'forgot-password':
        include_once 'pages/forgot-password.php';
        break;
    case 'reset-password':
        include_once 'pages/reset-password.php';
        break;
    case 'userthemes':
        include_once 'pages/userthemes.php';
        break;
    case 'admin':
        if (isAdmin()) {
            include_once 'admin/dashboard.php';
        } else {
            header('Location: index.php?page=login');
            exit;
        }
        break;
    case 'dummy':
        include_once 'pages/dummy.php';
        break;
    default:
        include_once 'pages/404.php';
        break;
}

// Include footer
include_once 'includes/footer.php';
?>
