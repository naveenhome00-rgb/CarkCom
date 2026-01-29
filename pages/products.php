<?php
$pageTitle = "Products";
require_once 'config/config.php';

// Get filter parameters
$category = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search = sanitizeInput($_GET['search'] ?? '');
$featured = isset($_GET['featured']) ? 1 : null;
$sort = sanitizeInput($_GET['sort'] ?? 'name');
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$where = ["p.status = 'active'"];
$params = [];

if ($category) {
    // Special handling for "Others" category (ID 6)
    if ($category == 6) {
        // Only show products that are truly uncategorized
        $where[] = "(p.category_id IS NULL OR p.category_id = 0 OR p.category_id = '' OR p.category_id NOT IN (SELECT id FROM categories WHERE name != 'Others'))";
    } else {
        $where[] = "p.category_id = ?";
        $params[] = $category;
    }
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

$whereClause = "WHERE " . implode(" AND ", $where);

// Sorting
$orderBy = "ORDER BY ";
switch ($sort) {
    case 'price_low':
        $orderBy .= "p.price ASC";
        break;
    case 'price_high':
        $orderBy .= "p.price DESC";
        break;
    case 'name':
        $orderBy .= "p.name ASC";
        break;
    case 'newest':
        $orderBy .= "p.created_at DESC";
        break;
    case 'popular':
        $orderBy .= "p.views DESC";
        break;
    default:
        $orderBy .= "p.name ASC";
}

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
    $orderBy 
    LIMIT $limit OFFSET $offset
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get total count for pagination
$countQuery = "
    SELECT COUNT(*) as total 
    FROM products p 
    $whereClause
";

$stmt = $pdo->prepare($countQuery);
$stmt->execute($params);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $limit);

// Get categories for filter
$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
    WHERE c.status = 'active'
    GROUP BY c.id, c.name
    ORDER BY c.sort_order ASC, c.name ASC
")->fetchAll();

// Ensure Others category exists and add it if not present
$othersExists = false;
foreach ($categories as $cat) {
    if ($cat['name'] === 'Others') {
        $othersExists = true;
        break;
    }
}

if (!$othersExists) {
    // Create Others category if it doesn't exist
    $stmt = $pdo->prepare("
        INSERT INTO categories (name, slug, description, status, created_at) 
        VALUES ('Others', 'others', 'Products that don\'t fit in other categories', 'active', NOW())
    ");
    $stmt->execute();
    
    // Get the Others category
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE name = 'Others' LIMIT 1");
    $stmt->execute();
    $othersCategory = $stmt->fetch();
    
    // Count products in Others category (only truly uncategorized products)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count
        FROM products p
        WHERE p.status = 'active' 
        AND (p.category_id IS NULL OR p.category_id = 0 OR p.category_id = '' OR p.category_id NOT IN (SELECT id FROM categories WHERE name != 'Others'))
    ");
    $stmt->execute();
    $othersCount = $stmt->fetch()['count'];
    
    // Add Others category to the list
    $categories[] = [
        'id' => $othersCategory['id'],
        'name' => 'Others',
        'product_count' => $othersCount,
        'sort_order' => 999 // Put Others at the end
    ];
    
    // Sort categories by sort_order first, then name
    usort($categories, function($a, $b) {
        if ($a['sort_order'] == $b['sort_order']) {
            return strcmp($a['name'], $b['name']);
        }
        return $a['sort_order'] - $b['sort_order'];
    });
}
?>

<div class="container py-4">
    <style>
        .clickable-card {
            cursor: pointer;
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }
        
        .clickable-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .clickable-card:active {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        /* Make the entire card clickable except buttons */
        .clickable-card .card-body {
            cursor: pointer;
        }
        
        .clickable-card .card-img-top {
            cursor: pointer;
        }
        
        /* Dark mode styles for clickable cards */
        [data-theme="dark"] .clickable-card {
            background-color: #1e293b;
            border-color: #334155;
        }
        
        [data-theme="dark"] .clickable-card:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4);
            background-color: #334155;
        }
        
        [data-theme="dark"] .clickable-card:active {
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }
        
        /* Ensure Add to Cart button remains clickable and doesn't trigger card click */
        .clickable-card .btn {
            cursor: pointer;
            z-index: 10;
            position: relative;
        }
    </style>
    
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-6">
            <h2>Products</h2>
            <p class="text-muted">
                <?php 
                if ($search) echo "Search results for: '$search'";
                elseif ($category) {
                    if ($category == 6) {
                        echo "Category: Others";
                    } else {
                        $cat = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
                        $cat->execute([$category]);
                        echo "Category: " . $cat->fetch()['name'];
                    }
                }
                elseif ($featured) echo "Featured Products";
                else echo "All Products";
                ?>
            </p>
        </div>
        <div class="col-md-6">
            <form method="GET" class="d-flex">
                <input type="text" name="search" class="form-control me-2" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>
    </div>

    <div class="row">
        <!-- Filters Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Filters</h6>
                </div>
                <div class="card-body">
                    <!-- Categories -->
                    <div class="mb-4">
                        <h6>Categories</h6>
                        <div class="list-group list-group-flush">
                            <a href="index.php?page=products" class="list-group-item list-group-item-action <?php echo !$category ? 'active' : ''; ?>">
                                All Categories
                            </a>
                            <?php foreach ($categories as $cat): ?>
                                <?php if ($cat['name'] === 'Others'): ?>
                                    <a href="index.php?page=products&category=6" 
                                       class="list-group-item list-group-item-action <?php echo $category == 6 ? 'active' : ''; ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </a>
                                <?php else: ?>
                                    <a href="index.php?page=products&category=<?php echo $cat['id']; ?>" 
                                       class="list-group-item list-group-item-action <?php echo $category == $cat['id'] ? 'active' : ''; ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Featured Filter -->
                    <div class="mb-4">
                        <h6>Special</h6>
                        <div class="list-group list-group-flush">
                            <a href="index.php?page=products&featured=1" 
                               class="list-group-item list-group-item-action <?php echo $featured ? 'active' : ''; ?>">
                                <i class="fas fa-star me-2"></i>Featured Products
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Grid -->
        <div class="col-lg-9">
            <!-- Sort Bar -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <span class="text-muted">Showing <?php echo count($products); ?> of <?php echo $total; ?> products</span>
                </div>
                <div>
                    <form method="GET" class="d-flex align-items-center">
                        <?php if ($category): ?>
                            <input type="hidden" name="category" value="<?php echo $category; ?>">
                        <?php endif; ?>
                        <?php if ($search): ?>
                            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <?php endif; ?>
                        <?php if ($featured): ?>
                            <input type="hidden" name="featured" value="1">
                        <?php endif; ?>
                        <label class="me-2">Sort by:</label>
                        <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name</option>
                            <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                        </select>
                    </form>
                </div>
            </div>

            <!-- Products -->
            <?php if (empty($products)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                    <h4>No products found</h4>
                    <p class="text-muted">Try adjusting your filters or search terms</p>
                    <a href="index.php?page=products" class="btn btn-primary">Clear Filters</a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($products as $product): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card product-card h-100 clickable-card" onclick="window.location.href='index.php?page=product&id=<?php echo $product['id']; ?>'">
                                <div class="position-relative">
                                    <?php
                                    $images = json_decode($product['images'] ?: '[]', true);
                                    if (!empty($images) && is_array($images) && isset($images[0]) && !empty($images[0])) {
                                        // Try different path combinations
                                        $imagePath = $images[0];
                                        
                                        // Check if path already includes uploads/
                                        if (strpos($imagePath, 'uploads/') === 0) {
                                            $image = $imagePath; // Direct path from root
                                        } else {
                                            $image = 'uploads/products/' . $imagePath; // Add uploads prefix
                                        }
                                        
                                        // Final check - if file doesn't exist, use placeholder
                                        if (!file_exists($image)) {
                                            $image = 'https://via.placeholder.com/300x200?text=No+Image';
                                        }
                                    } else {
                                        $image = 'https://via.placeholder.com/300x200?text=No+Image';
                                    }
                                    ?>
                                    <img src="<?php echo htmlspecialchars($image); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 200px; object-fit: cover;">
                                    <?php if ($product['featured']): ?>
                                        <span class="badge bg-warning position-absolute top-0 start-0 m-2">
                                            <i class="fas fa-star"></i> Featured
                                        </span>
                                    <?php endif; ?>
                                    
                                    <!-- Color Variant Indicator -->
                                    <?php 
                                    $hasColorVariants = isset($product['color_type']) && $product['color_type'] === 'multicolor';
                                    if ($hasColorVariants): 
                                    ?>
                                        <span class="badge bg-info position-absolute top-0 end-0 m-2">
                                            <i class="fas fa-palette"></i> Colors
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body">
                                    <h6 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h6>
                                    <p class="card-text text-muted small">
                                        <?php echo htmlspecialchars(substr($product['short_description'] ?: $product['description'], 0, 80)) . '...'; ?>
                                    </p>
                                    <div class="mb-2">
                                        <small class="text-muted">SKU: <?php echo htmlspecialchars($product['sku']); ?></small>
                                    </div>
                                    <div class="mb-2">
                                        <small class="text-muted">Category: 
                                            <?php 
                                            if ($product['category_name'] === 'Others' || !$product['category_name']):
                                                echo '<span class="badge bg-warning">Others</span>';
                                            else:
                                                echo '<span class="badge bg-info">' . htmlspecialchars($product['category_name']) . '</span>';
                                            endif;
                                            ?>
                                        </small>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <?php if ($product['sale_price']): ?>
                                                <span class="text-danger fw-bold"><?php echo formatPrice($product['sale_price']); ?></span>
                                                <span class="text-muted text-decoration-line-through small"><?php echo formatPrice($product['price']); ?></span>
                                            <?php else: ?>
                                                <span class="fw-bold"><?php echo formatPrice($product['price']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="badge bg-<?php echo $product['stock_quantity'] > 0 ? 'success' : 'danger'; ?>">
                                            <?php echo $product['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent">
                                    <button class="btn btn-primary btn-sm w-100" onclick="event.stopPropagation(); addToCart(<?php echo $product['id']; ?>)" <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Product pagination">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=products<?php echo $category ? "&category=$category" : ''; ?><?php echo $search ? "&search=" . urlencode($search) : ''; ?><?php echo $featured ? "&featured=1" : ''; ?><?php echo $sort !== 'name' ? "&sort=$sort" : ''; ?>&p=<?php echo $page - 1; ?>">Previous</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if ($i == $page || $i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=products<?php echo $category ? "&category=$category" : ''; ?><?php echo $search ? "&search=" . urlencode($search) : ''; ?><?php echo $featured ? "&featured=1" : ''; ?><?php echo $sort !== 'name' ? "&sort=$sort" : ''; ?>&p=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">...</span>
                                    </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=products<?php echo $category ? "&category=$category" : ''; ?><?php echo $search ? "&search=" . urlencode($search) : ''; ?><?php echo $featured ? "&featured=1" : ''; ?><?php echo $sort !== 'name' ? "&sort=$sort" : ''; ?>&p=<?php echo $page + 1; ?>">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Go to Top Button -->
<script src="../assets/js/goto-top.js"></script>

<script>
function addToCart(productId) {
    // Create form data
    const formData = new FormData();
    formData.append('action', 'add_to_cart');
    formData.append('product_id', productId);
    formData.append('quantity', 1);
    formData.append('variant_id', 0);
    
    // Send request to cart page
    fetch('index.php?page=cart', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update cart count in header if exists
            updateCartCount();
            // Redirect to cart page without showing popup
            window.location.href = 'index.php?page=cart';
        } else {
            console.error('Failed to add to cart');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        // Fallback: redirect to cart page
        window.location.href = 'index.php?page=cart';
    });
}

function updateCartCount() {
    // This function would update the cart count in the header
    // Implementation depends on how cart count is displayed
    const cartCountElement = document.querySelector('.cart-count');
    if (cartCountElement) {
        // Fetch current cart count from server or session
        fetch('index.php?page=cart&action=get_count')
            .then(response => response.json())
            .then(data => {
                cartCountElement.textContent = data.count || 0;
            })
            .catch(error => console.error('Error updating cart count:', error));
    }
}
</script>
