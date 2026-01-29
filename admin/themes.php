<?php
/**
 * Theme Management Page
 */

require_once '../config/config.php';

if (!isAdmin()) {
    header('Location: ../index.php?page=login');
    exit;
}

/**
 * Extract CSS custom properties from theme.css file
 */
function extractCssVariables($themeFile) {
    $cssContent = file_get_contents($themeFile);
    $variables = [];
    
    // Extract :root variables (light theme)
    preg_match_all('/:root\s*{([^}]*)}/', $cssContent, $rootMatches);
    if (!empty($rootMatches[1])) {
        $rootContent = $rootMatches[1][0];
        preg_match_all('/--([a-zA-Z0-9-_]+):\s*([^;]+);/', $rootContent, $matches);
        foreach ($matches[1] as $index => $varName) {
            $variables['light'][$varName] = trim($matches[2][$index]);
        }
    }
    
    // Extract [data-theme="dark"] variables
    preg_match_all('/\[data-theme="dark"\]\s*{([^}]*)}/', $cssContent, $darkMatches);
    if (!empty($darkMatches[1])) {
        $darkContent = $darkMatches[1][0];
        preg_match_all('/--([a-zA-Z0-9-_]+):\s*([^;]+);/', $darkContent, $matches);
        foreach ($matches[1] as $index => $varName) {
            $variables['dark'][$varName] = trim($matches[2][$index]);
        }
    }
    
    return $variables;
}

/**
 * Check if a CSS variable should have a color picker
 */
function shouldHaveColorPicker($varName) {
    $colorKeywords = [
        'color', 'bg', 'background', 'gradient', 'shadow', 'brand', 
        'primary', 'secondary', 'accent', 'success', 'danger', 
        'warning', 'info', 'light', 'dark', 'muted', 'text'
    ];
    
    // Specific variables that should have color pickers
    $specificVariables = [
        'border-radius-lg', 'border-radius-sm', 'transition-fast', 'transition-slow'
    ];
    
    // Check if it's a specific variable
    if (in_array($varName, $specificVariables)) {
        return true;
    }
    
    // Check if it contains color keywords
    foreach ($colorKeywords as $keyword) {
        if (strpos($varName, $keyword) !== false) {
            return true;
        }
    }
    
    return false;
}
function getVariableDescription($varName) {
    $descriptions = [
        'primary-color' => 'Primary theme color for buttons, links, accents',
        'secondary-color' => 'Secondary color for secondary elements',
        'success-color' => 'Success state color (green)',
        'danger-color' => 'Danger state color (red)',
        'warning-color' => 'Warning state color (yellow)',
        'info-color' => 'Info state color (blue)',
        'light-color' => 'Light theme text color',
        'dark-color' => 'Dark theme text color',
        'bg-color' => 'Main background color',
        'text-color' => 'Main text color',
        'text-muted' => 'Muted/secondary text color',
        'border-color' => 'Border and divider color',
        'card-bg' => 'Card background color',
        'navbar-bg' => 'Navigation bar background',
        'sidebar-bg' => 'Sidebar background color',
        'shadow-color' => 'Shadow color for elements',
        'hover-shadow' => 'Hover shadow color'
    ];
    
    return $descriptions[$varName] ?? 'Custom theme variable';
}

// Extract CSS variables from theme.css
$themeCssFile = '../assets/css/theme.css';
$cssVariables = extractCssVariables($themeCssFile);

// Handle theme actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_theme_settings'])) {
        $themeName = sanitizeInput($_POST['theme_name']);
        $primaryColor = sanitizeInput($_POST['primary_color']);
        $secondaryColor = sanitizeInput($_POST['secondary_color']);
        $accentColor = sanitizeInput($_POST['accent_color']);
        $fontFamily = sanitizeInput($_POST['font_family']);
        $borderRadius = sanitizeInput($_POST['border_radius']);
        $enableAnimations = isset($_POST['enable_animations']) ? 1 : 0;
        $darkModeDefault = isset($_POST['dark_mode_default']) ? 1 : 0;
        
        // Save theme settings to database or config file
        $themeSettings = [
            'theme_name' => $themeName,
            'primary_color' => $primaryColor,
            'secondary_color' => $secondaryColor,
            'accent_color' => $accentColor,
            'font_family' => $fontFamily,
            'border_radius' => $borderRadius,
            'enable_animations' => $enableAnimations,
            'dark_mode_default' => $darkModeDefault
        ];
        
        // For now, save to session (in production, save to database)
        $_SESSION['theme_settings'] = $themeSettings;
        
        $success = "Theme settings updated successfully!";
    }
    
    if (isset($_POST['reset_theme'])) {
        // Reset to default theme
        unset($_SESSION['theme_settings']);
        $success = "Theme reset to default settings!";
    }
}

// Get current theme settings
$currentTheme = $_SESSION['theme_settings'] ?? [
    'theme_name' => 'Default',
    'primary_color' => '#667eea',
    'secondary_color' => '#764ba2',
    'accent_color' => '#ff6b6b',
    'font_family' => 'Inter, sans-serif',
    'border_radius' => '8px',
    'enable_animations' => 1,
    'dark_mode_default' => 0
];

// Available predefined themes
$predefinedThemes = [
    'default' => [
        'name' => 'Default',
        'primary_color' => '#667eea',
        'secondary_color' => '#764ba2',
        'accent_color' => '#ff6b6b',
        'font_family' => 'Inter, sans-serif',
        'border_radius' => '8px',
        'description' => 'Clean and modern default theme'
    ],
    'ocean' => [
        'name' => 'Ocean Blue',
        'primary_color' => '#0077be',
        'secondary_color' => '#004d7a',
        'accent_color' => '#00a8cc',
        'font_family' => 'Segoe UI, sans-serif',
        'border_radius' => '6px',
        'description' => 'Calming ocean-inspired colors'
    ],
    'forest' => [
        'name' => 'Forest Green',
        'primary_color' => '#2d6a4f',
        'secondary_color' => '#40916c',
        'accent_color' => '#52b788',
        'font_family' => 'Roboto, sans-serif',
        'border_radius' => '10px',
        'description' => 'Natural green forest theme'
    ],
    'sunset' => [
        'name' => 'Sunset Orange',
        'primary_color' => '#ff6b35',
        'secondary_color' => '#f77f00',
        'accent_color' => '#fcbf49',
        'font_family' => 'Poppins, sans-serif',
        'border_radius' => '12px',
        'description' => 'Warm sunset colors'
    ],
    'midnight' => [
        'name' => 'Midnight Dark',
        'primary_color' => '#1a1a2e',
        'secondary_color' => '#16213e',
        'accent_color' => '#e94560',
        'font_family' => 'Monaco, monospace',
        'border_radius' => '4px',
        'description' => 'Dark professional theme'
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Theme Management - CarkCom Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/theme.css" rel="stylesheet">
    <link href="../assets/css/goto-top.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #343a40;
        }
        .sidebar .nav-link {
            color: #fff;
            padding: 1rem;
        }
        .sidebar .nav-link:hover {
            background-color: #495057;
            color: #fff;
        }
        .sidebar .nav-link.active {
            background-color: #007bff;
            color: #fff;
        }
        .main-content {
            padding: 2rem;
        }
        
        .theme-card {
            border: 2px solid transparent;
            transition: all 0.3s ease;
            cursor: pointer;
            height: 100%;
        }
        .theme-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .theme-card.active {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.2);
        }
        
        .color-preview {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: inline-block;
            margin-right: 10px;
        }
        
        .theme-preview {
            background: var(--primary-color);
            color: white;
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .custom-theme-form {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .color-input-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .color-input-group input[type="color"] {
            width: 60px;
            height: 40px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .theme-option {
            padding: 1rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .theme-option:hover {
            border-color: var(--primary-color);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .font-preview {
            font-size: 1.2rem;
            padding: 0.5rem;
            background: #f8f9fa;
            border-radius: 4px;
            margin-top: 0.5rem;
        }
        
        .btn-outline-light {
            color: #212529;
            border-color: #212529;
        }
        
        .btn-outline-light:hover {
            background-color: #212529;
            border-color: #212529;
            color: #ffffff;
        }
        
        .color-swatch {
            display: inline-block;
            width: 30px;
            height: 20px;
            border-radius: 4px;
            border: 1px solid #dee2e6;
            vertical-align: middle;
            margin-right: 8px;
        }
        
        .color-swatch:hover {
            transform: scale(1.1);
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .custom-value-input {
            min-width: 200px;
        }
        
        .custom-value-input .color-input-group {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .custom-value-input .color-input-group input[type="color"] {
            width: 35px;
            height: 30px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .custom-value-input .form-control-sm {
            font-size: 0.875rem;
            padding: 0.25rem 0.5rem;
        }
        
        .custom-value-input .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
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
                    <h1 class="h2">Theme Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
                            <i class="fas fa-print"></i> Print
                        </button>
                    </div>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Theme Preview Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="theme-preview">
                            <h4>Current Theme Preview</h4>
                            <p>This is how your theme will look throughout the application.</p>
                            <button class="btn btn-light btn-sm">Sample Button</button>
                            <button class="btn btn-outline-light btn-sm ms-2">Outline Button</button>
                        </div>
                    </div>
                </div>

                <!-- Predefined Themes -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h4 class="mb-3">Predefined Themes</h4>
                        <div class="row">
                            <?php foreach ($predefinedThemes as $key => $theme): ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="card theme-card <?php echo $currentTheme['theme_name'] === $theme['name'] ? 'active' : ''; ?>" 
                                         onclick="selectPredefinedTheme('<?php echo $key; ?>')">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-3">
                                                <div class="color-preview" style="background: <?php echo $theme['primary_color']; ?>"></div>
                                                <div class="color-preview" style="background: <?php echo $theme['secondary_color']; ?>"></div>
                                                <div class="color-preview" style="background: <?php echo $theme['accent_color']; ?>"></div>
                                            </div>
                                            <h5 class="card-title"><?php echo $theme['name']; ?></h5>
                                            <p class="card-text text-muted small"><?php echo $theme['description']; ?></p>
                                            <?php if ($currentTheme['theme_name'] === $theme['name']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Quick Theme Switch -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title mb-3">Quick Theme Switch</h4>
                                <p class="card-text text-muted mb-4">Quickly switch between Default, Dark, and Light themes.</p>
                                <div class="d-flex gap-3 justify-content-center">
                                    <button type="button" class="btn btn-outline-primary" onclick="switchToTheme('default')">
                                        <i class="fas fa-sun me-2"></i> Default
                                    </button>
                                    <button type="button" class="btn btn-outline-dark" onclick="switchToTheme('dark')">
                                        <i class="fas fa-moon me-2"></i> Dark
                                    </button>
                                    <button type="button" class="btn btn-outline-light" onclick="switchToTheme('light')">
                                        <i class="fas fa-lightbulb me-2"></i> Light
                                    </button>
                                    <button type="button" class="btn btn-outline-success" onclick="switchToCustomTheme()">
                                        <i class="fas fa-palette me-2"></i> Custom Theme
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CSS Variables Display -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title mb-3">Current CSS Variables</h4>
                                <p class="card-text text-muted mb-4">All theme CSS custom properties and their current values (automatically extracted from theme.css).</p>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Variable Name</th>
                                                <th>Light Theme Value</th>
                                                <th>Dark Theme Value</th>
                                                <th>Custom Theme Value</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            // Get all unique variable names from both light and dark themes
                                            $allVariables = array_unique(array_merge(
                                                array_keys($cssVariables['light'] ?? []),
                                                array_keys($cssVariables['dark'] ?? [])
                                            ));
                                            
                                            // Sort variables alphabetically
                                            sort($allVariables);
                                            
                                            foreach ($allVariables as $varName):
                                                $lightValue = $cssVariables['light'][$varName] ?? 'Not defined';
                                                $darkValue = $cssVariables['dark'][$varName] ?? 'Not defined';
                                                $description = getVariableDescription($varName);
                                                $customValue = $currentTheme[$varName] ?? $lightValue;
                                            ?>
                                            <tr>
                                                <td><code>--<?php echo htmlspecialchars($varName); ?></code></td>
                                                <td>
                                                    <?php if ($lightValue !== 'Not defined'): ?>
                                                        <span class="color-swatch" style="background: <?php echo htmlspecialchars($lightValue); ?>;"></span>
                                                        <?php echo htmlspecialchars($lightValue); ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Not defined</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($darkValue !== 'Not defined'): ?>
                                                        <span class="color-swatch" style="background: <?php echo htmlspecialchars($darkValue); ?>;"></span>
                                                        <?php echo htmlspecialchars($darkValue); ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Not defined</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="custom-value-input">
                                                        <?php if (shouldHaveColorPicker($varName)): ?>
                                                            <div class="color-input-group">
                                                                <input type="color" 
                                                                       name="custom_<?php echo htmlspecialchars($varName); ?>" 
                                                                       id="custom_<?php echo htmlspecialchars($varName); ?>"
                                                                       value="<?php echo htmlspecialchars($customValue); ?>"
                                                                       onchange="updateCustomValue('<?php echo htmlspecialchars($varName); ?>', this.value)">
                                                                <input type="text" 
                                                                       class="form-control form-control-sm" 
                                                                       value="<?php echo htmlspecialchars($customValue); ?>"
                                                                       onchange="updateCustomValue('<?php echo htmlspecialchars($varName); ?>', this.value)"
                                                                       placeholder="#000000">
                                                            </div>
                                                        <?php else: ?>
                                                            <input type="text" 
                                                                   class="form-control form-control-sm" 
                                                                   name="custom_<?php echo htmlspecialchars($varName); ?>" 
                                                                   id="custom_<?php echo htmlspecialchars($varName); ?>"
                                                                   value="<?php echo htmlspecialchars($customValue); ?>"
                                                                   onchange="updateCustomValue('<?php echo htmlspecialchars($varName); ?>', this.value)"
                                                                   placeholder="Enter custom value">
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($description); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="mt-3">
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        This table is automatically generated from theme.css file. 
                                        Any new CSS custom properties added to theme.css will appear here automatically.
                                    </small>
                                </div>
                                <div class="mt-4 d-flex gap-2 justify-content-end">
                                    <button type="button" class="btn btn-outline-secondary" onclick="refreshVariables()">
                                        <i class="fas fa-sync-alt me-2"></i> Refresh
                                    </button>
                                    <button type="button" class="btn btn-outline-info" onclick="exportVariables()">
                                        <i class="fas fa-download me-2"></i> Export
                                    </button>
                                    <button type="button" class="btn btn-outline-warning" onclick="document.getElementById('importVariables').click()">
                                        <i class="fas fa-upload me-2"></i> Import
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" onclick="resetToDefault()">
                                        <i class="fas fa-undo me-2"></i> Default
                                    </button>
                                    <button type="button" class="btn btn-primary" onclick="applyVariables()">
                                        <i class="fas fa-check me-2"></i> Apply
                                    </button>
                                    <input type="file" id="importVariables" style="display: none;" accept=".json" onchange="importVariables(event)">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Custom Theme Settings -->
                <div class="row">
                    <div class="col-12">
                        <div class="custom-theme-form">
                            <h4 class="mb-4">Custom Theme Settings</h4>
                            <form method="POST">
                                <input type="hidden" name="update_theme_settings" value="1">
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="theme-option">
                                            <label for="theme_name" class="form-label">Theme Name</label>
                                            <input type="text" name="theme_name" id="theme_name" class="form-control" 
                                                   value="<?php echo htmlspecialchars($currentTheme['theme_name']); ?>" required>
                                        </div>
                                        
                                        <div class="theme-option">
                                            <label for="primary_color" class="form-label">Primary Color</label>
                                            <div class="color-input-group">
                                                <input type="color" name="primary_color" id="primary_color" 
                                                       value="<?php echo $currentTheme['primary_color']; ?>">
                                                <input type="text" class="form-control" value="<?php echo $currentTheme['primary_color']; ?>" 
                                                       readonly placeholder="#000000">
                                            </div>
                                        </div>
                                        
                                        <div class="theme-option">
                                            <label for="secondary_color" class="form-label">Secondary Color</label>
                                            <div class="color-input-group">
                                                <input type="color" name="secondary_color" id="secondary_color" 
                                                       value="<?php echo $currentTheme['secondary_color']; ?>">
                                                <input type="text" class="form-control" value="<?php echo $currentTheme['secondary_color']; ?>" 
                                                       readonly placeholder="#000000">
                                            </div>
                                        </div>
                                        
                                        <div class="theme-option">
                                            <label for="accent_color" class="form-label">Accent Color</label>
                                            <div class="color-input-group">
                                                <input type="color" name="accent_color" id="accent_color" 
                                                       value="<?php echo $currentTheme['accent_color']; ?>">
                                                <input type="text" class="form-control" value="<?php echo $currentTheme['accent_color']; ?>" 
                                                       readonly placeholder="#000000">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="theme-option">
                                            <label for="font_family" class="form-label">Font Family</label>
                                            <select name="font_family" id="font_family" class="form-select">
                                                <option value="Inter, sans-serif" <?php echo $currentTheme['font_family'] === 'Inter, sans-serif' ? 'selected' : ''; ?>>Inter</option>
                                                <option value="Roboto, sans-serif" <?php echo $currentTheme['font_family'] === 'Roboto, sans-serif' ? 'selected' : ''; ?>>Roboto</option>
                                                <option value="Poppins, sans-serif" <?php echo $currentTheme['font_family'] === 'Poppins, sans-serif' ? 'selected' : ''; ?>>Poppins</option>
                                                <option value="Segoe UI, sans-serif" <?php echo $currentTheme['font_family'] === 'Segoe UI, sans-serif' ? 'selected' : ''; ?>>Segoe UI</option>
                                                <option value="Monaco, monospace" <?php echo $currentTheme['font_family'] === 'Monaco, monospace' ? 'selected' : ''; ?>>Monaco</option>
                                                <option value="Arial, sans-serif" <?php echo $currentTheme['font_family'] === 'Arial, sans-serif' ? 'selected' : ''; ?>>Arial</option>
                                            </select>
                                            <div class="font-preview">
                                                The quick brown fox jumps over the lazy dog
                                            </div>
                                        </div>
                                        
                                        <div class="theme-option">
                                            <label for="border_radius" class="form-label">Border Radius</label>
                                            <select name="border_radius" id="border_radius" class="form-select">
                                                <option value="0px" <?php echo $currentTheme['border_radius'] === '0px' ? 'selected' : ''; ?>>None (0px)</option>
                                                <option value="4px" <?php echo $currentTheme['border_radius'] === '4px' ? 'selected' : ''; ?>>Small (4px)</option>
                                                <option value="8px" <?php echo $currentTheme['border_radius'] === '8px' ? 'selected' : ''; ?>>Medium (8px)</option>
                                                <option value="12px" <?php echo $currentTheme['border_radius'] === '12px' ? 'selected' : ''; ?>>Large (12px)</option>
                                                <option value="16px" <?php echo $currentTheme['border_radius'] === '16px' ? 'selected' : ''; ?>>Extra Large (16px)</option>
                                            </select>
                                        </div>
                                        
                                        <div class="theme-option">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="enable_animations" id="enable_animations" 
                                                       <?php echo $currentTheme['enable_animations'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="enable_animations">
                                                    Enable Animations
                                                </label>
                                            </div>
                                        </div>
                                        
                                        <div class="theme-option">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="dark_mode_default" id="dark_mode_default" 
                                                       <?php echo $currentTheme['dark_mode_default'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="dark_mode_default">
                                                    Dark Mode Default
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i> Save Theme Settings
                                            </button>
                                            <button type="submit" name="reset_theme" class="btn btn-outline-danger">
                                                <i class="fas fa-undo me-2"></i> Reset to Default
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary" onclick="exportTheme()">
                                                <i class="fas fa-download me-2"></i> Export Theme
                                            </button>
                                            <button type="button" class="btn btn-outline-info" onclick="document.getElementById('importTheme').click()">
                                                <i class="fas fa-upload me-2"></i> Import Theme
                                            </button>
                                            <input type="file" id="importTheme" style="display: none;" accept=".json" onchange="importTheme(event)">
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Theme Management -->
    <script src="../assets/js/theme.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Go to Top Button -->
    <script src="../assets/js/goto-top.js"></script>
    
    <script>
        // Color input synchronization
        document.querySelectorAll('input[type="color"]').forEach(input => {
            input.addEventListener('input', function() {
                const textInput = this.parentElement.querySelector('input[type="text"]');
                if (textInput) {
                    textInput.value = this.value;
                }
                updateThemePreview();
            });
        });
        
        // Font preview update
        document.getElementById('font_family').addEventListener('change', function() {
            const preview = document.querySelector('.font-preview');
            if (preview) {
                preview.style.fontFamily = this.value;
            }
            updateThemePreview();
        });
        
        // Border radius preview
        document.getElementById('border_radius').addEventListener('change', updateThemePreview);
        
        // Update theme preview
        function updateThemePreview() {
            const preview = document.querySelector('.theme-preview');
            if (preview) {
                const primaryColor = document.getElementById('primary_color').value;
                const borderRadius = document.getElementById('border_radius').value;
                preview.style.background = primaryColor;
                preview.style.borderRadius = borderRadius;
            }
        }
        
        // Select predefined theme
        function selectPredefinedTheme(themeKey) {
            const theme = <?php echo json_encode($predefinedThemes); ?>[themeKey];
            if (theme) {
                document.getElementById('theme_name').value = theme.name;
                document.getElementById('primary_color').value = theme.primary_color;
                document.getElementById('secondary_color').value = theme.secondary_color;
                document.getElementById('accent_color').value = theme.accent_color;
                document.getElementById('font_family').value = theme.font_family;
                document.getElementById('border_radius').value = theme.border_radius;
                
                // Update text inputs
                document.querySelectorAll('input[type="color"]').forEach(input => {
                    const textInput = input.parentElement.querySelector('input[type="text"]');
                    if (textInput) {
                        textInput.value = input.value;
                    }
                });
                
                updateThemePreview();
            }
        }
        
        // Export theme
        function exportTheme() {
            const themeData = {
                theme_name: document.getElementById('theme_name').value,
                primary_color: document.getElementById('primary_color').value,
                secondary_color: document.getElementById('secondary_color').value,
                accent_color: document.getElementById('accent_color').value,
                font_family: document.getElementById('font_family').value,
                border_radius: document.getElementById('border_radius').value,
                enable_animations: document.getElementById('enable_animations').checked,
                dark_mode_default: document.getElementById('dark_mode_default').checked
            };
            
            const dataStr = JSON.stringify(themeData, null, 2);
            const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
            
            const exportFileDefaultName = 'theme-' + themeData.theme_name.toLowerCase().replace(/\s+/g, '-') + '.json';
            
            const linkElement = document.createElement('a');
            linkElement.setAttribute('href', dataUri);
            linkElement.setAttribute('download', exportFileDefaultName);
            linkElement.click();
        }
        
        // Import theme
        function importTheme(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    try {
                        const themeData = JSON.parse(e.target.result);
                        document.getElementById('theme_name').value = themeData.theme_name || '';
                        document.getElementById('primary_color').value = themeData.primary_color || '#667eea';
                        document.getElementById('secondary_color').value = themeData.secondary_color || '#764ba2';
                        document.getElementById('accent_color').value = themeData.accent_color || '#ff6b6b';
                        document.getElementById('font_family').value = themeData.font_family || 'Inter, sans-serif';
                        document.getElementById('border_radius').value = themeData.border_radius || '8px';
                        document.getElementById('enable_animations').checked = themeData.enable_animations || false;
                        document.getElementById('dark_mode_default').checked = themeData.dark_mode_default || false;
                        
                        // Update text inputs
                        document.querySelectorAll('input[type="color"]').forEach(input => {
                            const textInput = input.parentElement.querySelector('input[type="text"]');
                            if (textInput) {
                                textInput.value = input.value;
                            }
                        });
                        
                        updateThemePreview();
                        alert('Theme imported successfully!');
                    } catch (error) {
                        alert('Error importing theme: ' + error.message);
                    }
                };
                reader.readAsText(file);
            }
        }
        
        // Quick theme switch
        function switchToTheme(themeType) {
            const themeConfigs = {
                'default': {
                    theme_name: 'Default',
                    primary_color: '#667eea',
                    secondary_color: '#764ba2',
                    accent_color: '#ff6b6b',
                    font_family: 'Inter, sans-serif',
                    border_radius: '8px',
                    enable_animations: 1,
                    dark_mode_default: 0
                },
                'dark': {
                    theme_name: 'Dark Mode',
                    primary_color: '#1a1a2e',
                    secondary_color: '#16213e',
                    accent_color: '#e94560',
                    font_family: 'Inter, sans-serif',
                    border_radius: '8px',
                    enable_animations: 1,
                    dark_mode_default: 1
                },
                'light': {
                    theme_name: 'Light Mode',
                    primary_color: '#ffffff',
                    secondary_color: '#f8f9fa',
                    accent_color: '#007bff',
                    font_family: 'Inter, sans-serif',
                    border_radius: '8px',
                    enable_animations: 1,
                    dark_mode_default: 0
                }
            };
            
            const config = themeConfigs[themeType];
            if (config) {
                // Apply theme immediately
                if (themeType === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                } else if (themeType === 'light') {
                    document.documentElement.setAttribute('data-theme', 'light');
                } else {
                    // Default - remove theme attribute
                    document.documentElement.removeAttribute('data-theme');
                }
                
                // Update form fields
                document.getElementById('theme_name').value = config.theme_name;
                document.getElementById('primary_color').value = config.primary_color;
                document.getElementById('secondary_color').value = config.secondary_color;
                document.getElementById('accent_color').value = config.accent_color;
                document.getElementById('font_family').value = config.font_family;
                document.getElementById('border_radius').value = config.border_radius;
                document.getElementById('enable_animations').checked = config.enable_animations;
                document.getElementById('dark_mode_default').checked = config.dark_mode_default;
                
                // Update text inputs
                document.querySelectorAll('input[type="color"]').forEach(input => {
                    const textInput = input.parentElement.querySelector('input[type="text"]');
                    if (textInput) {
                        textInput.value = input.value;
                    }
                });
                
                updateThemePreview();
                
                // Show success message
                const successDiv = document.createElement('div');
                successDiv.className = 'alert alert-success alert-dismissible fade show';
                successDiv.innerHTML = `
                    <i class="fas fa-check-circle me-2"></i>Switched to ${config.theme_name}!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                
                // Insert after the header
                const header = document.querySelector('.border-bottom');
                header.parentNode.insertBefore(successDiv, header.nextSibling);
                
                // Auto-remove after 3 seconds
                setTimeout(() => {
                    if (successDiv.parentNode) {
                        successDiv.parentNode.removeChild(successDiv);
                    }
                }, 3000);
            }
        }
        
        // Custom Theme Switch Function
        function switchToCustomTheme() {
            // Collect all custom values from the CSS Variables table
            const allCustomInputs = document.querySelectorAll('[name^="custom_"]');
            let hasCustomValues = false;
            
            allCustomInputs.forEach(input => {
                const varName = input.name.replace('custom_', '');
                const value = input.value.trim();
                
                if (value && value !== '') {
                    customThemeValues[varName] = value;
                    hasCustomValues = true;
                }
            });
            
            if (!hasCustomValues) {
                // No custom values set, show message
                const infoDiv = document.createElement('div');
                infoDiv.className = 'alert alert-info alert-dismissible fade show';
                infoDiv.innerHTML = `
                    <i class="fas fa-info-circle me-2"></i>No custom theme values have been set yet. 
                    Please set some custom values in the "Custom Theme Value" column below and then click this button.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                
                const header = document.querySelector('.border-bottom');
                header.parentNode.insertBefore(infoDiv, header.nextSibling);
                
                // Auto-remove after 5 seconds
                setTimeout(() => {
                    if (infoDiv.parentNode) {
                        infoDiv.parentNode.removeChild(infoDiv);
                    }
                }, 5000);
                
                return;
            }
            
            // Apply all custom values to the document
            Object.keys(customThemeValues).forEach(varName => {
                const value = customThemeValues[varName];
                if (value) {
                    document.documentElement.style.setProperty('--' + varName, value);
                }
            });
            
            // Set a custom theme attribute to distinguish from default themes
            document.documentElement.setAttribute('data-theme', 'custom');
            
            // Show success message
            const successDiv = document.createElement('div');
            successDiv.className = 'alert alert-success alert-dismissible fade show';
            successDiv.innerHTML = `
                <i class="fas fa-check-circle me-2"></i>Custom theme applied successfully! 
                ${Object.keys(customThemeValues).length} custom variables are now active on the website.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            const header = document.querySelector('.border-bottom');
            header.parentNode.insertBefore(successDiv, header.nextSibling);
            
            // Auto-remove after 3 seconds
            setTimeout(() => {
                if (successDiv.parentNode) {
                    successDiv.parentNode.removeChild(successDiv);
                }
            }, 3000);
        }
        
        // Update the existing switchToTheme function to handle custom theme
        const originalSwitchToTheme = switchToTheme;
        switchToTheme = function(themeType) {
            // Clear custom theme attribute when switching to predefined themes
            if (themeType !== 'custom') {
                document.documentElement.removeAttribute('data-theme-custom');
            }
            
            // Call original function
            return originalSwitchToTheme(themeType);
        };
        
        // Custom Theme Values Management
        let customThemeValues = {};
        
        function updateCustomValue(varName, value) {
            customThemeValues[varName] = value;
            
            // Update color picker and text input synchronization
            const colorInput = document.getElementById('custom_' + varName);
            const textInput = colorInput.parentElement.querySelector('input[type="text"]');
            
            if (colorInput.type === 'color' && textInput) {
                textInput.value = value;
            } else if (textInput && colorInput.type === 'text') {
                const colorPicker = colorInput.parentElement.querySelector('input[type="color"]');
                if (colorPicker) {
                    colorPicker.value = value;
                }
            }
            
            // Apply the custom value immediately to see preview
            applyCustomValue(varName, value);
        }
        
        function applyCustomValue(varName, value) {
            // Apply the custom CSS variable to the document
            document.documentElement.style.setProperty('--' + varName, value);
            
            // Update preview if it's a primary color
            if (varName === 'primary-color') {
                const preview = document.querySelector('.theme-preview');
                if (preview) {
                    preview.style.background = value;
                }
            }
        }
        
        function applyAllCustomValues() {
            // Apply all custom values to the document
            Object.keys(customThemeValues).forEach(varName => {
                const value = customThemeValues[varName];
                if (value) {
                    document.documentElement.style.setProperty('--' + varName, value);
                }
            });
            
            // Show success message
            const successDiv = document.createElement('div');
            successDiv.className = 'alert alert-success alert-dismissible fade show';
            successDiv.innerHTML = `
                <i class="fas fa-check-circle me-2"></i>Custom theme values applied successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            const header = document.querySelector('.border-bottom');
            header.parentNode.insertBefore(successDiv, header.nextSibling);
            
            // Auto-remove after 3 seconds
            setTimeout(() => {
                if (successDiv.parentNode) {
                    successDiv.parentNode.removeChild(successDiv);
                }
            }, 3000);
        }
        
        function resetCustomValues() {
            // Clear all custom values
            customThemeValues = {};
            
            // Reset all CSS variables to their original values
            const style = document.documentElement.style;
            for (let i = style.length - 1; i >= 0; i--) {
                const property = style[i];
                if (property.startsWith('--')) {
                    style.removeProperty(property);
                }
            }
            
            // Reload page to restore original values
            location.reload();
        }
        
        // Update the applyVariables function to use custom values
        function applyVariables() {
            // Collect all custom values from the form
            const allInputs = document.querySelectorAll('[name^="custom_"]');
            allInputs.forEach(input => {
                const varName = input.name.replace('custom_', '');
                customThemeValues[varName] = input.value;
            });
            
            // Apply all custom values
            applyAllCustomValues();
        }
        
        // CSS Variables Functions
        function refreshVariables() {
            location.reload();
        }
        
        function exportVariables() {
            const variables = <?php echo json_encode($cssVariables); ?>;
            const customData = {
                original: variables,
                custom: customThemeValues,
                timestamp: new Date().toISOString()
            };
            const dataStr = JSON.stringify(customData, null, 2);
            const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
            
            const exportFileDefaultName = 'css-variables-' + new Date().toISOString().slice(0, 10) + '.json';
            
            const linkElement = document.createElement('a');
            linkElement.setAttribute('href', dataUri);
            linkElement.setAttribute('download', exportFileDefaultName);
            linkElement.click();
        }
        
        function importVariables(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    try {
                        const data = JSON.parse(e.target.result);
                        // Show import preview
                        let preview = 'Variables to import:\n\n';
                        if (data.custom) {
                            preview += '=== CUSTOM VALUES ===\n';
                            Object.keys(data.custom).forEach(varName => {
                                preview += `${varName}: ${data.custom[varName]}\n`;
                            });
                        }

                        if (confirm(preview + '\nDo you want to apply these custom values?')) {
                            // Apply imported custom values
                            if (data.custom) {
                                Object.keys(data.custom).forEach(varName => {
                                    const value = data.custom[varName];
                                    customThemeValues[varName] = value;

                                    // Update form inputs
                                    const input = document.getElementById('custom_' + varName);
                                    if (input) {
                                        input.value = value;
                                        updateCustomValue(varName, value);
                                    }
                                });
                            }

                            applyAllCustomValues();
                        }
                    } catch (error) {
                        alert('Error importing variables: ' + error.message);
                    }
                };
                reader.readAsText(file);
            }
        }

        function switchToDarkTheme() {
            // Copy Dark Theme Values to Custom Theme Values column
            const table = document.querySelector('table tbody');
            if (table) {
                const rows = table.querySelectorAll('tr');
                rows.forEach(row => {
                    const cells = row.querySelectorAll('td');
                    if (cells.length >= 4) {
                        const darkValueCell = cells[2]; // Dark Theme Value column
                        const customValueCell = cells[3]; // Custom Theme Values column
                        const darkValue = darkValueCell.textContent.trim();

                        // Extract actual value from dark value cell (remove swatch)
                        const darkValueText = darkValue.replace(/.*?([a-f0-9#]+).*/i, '$1').trim();

                        if (darkValueText && darkValueText !== 'Not defined') {
                            const customInput = customValueCell.querySelector('input');
                            if (customInput) {
                                customInput.value = darkValueText;
                                // Trigger change event to update custom theme values
                                customInput.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                        }
                    }
                });
        function resetToDefault() {
            if (confirm('Are you sure you want to reset all custom CSS variables to default values?')) {
                resetCustomValues();
            }
        }
        
        // Initialize theme preview
        updateThemePreview();
    </script>
</body>
</html>
