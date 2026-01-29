<?php
/**
 * Admin Categories Management
 */

require_once '../config/config.php';

if (!isAdmin()) {
    header('Location: ../index.php?page=login');
    exit;
}

// Handle category operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $name = sanitizeInput($_POST['name']);
        $slug = generateSlug($name);
        $description = sanitizeInput($_POST['description'] ?? '');
        $parentId = (int)($_POST['parent_id'] ?? 0);
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        
        // Check if slug exists
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $slug .= '-' . time();
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO categories (name, slug, description, parent_id, sort_order) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $slug, $description, $parentId ?: null, $sortOrder]);
        
        header("Location: categories.php?success=1");
        exit;
    }
    
    if (isset($_POST['update_category'])) {
        $id = (int)$_POST['category_id'];
        $name = sanitizeInput($_POST['name']);
        $description = sanitizeInput($_POST['description'] ?? '');
        $parentId = (int)($_POST['parent_id'] ?? 0);
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $status = sanitizeInput($_POST['status']);
        
        $stmt = $pdo->prepare("
            UPDATE categories 
            SET name = ?, description = ?, parent_id = ?, sort_order = ?, status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$name, $description, $parentId ?: null, $sortOrder, $status, $id]);
        
        header("Location: categories.php?success=1");
        exit;
    }
    
    if (isset($_POST['delete_category'])) {
        $id = (int)$_POST['category_id'];
        
        // Get or create "Others" category
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = 'Others' LIMIT 1");
        $stmt->execute();
        $othersCategory = $stmt->fetch();
        
        if (!$othersCategory) {
            // Create Others category if it doesn't exist
            $stmt = $pdo->prepare("
                INSERT INTO categories (name, slug, description, status, created_at) 
                VALUES ('Others', 'others', 'Products that don\'t fit in other categories', 'active', NOW())
            ");
            $stmt->execute();
            $othersCategoryId = $pdo->lastInsertId();
        } else {
            $othersCategoryId = $othersCategory['id'];
        }
        
        // Move all products from this category to Others
        $stmt = $pdo->prepare("UPDATE products SET category_id = ? WHERE category_id = ?");
        $stmt->execute([$othersCategoryId, $id]);
        
        // Delete the category
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        
        header("Location: categories.php?success=1");
        exit;
    }
}

// Get all categories
$categories = $pdo->query("
    SELECT c1.*, c2.name as parent_name
    FROM categories c1
    LEFT JOIN categories c2 ON c1.parent_id = c2.id
    ORDER BY c1.sort_order ASC, c1.name ASC
")->fetchAll();

// Get parent categories for dropdown
$parentCategories = $pdo->query("
    SELECT * FROM categories 
    WHERE parent_id IS NULL 
    ORDER BY sort_order ASC, name ASC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Categories Management - CarkCom Admin</title>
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
        
        /* Enhanced button styling for dark mode */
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
                    <h1 class="h2">Product Categories Management</h1>
                    <div class="btn-group" role="group">
                        <a href="products.php" class="btn btn-outline-secondary">
                            <i class="fas fa-box me-2"></i>Back to Products
                        </a>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                            <i class="fas fa-plus me-2"></i>Add Category
                        </button>
                    </div>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>Category operation completed successfully!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error']) && $_GET['error'] === 'products_exist'): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>Cannot delete category with existing products!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Categories Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($categories)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                                <h5>No categories found</h5>
                                <p class="text-muted">Start by adding your first category.</p>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                                    <i class="fas fa-plus me-2"></i>Add Category
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Slug</th>
                                            <th>Parent</th>
                                            <th>Sort Order</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $category): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($category['name']); ?></strong>
                                                    <?php if ($category['description']): ?>
                                                        <div class="text-muted small"><?php echo htmlspecialchars(substr($category['description'], 0, 50)) . '...'; ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="slug-badge" 
                                                          data-category-id="<?php echo $category['id']; ?>" 
                                                          data-slug="<?php echo htmlspecialchars($category['slug']); ?>"
                                                          onclick="openColorPicker(this)"
                                                          style="cursor: pointer; padding: 4px 8px; border-radius: 4px; display: inline-block;">
                                                        <?php echo ucfirst(htmlspecialchars($category['slug'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($category['parent_name']): ?>
                                                        <span class="badge bg-info"><?php echo htmlspecialchars($category['parent_name']); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">Root</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $category['sort_order']; ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $category['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                        <?php echo ucfirst($category['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo formatDate($category['created_at'], 'M j, Y'); ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-primary" 
                                                                onclick="editCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name']); ?>', '<?php echo htmlspecialchars($category['description'] ?? ''); ?>', <?php echo $category['parent_id'] ?: 'null'; ?>, <?php echo $category['sort_order']; ?>, '<?php echo $category['status']; ?>')">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-outline-danger" 
                                                                onclick="deleteCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name']); ?>')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="add_category" value="1">
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Category Name *</label>
                            <input type="text" name="name" id="name" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea name="description" id="description" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="parent_id" class="form-label">Parent Category</label>
                            <select name="parent_id" id="parent_id" class="form-select">
                                <option value="">None (Root Category)</option>
                                <?php foreach ($parentCategories as $parent): ?>
                                    <option value="<?php echo $parent['id']; ?>"><?php echo htmlspecialchars($parent['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="sort_order" class="form-label">Sort Order</label>
                                    <input type="number" name="sort_order" id="sort_order" class="form-control" value="0" min="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select name="status" id="status" class="form-select">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="update_category" value="1">
                        <input type="hidden" name="category_id" id="edit_category_id">
                        
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Category Name *</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_parent_id" class="form-label">Parent Category</label>
                            <select name="parent_id" id="edit_parent_id" class="form-select">
                                <option value="">None (Root Category)</option>
                                <?php foreach ($parentCategories as $parent): ?>
                                    <option value="<?php echo $parent['id']; ?>"><?php echo htmlspecialchars($parent['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_sort_order" class="form-label">Sort Order</label>
                                    <input type="number" name="sort_order" id="edit_sort_order" class="form-control" min="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_status" class="form-label">Status</label>
                                    <select name="status" id="edit_status" class="form-select">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Category</button>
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
                    <h5 class="modal-title">Delete Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="delete_category" value="1">
                        <input type="hidden" name="category_id" id="delete_category_id">
                        
                        <p>Are you sure you want to delete the category <strong id="delete_category_name"></strong>?</p>
                        <p class="text-info">All products in this category will be automatically moved to the "Others" category.</p>
                        <p class="text-warning">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Color Picker Modal -->
    <div class="modal fade" id="colorPickerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Change Slug Color</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="color_category_id">
                    <div class="mb-3">
                        <label class="form-label">Slug: <strong id="color_slug_text"></strong></label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Choose Background Color:</label>
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="button" class="btn btn-sm color-option" style="background-color: #007bff; color: white;" data-color="#007bff">Primary</button>
                            <button type="button" class="btn btn-sm color-option" style="background-color: #28a745; color: white;" data-color="#28a745">Success</button>
                            <button type="button" class="btn btn-sm color-option" style="background-color: #17a2b8; color: white;" data-color="#17a2b8">Info</button>
                            <button type="button" class="btn btn-sm color-option" style="background-color: #ffc107; color: black;" data-color="#ffc107">Warning</button>
                            <button type="button" class="btn btn-sm color-option" style="background-color: #6c757d; color: white;" data-color="#6c757d">Secondary</button>
                            <button type="button" class="btn btn-sm color-option" style="background-color: #dc3545; color: white;" data-color="#dc3545">Danger</button>
                            <button type="button" class="btn btn-sm color-option" style="background-color: #343a40; color: white;" data-color="#343a40">Dark</button>
                            <button type="button" class="btn btn-sm color-option" style="background-color: #e83e8c; color: white;" data-color="#e83e8c">Pink</button>
                            <button type="button" class="btn btn-sm color-option" style="background-color: #fd7e14; color: white;" data-color="#fd7e14">Orange</button>
                            <button type="button" class="btn btn-sm color-option" style="background-color: #20c997; color: white;" data-color="#20c997">Teal</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Custom Color:</label>
                        <input type="color" id="customColor" class="form-control form-control-color" value="#007bff">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Preview:</label>
                        <div id="colorPreview" style="padding: 8px 12px; border-radius: 4px; display: inline-block; background-color: #007bff; color: white;">
                            Sample Slug Text
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveSlugColor()">Save Color</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
    <script src="../assets/js/goto-top.js"></script>
    <script>
        let currentSlugElement = null;
        let selectedColor = '#007bff';

        function editCategory(id, name, description, parentId, sortOrder, status) {
            document.getElementById('edit_category_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_parent_id').value = parentId || '';
            document.getElementById('edit_sort_order').value = sortOrder;
            document.getElementById('edit_status').value = status;
            
            new bootstrap.Modal(document.getElementById('editCategoryModal')).show();
        }

        function deleteCategory(id, name) {
            document.getElementById('delete_category_id').value = id;
            document.getElementById('delete_category_name').textContent = name;
            
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }

        function openColorPicker(element) {
            currentSlugElement = element;
            const categoryId = element.getAttribute('data-category-id');
            const slug = element.getAttribute('data-slug');
            
            document.getElementById('color_category_id').value = categoryId;
            document.getElementById('color_slug_text').textContent = slug;
            
            // Get current background color
            const currentColor = window.getComputedStyle(element).backgroundColor;
            const hexColor = rgbToHex(currentColor);
            document.getElementById('customColor').value = hexColor;
            document.getElementById('colorPreview').style.backgroundColor = hexColor;
            selectedColor = hexColor;
            
            new bootstrap.Modal(document.getElementById('colorPickerModal')).show();
        }

        function rgbToHex(rgb) {
            if (rgb.startsWith('#')) return rgb;
            
            const result = rgb.match(/\d+/g);
            if (!result) return '#007bff';
            
            const r = parseInt(result[0]);
            const g = parseInt(result[1]);
            const b = parseInt(result[2]);
            
            return "#" + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
        }

        function saveSlugColor() {
            if (currentSlugElement) {
                currentSlugElement.style.backgroundColor = selectedColor;
                
                // Adjust text color for readability
                const rgb = hexToRgb(selectedColor);
                const brightness = (rgb.r * 299 + rgb.g * 587 + rgb.b * 114) / 1000;
                currentSlugElement.style.color = brightness > 128 ? '#000000' : '#ffffff';
                
                // Save to localStorage for persistence
                const categoryId = currentSlugElement.getAttribute('data-category-id');
                localStorage.setItem('slug_color_' + categoryId, selectedColor);
            }
            
            bootstrap.Modal.getInstance(document.getElementById('colorPickerModal')).hide();
        }

        function hexToRgb(hex) {
            const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
            return result ? {
                r: parseInt(result[1], 16),
                g: parseInt(result[2], 16),
                b: parseInt(result[3], 16)
            } : null;
        }

        // Color option click handlers
        document.addEventListener('DOMContentLoaded', function() {
            // Color preset buttons
            document.querySelectorAll('.color-option').forEach(button => {
                button.addEventListener('click', function() {
                    selectedColor = this.getAttribute('data-color');
                    document.getElementById('customColor').value = selectedColor;
                    document.getElementById('colorPreview').style.backgroundColor = selectedColor;
                });
            });

            // Custom color input
            document.getElementById('customColor').addEventListener('input', function() {
                selectedColor = this.value;
                document.getElementById('colorPreview').style.backgroundColor = selectedColor;
            });

            // Load saved colors
            document.querySelectorAll('.slug-badge').forEach(element => {
                const categoryId = element.getAttribute('data-category-id');
                const savedColor = localStorage.getItem('slug_color_' + categoryId);
                if (savedColor) {
                    element.style.backgroundColor = savedColor;
                    const rgb = hexToRgb(savedColor);
                    const brightness = (rgb.r * 299 + rgb.g * 587 + rgb.b * 114) / 1000;
                    element.style.color = brightness > 128 ? '#000000' : '#ffffff';
                }
            });
        });
    </script>
</body>
</html>
