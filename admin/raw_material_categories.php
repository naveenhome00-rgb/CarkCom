<?php
/**
 * Admin Raw Material Categories Management
 */

require_once '../config/config.php';

if (!isAdmin()) {
    header('Location: ../index.php?page=login');
    exit;
}

// Check if raw_material_categories table exists, if not create it
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'raw_material_categories'");
    $tableExists = $stmt->rowCount() > 0;
    
    if (!$tableExists) {
        // Create raw_material_categories table
        $createTableSQL = "
        CREATE TABLE raw_material_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            slug VARCHAR(255) UNIQUE NOT NULL,
            description TEXT,
            status ENUM('active', 'inactive') DEFAULT 'active',
            sort_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        $pdo->exec($createTableSQL);
    } else {
        // Check and add missing columns to existing table
        $requiredColumns = [
            'status' => "ENUM('active', 'inactive') DEFAULT 'active'",
            'sort_order' => 'INT DEFAULT 0'
        ];
        
        foreach ($requiredColumns as $columnName => $columnDefinition) {
            $stmt = $pdo->query("SHOW COLUMNS FROM raw_material_categories LIKE '$columnName'");
            if ($stmt->rowCount() == 0) {
                try {
                    $pdo->exec("ALTER TABLE raw_material_categories ADD COLUMN $columnName $columnDefinition");
                } catch (PDOException $e) {
                    error_log("Failed to add column $columnName: " . $e->getMessage());
                }
            }
        }
    }
} catch (PDOException $e) {
    error_log("Database setup error: " . $e->getMessage());
}

// Handle category operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $name = sanitizeInput($_POST['name']);
        $slug = generateSlug($name);
        $description = sanitizeInput($_POST['description'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        
        // Check if slug exists
        $stmt = $pdo->prepare("SELECT id FROM raw_material_categories WHERE slug = ?");
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $slug .= '-' . time();
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO raw_material_categories (name, slug, description, sort_order) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$name, $slug, $description, $sortOrder]);
        
        header("Location: raw_material_categories.php?success=1");
        exit;
    }
    
    if (isset($_POST['update_category'])) {
        $id = (int)$_POST['category_id'];
        $name = sanitizeInput($_POST['name']);
        $description = sanitizeInput($_POST['description'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $status = sanitizeInput($_POST['status']);
        
        $stmt = $pdo->prepare("
            UPDATE raw_material_categories 
            SET name = ?, description = ?, sort_order = ?, status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$name, $description, $sortOrder, $status, $id]);
        
        header("Location: raw_material_categories.php?success=1");
        exit;
    }
    
    if (isset($_POST['delete_category'])) {
        $id = (int)$_POST['category_id'];
        
        // Get or create "Others" category
        $stmt = $pdo->prepare("SELECT id FROM raw_material_categories WHERE name = 'Others' LIMIT 1");
        $stmt->execute();
        $othersCategory = $stmt->fetch();
        
        if (!$othersCategory) {
            // Create Others category if it doesn't exist
            $stmt = $pdo->prepare("
                INSERT INTO raw_material_categories (name, slug, description, status, created_at) 
                VALUES ('Others', 'others', 'Raw materials that don\'t fit in other categories', 'active', NOW())
            ");
            $stmt->execute();
            $othersCategoryId = $pdo->lastInsertId();
        } else {
            $othersCategoryId = $othersCategory['id'];
        }
        
        // Move all raw materials from this category to Others
        $stmt = $pdo->prepare("UPDATE raw_materials SET category_id = ? WHERE category_id = ?");
        $stmt->execute([$othersCategoryId, $id]);
        
        // Delete the category
        $stmt = $pdo->prepare("DELETE FROM raw_material_categories WHERE id = ?");
        $stmt->execute([$id]);
        
        header("Location: raw_material_categories.php?success=1");
        exit;
    }
}

// Get all categories
$categories = $pdo->query("
    SELECT * FROM raw_material_categories
    ORDER BY sort_order ASC, name ASC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Categories Management - CarkCom Admin</title>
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
        
        .fa-rupee-sign:before, .fa-rupee:before {
            content: "₹";
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        .category-actions {
            white-space: nowrap;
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
                    <h1 class="h2">Inventory Categories Management</h1>
                    <div class="btn-group" role="group">
                        <a href="raw_inventory.php" class="btn btn-outline-secondary">
                            <i class="fas fa-warehouse me-2"></i>Back to Inventory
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

                <!-- Categories Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($categories)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-tags fa-4x text-muted mb-3"></i>
                                <h5 class="text-muted">No categories found</h5>
                                <p class="text-muted">Start by adding your first raw material category.</p>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                                    <i class="fas fa-plus me-2"></i>Add Your First Category
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Slug</th>
                                            <th>Description</th>
                                            <th>Status</th>
                                            <th>Sort Order</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $category): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($category['name']); ?></strong>
                                                </td>
                                                <td>
                                                    <code><?php echo htmlspecialchars($category['slug']); ?></code>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $description = $category['description'] ?? '';
                                                    if (strlen($description) > 100) {
                                                        echo htmlspecialchars(substr($description, 0, 100)) . '...';
                                                    } else {
                                                        echo htmlspecialchars($description);
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php if ($category['status'] === 'active'): ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php echo $category['sort_order']; ?>
                                                </td>
                                                <td>
                                                    <?php echo date('M j, Y', strtotime($category['created_at'])); ?>
                                                </td>
                                                <td class="category-actions">
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-primary" onclick="editCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name']); ?>', '<?php echo htmlspecialchars($category['slug']); ?>', '<?php echo htmlspecialchars($category['description'] ?? ''); ?>', <?php echo $category['sort_order']; ?>, '<?php echo $category['status']; ?>')">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-outline-danger" onclick="deleteCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name']); ?>')">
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
                    <h5 class="modal-title">Add Raw Material Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="add_category" value="1">
                        
                        <div class="mb-3">
                            <label for="categoryName" class="form-label">Category Name *</label>
                            <input type="text" name="name" id="categoryName" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="categorySlug" class="form-label">Slug</label>
                            <input type="text" name="slug" id="categorySlug" class="form-control" readonly>
                            <small class="form-text text-muted">URL-friendly version of the name (auto-generated)</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="categoryDescription" class="form-label">Description</label>
                            <textarea name="description" id="categoryDescription" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="categorySortOrder" class="form-label">Sort Order</label>
                            <input type="number" name="sort_order" id="categorySortOrder" class="form-control" value="0" min="0">
                            <small class="form-text text-muted">Lower numbers appear first</small>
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
                    <h5 class="modal-title">Edit Raw Material Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="update_category" value="1">
                        <input type="hidden" name="category_id" id="editCategoryId">
                        
                        <div class="mb-3">
                            <label for="editCategoryName" class="form-label">Category Name *</label>
                            <input type="text" name="name" id="editCategoryName" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="editCategorySlug" class="form-label">Slug</label>
                            <input type="text" name="slug" id="editCategorySlug" class="form-control" readonly>
                            <small class="form-text text-muted">URL-friendly version of the name</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="editCategoryDescription" class="form-label">Description</label>
                            <textarea name="description" id="editCategoryDescription" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="editCategorySortOrder" class="form-label">Sort Order</label>
                            <input type="number" name="sort_order" id="editCategorySortOrder" class="form-control" min="0">
                            <small class="form-text text-muted">Lower numbers appear first</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="editCategoryStatus" class="form-label">Status</label>
                            <select name="status" id="editCategoryStatus" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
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

    <!-- Delete Category Modal -->
    <div class="modal fade" id="deleteCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Raw Material Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="delete_category" value="1">
                        <input type="hidden" name="category_id" id="deleteCategoryId">
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Warning:</strong> This action cannot be undone!
                        </div>
                        
                        <p>Are you sure you want to delete the category "<strong id="deleteCategoryName"></strong>"?</p>
                        
                        <p class="text-muted">All raw materials in this category will be moved to the "Others" category.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
    <script>
        // Auto-generate slug from name
        document.getElementById('categoryName').addEventListener('input', function() {
            const name = this.value;
            const slug = name.toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
            document.getElementById('categorySlug').value = slug;
        });
        
        document.getElementById('editCategoryName').addEventListener('input', function() {
            const name = this.value;
            const slug = name.toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
            document.getElementById('editCategorySlug').value = slug;
        });
        
        // Edit category function
        function editCategory(id, name, slug, description, sortOrder, status) {
            document.getElementById('editCategoryId').value = id;
            document.getElementById('editCategoryName').value = name;
            document.getElementById('editCategorySlug').value = slug;
            document.getElementById('editCategoryDescription').value = description;
            document.getElementById('editCategorySortOrder').value = sortOrder;
            document.getElementById('editCategoryStatus').value = status;
            
            new bootstrap.Modal(document.getElementById('editCategoryModal')).show();
        }
        
        // Delete category function
        function deleteCategory(id, name) {
            document.getElementById('deleteCategoryId').value = id;
            document.getElementById('deleteCategoryName').textContent = name;
            
            new bootstrap.Modal(document.getElementById('deleteCategoryModal')).show();
        }
    </script>
</body>
</html>
