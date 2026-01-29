<?php
/**
 * Admin Raw Material Inventory Management
 */

require_once '../config/config.php';

if (!isAdmin()) {
    header('Location: ../index.php?page=login');
    exit;
}

// Check if raw_materials table exists, if not create it
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'raw_materials'");
    $tableExists = $stmt->rowCount() > 0;
    
    if (!$tableExists) {
        // Create raw_materials table
        $createTableSQL = "
        CREATE TABLE raw_materials (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            sku VARCHAR(100) UNIQUE NOT NULL,
            description TEXT,
            category_id INT,
            image VARCHAR(500),
            remaining_quantity DECIMAL(10,2) DEFAULT 0,
            low_stock_threshold DECIMAL(10,2) DEFAULT 10,
            mrp DECIMAL(10,2) NOT NULL,
            vendors TEXT,
            notes TEXT,
            best_price DECIMAL(10,2),
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        $pdo->exec($createTableSQL);
    } else {
        // Check and add missing columns to existing table
        $requiredColumns = [
            'category_id' => 'INT AFTER description',
            'image' => 'VARCHAR(500) AFTER category_id',
            'remaining_quantity' => 'DECIMAL(10,2) DEFAULT 0 AFTER image',
            'low_stock_threshold' => 'DECIMAL(10,2) DEFAULT 10 AFTER remaining_quantity',
            'mrp' => 'DECIMAL(10,2) NOT NULL AFTER low_stock_threshold',
            'vendors' => 'TEXT AFTER mrp',
            'notes' => 'TEXT AFTER vendors',
            'best_price' => 'DECIMAL(10,2) AFTER notes',
            'status' => "ENUM('active', 'inactive') DEFAULT 'active' AFTER best_price"
        ];
        
        foreach ($requiredColumns as $columnName => $columnDefinition) {
            $stmt = $pdo->query("SHOW COLUMNS FROM raw_materials LIKE '$columnName'");
            if ($stmt->rowCount() == 0) {
                try {
                    $pdo->exec("ALTER TABLE raw_materials ADD COLUMN $columnName $columnDefinition");
                } catch (PDOException $e) {
                    error_log("Failed to add column $columnName: " . $e->getMessage());
                }
            }
        }
    }
    
    // Create raw_material_categories table if it doesn't exist
    $stmt = $pdo->query("SHOW TABLES LIKE 'raw_material_categories'");
    if ($stmt->rowCount() == 0) {
        $createCategoriesTable = "
        CREATE TABLE raw_material_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            slug VARCHAR(255) UNIQUE NOT NULL,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        $pdo->exec($createCategoriesTable);
    }
} catch (PDOException $e) {
    // Table might already exist or other error
    error_log("Database setup error: " . $e->getMessage());
}

// Handle raw material operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_raw_material'])) {
        $name = sanitizeInput($_POST['name']);
        $slug = generateSlug($name);
        $description = sanitizeInput($_POST['description'] ?? '');
        $sku = sanitizeInput($_POST['sku']);
        $mrp = (float)$_POST['mrp'];
        $remainingQuantity = (float)$_POST['remaining_quantity'];
        $lowStockThreshold = (float)$_POST['low_stock_threshold'];
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $vendors = sanitizeInput($_POST['vendors'] ?? '');
        $notes = sanitizeInput($_POST['notes'] ?? '');
        $bestPrice = (float)($_POST['best_price'] ?? 0);
        $status = sanitizeInput($_POST['status']);
        
        // Handle image upload
        $imagePath = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/raw_materials/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileExt = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif'])) {
                $newFileName = uniqid('raw_material_', true) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $newFileName)) {
                    $imagePath = 'uploads/raw_materials/' . $newFileName;
                }
            }
        }
        
        try {
            $stmt = $pdo->prepare("INSERT INTO raw_materials (name, sku, description, category_id, image, remaining_quantity, low_stock_threshold, mrp, vendors, notes, best_price, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $sku, $description, $categoryId, $imagePath, $remainingQuantity, $lowStockThreshold, $mrp, $vendors, $notes, $bestPrice, $status]);
            
            header("Location: raw_inventory.php?success=added");
            exit;
        } catch (PDOException $e) {
            $error = "Error adding raw material: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['update_stock'])) {
        $materialId = (int)$_POST['material_id'];
        $remainingQuantity = (float)$_POST['remaining_quantity'];
        $lowStockThreshold = (float)$_POST['low_stock_threshold'];
        
        $stmt = $pdo->prepare("UPDATE raw_materials SET remaining_quantity = ?, low_stock_threshold = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$remainingQuantity, $lowStockThreshold, $materialId]);
        
        header("Location: raw_inventory.php?success=updated");
        exit;
    }
    
    if (isset($_POST['bulk_update'])) {
        if (isset($_POST['stock_updates']) && is_array($_POST['stock_updates'])) {
            foreach ($_POST['stock_updates'] as $materialId => $data) {
                $remainingQuantity = (float)$data['remaining_quantity'];
                $lowStockThreshold = (float)$data['low_stock_threshold'];
                
                $stmt = $pdo->prepare("UPDATE raw_materials SET remaining_quantity = ?, low_stock_threshold = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$remainingQuantity, $lowStockThreshold, $materialId]);
            }
        }
        
        header("Location: raw_inventory.php?success=bulk_updated");
        exit;
    }
    
    if (isset($_POST['delete_material'])) {
        $materialId = (int)$_POST['material_id'];
        
        try {
            // Delete the raw material
            $stmt = $pdo->prepare("DELETE FROM raw_materials WHERE id = ?");
            $stmt->execute([$materialId]);
            
            header("Location: raw_inventory.php?success=deleted");
            exit;
        } catch (PDOException $e) {
            $error = "Error deleting raw material: " . $e->getMessage();
        }
    }
    
    // Handle bulk delete
    if (isset($_POST['bulk_delete_materials']) && isset($_POST['selected_materials'])) {
        $selectedIds = array_map('intval', $_POST['selected_materials']);
        
        if (!empty($selectedIds)) {
            $placeholders = str_repeat('?,', count($selectedIds) - 1);
            $stmt = $pdo->prepare("DELETE FROM raw_materials WHERE id IN ($placeholders)");
            $stmt->execute($selectedIds);
            
            $deletedCount = $stmt->rowCount();
            header("Location: raw_inventory.php?success=bulk_delete&count=$deletedCount");
            exit;
        }
    }
}

// Get filter parameters
$search = sanitizeInput($_GET['search'] ?? '');
$stockStatus = sanitizeInput($_GET['stock_status'] ?? '');
$category = sanitizeInput($_GET['category'] ?? '');
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$limit = ADMIN_ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$where = ["1=1"];
$params = [];

if ($search) {
    $where[] = "(rm.name LIKE ? OR rm.sku LIKE ? OR rm.description LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($stockStatus) {
    switch ($stockStatus) {
        case 'in_stock':
            $where[] = "rm.remaining_quantity > rm.low_stock_threshold";
            break;
        case 'low_stock':
            $where[] = "rm.remaining_quantity > 0 AND rm.remaining_quantity <= rm.low_stock_threshold";
            break;
        case 'out_of_stock':
            $where[] = "rm.remaining_quantity = 0";
            break;
    }
}

if ($category) {
    $where[] = "c.id = ?";
    $params[] = $category;
}

$whereClause = "WHERE " . implode(" AND ", $where);

// Get total raw materials count
$countQuery = "
    SELECT COUNT(DISTINCT rm.id) as total
    FROM raw_materials rm
    LEFT JOIN categories c ON rm.category_id = c.id
    $whereClause
";
$stmt = $pdo->prepare($countQuery);
$stmt->execute($params);
$totalMaterials = $stmt->fetch()['total'];
$totalPages = ceil($totalMaterials / $limit);

// Get raw materials with inventory data
$materialsQuery = "
    SELECT rm.*, c.name as category_name
    FROM raw_materials rm
    LEFT JOIN categories c ON rm.category_id = c.id
    $whereClause
    ORDER BY rm.remaining_quantity ASC, rm.name ASC
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($materialsQuery);
$stmt->execute($params);
$materials = $stmt->fetchAll();

// Get categories for filter
$stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Calculate inventory statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM raw_materials WHERE remaining_quantity = 0");
$outOfStock = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM raw_materials WHERE remaining_quantity > 0 AND remaining_quantity <= low_stock_threshold");
$lowStock = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM raw_materials WHERE remaining_quantity > low_stock_threshold");
$inStock = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT SUM(remaining_quantity * mrp) as total_value FROM raw_materials");
$totalValue = $stmt->fetch()['total_value'] ?: 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - CarkCom Admin</title>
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
        .stat-card {
            border-left: 4px solid #007bff;
        }
        .stat-card.success {
            border-left-color: #28a745;
        }
        .stat-card.warning {
            border-left-color: #ffc107;
        }
        .stat-card.danger {
            border-left-color: #dc3545;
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
        
        .stock-status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .stock-in { background-color: #d4edda; color: #155724; }
        .stock-low { background-color: #fff3cd; color: #856404; }
        .stock-out { background-color: #f8d7da; color: #721c24; }
        
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            background-color: #343a40;
            color: white;
            border: none;
            font-weight: 600;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        .material-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
        }
        
        .vendor-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }
        
        .vendor-tag {
            background-color: #e9ecef;
            color: #495057;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 0.75rem;
        }
        
        /* Button styling for dark mode */
        [data-theme="dark"] .btn-primary {
            background-color: #3b82f6 !important;
            border-color: #3b82f6 !important;
            color: #f8fafc !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-primary:hover {
            background-color: #2563eb !important;
            border-color: #2563eb !important;
            color: #ffffff !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-primary:focus {
            background-color: #3b82f6 !important;
            border-color: #3b82f6 !important;
            color: #ffffff !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-outline-primary {
            border-color: #3b82f6 !important;
            color: #dbeafe !important;
            font-weight: 600 !important;
        }
        
        [data-theme="dark"] .btn-outline-primary:hover {
            background-color: #3b82f6 !important;
            border-color: #3b82f6 !important;
            color: #ffffff !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-outline-secondary {
            border-color: #64748b !important;
            color: #cbd5e1 !important;
            font-weight: 600 !important;
        }
        
        [data-theme="dark"] .btn-outline-secondary:hover {
            background-color: #64748b !important;
            border-color: #64748b !important;
            color: #ffffff !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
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
                    <h1 class="h2">Inventory Management</h1>
                    <div class="btn-group" role="group">
                        <a href="raw_material_categories.php" class="btn btn-outline-secondary">
                            <i class="fas fa-tags me-2"></i>Manage Categories
                        </a>
                        <a href="add_raw_material.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Add Raw Material
                        </a>
                    </div>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <?php if ($_GET['success'] === 'added'): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>Raw material added successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php elseif ($_GET['success'] === 'updated'): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>Inventory updated successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php elseif ($_GET['success'] === 'bulk_updated'): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>Bulk inventory update completed!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php elseif ($_GET['success'] === 'deleted'): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>Raw material deleted successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php elseif ($_GET['success'] === 'bulk_delete'): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo isset($_GET['count']) ? (int)$_GET['count'] : 0; ?> raw material(s) deleted successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Inventory Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card success">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col">
                                        <h5 class="text-uppercase text-muted mb-2">In Stock</h5>
                                        <div class="h3 mb-0"><?php echo number_format($inStock); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-check-circle fa-2x text-success"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card warning">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col">
                                        <h5 class="text-uppercase text-muted mb-2">Low Stock</h5>
                                        <div class="h3 mb-0"><?php echo number_format($lowStock); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card danger">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col">
                                        <h5 class="text-uppercase text-muted mb-2">Out of Stock</h5>
                                        <div class="h3 mb-0"><?php echo number_format($outOfStock); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-times-circle fa-2x text-danger"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col">
                                        <h5 class="text-uppercase text-muted mb-2">Total Value of Raw Material</h5>
                                        <div class="h3 mb-0"><?php echo formatPrice($totalValue); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-chart-line fa-2x text-primary"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search and Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <input type="text" name="search" class="form-control" placeholder="Search raw materials..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-3">
                                <select name="stock_status" class="form-select">
                                    <option value="">All Stock Status</option>
                                    <option value="in_stock" <?php echo $stockStatus === 'in_stock' ? 'selected' : ''; ?>>In Stock</option>
                                    <option value="low_stock" <?php echo $stockStatus === 'low_stock' ? 'selected' : ''; ?>>Low Stock</option>
                                    <option value="out_of_stock" <?php echo $stockStatus === 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="category" class="form-select">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search me-1"></i> Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Raw Materials Table -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Products List</h5>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-danger btn-sm" id="bulkDeleteBtn" onclick="bulkDeleteMaterials()" style="display: none;">
                                <i class="fas fa-trash me-2"></i>Delete Selected (<span id="selectedCountDelete">0</span>)
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($materials)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-boxes fa-4x text-muted mb-3"></i>
                                <h5 class="text-muted">No raw materials found</h5>
                                <p class="text-muted">No raw materials match the current search criteria.</p>
                                <a href="add_raw_material.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add Your First Raw Material
                                </a>
                            </div>
                        <?php else: ?>
                            <form method="POST" id="bulkDeleteForm">
                                <input type="hidden" name="bulk_update" value="1">
                                
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>
                                                    <input type="checkbox" id="selectAllHeader" onchange="toggleAllCheckboxes()">
                                                </th>
                                                <th>Product Name</th>
                                                <th>Image</th>
                                                <th>Category</th>
                                                <th>Remaining</th>
                                                <th>MRP</th>
                                                <th>Total</th>
                                                <th>Vendors</th>
                                                <th>Notes/Comments</th>
                                                <th>Best Price</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($materials as $material): ?>
                                                <tr>
                                                    <td>
                                                        <input type="checkbox" name="selected_materials[]" value="<?php echo $material['id']; ?>" class="material-checkbox" onchange="updateSelectedCount()">
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($material['name']); ?></strong>
                                                        <br><small class="text-muted">SKU: <?php echo htmlspecialchars($material['sku']); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php if ($material['image']): ?>
                                                            <img src="../<?php echo htmlspecialchars($material['image']); ?>" 
                                                                 alt="<?php echo htmlspecialchars($material['name']); ?>" 
                                                                 class="material-image">
                                                        <?php else: ?>
                                                            <img src="https://via.placeholder.com/50x50?text=Material" 
                                                                 alt="No image" 
                                                                 class="material-image">
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($material['category_name'] ?: 'Uncategorized'); ?></td>
                                                    <td>
                                                        <input type="number" name="stock_updates[<?php echo $material['id']; ?>][remaining_quantity]" 
                                                               value="<?php echo $material['remaining_quantity']; ?>" 
                                                               min="0" max="99999" step="0.01" class="form-control form-control-sm" style="width: 100px;">
                                                        <small class="text-muted">Alert: <?php echo $material['low_stock_threshold']; ?></small>
                                                    </td>
                                                    <td><?php echo formatPrice($material['mrp']); ?></td>
                                                    <td>
                                                        <strong><?php echo formatPrice($material['remaining_quantity'] * $material['mrp']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $vendors = explode(',', $material['vendors'] ?? '');
                                                        foreach ($vendors as $vendor): 
                                                            if (trim($vendor)):
                                                        ?>
                                                                <span class="vendor-tag"><?php echo htmlspecialchars(trim($vendor)); ?></span>
                                                        <?php 
                                                            endif;
                                                        endforeach; 
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted"><?php echo htmlspecialchars(substr($material['notes'] ?? '', 0, 50)); ?><?php echo strlen($material['notes'] ?? '') > 50 ? '...' : ''; ?></small>
                                                    </td>
                                                    <td>
                                                        <?php if ($material['best_price']): ?>
                                                            <strong class="text-success"><?php echo formatPrice($material['best_price']); ?></strong>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <button type="button" class="btn btn-outline-primary" onclick="quickUpdate(<?php echo $material['id']; ?>, <?php echo $material['remaining_quantity']; ?>, <?php echo $material['low_stock_threshold']; ?>)">
                                                                <i class="fas fa-sync"></i>
                                                            </button>
                                                            <a href="edit_raw_material.php?id=<?php echo $material['id']; ?>" class="btn btn-outline-secondary">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <button type="button" class="btn btn-outline-danger" onclick="deleteMaterial(<?php echo $material['id']; ?>, '<?php echo htmlspecialchars($material['name']); ?>')">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Update All Stock
                                    </button>
                                    <div class="text-muted">
                                        Showing <?php echo count($materials); ?> of <?php echo $totalMaterials; ?> raw materials
                                    </div>
                                </div>
                            </form>

                            <!-- Pagination -->
                            <?php if ($totalPages > 1): ?>
                                <nav aria-label="Raw materials pagination" class="mt-4">
                                    <ul class="pagination justify-content-center">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?search=<?php echo urlencode($search); ?>&stock_status=<?php echo $stockStatus; ?>&category=<?php echo $category; ?>&p=<?php echo $page - 1; ?>">Previous</a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                            <?php if ($i == $page || $i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?search=<?php echo urlencode($search); ?>&stock_status=<?php echo $stockStatus; ?>&category=<?php echo $category; ?>&p=<?php echo $i; ?>"><?php echo $i; ?></a>
                                                </li>
                                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                                <li class="page-item disabled">
                                                    <span class="page-link">...</span>
                                                </li>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $totalPages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?search=<?php echo urlencode($search); ?>&stock_status=<?php echo $stockStatus; ?>&category=<?php echo $category; ?>&p=<?php echo $page + 1; ?>">Next</a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Quick Update Modal -->
    <div class="modal fade" id="quickUpdateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Quick Stock Update</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="material_id" id="modalMaterialId">
                        <input type="hidden" name="update_stock" value="1">
                        
                        <div class="mb-3">
                            <label for="modalRemainingQuantity" class="form-label">Remaining Quantity</label>
                            <input type="number" name="remaining_quantity" id="modalRemainingQuantity" class="form-control" min="0" max="99999" step="0.01" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="modalLowStockThreshold" class="form-label">Low Stock Alert Threshold</label>
                            <input type="number" name="low_stock_threshold" id="modalLowStockThreshold" class="form-control" min="0" max="999" step="0.01" required>
                            <small class="form-text text-muted">Alert when stock reaches this quantity</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Stock</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Raw Material</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="delete_material" value="1">
                        <input type="hidden" name="material_id" id="deleteMaterialId">
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Warning:</strong> This action cannot be undone!
                        </div>
                        
                        <p>Are you sure you want to delete the raw material "<strong id="deleteMaterialName"></strong>"?</p>
                        
                        <p class="text-muted">This will permanently remove the raw material from your inventory.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Raw Material</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
    <script>
        function quickUpdate(materialId, currentStock, lowThreshold) {
            document.getElementById('modalMaterialId').value = materialId;
            document.getElementById('modalRemainingQuantity').value = currentStock;
            document.getElementById('modalLowStockThreshold').value = lowThreshold;
            new bootstrap.Modal(document.getElementById('quickUpdateModal')).show();
        }
        
        function deleteMaterial(materialId, materialName) {
            document.getElementById('deleteMaterialId').value = materialId;
            document.getElementById('deleteMaterialName').textContent = materialName;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }

        function toggleAllCheckboxes() {
            const selectAllHeader = document.getElementById('selectAllHeader');
            const checkboxes = document.querySelectorAll('.material-checkbox');
            
            // Update all material checkboxes based on select all header
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAllHeader.checked;
            });
            
            updateSelectedCount();
        }
        
        function updateSelectedCount() {
            const checkboxes = document.querySelectorAll('.material-checkbox');
            const checkedBoxes = document.querySelectorAll('.material-checkbox:checked');
            const count = checkedBoxes.length;
            const totalCount = checkboxes.length;
            
            // Update select all header checkbox state
            const selectAllHeader = document.getElementById('selectAllHeader');
            
            if (count === 0) {
                selectAllHeader.checked = false;
            } else if (count === totalCount) {
                selectAllHeader.checked = true;
            } else {
                selectAllHeader.checked = false;
            }
            
            // Update selected count display
            const selectedCountDelete = document.getElementById('selectedCountDelete');
            if (selectedCountDelete) {
                selectedCountDelete.textContent = count;
            }
            
            // Show/hide delete button based on selection
            const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
            
            if (count > 0) {
                bulkDeleteBtn.style.display = 'inline-block';
            } else {
                bulkDeleteBtn.style.display = 'none';
            }
        }
        
        function bulkDeleteMaterials() {
            const checkboxes = document.querySelectorAll('.material-checkbox:checked');
            
            if (checkboxes.length === 0) {
                alert('Please select at least one raw material to delete.');
                return;
            }
            
            const materialNames = [];
            checkboxes.forEach(checkbox => {
                const row = checkbox.closest('tr');
                const materialName = row.querySelector('td:nth-child(2) strong').textContent;
                materialNames.push(materialName);
            });
            
            const confirmMessage = `Are you sure you want to delete ${checkboxes.length} raw material(s)?\n\nMaterials to be deleted:\n${materialNames.join('\n')}\n\nThis action cannot be undone.`;
            
            if (confirm(confirmMessage)) {
                // Get the form and remove conflicting bulk_update input
                const form = document.getElementById('bulkDeleteForm');
                const bulkUpdateInput = form.querySelector('input[name="bulk_update"]');
                if (bulkUpdateInput) {
                    bulkUpdateInput.remove();
                }
                
                // Add bulk delete flag to form
                const bulkDeleteInput = document.createElement('input');
                bulkDeleteInput.type = 'hidden';
                bulkDeleteInput.name = 'bulk_delete_materials';
                bulkDeleteInput.value = '1';
                form.appendChild(bulkDeleteInput);
                
                form.submit();
            }
        }

        // Auto-save on input change (optional)
        document.addEventListener('DOMContentLoaded', function() {
            const stockInputs = document.querySelectorAll('input[name^="stock_updates"]');
            
            stockInputs.forEach(input => {
                input.addEventListener('change', function() {
                    // Visual feedback that value changed
                    this.style.backgroundColor = '#fff3cd';
                    setTimeout(() => {
                        this.style.backgroundColor = '';
                    }, 1000);
                });
            });
        });
    </script>
</body>
</html>