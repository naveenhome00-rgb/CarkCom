<?php
/**
 * Add Raw Material Page
 */

require_once '../config/config.php';

if (!isAdmin()) {
    header('Location: ../index.php?page=login');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_raw_material'])) {
    $name = sanitizeInput($_POST['name']);
    $description = sanitizeInput($_POST['description'] ?? '');
    $sku = sanitizeInput($_POST['sku']);
    $remainingQuantity = (float)($_POST['remaining_quantity'] ?? 0);
    $lowStockThreshold = (float)($_POST['low_stock_threshold'] ?? 10);
    $mrp = (float)($_POST['mrp'] ?? 0);
    $bestPrice = (float)($_POST['best_price'] ?? 0);
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $vendors = sanitizeInput($_POST['vendors'] ?? '');
    $notes = sanitizeInput($_POST['notes'] ?? '');
    $status = sanitizeInput($_POST['status']);
    
    // Generate slug from material name
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    
    // Check if slug already exists
    $stmt = $pdo->prepare("SELECT id FROM raw_materials WHERE slug = ?");
    $stmt->execute([$slug]);
    if ($stmt->fetch()) {
        // If slug exists, append random string to make it unique
        $slug = $slug . '-' . uniqid();
    }
    
    // Check if SKU already exists
    $stmt = $pdo->prepare("SELECT id FROM raw_materials WHERE sku = ?");
    $stmt->execute([$sku]);
    if ($stmt->fetch()) {
        $error = "SKU already exists. Please use a different SKU.";
    } else {
        // Handle image upload
        $imagePath = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/raw_materials/';
            
            // Create directory if it doesn't exist
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileExt = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            
            // Validate file extension
            if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif'])) {
                $newFileName = uniqid('raw_material_', true) . '.' . $fileExt;
                $uploadPath = $uploadDir . $newFileName;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
                    $imagePath = 'uploads/raw_materials/' . $newFileName;
                }
            }
        }
        
        // Insert raw material
        $stmt = $pdo->prepare("
            INSERT INTO raw_materials (name, slug, description, sku, category_id, image, remaining_quantity, 
                                     low_stock_threshold, mrp, vendors, notes, best_price, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $slug, $description, $sku, $categoryId ?: null, $imagePath, $remainingQuantity, 
                        $lowStockThreshold, $mrp, $vendors, $notes, $bestPrice, $status]);
        
        header("Location: raw_inventory.php?success=added");
        exit;
    }
}

// Get categories for raw materials
$categories = $pdo->query("
    SELECT * FROM raw_material_categories 
    WHERE status = 'active' 
    ORDER BY sort_order ASC, name ASC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Raw Material - CarkCom Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/theme_default.css" rel="stylesheet">
    <style>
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
        
        /* Dark mode title colors */
        [data-theme="dark"] .h1,
        [data-theme="dark"] .h2,
        [data-theme="dark"] .h3,
        [data-theme="dark"] .h4,
        [data-theme="dark"] .h5,
        [data-theme="dark"] .h6 {
            color: #f1f5f9 !important;
        }
        
        [data-theme="dark"] .card-title {
            color: #f1f5f9 !important;
        }
        
        [data-theme="dark"] .text-muted {
            color: #94a3b8 !important;
        }
        
        [data-theme="dark"] .font-weight-bold {
            color: #f1f5f9 !important;
        }
        
        .fa-rupee-sign:before, .fa-rupee:before {
            content: "₹";
        }
        
        .image-preview {
            max-width: 200px;
            max-height: 200px;
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 10px;
            overflow: hidden;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
        }
        
        .image-preview-placeholder {
            color: #6c757d;
            text-align: center;
            padding: 20px;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--bs-gray-700);
        }
        
        .form-control:focus {
            border-color: var(--primary-color, #007bff);
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        
        .card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border-radius: 0.5rem;
        }
        
        .card-header {
            background-color: var(--bs-gray-50);
            border-bottom: 1px solid var(--bs-gray-200);
            font-weight: 600;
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
                    <h1 class="h2">Add Raw Material</h1>
                    <div class="btn-group" role="group">
                        <a href="raw_inventory.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Inventory
                        </a>
                        <a href="raw_material_categories.php" class="btn btn-outline-secondary">
                            <i class="fas fa-tags me-2"></i>Manage Categories
                        </a>
                    </div>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="add_raw_material" value="1">
                    
                    <!-- Basic Information -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <i class="fas fa-info-circle me-2"></i>Basic Information
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label">Product Name *</label>
                                    <input type="text" name="name" id="name" class="form-control" required>
                                    <small class="form-text text-muted">Enter the name of the raw material</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="sku" class="form-label">SKU *</label>
                                    <input type="text" name="sku" id="sku" class="form-control" required>
                                    <small class="form-text text-muted">Unique stock keeping unit</small>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea name="description" id="description" class="form-control" rows="3"></textarea>
                                <small class="form-text text-muted">Detailed description of the raw material</small>
                            </div>
                        </div>
                    </div>

                    <!-- Media -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <i class="fas fa-image me-2"></i>Image
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="image" class="form-label">Product Image</label>
                                <input type="file" name="image" id="image" class="form-control" accept="image/*">
                                <small class="form-text text-muted">Upload an image of the raw material (JPG, PNG, GIF)</small>
                            </div>
                            <div class="image-preview" id="imagePreview">
                                <div class="image-preview-placeholder">
                                    <i class="fas fa-image fa-3x mb-2"></i>
                                    <p>Image preview will appear here</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Inventory & Pricing -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <i class="fas fa-boxes me-2"></i>Inventory & Pricing
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label for="remaining_quantity" class="form-label">Remaining *</label>
                                    <input type="number" name="remaining_quantity" id="remaining_quantity" class="form-control" step="0.01" min="0" value="0" required>
                                    <small class="form-text text-muted">Current stock quantity</small>
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <label for="low_stock_threshold" class="form-label">Low Stock Alert *</label>
                                    <input type="number" name="low_stock_threshold" id="low_stock_threshold" class="form-control" step="0.01" min="0" value="10" required>
                                    <small class="form-text text-muted">Alert when stock reaches this level</small>
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <label for="mrp" class="form-label">MRP *</label>
                                    <input type="number" name="mrp" id="mrp" class="form-control" step="0.01" min="0" required>
                                    <small class="form-text text-muted">Maximum Retail Price</small>
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <label for="best_price" class="form-label">Best Price</label>
                                    <input type="number" name="best_price" id="best_price" class="form-control" step="0.01" min="0">
                                    <small class="form-text text-muted">Best vendor price</small>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="alert alert-info">
                                        <i class="fas fa-calculator me-2"></i>
                                        <strong>Total Value:</strong> <span id="totalValue">₹0.00</span>
                                        <br><small class="text-muted">Remaining × MRP</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Category -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <i class="fas fa-tags me-2"></i>Category
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="category_id" class="form-label">Category</label>
                                <select name="category_id" id="category_id" class="form-select">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Select appropriate category for the raw material</small>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Information -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <i class="fas fa-clipboard me-2"></i>Additional Information
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="vendors" class="form-label">Vendors</label>
                                <textarea name="vendors" id="vendors" class="form-control" rows="2"></textarea>
                                <small class="form-text text-muted">List of vendors (comma separated)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes/Comments</label>
                                <textarea name="notes" id="notes" class="form-control" rows="3"></textarea>
                                <small class="form-text text-muted">Additional notes or comments about the raw material</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select name="status" id="status" class="form-select">
                                    <option value="active" selected>Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                                <small class="form-text text-muted">Material status in inventory</small>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <a href="raw_inventory.php" class="btn btn-secondary">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Add Raw Material
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </main>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
    <script>
        // Image preview
        document.getElementById('image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('imagePreview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = '<img src="' + e.target.result + '" alt="Image preview">';
                };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = `
                    <div class="image-preview-placeholder">
                        <i class="fas fa-image fa-3x mb-2"></i>
                        <p>Image preview will appear here</p>
                    </div>
                `;
            }
        });
        
        // Calculate total value
        function calculateTotal() {
            const remaining = parseFloat(document.getElementById('remaining_quantity').value) || 0;
            const mrp = parseFloat(document.getElementById('mrp').value) || 0;
            const total = remaining * mrp;
            document.getElementById('totalValue').textContent = '₹' + total.toFixed(2);
        }
        
        document.getElementById('remaining_quantity').addEventListener('input', calculateTotal);
        document.getElementById('mrp').addEventListener('input', calculateTotal);
        
        // Auto-generate SKU from name (optional)
        document.getElementById('name').addEventListener('input', function() {
            const name = this.value;
            if (name && !document.getElementById('sku').value) {
                const sku = name.toUpperCase()
                    .replace(/[^A-Z0-9]+/g, '_')
                    .replace(/^_+|_+$/g, '')
                    .substring(0, 10);
                document.getElementById('sku').value = sku;
            }
        });
    </script>
</body>
</html>
