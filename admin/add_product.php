<?php
/**
 * Add Product Page
 */

require_once '../config/config.php';

if (!isAdmin()) {
    header('Location: ../index.php?page=login');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = sanitizeInput($_POST['name']);
    $description = sanitizeInput($_POST['description'] ?? '');
    $shortDescription = sanitizeInput($_POST['short_description'] ?? '');
    $variantSkus = $_POST['variant_sku'] ?? [];
    $sku = sanitizeInput($variantSkus[0] ?? ''); // Get SKU from first variant
    $price = (int)($_POST['variant_price'][0] ?? 0); // Get price from first variant
    $salePrice = (int)($_POST['variant_sale_price'][0] ?? 0); // Get sale price from first variant
    $stockQuantity = (int)($_POST['variant_stock'][0] ?? 0); // Get stock from first variant
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $brand = sanitizeInput($_POST['brand'] ?? '');
    $weight = (float)($_POST['weight'] ?? 0);
    $dimensions = sanitizeInput($_POST['dimensions'] ?? '');
    $tags = sanitizeInput($_POST['tags'] ?? '');
    $status = sanitizeInput($_POST['status']);
    $featured = isset($_POST['featured']) ? 1 : 0;
    
    // Generate slug from product name only
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    
    // Debug: Log the generated slug
    error_log("Generated slug: $slug from product name: $name");
    
    // Check if slug already exists
    $stmt = $pdo->prepare("SELECT id FROM products WHERE slug = ?");
    $stmt->execute([$slug]);
    if ($stmt->fetch()) {
        // If slug exists, append random string to make it unique
        $slug = $slug . '-' . uniqid();
        error_log("Slug exists, updated to: $slug");
    }
    
    // Check if SKU already exists
    $stmt = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
    $stmt->execute([$sku]);
    if ($stmt->fetch()) {
        $error = "SKU already exists. Please use a different SKU.";
    } else {
        // Handle image upload
        $uploadedImages = [];
        if (isset($_FILES['product_images']) && !empty($_FILES['product_images']['name'][0])) {
            $files = $_FILES['product_images'];
            $uploadDir = '../uploads/products/';
            
            // Create directory if it doesn't exist
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            foreach ($files['name'] as $key => $name) {
                if ($files['error'][$key] === UPLOAD_ERR_OK) {
                    $tmpName = $files['tmp_name'][$key];
                    $fileExt = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    
                    // Validate file extension
                    if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif'])) {
                        $newFileName = uniqid('product_', true) . '.' . $fileExt;
                        $uploadPath = $uploadDir . $newFileName;
                        
                        if (move_uploaded_file($tmpName, $uploadPath)) {
                            $uploadedImages[] = 'uploads/products/' . $newFileName;
                        }
                    }
                }
            }
        }
        
        // Handle variant data - store in JSON format like edit_product.php
        $variantData = [];
        $variantNames = $_POST['variant_color_name'] ?? [];
        $variantCodes = $_POST['variant_color_code'] ?? [];
        $variantSkus = $_POST['variant_sku'] ?? [];
        $variantPrices = $_POST['variant_price'] ?? [];
        $variantSalePrices = $_POST['variant_sale_price'] ?? [];
        $variantStocks = $_POST['variant_stock'] ?? [];
        $variantDefaults = $_POST['variant_default'] ?? [];
        
        // Handle variant images with order for all variants
        $variantImages = [];
        $variantImageOrders = $_POST['variant_image_order'] ?? [];
        
        // Process each variant's images
        foreach ($variantNames as $variantIndex => $variantName) {
            if (!empty($variantName)) {
                $variantImages[$variantIndex] = [];
                
                // Check if this variant has uploaded images
                $variantImageKey = "variant_images_" . ($variantIndex + 1);
                if (isset($_FILES[$variantImageKey]) && !empty($_FILES[$variantImageKey]['name'][0])) {
                    $files = $_FILES[$variantImageKey];
                    $uploadDir = '../uploads/products/';
                    
                    // Create directory if it doesn't exist
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    
                    $uploadedVariantImages = [];
                    foreach ($files['name'] as $key => $name) {
                        if ($files['error'][$key] === UPLOAD_ERR_OK) {
                            $tmpName = $files['tmp_name'][$key];
                            $fileExt = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                            
                            // Validate file extension
                            if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif'])) {
                                $newFileName = uniqid('product_', true) . '.' . $fileExt;
                                $uploadPath = $uploadDir . $newFileName;
                                
                                if (move_uploaded_file($tmpName, $uploadPath)) {
                                    $imagePath = 'uploads/products/' . $newFileName;
                                    $uploadedVariantImages[] = $imagePath;
                                    // Don't add to main uploadedImages array - will be handled separately
                                }
                            }
                        }
                    }
                    
                    // Apply image order if specified for this variant
                    if (isset($variantImageOrders[$variantIndex]) && !empty($variantImageOrders[$variantIndex])) {
                        $orderData = json_decode($variantImageOrders[$variantIndex], true);
                        if (is_array($orderData)) {
                            // Reorder images based on the stored order
                            $orderedImages = [];
                            foreach ($orderData as $orderItem) {
                                // Find matching uploaded image by checking if it contains the unique filename
                                foreach ($uploadedVariantImages as $uploadedImage) {
                                    if (strpos($orderItem, basename($uploadedImage)) !== false) {
                                        $orderedImages[] = $uploadedImage;
                                        break;
                                    }
                                }
                            }
                            // Add any remaining images that weren't in the order
                            foreach ($uploadedVariantImages as $uploadedImage) {
                                if (!in_array($uploadedImage, $orderedImages)) {
                                    $orderedImages[] = $uploadedImage;
                                }
                            }
                            $uploadedVariantImages = $orderedImages;
                        }
                    }
                    
                    $variantImages[$variantIndex] = $uploadedVariantImages;
                }
            }
        }
        
        // Also handle the first variant images (backward compatibility)
        if (isset($_FILES['variant_images']) && !empty($_FILES['variant_images']['name'][0])) {
            $files = $_FILES['variant_images'];
            $uploadDir = '../uploads/products/';
            
            // Create directory if it doesn't exist
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $uploadedVariantImages = [];
            foreach ($files['name'] as $key => $name) {
                if ($files['error'][$key] === UPLOAD_ERR_OK) {
                    $tmpName = $files['tmp_name'][$key];
                    $fileExt = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    
                    // Validate file extension
                    if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif'])) {
                        $newFileName = uniqid('product_', true) . '.' . $fileExt;
                        $uploadPath = $uploadDir . $newFileName;
                        
                        if (move_uploaded_file($tmpName, $uploadPath)) {
                            $imagePath = 'uploads/products/' . $newFileName;
                            $uploadedVariantImages[] = $imagePath;
                            // Don't add to main uploadedImages array - will be handled separately
                        }
                    }
                }
            }
            
            // Apply image order if specified for first variant
            if (!empty($variantImageOrders[0])) {
                $orderData = json_decode($variantImageOrders[0], true);
                if (is_array($orderData)) {
                    // Reorder images based on the stored order
                    $orderedImages = [];
                    foreach ($orderData as $orderItem) {
                        // Find matching uploaded image by checking if it contains the unique filename
                        foreach ($uploadedVariantImages as $uploadedImage) {
                            if (strpos($orderItem, basename($uploadedImage)) !== false) {
                                $orderedImages[] = $uploadedImage;
                                break;
                            }
                        }
                    }
                    // Add any remaining images that weren't in the order
                    foreach ($uploadedVariantImages as $uploadedImage) {
                        if (!in_array($uploadedImage, $orderedImages)) {
                            $orderedImages[] = $uploadedImage;
                        }
                    }
                    $uploadedVariantImages = $orderedImages;
                }
            }
            
            // Assign to first variant if not already set
            if (!isset($variantImages[0]) || empty($variantImages[0])) {
                $variantImages[0] = $uploadedVariantImages;
            }
        }
        
        foreach ($variantNames as $index => $name) {
            if (!empty($name)) {
                // Add newly uploaded images for this variant if available
                $existingVariantImages = [];
                if (isset($variantImages[$index])) {
                    $existingVariantImages = $variantImages[$index];
                }
                
                $variantData[] = [
                    'color_name' => sanitizeInput($name),
                    'color_code' => sanitizeInput($variantCodes[$index] ?? '#000000'),
                    'sku' => sanitizeInput($variantSkus[$index] ?? ''),
                    'price' => (int)($variantPrices[$index] ?? 0),
                    'sale_price' => (int)($variantSalePrices[$index] ?? 0),
                    'stock' => (int)($variantStocks[$index] ?? 0),
                    'is_default' => isset($variantDefaults[$index]),
                    'images' => $existingVariantImages
                ];
            }
        }
        
        // Store variant data in JSON format in description
        $variantJson = json_encode($variantData);
        $fullDescription = $description . "\n\n<!-- VARIANTS -->\n" . $variantJson . "\n<!-- END VARIANTS -->";
        
        // Update main product images to use only the first image of the first variant as thumbnail
        $uploadedImages = [];
        if (!empty($variantData)) {
            $firstVariant = $variantData[0];
            if (!empty($firstVariant['images']) && is_array($firstVariant['images'])) {
                // Use only the first image of the first variant as the main product thumbnail
                $uploadedImages = [$firstVariant['images'][0]];
            }
        }
        
        // Insert product
        $stmt = $pdo->prepare("
            INSERT INTO products (name, slug, description, short_description, sku, price, sale_price, 
                                stock_quantity, category_id, brand, weight, dimensions, tags, status, featured, images) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $slug, $fullDescription, $shortDescription, $sku, $price, $salePrice ?: null, 
                        $stockQuantity, $categoryId ?: null, $brand, $weight, $dimensions, $tags, $status, $featured, 
                        json_encode($uploadedImages)]);
        
        header("Location: products.php?success=1");
        exit;
    }
}

// Get categories
$categories = $pdo->query("
    SELECT * FROM categories 
    WHERE status = 'active' 
    ORDER BY name ASC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - CarkCom Admin</title>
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
        
        /* Theme toggle positioning for admin */
        .theme-toggle {
            position: fixed !important;
            top: 20px !important;
            right: 20px !important;
            z-index: 1001 !important;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color, #007bff);
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25);
        }
        
        /* Dark mode form controls */
        [data-theme="dark"] .form-control {
            background-color: #69728052;
            border-color: #1c222b38;
            color: #f7fafc;
        }
        
        [data-theme="dark"] .form-select {
            background-color: #69728052;
            border-color: #1c222b38;
            color: #f7fafc;
        }
        
        [data-theme="dark"] .form-control:focus, [data-theme="dark"] .form-select:focus {
            background-color: #69728052;
            border-color: var(--primary-color, #007bff);
            color: #f7fafc;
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
                    <h1 class="h2">Add New Product</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="products.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i> Back to Products
                        </a>
                    </div>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Product Information</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Product Name *</label>
                                        <input type="text" name="name" id="name" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="mb-3">
                                        <label for="short_description" class="form-label">Short Description</label>
                                        <textarea name="short_description" id="short_description" class="form-control" rows="2"></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Full Description</label>
                                <textarea name="description" id="description" class="form-control" rows="4"></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="category_id" class="form-label">Category</label>
                                        <select name="category_id" id="category_id" class="form-select">
                                            <option value="">Select Category</option>
                                            <?php foreach ($categories as $category): ?>
                                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="brand" class="form-label">Brand</label>
                                        <input type="text" name="brand" id="brand" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="weight" class="form-label">Weight (kg)</label>
                                        <input type="number" name="weight" id="weight" class="form-control" step="0.01" min="0">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="dimensions" class="form-label">Dimensions (LxWxH)</label>
                                        <input type="text" name="dimensions" id="dimensions" class="form-control" placeholder="e.g., 10x5x3">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="tags" class="form-label">Tags</label>
                                        <input type="text" name="tags" id="tags" class="form-control" placeholder="tag1, tag2, tag3">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select name="status" id="status" class="form-select">
                                            <option value="active">Active</option>
                                            <option value="inactive">Inactive</option>
                                            <option value="out_of_stock">Out of Stock</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <div class="form-check form-switch mt-4">
                                            <input type="checkbox" name="featured" id="featured" class="form-check-input">
                                            <label for="featured" class="form-check-label">Featured Product</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Color Variants Section -->
                            <div class="card mb-4" id="colorVariantsSection">
                                <div class="card-header">
                                    <h5 class="mb-0">Product Color Variants</h5>
                                </div>
                                <div class="card-body">
                                    <div id="variantsContainer">
                                        <div class="variant-item border rounded p-3 mb-3">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="mb-3">
                                                        <label class="form-label">Color Name *</label>
                                                        <input type="text" name="variant_color_name[]" class="form-control" placeholder="e.g., Red" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mb-3">
                                                        <label class="form-label">Color Code</label>
                                                        <input type="color" name="variant_color_code[]" class="form-control form-control-color" value="#000000" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mb-3">
                                                        <label class="form-label">SKU *</label>
                                                        <input type="text" name="variant_sku[]" class="form-control" placeholder="e.g., PROD-RED" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="mb-3">
                                                        <label class="form-label">Price (₹) *</label>
                                                        <input type="number" name="variant_price[]" class="form-control" placeholder="999" min="0" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mb-3">
                                                        <label class="form-label">Sale Price (₹)</label>
                                                        <input type="number" name="variant_sale_price[]" class="form-control" placeholder="Optional" min="0">
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="mb-3">
                                                        <label class="form-label">Stock *</label>
                                                        <input type="number" name="variant_stock[]" class="form-control" placeholder="0" min="0" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <div class="mb-3">
                                                        <label class="form-label">Variant Images</label>
                                                        <input type="file" name="variant_images[]" class="form-control variant-images" multiple accept="image/*">
                                                        <div class="form-text">Upload images for this color variant. Drag to reorder - first image will be the thumbnail.</div>
                                                        <div class="variant-image-preview mt-2">
                                                            <input type="hidden" name="variant_image_order[]" class="variant-image-order" value="">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <div class="form-check">
                                                        <input type="checkbox" name="variant_default[]" class="form-check-input" value="1" id="defaultVariantCheckbox" checked>
                                                        <label class="form-check-label" for="defaultVariantCheckbox">Default variant</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-outline-primary" id="addVariantBtn" onclick="addVariant()">
                                        <i class="fas fa-plus me-2"></i>Add Color Variant
                                    </button>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-end">
                                <button type="button" onclick="generateRandomProduct()" class="btn btn-warning me-2">
                                    <i class="fas fa-dice me-2"></i> Random
                                </button>
                                <a href="products.php" class="btn btn-secondary me-2">Cancel</a>
                                <button type="submit" name="add_product" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i> Add Product
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <style>
        .draggable-image {
            transition: all 0.3s ease;
        }
        
        .draggable-image:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .draggable-image.dragging {
            opacity: 0.5;
            transform: scale(1.1);
            box-shadow: 0 8px 16px rgba(0,0,0,0.3);
            z-index: 1000;
        }
        
        .drag-indicator {
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }
        
        .draggable-image:hover .drag-indicator {
            opacity: 0;
        }
        
        .thumbnail-badge {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .variant-image-preview {
            min-height: 100px;
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 10px;
            background-color: #69728052;
            transition: border-color 0.3s ease;
        }
        
        .variant-image-preview:hover {
            border-color: #007bff;
            background-color: #f0f8ff;
        }
        
        .variant-image-preview.drag-over {
            border-color: #007bff;
            background-color: #e3f2fd;
            border-style: solid;
        }
    </style>

    <!-- Theme Management -->
    <script src="../assets/js/theme.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let uploadedImages = [];
        let variantCount = 1;
        
        // Initialize variant functionality
        document.addEventListener('DOMContentLoaded', function() {
            const defaultVariantCheckbox = document.getElementById('defaultVariantCheckbox');
            const addVariantBtn = document.getElementById('addVariantBtn');
            const variantsContainer = document.getElementById('variantsContainer');
            
            // Show all variant controls by default
            if (defaultVariantCheckbox) {
                defaultVariantCheckbox.style.display = 'block';
            }
            if (addVariantBtn) {
                addVariantBtn.style.display = 'inline-block';
            }
            
            // Show all variants and remove buttons (except for first variant)
            const variantItems = variantsContainer.querySelectorAll('.variant-item');
            variantItems.forEach((item, index) => {
                item.style.display = 'block';
                const removeBtn = item.querySelector('button[onclick*="removeVariant"]');
                if (removeBtn && index > 0) {
                    removeBtn.style.display = 'inline-block';
                }
            });
            
            // Add event listener for initial variant images
            const initialVariantImages = document.querySelector('.variant-images');
            if (initialVariantImages) {
                initialVariantImages.addEventListener('change', function(e) {
                    handleVariantImagePreview(e, document.querySelector('.variant-image-preview'));
                });
            }
        });
        
        // Image preview functionality
        document.getElementById('product_images').addEventListener('change', function(e) {
            const files = e.target.files;
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            
            for (let file of files) {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const imageContainer = document.createElement('div');
                        imageContainer.className = 'position-relative d-inline-block me-2 mb-2';
                        
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'img-thumbnail';
                        img.style.width = '100px';
                        img.style.height = '100px';
                        img.style.objectFit = 'cover';
                        img.style.border = '2px solid #ddd';
                        img.style.borderRadius = '8px';
                        
                        const removeBtn = document.createElement('button');
                        removeBtn.type = 'button';
                        removeBtn.className = 'btn btn-danger btn-sm position-absolute top-0 end-0 m-1';
                        removeBtn.innerHTML = '<i class="fas fa-times"></i>';
                        removeBtn.style.width = '25px';
                        removeBtn.style.height = '25px';
                        removeBtn.style.padding = '0';
                        removeBtn.style.borderRadius = '50%';
                        removeBtn.onclick = function() {
                            imageContainer.remove();
                        };
                        
                        imageContainer.appendChild(img);
                        imageContainer.appendChild(removeBtn);
                        preview.appendChild(imageContainer);
                        
                        uploadedImages.push({
                            file: file,
                            preview: e.target.result
                        });
                    };
                    reader.readAsDataURL(file);
                }
            }
        });
        
        // Add new variant
        function addVariant() {
            variantCount++;
            const variantsContainer = document.getElementById('variantsContainer');
            const newVariant = document.createElement('div');
            newVariant.className = 'variant-item border rounded p-3 mb-3';
            newVariant.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6>Color Variant ${variantCount}</h6>
                    <button type="button" class="btn btn-sm btn-danger" onclick="removeVariant(this)">
                        <i class="fas fa-times"></i> Remove
                    </button>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">Color Name *</label>
                            <input type="text" name="variant_color_name[]" class="form-control" placeholder="e.g., Blue" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">Color Code</label>
                            <input type="color" name="variant_color_code[]" class="form-control form-control-color" value="#000000" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">SKU *</label>
                            <input type="text" name="variant_sku[]" class="form-control" placeholder="e.g., PROD-BLUE" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">Price (₹) *</label>
                            <input type="number" name="variant_price[]" class="form-control" placeholder="999" min="0" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">Sale Price (₹)</label>
                            <input type="number" name="variant_sale_price[]" class="form-control" placeholder="Optional" min="0">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">Stock *</label>
                            <input type="number" name="variant_stock[]" class="form-control" placeholder="0" min="0" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <label class="form-label">Variant Images</label>
                        <input type="file" name="variant_images_${variantCount}[]" class="form-control variant-images" multiple accept="image/*">
                        <div class="form-text">Upload images for this color variant. Drag to reorder - first image will be the thumbnail.</div>
                        <div class="variant-image-preview mt-2">
                            <input type="hidden" name="variant_image_order[]" class="variant-image-order" value="">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-check">
                            <input type="checkbox" name="variant_default[]" class="form-check-input" value="1">
                            <label class="form-check-label">Default variant</label>
                        </div>
                    </div>
                </div>
            `;
            variantsContainer.appendChild(newVariant);
            
            // Add event listener for variant images
            const variantImages = newVariant.querySelector('.variant-images');
            variantImages.addEventListener('change', function(e) {
                handleVariantImagePreview(e, newVariant.querySelector('.variant-image-preview'));
            });
            
            // Initialize the new variant's image preview
            const newVariantPreview = newVariant.querySelector('.variant-image-preview');
            if (newVariantPreview) {
                initializeExistingImages(newVariantPreview);
            }
        }
        
        // Remove variant
        function removeVariant(button) {
            button.closest('.variant-item').remove();
        }
        
        // Handle variant image preview with drag-and-drop reordering
        function handleVariantImagePreview(e, previewContainer) {
            const files = e.target.files;
            
            for (let file of files) {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const imageContainer = document.createElement('div');
                        imageContainer.className = 'position-relative d-inline-block me-2 mb-2 draggable-image';
                        imageContainer.draggable = true;
                        imageContainer.style.cursor = 'move';
                        
                        // Generate unique ID for this image container
                        const imageId = 'img_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                        imageContainer.setAttribute('data-image-id', imageId);
                        
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'img-thumbnail';
                        img.style.width = '80px';
                        img.style.height = '80px';
                        img.style.objectFit = 'cover';
                        img.style.border = '2px solid #ddd';
                        img.style.borderRadius = '8px';
                        
                        // Add drag indicator
                        const dragIndicator = document.createElement('div');
                        dragIndicator.className = 'drag-indicator';
                        dragIndicator.innerHTML = '<i class="fas fa-grip-vertical"></i>';
                        dragIndicator.style.position = 'absolute';
                        dragIndicator.style.bottom = '2px';
                        dragIndicator.style.left = '2px';
                        dragIndicator.style.backgroundColor = 'rgba(0,0,0,0.7)';
                        dragIndicator.style.color = 'white';
                        dragIndicator.style.width = '16px';
                        dragIndicator.style.height = '16px';
                        dragIndicator.style.borderRadius = '2px';
                        dragIndicator.style.display = 'flex';
                        dragIndicator.style.alignItems = 'center';
                        dragIndicator.style.justifyContent = 'center';
                        dragIndicator.style.fontSize = '8px';
                        dragIndicator.style.zIndex = '10';
                        
                        // Add thumbnail indicator (first image badge)
                        const thumbnailBadge = document.createElement('div');
                        thumbnailBadge.className = 'thumbnail-badge';
                        thumbnailBadge.innerHTML = '<i class="fas fa-star"></i>';
                        thumbnailBadge.style.position = 'absolute';
                        thumbnailBadge.style.top = '2px';
                        thumbnailBadge.style.left = '2px';
                        thumbnailBadge.style.backgroundColor = '#ffc107';
                        thumbnailBadge.style.color = 'black';
                        thumbnailBadge.style.width = '16px';
                        thumbnailBadge.style.height = '16px';
                        thumbnailBadge.style.borderRadius = '50%';
                        thumbnailBadge.style.display = 'none';
                        thumbnailBadge.style.alignItems = 'center';
                        thumbnailBadge.style.justifyContent = 'center';
                        thumbnailBadge.style.fontSize = '8px';
                        thumbnailBadge.style.zIndex = '10';
                        
                        // Add remove button
                        const removeBtn = document.createElement('button');
                        removeBtn.type = 'button';
                        removeBtn.className = 'btn btn-danger btn-sm position-absolute top-0 end-0 m-1';
                        removeBtn.innerHTML = '<i class="fas fa-times"></i>';
                        removeBtn.style.width = '20px';
                        removeBtn.style.height = '20px';
                        removeBtn.style.padding = '0';
                        removeBtn.style.borderRadius = '50%';
                        removeBtn.style.fontSize = '10px';
                        removeBtn.style.display = 'flex';
                        removeBtn.style.alignItems = 'center';
                        removeBtn.style.justifyContent = 'center';
                        removeBtn.onclick = function() {
                            imageContainer.remove();
                            updateThumbnailBadges(previewContainer);
                        };
                        
                        imageContainer.appendChild(dragIndicator);
                        imageContainer.appendChild(thumbnailBadge);
                        imageContainer.appendChild(img);
                        imageContainer.appendChild(removeBtn);
                        previewContainer.appendChild(imageContainer);
                        
                        // Add drag event listeners
                        addDragEventListeners(imageContainer, previewContainer);
                        
                        // Update thumbnail badges
                        updateThumbnailBadges(previewContainer);
                    };
                    reader.readAsDataURL(file);
                }
            }
        }
        
        // Add drag event listeners to image container
        function addDragEventListeners(element, container) {
            element.addEventListener('dragstart', function(e) {
                // Store the dragged element in a data attribute on the container
                container.setAttribute('data-dragged-element', this.getAttribute('data-image-id') || '');
                this.style.opacity = '0.5';
                this.classList.add('dragging');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/html', this.innerHTML);
            });
            
            element.addEventListener('dragend', function(e) {
                this.style.opacity = '';
                this.classList.remove('dragging');
                container.removeAttribute('data-dragged-element');
            });
            
            element.addEventListener('dragover', function(e) {
                if (e.preventDefault) {
                    e.preventDefault();
                }
                e.dataTransfer.dropEffect = 'move';
                
                // Add visual feedback
                this.style.border = '2px dashed #007bff';
                return false;
            });
            
            element.addEventListener('dragleave', function(e) {
                this.style.border = '2px solid #ddd';
            });
            
            element.addEventListener('drop', function(e) {
                if (e.stopPropagation) {
                    e.stopPropagation();
                }
                
                this.style.border = '2px solid #ddd';
                
                // Get the dragged element by ID
                const draggedElementId = container.getAttribute('data-dragged-element');
                const draggedElement = container.querySelector(`[data-image-id="${draggedElementId}"]`);
                
                if (draggedElement && draggedElement !== this) {
                    // Get all draggable images in the container
                    const allImages = container.querySelectorAll('.draggable-image');
                    const draggedIndex = Array.from(allImages).indexOf(draggedElement);
                    const targetIndex = Array.from(allImages).indexOf(this);
                    
                    if (draggedIndex < targetIndex) {
                        this.parentNode.insertBefore(draggedElement, this.nextSibling);
                    } else {
                        this.parentNode.insertBefore(draggedElement, this);
                    }
                    
                    // Update thumbnail badges after reordering
                    updateThumbnailBadges(container);
                }
                
                return false;
            });
        }
        
        // Update thumbnail badges to show first image as thumbnail and store image order
        function updateThumbnailBadges(container) {
            const allImages = container.querySelectorAll('.draggable-image');
            const badges = container.querySelectorAll('.thumbnail-badge');
            const orderInput = container.parentElement.querySelector('.variant-image-order');
            
            // Hide all badges first
            badges.forEach(badge => {
                badge.style.display = 'none';
            });
            
            // Show badge on first image
            if (allImages.length > 0) {
                const firstBadge = allImages[0].querySelector('.thumbnail-badge');
                if (firstBadge) {
                    firstBadge.style.display = 'flex';
                }
                
                // Store the image order in hidden input
                const imageOrder = Array.from(allImages).map((img, index) => {
                    const imgElement = img.querySelector('img');
                    return imgElement ? imgElement.src : '';
                }).filter(src => src !== '');
                
                if (orderInput) {
                    orderInput.value = JSON.stringify(imageOrder);
                }
            } else {
                // Clear order input if no images
                if (orderInput) {
                    orderInput.value = '';
                }
            }
        }
        
        // Initialize all variant image previews with drag-and-drop
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize all existing variant image previews
            const allVariantPreviews = document.querySelectorAll('.variant-image-preview');
            allVariantPreviews.forEach((preview, index) => {
                const variantImages = preview.parentElement.querySelector('.variant-images');
                if (variantImages) {
                    variantImages.addEventListener('change', function(e) {
                        handleVariantImagePreview(e, preview);
                    });
                    
                    // Initialize existing images in this preview
                    initializeExistingImages(preview);
                }
            });
            
            // Also initialize the first variant specifically
            const firstVariantImages = document.querySelector('input[name="variant_images[]"]');
            if (firstVariantImages) {
                firstVariantImages.addEventListener('change', function(e) {
                    handleVariantImagePreview(e, document.querySelector('.variant-image-preview'));
                });
            }
        });
        
        // Initialize existing images with drag-and-drop functionality
        function initializeExistingImages(previewContainer) {
            const existingImages = previewContainer.querySelectorAll('.position-relative.d-inline-block');
            existingImages.forEach((imageContainer, index) => {
                // Make existing images draggable
                imageContainer.classList.add('draggable-image');
                imageContainer.draggable = true;
                imageContainer.style.cursor = 'move';
                
                // Generate unique ID for existing image if not present
                if (!imageContainer.getAttribute('data-image-id')) {
                    const imageId = 'img_existing_' + Date.now() + '_' + index + '_' + Math.random().toString(36).substr(2, 9);
                    imageContainer.setAttribute('data-image-id', imageId);
                }
                
                // Add drag indicator if not present
                if (!imageContainer.querySelector('.drag-indicator')) {
                    const dragIndicator = document.createElement('div');
                    dragIndicator.className = 'drag-indicator';
                    dragIndicator.innerHTML = '<i class="fas fa-grip-vertical"></i>';
                    dragIndicator.style.position = 'absolute';
                    dragIndicator.style.bottom = '2px';
                    dragIndicator.style.left = '2px';
                    dragIndicator.style.backgroundColor = 'rgba(0,0,0,0.7)';
                    dragIndicator.style.color = 'white';
                    dragIndicator.style.width = '16px';
                    dragIndicator.style.height = '16px';
                    dragIndicator.style.borderRadius = '2px';
                    dragIndicator.style.display = 'flex';
                    dragIndicator.style.alignItems = 'center';
                    dragIndicator.style.justifyContent = 'center';
                    dragIndicator.style.fontSize = '8px';
                    dragIndicator.style.zIndex = '10';
                    imageContainer.insertBefore(dragIndicator, imageContainer.firstChild);
                }
                
                // Add thumbnail badge if not present
                if (!imageContainer.querySelector('.thumbnail-badge')) {
                    const thumbnailBadge = document.createElement('div');
                    thumbnailBadge.className = 'thumbnail-badge';
                    thumbnailBadge.innerHTML = '<i class="fas fa-star"></i>';
                    thumbnailBadge.style.position = 'absolute';
                    thumbnailBadge.style.top = '2px';
                    thumbnailBadge.style.left = '2px';
                    thumbnailBadge.style.backgroundColor = '#ffc107';
                    thumbnailBadge.style.color = 'black';
                    thumbnailBadge.style.width = '16px';
                    thumbnailBadge.style.height = '16px';
                    thumbnailBadge.style.borderRadius = '50%';
                    thumbnailBadge.style.display = index === 0 ? 'flex' : 'none';
                    thumbnailBadge.style.alignItems = 'center';
                    thumbnailBadge.style.justifyContent = 'center';
                    thumbnailBadge.style.fontSize = '8px';
                    thumbnailBadge.style.zIndex = '10';
                    imageContainer.appendChild(thumbnailBadge);
                }
                
                // Add drag event listeners
                addDragEventListeners(imageContainer, previewContainer);
            });
            
            // Update thumbnail badges after initialization
            updateThumbnailBadges(previewContainer);
        }
        
        // Generate Random Product Data
        function generateRandomProduct() {
            console.log('Generating random product data...');
            
            const productNames = [
                'Wireless Headphones Pro', 'Smart Watch Ultra', 'Laptop Stand Premium', 'USB-C Hub Multi-Port',
                'Mechanical Keyboard RGB', 'Gaming Mouse Wireless', 'Monitor 4K Ultra', 'Webcam HD Pro',
                'Phone Case Premium', 'Power Bank Fast Charge', 'Bluetooth Speaker Mini', 'Cable Management Set',
                'Desk Organizer Deluxe', 'LED Light Strip Smart', 'Tablet Stand Adjustable', 'Microphone USB Studio'
            ];
            
            const brands = ['TechPro', 'DigitalMax', 'SmartGear', 'PowerTech', 'EliteTech', 'MegaStore'];
            const descriptions = [
                'Premium quality product with advanced features and modern design.',
                'High-performance device designed for professionals and enthusiasts.',
                'Innovative solution for your everyday needs with reliable performance.',
                'Cutting-edge technology combined with elegant aesthetics.',
                'Professional grade equipment with exceptional durability.'
            ];
            
            const categories = ['Electronics', 'Accessories', 'Computers', 'Mobile', 'Audio', 'Gaming'];
            
            // Generate random data
            const randomName = productNames[Math.floor(Math.random() * productNames.length)];
            const randomBrand = brands[Math.floor(Math.random() * brands.length)];
            const randomDescription = descriptions[Math.floor(Math.random() * descriptions.length)];
            const randomCategory = categories[Math.floor(Math.random() * categories.length)];
            const randomPrice = Math.floor(Math.random() * 500) + 50; // 50-550
            const randomSalePrice = Math.random() > 0.5 ? Math.floor(randomPrice * 0.8) : 0; // 80% of price or no sale
            const randomStock = Math.floor(Math.random() * 100) + 1; // 1-100
            const randomWeight = (Math.random() * 5 + 0.1).toFixed(2); // 0.1-5.1 kg
            const randomSKU = 'PRD-' + Math.random().toString(36).substr(2, 9).toUpperCase();
            const randomTags = ['premium', 'quality', 'professional', 'bestseller', 'new'];
            const selectedTags = randomTags.sort(() => 0.5 - Math.random()).slice(0, 3).join(', ');
            
            console.log('Generated data:', { randomName, randomSKU, randomPrice });
            
            // Fill main form fields
            const nameField = document.getElementById('name');
            const brandField = document.getElementById('brand');
            const descriptionField = document.getElementById('description');
            const shortDescField = document.getElementById('short_description');
            const weightField = document.getElementById('weight');
            const dimensionsField = document.getElementById('dimensions');
            const tagsField = document.getElementById('tags');
            
            if (nameField) nameField.value = randomName;
            if (brandField) brandField.value = randomBrand;
            if (descriptionField) descriptionField.value = randomDescription;
            if (shortDescField) shortDescField.value = randomDescription.substring(0, 100) + '...';
            if (weightField) weightField.value = randomWeight;
            if (dimensionsField) dimensionsField.value = `${Math.floor(Math.random() * 30 + 10)}x${Math.floor(Math.random() * 20 + 5)}x${Math.floor(Math.random() * 10 + 2)} cm`;
            if (tagsField) tagsField.value = selectedTags;
            
            // Set category (assuming category dropdown exists)
            const categorySelect = document.getElementById('category_id');
            if (categorySelect) {
                // Try to find matching category or select random
                let categoryFound = false;
                for (let option of categorySelect.options) {
                    if (option.text.includes(randomCategory)) {
                        option.selected = true;
                        categoryFound = true;
                        break;
                    }
                }
                if (!categoryFound && categorySelect.options.length > 1) {
                    // Select random category if exact match not found
                    const randomIndex = Math.floor(Math.random() * (categorySelect.options.length - 1)) + 1;
                    categorySelect.options[randomIndex].selected = true;
                }
            }
            
            // Set variant data for ALL variants
            const variantSkus = document.querySelectorAll('input[name="variant_sku[]"]');
            const variantPrices = document.querySelectorAll('input[name="variant_price[]"]');
            const variantSalePrices = document.querySelectorAll('input[name="variant_sale_price[]"]');
            const variantStocks = document.querySelectorAll('input[name="variant_stock[]"]');
            const variantColorCodes = document.querySelectorAll('input[name="variant_color_code[]"]');
            const variantColorNames = document.querySelectorAll('input[name="variant_color_name[]"]');
            
            console.log('Variant fields found:', { 
                variantSkus: variantSkus.length, 
                variantPrices: variantPrices.length, 
                variantSalePrices: variantSalePrices.length, 
                variantStocks: variantStocks.length,
                variantColorCodes: variantColorCodes.length,
                variantColorNames: variantColorNames.length
            });
            
            // Colors array for random selection
            const colors = [
                { code: '#FF0000', name: 'Red' },
                { code: '#00FF00', name: 'Green' },
                { code: '#0000FF', name: 'Blue' },
                { code: '#000000', name: 'Black' },
                { code: '#FFFFFF', name: 'White' },
                { code: '#808080', name: 'Gray' },
                { code: '#FFD700', name: 'Gold' },
                { code: '#C0C0C0', name: 'Silver' },
                { code: '#FFA500', name: 'Orange' },
                { code: '#800080', name: 'Purple' },
                { code: '#FFC0CB', name: 'Pink' },
                { code: '#A52A2A', name: 'Brown' }
            ];
            
            // Fill data for each variant
            for (let i = 0; i < variantSkus.length; i++) {
                // Generate unique SKU for each variant
                const variantSKU = randomSKU + '-' + String.fromCharCode(65 + i); // Add A, B, C, etc.
                
                // Generate slight price variations for each variant
                const variantPrice = randomPrice + Math.floor(Math.random() * 20) - 10; // ±$10 variation
                const variantSalePrice = randomSalePrice > 0 ? Math.floor(variantPrice * 0.8) : 0;
                const variantStock = Math.floor(Math.random() * 100) + 1;
                
                // Select random color for this variant
                const availableColors = colors.filter(color => {
                    // Check if this color is already used by previous variants
                    for (let j = 0; j < i; j++) {
                        if (variantColorNames[j] && variantColorNames[j].value === color.name) {
                            return false;
                        }
                    }
                    return true;
                });
                
                const randomColor = availableColors.length > 0 ? 
                    availableColors[Math.floor(Math.random() * availableColors.length)] : 
                    colors[Math.floor(Math.random() * colors.length)];
                
                // Fill variant fields
                if (variantSkus[i]) variantSkus[i].value = variantSKU;
                if (variantPrices[i]) variantPrices[i].value = variantPrice;
                if (variantSalePrices[i]) variantSalePrices[i].value = variantSalePrice;
                if (variantStocks[i]) variantStocks[i].value = variantStock;
                if (variantColorCodes[i]) variantColorCodes[i].value = randomColor.code;
                if (variantColorNames[i]) variantColorNames[i].value = randomColor.name;
                
                console.log(`Filled variant ${i + 1}:`, {
                    sku: variantSKU,
                    price: variantPrice,
                    color: randomColor.name
                });
            }
            
            // Set random status
            const statusSelect = document.getElementById('status');
            if (statusSelect) {
                const statuses = ['active', 'active', 'active', 'inactive']; // More likely to be active
                const randomStatus = statuses[Math.floor(Math.random() * statuses.length)];
                statusSelect.value = randomStatus;
            }
            
            // Random featured (20% chance)
            const featuredCheckbox = document.getElementById('featured');
            if (featuredCheckbox) {
                featuredCheckbox.checked = Math.random() < 0.2;
            }
            
            console.log('Random product data generation completed!');
            
            // Show success message
            showNotification('Random product data generated successfully!', 'success');
        }
        
        function showNotification(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.style.position = 'fixed';
            alertDiv.style.top = '20px';
            alertDiv.style.right = '20px';
            alertDiv.style.zIndex = '9999';
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(alertDiv);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.parentNode.removeChild(alertDiv);
                }
            }, 3000);
        }
    </script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Theme Management -->
    <script src="../assets/js/theme.js"></script>
    
    <!-- Go to Top Button -->
    <script src="../assets/js/goto-top.js"></script>
</body>
</html>
