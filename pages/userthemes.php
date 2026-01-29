<?php
/**
 * User Themes Management Page
 */

$pageTitle = "Themes Manager";
require_once 'config/config.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: index.php?page=login&redirect=userthemes');
    exit;
}
?>

<div class="container py-5">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Account Menu</h5>
                </div>
                <div class="list-group list-group-flush">
                    <a href="index.php?page=account" class="list-group-item list-group-item-action">
                        <i class="fas fa-user me-2"></i>Profile
                    </a>
                    <a href="index.php?page=orders" class="list-group-item list-group-item-action">
                        <i class="fas fa-shopping-bag me-2"></i>My Orders
                    </a>
                    <a href="index.php?page=wishlist" class="list-group-item list-group-item-action">
                        <i class="fas fa-heart me-2"></i>Wishlist
                    </a>
                    <a href="index.php?page=addresses" class="list-group-item list-group-item-action">
                        <i class="fas fa-map-marker-alt me-2"></i>Addresses
                    </a>
                    <a href="index.php?page=reviews" class="list-group-item list-group-item-action">
                        <i class="fas fa-star me-2"></i>My Reviews
                    </a>
                    <a href="index.php?page=userthemes" class="list-group-item list-group-item-action active">
                        <i class="fas fa-palette me-2"></i>Themes Manager
                    </a>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-lg-9">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>Theme updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h2 mb-2">Themes Manager</h1>
                    <p class="text-muted">Choose your preferred theme to personalize your shopping experience</p>
                    <div class="mt-2">
                        <span class="badge bg-success">
                            <i class="fas fa-check-circle me-1"></i>
                            Current Theme: <strong><?php echo ucfirst(isset($_SESSION['user_theme']) ? $_SESSION['user_theme'] : 'default'); ?></strong>
                        </span>
                    </div>
                </div>
                <div>
                    <i class="fas fa-palette fa-3x text-primary opacity-25"></i>
                </div>
            </div>

            <!-- Theme Selection Cards -->
            <div class="row">
                <!-- Default Theme -->
                <div class="col-md-6 col-lg-3 mb-4">
                    <form method="POST" class="h-100">
                        <input type="hidden" name="theme" value="default">
                        <div class="card h-100 theme-card border-primary <?php echo (isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'default') || (!isset($_SESSION['user_theme'])) ? 'border-success shadow-lg' : ''; ?>">
                            <?php if ((isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'default') || (!isset($_SESSION['user_theme']))): ?>
                                <div class="card-header bg-success text-white py-2">
                                    <small><i class="fas fa-check-circle me-1"></i> Currently Active</small>
                                </div>
                            <?php endif; ?>
                            <div class="card-body text-center">
                                <div class="theme-preview mb-3">
                                    <div class="preview-header bg-primary border-bottom p-2 rounded-top" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-light text-primary">Default</span>
                                            <div class="preview-dots">
                                                <span class="dot bg-danger"></span>
                                                <span class="dot bg-warning"></span>
                                                <span class="dot bg-success"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="preview-content bg-white p-3 rounded-bottom">
                                        <div class="preview-nav bg-light p-2 rounded mb-2"></div>
                                        <div class="preview-card bg-white border p-2 rounded mb-2"></div>
                                        <div class="preview-footer bg-light p-2 rounded"></div>
                                    </div>
                                </div>
                                <h5 class="card-title">Default</h5>
                                <p class="card-text text-muted small">Clean and modern design with light colors</p>
                                <button type="submit" class="btn btn-primary w-100" <?php echo (isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'default') || (!isset($_SESSION['user_theme'])) ? 'disabled' : ''; ?>>
                                    <i class="fas fa-check me-2"></i>
                                    <?php echo (isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'default') || (!isset($_SESSION['user_theme'])) ? 'Currently Active' : 'Apply Theme'; ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Deep Black Theme -->
                <div class="col-md-6 col-lg-3 mb-4">
                    <form method="POST" class="h-100">
                        <input type="hidden" name="theme" value="deepblack">
                        <div class="card h-100 theme-card border-dark <?php echo isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'deepblack' ? 'border-success shadow-lg' : ''; ?>">
                            <?php if (isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'deepblack'): ?>
                                <div class="card-header bg-success text-white py-2">
                                    <small><i class="fas fa-check-circle me-1"></i> Currently Active</small>
                                </div>
                            <?php endif; ?>
                            <div class="card-body text-center">
                                <div class="theme-preview mb-3">
                                    <div class="preview-header bg-dark border-bottom p-2 rounded-top" style="background: linear-gradient(135deg, #1a1a1a 0%, #000000 100%);">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-light text-dark" style="--bs-text-opacity: 1; color: rgb(173 173 173) !important;">Deep Black</span>
                                            <div class="preview-dots">
                                                <span class="dot bg-danger"></span>
                                                <span class="dot bg-warning"></span>
                                                <span class="dot bg-success"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="preview-content bg-black p-3 rounded-bottom">
                                        <div class="preview-nav bg-gray p-2 rounded mb-2"></div>
                                        <div class="preview-card bg-dark border-secondary p-2 rounded mb-2"></div>
                                        <div class="preview-footer bg-gray p-2 rounded"></div>
                                    </div>
                                </div>
                                <h5 class="card-title">Deep Black</h5>
                                <p class="card-text text-muted small">Dark theme with high contrast for reduced eye strain</p>
                                <button type="submit" class="btn btn-dark w-100" <?php echo isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'deepblack' ? 'disabled' : ''; ?>>
                                    <i class="fas fa-check me-2"></i>
                                    <?php echo isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'deepblack' ? 'Currently Active' : 'Apply Theme'; ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Elegant Theme -->
                <div class="col-md-6 col-lg-3 mb-4">
                    <form method="POST" class="h-100">
                        <input type="hidden" name="theme" value="elegant">
                        <div class="card h-100 theme-card border-success <?php echo isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'elegant' ? 'border-success shadow-lg' : ''; ?>">
                            <?php if (isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'elegant'): ?>
                                <div class="card-header bg-success text-white py-2">
                                    <small><i class="fas fa-check-circle me-1"></i> Currently Active</small>
                                </div>
                            <?php endif; ?>
                            <div class="card-body text-center">
                                <div class="theme-preview mb-3">
                                    <div class="preview-header bg-success border-bottom p-2 rounded-top" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-light text-success">Elegant</span>
                                            <div class="preview-dots">
                                                <span class="dot bg-danger"></span>
                                                <span class="dot bg-warning"></span>
                                                <span class="dot bg-success"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="preview-content bg-green-light p-3 rounded-bottom" style="background: #f0fdf4;">
                                        <div class="preview-nav bg-green-medium p-2 rounded mb-2" style="background: #dcfce7;"></div>
                                        <div class="preview-card bg-white border-green p-2 rounded mb-2" style="border-color: #bbf7d0;"></div>
                                        <div class="preview-footer bg-green-medium p-2 rounded" style="background: #dcfce7;"></div>
                                    </div>
                                </div>
                                <h5 class="card-title">Elegant</h5>
                                <p class="card-text text-muted small">Sophisticated green theme with modern gradients</p>
                                <button type="submit" class="btn btn-success w-100" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none;" <?php echo isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'elegant' ? 'disabled' : ''; ?>>
                                    <i class="fas fa-check me-2"></i>
                                    <?php echo isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'elegant' ? 'Currently Active' : 'Apply Theme'; ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Silver Theme -->
                <div class="col-md-6 col-lg-3 mb-4">
                    <form method="POST" class="h-100">
                        <input type="hidden" name="theme" value="silver">
                        <div class="card h-100 theme-card border-secondary <?php echo isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'silver' ? 'border-success shadow-lg' : ''; ?>">
                            <?php if (isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'silver'): ?>
                                <div class="card-header bg-success text-white py-2">
                                    <small><i class="fas fa-check-circle me-1"></i> Currently Active</small>
                                </div>
                            <?php endif; ?>
                            <div class="card-body text-center">
                                <div class="theme-preview mb-3">
                                    <div class="preview-header bg-secondary border-bottom p-2 rounded-top" style="background: linear-gradient(135deg, #e5e7eb 0%, #9ca3af 100%);">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-dark">Silver</span>
                                            <div class="preview-dots">
                                                <span class="dot bg-danger"></span>
                                                <span class="dot bg-warning"></span>
                                                <span class="dot bg-success"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="preview-content bg-silver-light p-3 rounded-bottom" style="background: #f9fafb;">
                                        <div class="preview-nav bg-silver-medium p-2 rounded mb-2" style="background: #f3f4f6;"></div>
                                        <div class="preview-card bg-white border-silver p-2 rounded mb-2" style="border-color: #d1d5db;"></div>
                                        <div class="preview-footer bg-silver-medium p-2 rounded" style="background: #f3f4f6;"></div>
                                    </div>
                                </div>
                                <h5 class="card-title">Silver</h5>
                                <p class="card-text text-muted small">Professional metallic theme with subtle grays</p>
                                <button type="submit" class="btn btn-secondary w-100" style="background: linear-gradient(135deg, #e5e7eb 0%, #9ca3af 100%); border: none; color: #374151;" <?php echo isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'silver' ? 'disabled' : ''; ?>>
                                    <i class="fas fa-check me-2"></i>
                                    <?php echo isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'silver' ? 'Currently Active' : 'Apply Theme'; ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- SciFi Theme -->
                <div class="col-md-6 col-lg-3 mb-4">
                    <form method="POST" class="h-100">
                        <input type="hidden" name="theme" value="scifi">
                        <div class="card h-100 theme-card border-info <?php echo isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'scifi' ? 'border-success shadow-lg' : ''; ?>">
                            <?php if (isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'scifi'): ?>
                                <div class="card-header bg-success text-white py-2">
                                    <small><i class="fas fa-check-circle me-1"></i> Currently Active</small>
                                </div>
                            <?php endif; ?>
                            <div class="card-body text-center">
                                <div class="theme-preview mb-3">
                                    <div class="preview-header bg-info border-bottom p-2 rounded-top" style="background: linear-gradient(135deg, #0a0e27 0%, #1a1f3a 100%);">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-success">SciFi</span>
                                            <div class="preview-dots">
                                                <span class="dot bg-success" style="background: #00ff88;"></span>
                                                <span class="dot bg-info" style="background: #00ffff;"></span>
                                                <span class="dot bg-danger" style="background: #ff00ff;"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="preview-content bg-scifi-dark p-3 rounded-bottom" style="background: #0a0e27;">
                                        <div class="preview-nav bg-scifi-nav p-2 rounded mb-2" style="background: #1a1f3a; border: 1px solid #00ff88;"></div>
                                        <div class="preview-card bg-scifi-card p-2 rounded mb-2" style="background: #0a0e27; border: 1px solid #00ffff;"></div>
                                        <div class="preview-footer bg-scifi-footer p-2 rounded" style="background: #1a1f3a; border: 1px solid #ff00ff;"></div>
                                    </div>
                                </div>
                                <h5 class="card-title">SciFi</h5>
                                <p class="card-text text-muted small">Futuristic cyberpunk theme with neon colors and tech aesthetics</p>
                                <button type="submit" class="btn btn-info w-100" style="background: linear-gradient(135deg, #00ffff 0%, #ff00ff 100%); border: none; color: #0a0e27;" <?php echo isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'scifi' ? 'disabled' : ''; ?>>
                                    <i class="fas fa-rocket me-2"></i>
                                    <?php echo isset($_SESSION['user_theme']) && $_SESSION['user_theme'] == 'scifi' ? 'Currently Active' : 'Apply Theme'; ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Current Theme Info -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>Current Theme Selection
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <p class="mb-0">
                                <strong>Currently Selected:</strong> 
                                <span class="badge bg-primary">
                                    <?php 
                                    $currentTheme = $_SESSION['user_theme'] ?? 'default';
                                    echo ucfirst($currentTheme);
                                    ?>
                                </span>
                            </p>
                            <p class="text-muted small mb-0 mt-2">
                                Your theme preference is saved and will be applied throughout your shopping experience.
                            </p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <button class="btn btn-outline-secondary btn-sm" onclick="resetTheme()">
                                <i class="fas fa-undo me-2"></i>Reset to Default
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.theme-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    cursor: pointer;
}

.theme-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.theme-preview {
    height: 120px;
    position: relative;
}

.preview-header {
    height: 30px;
    position: relative;
}

.preview-content {
    height: 90px;
}

.preview-nav {
    height: 8px;
}

.preview-card {
    height: 40px;
}

.preview-footer {
    height: 8px;
}

.preview-dots {
    display: flex;
    gap: 3px;
}

.dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
}

.bg-gray { background-color: #374151; }
.bg-purple { background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); }
.bg-purple-light { background-color: #f8f9ff; }
.bg-purple-medium { background-color: #e0e7ff; }
.bg-silver { background: linear-gradient(135deg, #e5e7eb 0%, #9ca3af 100%); }
.bg-silver-light { background-color: #f9fafb; }
.bg-silver-medium { background-color: #f3f4f6; }
.border-purple { border-color: #c7d2fe !important; }
.border-silver { border-color: #d1d5db !important; }
.text-purple { color: #6366f1; }

.btn-purple {
    background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
    border: none;
    color: white;
}

.btn-purple:hover {
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
    color: white;
}
</style>

<script>
function resetTheme() {
    if (confirm('Are you sure you want to reset to the default theme?')) {
        window.location.href = 'index.php?page=userthemes&theme=default';
    }
}
</script>
