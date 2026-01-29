<?php
/**
 * Save Custom Theme to CSS File
 */

require_once '../config/config.php';

// Check if user is admin
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

// Get POST data
$jsonData = file_get_contents('php://input');
$data = json_decode($jsonData, true);

if (!$data || !isset($data['css_content']) || !isset($data['custom_values'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data received']);
    exit;
}

$cssContent = $data['css_content'];
$customValues = $data['custom_values'];

// Path to theme_custom.css file
$customThemeFile = '../assets/css/theme_custom.css';

try {
    // Create backup of existing file if it exists
    if (file_exists($customThemeFile)) {
        $backupFile = '../assets/css/theme_custom_' . date('Y-m-d_H-i-s') . '.css';
        if (!copy($customThemeFile, $backupFile)) {
            echo json_encode(['success' => false, 'message' => 'Failed to create backup']);
            exit;
        }
    }
    
    // Write new CSS content to file
    if (file_put_contents($customThemeFile, $cssContent) === false) {
        echo json_encode(['success' => false, 'message' => 'Failed to save theme file']);
        exit;
    }
    
    // Log the save operation
    $logMessage = sprintf(
        "[%s] Custom theme saved by user %s. Variables: %d\n",
        date('Y-m-d H:i:s'),
        $_SESSION['user_id'] ?? 'unknown',
        count($customValues)
    );
    
    $logFile = '../logs/theme_changes.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Theme saved successfully',
        'file' => 'theme_custom.css',
        'variables_saved' => count($customValues),
        'backup_created' => file_exists($backupFile)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
