<?php
/**
 * Admin Products Management
 */

require_once '../config/config.php';

if (!isAdmin()) {
    header('Location: ../index.php?page=login');
    exit;
}

// Handle product operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_product'])) {
        $name = sanitizeInput($_POST['name']);
        $slug = generateSlug($name);
        $description = sanitizeInput($_POST['description'] ?? '');
        $shortDescription = sanitizeInput($_POST['short_description'] ?? '');
        $sku = sanitizeInput($_POST['sku']);
        $price = (float)$_POST['price'];
        $salePrice = (float)($_POST['sale_price'] ?? 0);
        $stockQuantity = (int)$_POST['stock_quantity'];
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $brand = sanitizeInput($_POST['brand'] ?? '');
        $weight = (float)($_POST['weight'] ?? 0);
        $dimensions = sanitizeInput($_POST['dimensions'] ?? '');
        $tags = sanitizeInput($_POST['tags'] ?? '');
        $status = sanitizeInput($_POST['status']);
        $featured = isset($_POST['featured']) ? 1 : 0;
        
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
        
        // Check if SKU exists
        $stmt = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
        $stmt->execute([$sku]);
        if ($stmt->fetch()) {
            header("Location: products.php?error=sku_exists");
            exit;
        }
        
        // Check if slug exists
        $stmt = $pdo->prepare("SELECT id FROM products WHERE slug = ?");
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $slug .= '-' . time();
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO products (name, slug, description, short_description, sku, price, sale_price, 
                                stock_quantity, category_id, brand, weight, dimensions, tags, status, featured, images) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $slug, $description, $shortDescription, $sku, $price, $salePrice ?: null, 
                        $stockQuantity, $categoryId ?: null, $brand, $weight, $dimensions, $tags, $status, $featured, 
                        json_encode($uploadedImages)]);
        
        header("Location: products.php?success=1");
        exit;
    }
    
    if (isset($_POST['update_product'])) {
        $id = (int)$_POST['product_id'];
        $name = sanitizeInput($_POST['name']);
        $description = sanitizeInput($_POST['description'] ?? '');
        $shortDescription = sanitizeInput($_POST['short_description'] ?? '');
        $sku = sanitizeInput($_POST['sku']);
        $price = (float)$_POST['price'];
        $salePrice = (float)($_POST['sale_price'] ?? 0);
        $stockQuantity = (int)$_POST['stock_quantity'];
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $brand = sanitizeInput($_POST['brand'] ?? '');
        $weight = (float)($_POST['weight'] ?? 0);
        $dimensions = sanitizeInput($_POST['dimensions'] ?? '');
        $tags = sanitizeInput($_POST['tags'] ?? '');
        $status = sanitizeInput($_POST['status']);
        $featured = isset($_POST['featured']) ? 1 : 0;
        
        $stmt = $pdo->prepare("
            UPDATE products 
            SET name = ?, description = ?, short_description = ?, sku = ?, price = ?, sale_price = ?,
                stock_quantity = ?, category_id = ?, brand = ?, weight = ?, dimensions = ?, tags = ?,
                status = ?, featured = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$name, $description, $shortDescription, $sku, $price, $salePrice ?: null, 
                        $stockQuantity, $categoryId ?: null, $brand, $weight, $dimensions, $tags, 
                        $status, $featured, $id]);
        
        header("Location: products.php?success=1");
        exit;
    }
    
    if (isset($_POST['delete_product'])) {
        $id = (int)$_POST['product_id'];
        
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        
        header("Location: products.php?success=1");
        exit;
    }
    
    // Handle bulk delete
    if (isset($_POST['bulk_delete_products']) && isset($_POST['selected_products'])) {
        $selectedIds = array_map('intval', $_POST['selected_products']);
        
        if (!empty($selectedIds)) {
            $placeholders = str_repeat('?,', count($selectedIds) - 1) . '?';
            $stmt = $pdo->prepare("DELETE FROM products WHERE id IN ($placeholders)");
            $stmt->execute($selectedIds);
            
            $deletedCount = $stmt->rowCount();
            header("Location: products.php?success=bulk_delete&count=$deletedCount");
            exit;
        }
    }
    
    // Handle bulk category change
    if (isset($_POST['bulk_change_category']) && isset($_POST['selected_products']) && isset($_POST['new_category'])) {
        $selectedIds = array_map('intval', $_POST['selected_products']);
        $newCategory = (int)$_POST['new_category'];
        
        if (!empty($selectedIds)) {
            $placeholders = str_repeat('?,', count($selectedIds) - 1) . '?';
            $stmt = $pdo->prepare("UPDATE products SET category_id = ? WHERE id IN ($placeholders)");
            $params = array_merge([$newCategory], $selectedIds);
            $stmt->execute($params);
            
            $updatedCount = $stmt->rowCount();
            header("Location: products.php?success=bulk_category&count=$updatedCount");
            exit;
        }
    }
    
    // Handle bulk status change
    if (isset($_POST['bulk_change_status']) && isset($_POST['selected_products']) && isset($_POST['new_status'])) {
        $selectedIds = array_map('intval', $_POST['selected_products']);
        $newStatus = sanitizeInput($_POST['new_status']);
        
        if (!empty($selectedIds) && in_array($newStatus, ['active', 'inactive', 'out_of_stock'])) {
            $placeholders = str_repeat('?,', count($selectedIds) - 1) . '?';
            $stmt = $pdo->prepare("UPDATE products SET status = ? WHERE id IN ($placeholders)");
            $params = array_merge([$newStatus], $selectedIds);
            $stmt->execute($params);
            
            $updatedCount = $stmt->rowCount();
            header("Location: products.php?success=bulk_status&count=$updatedCount&status=$newStatus");
            exit;
        }
    }
}

// Get filter parameters
$status = sanitizeInput($_GET['status'] ?? '');
$category = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search = sanitizeInput($_GET['search'] ?? '');
$featured = isset($_GET['featured']) ? 1 : null;
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$limit = ADMIN_ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$where = [];
$params = [];

if ($status) {
    $where[] = "p.status = ?";
    $params[] = $status;
}

if ($category) {
    $where[] = "p.category_id = ?";
    $params[] = $category;
}

if ($search) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($featured) {
    $where[] = "p.featured = 1";
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Get products
$query = "
    SELECT p.*, COALESCE(c.name, 'Others') as category_name,
           CASE 
               WHEN c.id IS NULL OR p.category_id IS NULL OR p.category_id = 0 OR p.category_id = '' 
               THEN (SELECT id FROM categories WHERE name = 'Others' LIMIT 1)
               ELSE p.category_id 
           END as effective_category_id
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    $whereClause
    ORDER BY p.created_at DESC
    LIMIT $limit OFFSET $offset
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM products p $whereClause";
$stmt = $pdo->prepare($countQuery);
$stmt->execute($params);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $limit);

// Get categories for bulk operations and dropdown
$categories = $pdo->query("
    SELECT * FROM categories 
    WHERE status = 'active' 
    ORDER BY name ASC
")->fetchAll();

// Get status counts
$statusCounts = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM products 
    GROUP BY status
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Management - CarkCom Admin</title>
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
        .product-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
        }
        
        .table-striped>tbody>tr:nth-of-type(odd)>* {
            --bs-table-accent-bg: rgb(0 0 0 / 5%);
            color: var(--bs-table-striped-color);
        }
        
        tbody, td, tfoot, th, thead, tr {
            border-color: inherit;
            border-style: solid;
            border-width: 0.1pc;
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
        
        /* Comprehensive dark mode text styling */
        [data-theme="dark"] body {
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .main-content {
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .text-dark {
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .text-primary {
            color: #93c5fd !important;
        }
        
        [data-theme="dark"] .text-secondary {
            color: #94a3b8 !important;
        }
        
        [data-theme="dark"] .text-success {
            color: #86efac !important;
        }
        
        [data-theme="dark"] .text-danger {
            color: #fca5a5 !important;
        }
        
        [data-theme="dark"] .text-warning {
            color: #fcd34d !important;
        }
        
        [data-theme="dark"] .text-info {
            color: #7dd3fc !important;
        }
        
        [data-theme="dark"] .card {
            background-color: #1e293b !important;
            border-color: #334155 !important;
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .card-header {
            background-color: #334155 !important;
            border-color: #475569 !important;
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .card-body {
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .table {
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .table th {
            color: #f1f5f9 !important;
            border-color: #475569 !important;
        }
        
        [data-theme="dark"] .table td {
            color: #e2e8f0 !important;
            border-color: #334155 !important;
        }
        
        [data-theme="dark"] .form-control {
            background-color: #1e293b !important;
            border-color: #475569 !important;
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .form-control:focus {
            background-color: #1e293b !important;
            border-color: #60a5fa !important;
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .form-select {
            background-color: #1e293b !important;
            border-color: #475569 !important;
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .form-select:focus {
            background-color: #1e293b !important;
            border-color: #60a5fa !important;
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .form-label {
            color: #f1f5f9 !important;
        }
        
        [data-theme="dark"] .modal-content {
            background-color: #1e293b !important;
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .modal-header {
            background-color: #334155 !important;
            border-color: #475569 !important;
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .modal-body {
            color: #e2e8f0 !important;
        }
        
        [data-theme="dark"] .btn-close {
            filter: invert(1);
        }
        
        [data-theme="dark"] .border-bottom {
            border-color: #475569 !important;
        }
        
        /* Button styling for dark mode */
        [data-theme="dark"] .btn-primary {
            background-color: #3b82f6 !important;
            border-color: #3b82f6 !important;
            color: #f8fafc !important;
            font-weight: 600 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-primary:hover {
            background-color: #2563eb !important;
            border-color: #2563eb !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-primary:focus {
            background-color: #3b82f6 !important;
            border-color: #3b82f6 !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.5) !important;
        }
        
        [data-theme="dark"] .btn-secondary {
            background-color: #64748b !important;
            border-color: #64748b !important;
            color: #f8fafc !important;
            font-weight: 600 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-secondary:hover {
            background-color: #475569 !important;
            border-color: #475569 !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-success {
            background-color: #10b981 !important;
            border-color: #10b981 !important;
            color: #f8fafc !important;
            font-weight: 600 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-success:hover {
            background-color: #059669 !important;
            border-color: #059669 !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-danger {
            background-color: #ef4444 !important;
            border-color: #ef4444 !important;
            color: #f8fafc !important;
            font-weight: 600 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-danger:hover {
            background-color: #dc2626 !important;
            border-color: #dc2626 !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-warning {
            background-color: #f59e0b !important;
            border-color: #f59e0b !important;
            color: #f8fafc !important;
            font-weight: 600 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-warning:hover {
            background-color: #d97706 !important;
            border-color: #d97706 !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-info {
            background-color: #06b6d4 !important;
            border-color: #06b6d4 !important;
            color: #f8fafc !important;
            font-weight: 600 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-theme="dark"] .btn-info:hover {
            background-color: #0891b2 !important;
            border-color: #0891b2 !important;
            color: #ffffff !important;
            font-weight: 600 !important;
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
            font-weight: 600 !important;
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
            font-weight: 600 !important;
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
                    <h1 class="h2">Products Management</h1>
                    <div class="btn-group" role="group">
                        <a href="categories.php" class="btn btn-outline-secondary">
                            <i class="fas fa-tags me-2"></i>Manage Categories
                        </a>
                        <a href="add_product.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Add Product
                        </a>
                    </div>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <?php if ($_GET['success'] === 'bulk_delete'): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo isset($_GET['count']) ? (int)$_GET['count'] : 0; ?> product(s) deleted successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php elseif ($_GET['success'] === 'bulk_category'): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo isset($_GET['count']) ? (int)$_GET['count'] : 0; ?> product(s) moved to new category successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php elseif ($_GET['success'] === 'bulk_status'): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo isset($_GET['count']) ? (int)$_GET['count'] : 0; ?> product(s) status changed to "<?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $_GET['status'] ?? ''))); ?>" successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>Product operation completed successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (isset($_GET['error']) && $_GET['error'] === 'sku_exists'): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>Product with this SKU already exists!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Search and Filter -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <form method="GET" class="d-flex">
                            <input type="text" name="search" class="form-control me-2" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-outline-primary">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                    <div class="col-md-8">
                        <div class="btn-group" role="group">
                            <a href="products.php" class="btn btn-outline-primary <?php echo !$status && !$category && !$featured ? 'active' : ''; ?>">
                                All (<?php echo array_sum(array_column($statusCounts, 'count')); ?>)
                            </a>
                            <?php foreach ($statusCounts as $count): ?>
                                <a href="products.php?status=<?php echo $count['status']; ?>" 
                                   class="btn btn-outline-primary <?php echo $status === $count['status'] ? 'active' : ''; ?>">
                                    <?php echo ucfirst($count['status']); ?> (<?php echo $count['count']; ?>)
                                </a>
                            <?php endforeach; ?>
                            <a href="products.php?featured=1" class="btn btn-outline-primary <?php echo $featured ? 'active' : ''; ?>">
                                Featured
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Products Table -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Products List</h5>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-warning btn-sm" id="bulkCategoryBtn" onclick="showCategoryModal()" style="display: none;">
                                <i class="fas fa-folder me-2"></i>Move to Category (<span id="selectedCount">0</span>)
                            </button>
                            <button type="button" class="btn btn-info btn-sm" id="bulkStatusBtn" onclick="showStatusModal()" style="display: none;">
                                <i class="fas fa-toggle-on me-2"></i>Change Status (<span id="selectedCountStatus">0</span>)
                            </button>
                            <button type="button" class="btn btn-danger btn-sm" id="bulkDeleteBtn" onclick="bulkDeleteProducts()" style="display: none;">
                                <i class="fas fa-trash me-2"></i>Delete Selected (<span id="selectedCountDelete">0</span>)
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($products)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-box fa-3x text-muted mb-3"></i>
                                <h5>No products found</h5>
                                <p class="text-muted">Start by adding your first product.</p>
                                <a href="add_product.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add Product
                                </a>
                            </div>
                        <?php else: ?>
                            <form method="POST" id="bulkDeleteForm">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>
                                                    <input type="checkbox" id="selectAll" onchange="toggleAllCheckboxes()">
                                                </th>
                                                <th>Image</th>
                                                <th>Product</th>
                                                <th>SKU</th>
                                                <th>Category</th>
                                                <th>Price</th>
                                                <th>Stock</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($products as $product): ?>
                                                <tr>
                                                    <td>
                                                        <input type="checkbox" name="selected_products[]" value="<?php echo $product['id']; ?>" class="product-checkbox" onchange="updateSelectedCount()">
                                                    </td>
                                                <td>
                                                    <?php
                                                    $images = json_decode($product['images'] ?: '[]', true); // true parameter forces array
                                                    if (!empty($images) && is_array($images) && isset($images[0]) && !empty($images[0])) {
                                                        $image = '../' . $images[0]; // Add ../ prefix for admin folder
                                                    } else {
                                                        $image = 'https://via.placeholder.com/50x50?text=No+Image';
                                                    }
                                                    ?>
                                                    <img src="<?php echo htmlspecialchars($image); ?>" class="product-image rounded" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                                        <?php if ($product['featured']): ?>
                                                            <span class="badge bg-warning"><i class="fas fa-star"></i></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <small class="text-muted"><?php echo htmlspecialchars(substr($product['short_description'] ?: $product['description'], 0, 50)) . '...'; ?></small>
                                                </td>
                                                <td><code><?php echo htmlspecialchars($product['sku']); ?></code></td>
                                                <td>
                                                    <?php 
                                                    $categoryName = $product['category_name'];
                                                    $categoryId = $product['category_id'];
                                                    
                                                    // Create a unique identifier for this category
                                                    $categorySlug = strtolower(str_replace(' ', '-', $categoryName));
                                                    
                                                    if ($categoryName === 'Others' || !$categoryName):
                                                        echo '<span class="category-badge" data-category-id="' . $categoryId . '" data-category-slug="others" style="padding: 4px 8px; border-radius: 4px; display: inline-block; background-color: #ffc107; color: #000000;">Others</span>';
                                                    else:
                                                        echo '<span class="category-badge" data-category-id="' . $categoryId . '" data-category-slug="' . htmlspecialchars($categorySlug) . '" style="padding: 4px 8px; border-radius: 4px; display: inline-block; background-color: #6c757d; color: #ffffff;">' . htmlspecialchars($categoryName) . '</span>';
                                                    endif;
                                                    ?>
                                                </td>
                                                <td>
                                                    <div>
                                                        <?php if ($product['sale_price']): ?>
                                                            <span class="text-danger fw-bold"><?php echo formatPrice($product['sale_price']); ?></span>
                                                            <div class="text-muted text-decoration-line-through small"><?php echo formatPrice($product['price']); ?></div>
                                                        <?php else: ?>
                                                            <strong><?php echo formatPrice($product['price']); ?></strong>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php echo $product['stock_quantity'] > 0 ? 'success' : 'danger'; ?>">
                                                        <?php echo $product['stock_quantity']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $product['status'] === 'active' ? 'success' : 
                                                             ($product['status'] === 'inactive' ? 'secondary' : 'warning'); 
                                                    ?>">
                                                        <?php echo ucfirst($product['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <button type="button" class="btn btn-outline-danger" 
                                                                onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            </form>

                            <!-- Pagination -->
                            <?php if ($totalPages > 1): ?>
                                <nav aria-label="Products pagination">
                                    <ul class="pagination justify-content-center">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=products<?php echo $status ? "&status=$status" : ''; ?><?php echo $category ? "&category=$category" : ''; ?><?php echo $search ? "&search=" . urlencode($search) : ''; ?><?php echo $featured ? "&featured=1" : ''; ?>&p=<?php echo $page - 1; ?>">Previous</a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                            <?php if ($i == $page || $i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=products<?php echo $status ? "&status=$status" : ''; ?><?php echo $category ? "&category=$category" : ''; ?><?php echo $search ? "&search=" . urlencode($search) : ''; ?><?php echo $featured ? "&featured=1" : ''; ?>&p=<?php echo $i; ?>"><?php echo $i; ?></a>
                                                </li>
                                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                                <li class="page-item disabled">
                                                    <span class="page-link">...</span>
                                                </li>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $totalPages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=products<?php echo $status ? "&status=$status" : ''; ?><?php echo $category ? "&category=$category" : ''; ?><?php echo $search ? "&search=" . urlencode($search) : ''; ?><?php echo $featured ? "&featured=1" : ''; ?>&p=<?php echo $page + 1; ?>">Next</a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Theme Management -->
    <script src="../assets/js/theme.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Hidden form for delete operations -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="product_id" id="deleteProductId">
        <input type="hidden" name="delete_product" value="1">
    </form>
    
    <!-- Category Change Modal -->
    <div class="modal fade" id="categoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Move Products to Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="categoryForm">
                    <div class="modal-body">
                        <p>Select the category to move the selected products to:</p>
                        <div class="mb-3">
                            <label for="new_category" class="form-label">Category</label>
                            <select name="new_category" id="new_category" class="form-select" required>
                                <option value="">Select a category...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="bulk_change_category" class="btn btn-warning">Move to Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Status Change Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Change Product Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="statusForm">
                    <div class="modal-body">
                        <p>Select the new status for the selected products:</p>
                        <div class="mb-3">
                            <label for="new_status" class="form-label">Status</label>
                            <select name="new_status" id="new_status" class="form-select" required>
                                <option value="">Select a status...</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="out_of_stock">Out of Stock</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="bulk_change_status" class="btn btn-info">Change Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function deleteProduct(productId, productName) {
            if (confirm(`Are you sure you want to delete "${productName}"? This action cannot be undone.`)) {
                document.getElementById('deleteProductId').value = productId;
                document.getElementById('deleteForm').submit();
            }
        }
        
        function toggleAllCheckboxes() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.product-checkbox');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
            
            updateSelectedCount();
        }
        
        function updateSelectedCount() {
            const checkboxes = document.querySelectorAll('.product-checkbox:checked');
            const count = checkboxes.length;
            
            // Update all count displays
            document.getElementById('selectedCount').textContent = count;
            document.getElementById('selectedCountStatus').textContent = count;
            document.getElementById('selectedCountDelete').textContent = count;
            
            // Show/hide buttons based on selection
            const bulkCategoryBtn = document.getElementById('bulkCategoryBtn');
            const bulkStatusBtn = document.getElementById('bulkStatusBtn');
            const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
            
            if (count > 0) {
                bulkCategoryBtn.style.display = 'inline-block';
                bulkStatusBtn.style.display = 'inline-block';
                bulkDeleteBtn.style.display = 'inline-block';
            } else {
                bulkCategoryBtn.style.display = 'none';
                bulkStatusBtn.style.display = 'none';
                bulkDeleteBtn.style.display = 'none';
            }
        }
        
        function showCategoryModal() {
            const checkboxes = document.querySelectorAll('.product-checkbox:checked');
            
            if (checkboxes.length === 0) {
                alert('Please select at least one product to change category.');
                return;
            }
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('categoryModal'));
            modal.show();
        }
        
        function showStatusModal() {
            const checkboxes = document.querySelectorAll('.product-checkbox:checked');
            
            if (checkboxes.length === 0) {
                alert('Please select at least one product to change status.');
                return;
            }
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('statusModal'));
            modal.show();
        }
        
        // Handle category form submission
        document.getElementById('categoryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const checkboxes = document.querySelectorAll('.product-checkbox:checked');
            const selectedIds = Array.from(checkboxes).map(cb => cb.value);
            
            // Add selected product IDs to form
            selectedIds.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_products[]';
                input.value = id;
                this.appendChild(input);
            });
            
            this.submit();
        });
        
        // Handle status form submission
        document.getElementById('statusForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const checkboxes = document.querySelectorAll('.product-checkbox:checked');
            const selectedIds = Array.from(checkboxes).map(cb => cb.value);
            
            // Add selected product IDs to form
            selectedIds.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_products[]';
                input.value = id;
                this.appendChild(input);
            });
            
            this.submit();
        });
        
        function bulkDeleteProducts() {
            const checkboxes = document.querySelectorAll('.product-checkbox:checked');
            
            if (checkboxes.length === 0) {
                alert('Please select at least one product to delete.');
                return;
            }
            
            const productNames = [];
            checkboxes.forEach(checkbox => {
                const row = checkbox.closest('tr');
                const productName = row.querySelector('td:nth-child(3) strong').textContent;
                productNames.push(productName);
            });
            
            const confirmMessage = `Are you sure you want to delete ${checkboxes.length} product(s)?\n\nProducts to be deleted:\n${productNames.join('\n')}\n\nThis action cannot be undone.`;
            
            if (confirm(confirmMessage)) {
                // Add bulk delete flag to form
                const form = document.getElementById('bulkDeleteForm');
                const bulkDeleteInput = document.createElement('input');
                bulkDeleteInput.type = 'hidden';
                bulkDeleteInput.name = 'bulk_delete_products';
                bulkDeleteInput.value = '1';
                form.appendChild(bulkDeleteInput);
                
                form.submit();
            }
        }

        // Load custom category colors from localStorage
        function loadCategoryColors() {
            document.querySelectorAll('.category-badge').forEach(element => {
                const categoryId = element.getAttribute('data-category-id');
                const categorySlug = element.getAttribute('data-category-slug');
                
                // Try to find color by category ID first, then by slug
                let savedColor = localStorage.getItem('slug_color_' + categoryId);
                
                if (!savedColor && categorySlug) {
                    // Try to find color by matching slug pattern
                    for (let i = 0; i < localStorage.length; i++) {
                        const key = localStorage.key(i);
                        if (key.startsWith('slug_color_')) {
                            const storedSlug = key.replace('slug_color_', '');
                            if (storedSlug.includes(categorySlug) || categorySlug.includes(storedSlug)) {
                                savedColor = localStorage.getItem(key);
                                break;
                            }
                        }
                    }
                }
                
                if (savedColor) {
                    element.style.backgroundColor = savedColor;
                    
                    // Adjust text color for readability
                    const rgb = hexToRgb(savedColor);
                    const brightness = (rgb.r * 299 + rgb.g * 587 + rgb.b * 114) / 1000;
                    element.style.color = brightness > 128 ? '#000000' : '#ffffff';
                }
            });
        }

        function hexToRgb(hex) {
            const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
            return result ? {
                r: parseInt(result[1], 16),
                g: parseInt(result[2], 16),
                b: parseInt(result[3], 16)
            } : null;
        }

        // Load colors when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadCategoryColors();
        });
    </script>
</body>
</html>
