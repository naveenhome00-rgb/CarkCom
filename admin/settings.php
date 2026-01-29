<?php
/**
 * Admin Settings Management
 */

require_once '../config/config.php';

if (!isAdmin()) {
    header('Location: ../index.php?page=login');
    exit;
}

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    $settings = [
        'site_name' => sanitizeInput($_POST['site_name'] ?? ''),
        'site_email' => sanitizeInput($_POST['site_email'] ?? ''),
        'site_phone' => sanitizeInput($_POST['site_phone'] ?? ''),
        'currency' => sanitizeInput($_POST['currency'] ?? 'INR'),
        'tax_rate' => (float)($_POST['tax_rate'] ?? 0),
        'shipping_cost' => (float)($_POST['shipping_cost'] ?? 0),
        'enable_registration' => isset($_POST['enable_registration']) ? '1' : '0',
        'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0'
    ];

    foreach ($settings as $key => $value) {
        $stmt = $pdo->prepare("UPDATE settings SET value = ?, updated_at = NOW() WHERE `key` = ?");
        $stmt->execute([$value, $key]);
    }

    header("Location: settings.php?success=1");
    exit;
}

// Get current settings
$settings = [];
$stmt = $pdo->query("SELECT `key`, `value` FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['key']] = $row['value'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - CarkCom Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/theme_default.css" rel="stylesheet">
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
        
        /* Admin specific styles */
        .sidebar {
            min-height: 100vh;
            background-color: var(--sidebar-bg, #343a40);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            padding-top: 0;
            width: 240px;
        }
        
        .sidebar .nav-link {
            color: #fff;
            padding: 1rem;
            border-radius: 0;
        }
        
        .sidebar .nav-link:hover {
            background-color: var(--card-bg, #495057);
            color: #fff;
        }
        
        .sidebar .nav-link.active {
            background-color: var(--primary-color, #007bff);
            color: #fff;
        }
        
        /* Light theme adjustments for sidebar */
        [data-theme="light"] .sidebar {
            background-color: #343a40 !important;
        }
        
        [data-theme="light"] .sidebar .nav-link {
            color: #fff !important;
        }
        
        [data-theme="light"] .sidebar .nav-link:hover {
            background-color: #495057 !important;
            color: #fff !important;
        }
        
        [data-theme="light"] .sidebar .nav-link.active {
            background-color: #007bff !important;
            color: #fff !important;
        }
        
        [data-theme="light"] .sidebar h4 a {
            color: #fff !important;
        }
        
        .main-content {
            margin-left: 240px;
            padding: 2rem;
            padding-top: 2rem;
            min-height: 100vh;
        }
        
        @media (max-width: 767.98px) {
            .sidebar {
                position: relative;
                margin-left: 0;
                width: auto;
            }
            .main-content {
                margin-left: 0;
            }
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
                    <h1 class="h2">System Settings</h1>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>Settings updated successfully!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="update_settings" value="1">
                    
                    <!-- General Settings -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-cog me-2"></i>General Settings</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="site_name" class="form-label">Site Name</label>
                                        <input type="text" name="site_name" id="site_name" class="form-control" 
                                               value="<?php echo htmlspecialchars($settings['site_name'] ?? 'CarkCom'); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="site_email" class="form-label">Site Email</label>
                                        <input type="email" name="site_email" id="site_email" class="form-control" 
                                               value="<?php echo htmlspecialchars($settings['site_email'] ?? ''); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="site_phone" class="form-label">Site Phone</label>
                                        <input type="tel" name="site_phone" id="site_phone" class="form-control" 
                                               value="<?php echo htmlspecialchars($settings['site_phone'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="currency" class="form-label">Default Currency</label>
                                        <select name="currency" id="currency" class="form-select">
                                            <option value="INR" <?php echo ($settings['currency'] ?? 'INR') === 'INR' ? 'selected' : ''; ?>>Indian Rupee (₹)</option>
                                            <option value="USD" <?php echo ($settings['currency'] ?? 'INR') === 'USD' ? 'selected' : ''; ?>>US Dollar ($)</option>
                                            <option value="EUR" <?php echo ($settings['currency'] ?? 'INR') === 'EUR' ? 'selected' : ''; ?>>Euro (€)</option>
                                            <option value="GBP" <?php echo ($settings['currency'] ?? 'INR') === 'GBP' ? 'selected' : ''; ?>>British Pound (£)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Financial Settings -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-rupee-sign me-2"></i>Financial Settings</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="tax_rate" class="form-label">Tax Rate (%)</label>
                                        <input type="number" name="tax_rate" id="tax_rate" class="form-control" 
                                               value="<?php echo htmlspecialchars($settings['tax_rate'] ?? 0); ?>" 
                                               step="0.01" min="0" max="100" required>
                                        <div class="form-text">Enter tax rate as decimal (e.g., 18 for 18%)</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="shipping_cost" class="form-label">Default Shipping Cost</label>
                                        <input type="number" name="shipping_cost" id="shipping_cost" class="form-control" 
                                               value="<?php echo htmlspecialchars($settings['shipping_cost'] ?? 0); ?>" 
                                               step="0.01" min="0" required>
                                        <div class="form-text">Default shipping cost in <?php echo $settings['currency'] ?? 'INR'; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- User Settings -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-users me-2"></i>User Settings</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input type="checkbox" name="enable_registration" id="enable_registration" 
                                               class="form-check-input" <?php echo ($settings['enable_registration'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                        <label for="enable_registration" class="form-check-label">
                                            Enable User Registration
                                        </label>
                                        <div class="form-text">Allow new users to register on the site</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input type="checkbox" name="maintenance_mode" id="maintenance_mode" 
                                               class="form-check-input" <?php echo ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : ''; ?>>
                                        <label for="maintenance_mode" class="form-check-label">
                                            Maintenance Mode
                                        </label>
                                        <div class="form-text">Put the site in maintenance mode (only admins can access)</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- System Information -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>System Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>PHP Version:</strong> <?php echo PHP_VERSION; ?></p>
                                    <p><strong>Server Software:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></p>
                                    <p><strong>Database:</strong> MySQL</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Upload Max File Size:</strong> <?php echo ini_get('upload_max_filesize'); ?></p>
                                    <p><strong>Post Max Size:</strong> <?php echo ini_get('post_max_size'); ?></p>
                                    <p><strong>Memory Limit:</strong> <?php echo ini_get('memory_limit'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="reset" class="btn btn-secondary me-2">
                            <i class="fas fa-undo me-2"></i>Reset
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Settings
                        </button>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
</body>
</html>
