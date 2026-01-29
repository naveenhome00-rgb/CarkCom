<?php
/**
 * Custom Themes Management Page
 */

require_once '../config/config.php';

if (!isAdmin()) {
    header('Location: ../index.php?page=login');
    exit;
}

// Handle form submissions
$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'save_theme':
            $themeName = trim($_POST['theme_name'] ?? '');
            $themeDescription = trim($_POST['theme_description'] ?? '');
            $primaryColor = trim($_POST['primary_color'] ?? '#007bff');
            $secondaryColor = trim($_POST['secondary_color'] ?? '#6c757d');
            $accentColor = trim($_POST['accent_color'] ?? '#17a2b8');
            $bgColor = trim($_POST['bg_color'] ?? '#f8f9fa');
            $textColor = trim($_POST['text_color'] ?? '#212529');
            $borderColor = trim($_POST['border_color'] ?? '#e9ecef');
            $cardBg = trim($_POST['card_bg'] ?? '#ffffff');
            $navbarBg = trim($_POST['navbar_bg'] ?? '#f8f9fa');
            $sidebarBg = trim($_POST['sidebar_bg'] ?? '#f1f3f5');
            $borderRadius = trim($_POST['border_radius'] ?? '8px');
            $fontFamily = trim($_POST['font_family'] ?? 'Inter, sans-serif');
            $enableAnimations = isset($_POST['enable_animations']);
            $darkModeDefault = isset($_POST['dark_mode_default']);
            
            // Validate inputs
            if (empty($themeName)) {
                $message = 'Theme name is required';
            } else {
                // Create theme CSS file
                $cssContent = generateThemeCSS([
                    'primary-color' => $primaryColor,
                    'secondary-color' => $secondaryColor,
                    'accent-color' => $accentColor,
                    'bg-color' => $bgColor,
                    'text-color' => $textColor,
                    'border-color' => $borderColor,
                    'card-bg' => $cardBg,
                    'navbar-bg' => $navbarBg,
                    'sidebar-bg' => $sidebarBg,
                    'border-radius' => $borderRadius,
                    'font-family' => $fontFamily
                ]);
                
                $themeFileName = 'custom_' . preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($themeName)) . '.css';
                $themeFilePath = '../assets/css/' . $themeFileName;
                
                if (file_put_contents($themeFilePath, $cssContent)) {
                    // Save theme metadata
                    $themes = loadThemes();
                    $themes[$themeFileName] = [
                        'name' => $themeName,
                        'description' => $themeDescription,
                        'created_at' => date('Y-m-d H:i:s'),
                        'is_active' => false,
                        'colors' => [
                            'primary' => $primaryColor,
                            'secondary' => $secondaryColor,
                            'accent' => $accentColor
                        ],
                        'settings' => [
                            'bg_color' => $bgColor,
                            'text_color' => $textColor,
                            'border_color' => $borderColor,
                            'card_bg' => $cardBg,
                            'navbar_bg' => $navbarBg,
                            'sidebar_bg' => $sidebarBg,
                            'border_radius' => $borderRadius,
                            'font_family' => $fontFamily,
                            'enable_animations' => $enableAnimations,
                            'dark_mode_default' => $darkModeDefault
                        ]
                    ];
                    saveThemes($themes);
                    
                    $message = "Theme '$themeName' saved successfully!";
                    $success = true;
                } else {
                    $message = "Error saving theme file.";
                }
            }
            break;
            
        case 'activate_theme':
            $themeFile = $_POST['theme_file'] ?? '';
            if (!empty($themeFile) && file_exists('../assets/css/' . $themeFile)) {
                // Update header to include the selected theme
                updateHeaderTheme($themeFile);
                $message = "Theme activated successfully!";
                $success = true;
            } else {
                $message = "Invalid theme file selected.";
            }
            break;
            
        case 'delete_theme':
            $themeFile = $_POST['theme_file'] ?? '';
            if (!empty($themeFile)) {
                $themes = loadThemes();
                if (isset($themes[$themeFile])) {
                    // Delete theme file
                    if (unlink('../assets/css/' . $themeFile)) {
                        unset($themes[$themeFile]);
                        saveThemes($themes);
                        
                        // If deleted theme was active, remove from header
                        $currentTheme = getCurrentTheme();
                        if ($currentTheme === $themeFile) {
                            updateHeaderTheme('theme.css');
                        }
                        
                        $message = "Theme deleted successfully!";
                        $success = true;
                    } else {
                        $message = "Error deleting theme file.";
                    }
                } else {
                    $message = "Theme not found.";
                }
            }
            break;
            
        case 'duplicate_theme':
            $sourceTheme = $_POST['source_theme'] ?? '';
            $newThemeName = trim($_POST['new_theme_name'] ?? '');
            
            if (!empty($sourceTheme) && !empty($newThemeName)) {
                $themes = loadThemes();
                if (isset($themes[$sourceTheme])) {
                    $sourceData = $themes[$sourceTheme];
                    
                    // Create duplicate theme CSS
                    $cssContent = generateThemeCSS($sourceData['settings']);
                    $newThemeFileName = 'custom_' . preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($newThemeName)) . '.css';
                    $newThemeFilePath = '../assets/css/' . $newThemeFileName;
                    
                    if (file_put_contents($newThemeFilePath, $cssContent)) {
                        // Save new theme metadata
                        $themes[$newThemeFileName] = [
                            'name' => $newThemeName,
                            'description' => $sourceData['description'] . ' (Copy)',
                            'created_at' => date('Y-m-d H:i:s'),
                            'is_active' => false,
                            'colors' => $sourceData['colors'],
                            'settings' => $sourceData['settings']
                        ];
                        saveThemes($themes);
                        
                        $message = "Theme duplicated successfully!";
                        $success = true;
                    } else {
                        $message = "Error duplicating theme.";
                    }
                } else {
                    $message = "Source theme not found.";
                }
            } else {
                $message = "Theme name is required.";
            }
            break;
    }
}

// Load all custom themes
function loadThemes() {
    $themesFile = '../data/custom_themes.json';
    if (file_exists($themesFile)) {
        $json = file_get_contents($themesFile);
        return json_decode($json, true) ?: [];
    }
    return [];
}

// Save themes data
function saveThemes($themes) {
    $themesFile = '../data/custom_themes.json';
    $json = json_encode($themes, JSON_PRETTY_PRINT);
    file_put_contents($themesFile, $json);
}

// Get current active theme from header
function getCurrentTheme() {
    $headerFile = '../includes/header.php';
    $content = file_get_contents($headerFile);
    
    if (preg_match('/href="assets\/css\/([^"]+)"/', $content, $matches)) {
        return $matches[1];
    }
    
    return 'theme.css';
}

// Update header to include specific theme
function updateHeaderTheme($themeFile) {
    $headerFile = '../includes/header.php';
    $content = file_get_contents($headerFile);
    
    // Replace theme.css link with selected theme
    $content = preg_replace(
        '/href="assets\/css\/[^"]+"/',
        'href="assets/css/' . $themeFile . '"',
        $content
    );
    
    file_put_contents($headerFile, $content);
}

// Generate theme CSS content
function generateThemeCSS($settings) {
    $css = "/* Custom Theme: {$settings['name']} */\n";
    $css .= ":root {\n";
    
    // Add color variables
    if (isset($settings['primary-color'])) {
        $css .= "    --primary-color: {$settings['primary-color']};\n";
    }
    if (isset($settings['secondary-color'])) {
        $css .= "    --secondary-color: {$settings['secondary-color']};\n";
    }
    if (isset($settings['accent-color'])) {
        $css .= "    --accent-color: {$settings['accent-color']};\n";
    }
    if (isset($settings['bg-color'])) {
        $css .= "    --bg-color: {$settings['bg-color']};\n";
    }
    if (isset($settings['text-color'])) {
        $css .= "    --text-color: {$settings['text-color']};\n";
    }
    if (isset($settings['border-color'])) {
        $css .= "    --border-color: {$settings['border-color']};\n";
    }
    if (isset($settings['card-bg'])) {
        $css .= "    --card-bg: {$settings['card-bg']};\n";
    }
    if (isset($settings['navbar-bg'])) {
        $css .= "    --navbar-bg: {$settings['navbar-bg']};\n";
    }
    if (isset($settings['sidebar-bg'])) {
        $css .= "    --sidebar-bg: {$settings['sidebar-bg']};\n";
    }
    
    // Add other settings
    if (isset($settings['border-radius'])) {
        $css .= "    --border-radius: {$settings['border-radius']};\n";
    }
    if (isset($settings['font-family'])) {
        $css .= "    --font-family: {$settings['font-family']};\n";
    }
    
    $css .= "}\n\n";
    
    // Add dark theme if enabled
    if (isset($settings['dark_mode_default']) && $settings['dark_mode_default']) {
        $css .= "[data-theme=\"dark\"] {\n";
        $css .= "    --text-color: #f8f9fa;\n";
        $css .= "    --bg-color: #2d3748;\n";
        $css .= "}\n";
    }
    
    return $css;
}

// Get all theme files
function getThemeFiles() {
    $themesDir = '../assets/css/';
    $files = [];
    
    if (is_dir($themesDir)) {
        $items = scandir($themesDir);
        foreach ($items as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'css' && strpos($file, 'custom_') === 0) {
                $files[] = $file;
            }
        }
    }
    
    return $files;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Custom Themes - CarkCom Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/theme.css" rel="stylesheet">
    <style>
        .theme-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .theme-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .theme-preview {
            height: 200px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            background: var(--bg-color, #f8f9fa);
            color: var(--text-color, #212529);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .color-preview {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 2px solid #fff;
            margin-right: 10px;
        }
        
        .active-theme {
            border-color: #28a745;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }
        
        .form-control:focus {
            border-color: var(--primary-color, #007bff);
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        
        .btn-primary {
            background-color: var(--primary-color, #007bff);
            border-color: var(--primary-color, #007bff);
        }
        
        .btn-primary:hover {
            background-color: var(--accent-color, #17a2b8);
            border-color: var(--accent-color, #17a2b8);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include_once '../includes/sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Custom Themes</h1>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $success ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Create New Theme -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Create New Theme</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="save_theme">
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="theme_name" class="form-label">Theme Name</label>
                                                <input type="text" name="theme_name" id="theme_name" class="form-control" 
                                                       placeholder="Enter theme name" required>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="theme_description" class="form-label">Description</label>
                                                <textarea name="theme_description" id="theme_description" class="form-control" 
                                                          rows="3" placeholder="Describe your theme"></textarea>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <h6 class="mb-3">Colors</h6>
                                            
                                            <div class="row">
                                                <div class="col-md-4 mb-3">
                                                    <label for="primary_color" class="form-label">Primary Color</label>
                                                    <div class="color-input-group">
                                                        <input type="color" name="primary_color" id="primary_color" 
                                                               value="#007bff" class="form-control">
                                                        <input type="text" class="form-control" value="#007bff" readonly>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-4 mb-3">
                                                    <label for="secondary_color" class="form-label">Secondary Color</label>
                                                    <div class="color-input-group">
                                                        <input type="color" name="secondary_color" id="secondary_color" 
                                                               value="#6c757d" class="form-control">
                                                        <input type="text" class="form-control" value="#6c757d" readonly>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-4 mb-3">
                                                    <label for="accent_color" class="form-label">Accent Color</label>
                                                    <div class="color-input-group">
                                                        <input type="color" name="accent_color" id="accent_color" 
                                                               value="#17a2b8" class="form-control">
                                                        <input type="text" class="form-control" value="#17a2b8" readonly>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <h6 class="mb-3">Background & Text</h6>
                                            
                                            <div class="row">
                                                <div class="col-md-4 mb-3">
                                                    <label for="bg_color" class="form-label">Background Color</label>
                                                    <div class="color-input-group">
                                                        <input type="color" name="bg_color" id="bg_color" 
                                                               value="#f8f9fa" class="form-control">
                                                        <input type="text" class="form-control" value="#f8f9fa" readonly>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-4 mb-3">
                                                    <label for="text_color" class="form-label">Text Color</label>
                                                    <div class="color-input-group">
                                                        <input type="color" name="text_color" id="text_color" 
                                                               value="#212529" class="form-control">
                                                        <input type="text" class="form-control" value="#212529" readonly>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-4 mb-3">
                                                    <label for="border_color" class="form-label">Border Color</label>
                                                    <div class="color-input-group">
                                                        <input type="color" name="border_color" id="border_color" 
                                                               value="#e9ecef" class="form-control">
                                                        <input type="text" class="form-control" value="#e9ecef" readonly>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <h6 class="mb-3">Component Colors</h6>
                                            
                                            <div class="row">
                                                <div class="col-md-4 mb-3">
                                                    <label for="card_bg" class="form-label">Card Background</label>
                                                    <div class="color-input-group">
                                                        <input type="color" name="card_bg" id="card_bg" 
                                                               value="#ffffff" class="form-control">
                                                        <input type="text" class="form-control" value="#ffffff" readonly>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-4 mb-3">
                                                    <label for="navbar_bg" class="form-label">Navbar Background</label>
                                                    <div class="color-input-group">
                                                        <input type="color" name="navbar_bg" id="navbar_bg" 
                                                               value="#f8f9fa" class="form-control">
                                                        <input type="text" class="form-control" value="#f8f9fa" readonly>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-4 mb-3">
                                                    <label for="sidebar_bg" class="form-label">Sidebar Background</label>
                                                    <div class="color-input-group">
                                                        <input type="color" name="sidebar_bg" id="sidebar_bg" 
                                                               value="#f1f3f5" class="form-control">
                                                        <input type="text" class="form-control" value="#f1f3f5" readonly>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <h6 class="mb-3">Typography</h6>
                                            
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="font_family" class="form-label">Font Family</label>
                                                    <select name="font_family" id="font_family" class="form-select">
                                                        <option value="Inter, sans-serif">Inter</option>
                                                        <option value="Roboto, sans-serif">Roboto</option>
                                                        <option value="Poppins, sans-serif">Poppins</option>
                                                        <option value="Segoe UI, sans-serif">Segoe UI</option>
                                                        <option value="Arial, sans-serif">Arial</option>
                                                        <option value="Georgia, serif">Georgia</option>
                                                        <option value="Monaco, monospace">Monaco</option>
                                                    </select>
                                                </div>
                                                
                                                <div class="col-md-6 mb-3">
                                                    <label for="border_radius" class="form-label">Border Radius</label>
                                                    <select name="border_radius" id="border_radius" class="form-select">
                                                        <option value="0px">None (0px)</option>
                                                        <option value="4px">Small (4px)</option>
                                                        <option value="8px" selected>Medium (8px)</option>
                                                        <option value="12px">Large (12px)</option>
                                                        <option value="16px">Extra Large (16px)</option>
                                                        <option value="20px">Extra Extra Large (20px)</option>
                                                    </select>
                                                </div>
                                            </div>
                                            
                                            <h6 class="mb-3">Settings</h6>
                                            
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <div class="form-check">
                                                        <input type="checkbox" name="enable_animations" id="enable_animations" class="form-check-input" checked>
                                                        <label class="form-check-label" for="enable_animations">
                                                            Enable Animations
                                                        </label>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-6 mb-3">
                                                    <div class="form-check">
                                                        <input type="checkbox" name="dark_mode_default" id="dark_mode_default" class="form-check-input">
                                                        <label class="form-check-label" for="dark_mode_default">
                                                            Dark Mode Default
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="text-center mt-4">
                                                <button type="submit" class="btn btn-primary btn-lg">
                                                    <i class="fas fa-save me-2"></i> Save Theme
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Existing Themes -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Existing Themes</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $themes = loadThemes();
                                $currentTheme = getCurrentTheme();
                                
                                if (empty($themes)): ?>
                                    <div class="text-center text-muted py-5">
                                        <i class="fas fa-info-circle fa-3x mb-3"></i>
                                        <p>No custom themes created yet. Create your first theme above!</p>
                                    </div>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($themes as $fileName => $theme): ?>
                                            <div class="col-md-6 col-lg-4 mb-3">
                                                <div class="theme-card <?php echo $currentTheme === $fileName ? 'active-theme' : ''; ?>"
                                                     onclick="activateTheme('<?php echo $fileName; ?>')">
                                                    <div class="card-body text-center">
                                                        <div class="d-flex justify-content-center mb-3">
                                                            <?php if (isset($theme['colors']['primary'])): ?>
                                                                <div class="color-preview" style="background: <?php echo $theme['colors']['primary']; ?>"></div>
                                                            <?php endif; ?>
                                                            <?php if (isset($theme['colors']['secondary'])): ?>
                                                                <div class="color-preview" style="background: <?php echo $theme['colors']['secondary']; ?>"></div>
                                                            <?php endif; ?>
                                                            <?php if (isset($theme['colors']['accent'])): ?>
                                                                <div class="color-preview" style="background: <?php echo $theme['colors']['accent']; ?>"></div>
                                                            <?php endif; ?>
                                                        </div>
                                                        
                                                        <h6 class="card-title"><?php echo htmlspecialchars($theme['name']); ?></h6>
                                                        <p class="card-text text-muted small"><?php echo htmlspecialchars($theme['description']); ?></p>
                                                        
                                                        <?php if ($currentTheme === $fileName): ?>
                                                            <span class="badge bg-success">Active</span>
                                                        <?php endif; ?>
                                                        
                                                        <div class="mt-3">
                                                            <button type="button" class="btn btn-sm btn-outline-primary me-2" 
                                                                    onclick="duplicateTheme('<?php echo $fileName; ?>')">
                                                                <i class="fas fa-copy"></i> Duplicate
                                                            </button>
                                                            
                                                            <button type="button" class="btn btn-sm btn-outline-danger me-2" 
                                                                    onclick="deleteTheme('<?php echo $fileName; ?>')">
                                                                <i class="fas fa-trash"></i> Delete
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Theme Management JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function activateTheme(themeFile) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const action = document.createElement('input');
            action.type = 'hidden';
            action.name = 'action';
            action.value = 'activate_theme';
            
            const themeFile = document.createElement('input');
            themeFile.type = 'hidden';
            themeFile.name = 'theme_file';
            themeFile.value = themeFile;
            
            form.appendChild(action);
            form.appendChild(themeFile);
            document.body.appendChild(form);
            form.submit();
        }
        
        function duplicateTheme(sourceTheme) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const action = document.createElement('input');
            action.type = 'hidden';
            action.name = 'action';
            action.value = 'duplicate_theme';
            
            const sourceTheme = document.createElement('input');
            sourceTheme.type = 'hidden';
            sourceTheme.name = 'source_theme';
            sourceTheme.value = sourceTheme;
            
            const newThemeName = document.createElement('input');
            newThemeName.type = 'hidden';
            newThemeName.name = 'new_theme_name';
            newThemeName.value = prompt('Enter name for duplicated theme:');
            
            form.appendChild(action);
            form.appendChild(sourceTheme);
            form.appendChild(newThemeName);
            document.body.appendChild(form);
            form.submit();
        }
        
        function deleteTheme(themeFile) {
            if (confirm('Are you sure you want to delete this theme? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                
                const action = document.createElement('input');
                action.type = 'hidden';
                action.name = 'action';
                action.value = 'delete_theme';
                
                const themeFileInput = document.createElement('input');
                themeFileInput.type = 'hidden';
                themeFileInput.name = 'theme_file';
                themeFileInput.value = themeFile;
                
                form.appendChild(action);
                form.appendChild(themeFileInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Color input synchronization
        document.querySelectorAll('input[type="color"]').forEach(input => {
            input.addEventListener('input', function() {
                const textInput = this.parentElement.querySelector('input[type="text"]');
                if (textInput) {
                    textInput.value = this.value;
                }
            });
        });
    </script>
</body>
</html>
