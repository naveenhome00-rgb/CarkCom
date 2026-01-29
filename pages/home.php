<?php
$pageTitle = "Home";
require_once 'config/config.php';

// Get featured products
$featuredProducts = $pdo->query("
    SELECT * FROM products 
    WHERE status = 'active' AND featured = 1 
    ORDER BY created_at DESC 
    LIMIT 8
")->fetchAll();

// Get latest products
$latestProducts = $pdo->query("
    SELECT * FROM products 
    WHERE status = 'active' 
    ORDER BY created_at DESC 
    LIMIT 8
")->fetchAll();

// Get categories
$categories = $pdo->query("
    SELECT * FROM categories 
    WHERE status = 'active' AND parent_id IS NULL 
    ORDER BY sort_order ASC 
    LIMIT 6
")->fetchAll();
?>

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
</style>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">Welcome to CarkCom</h1>
                <p class="lead mb-4">Discover amazing products at unbeatable prices. Your trusted online shopping destination.</p>
                <div class="d-flex gap-3">
                    <a href="index.php?page=products" class="btn btn-light btn-lg">Shop Now</a>
                    <a href="index.php?page=categories" class="btn btn-outline-light btn-lg">Browse Categories</a>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <i class="fas fa-shopping-bag" style="font-size: 12rem; opacity: 0.3;"></i>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5">
    <div class="container">
        <div class="row text-center">
            <div class="col-md-4 mb-4">
                <div class="card feature-card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <i class="fas fa-shipping-fast fa-3x text-primary mb-3"></i>
                        <h5>Free Shipping</h5>
                        <p class="text-muted">Free shipping on orders over $50</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card feature-card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <i class="fas fa-shield-alt fa-3x text-success mb-3"></i>
                        <h5>Secure Payment</h5>
                        <p class="text-muted">100% secure payment process</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card feature-card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <i class="fas fa-undo fa-3x text-warning mb-3"></i>
                        <h5>Easy Returns</h5>
                        <p class="text-muted">30-day return policy</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-4">Shop by Category</h2>
        <div class="row">
            <?php if (empty($categories)): ?>
                <div class="col-12 text-center">
                    <p class="text-muted">No categories available yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($categories as $category): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-folder fa-3x text-primary mb-3"></i>
                                <h5><?php echo htmlspecialchars($category['name']); ?></h5>
                                <p class="text-muted"><?php echo htmlspecialchars($category['description'] ?: 'Explore our ' . $category['name'] . ' collection'); ?></p>
                                <a href="index.php?page=products&category=<?php echo $category['id']; ?>" class="btn btn-outline-primary">Shop Now</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Featured Products</h2>
            <a href="index.php?page=products&featured=1" class="btn btn-outline-primary">View All</a>
        </div>
        <div class="row">
            <?php if (empty($featuredProducts)): ?>
                <div class="col-12 text-center">
                    <p class="text-muted">No featured products available yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($featuredProducts as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="card product-card h-100 clickable-card" onclick="window.location.href='index.php?page=product&id=<?php echo $product['id']; ?>'">
                            <?php
                            $images = json_decode($product['images'] ?: '[]', true);
                            if (!empty($images) && is_array($images) && isset($images[0]) && !empty($images[0])) {
                                $imagePath = $images[0];
                                if (strpos($imagePath, 'uploads/') === 0) {
                                    $image = $imagePath;
                                } else {
                                    $image = 'uploads/products/' . $imagePath;
                                }
                                if (!file_exists($image)) {
                                    $image = 'https://via.placeholder.com/300x200?text=No+Image';
                                }
                            } else {
                                $image = 'https://via.placeholder.com/300x200?text=No+Image';
                            }
                            ?>
                            <img src="<?php echo htmlspecialchars($image); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 200px; object-fit: cover;">
                            <div class="card-body">
                                <h6 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h6>
                                <p class="card-text text-muted small"><?php echo htmlspecialchars(substr($product['short_description'] ?: $product['description'], 0, 50)) . '...'; ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <?php if ($product['sale_price']): ?>
                                            <span class="text-danger fw-bold"><?php echo formatPrice($product['sale_price']); ?></span>
                                            <span class="text-muted text-decoration-line-through small"><?php echo formatPrice($product['price']); ?></span>
                                        <?php else: ?>
                                            <span class="fw-bold"><?php echo formatPrice($product['price']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <button class="btn btn-sm btn-primary" onclick="event.stopPropagation(); addToCart(<?php echo $product['id']; ?>)">
                                        <i class="fas fa-cart-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Latest Products Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Latest Products</h2>
            <a href="index.php?page=products" class="btn btn-outline-primary">View All</a>
        </div>
        <div class="row">
            <?php if (empty($latestProducts)): ?>
                <div class="col-12 text-center">
                    <p class="text-muted">No products available yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($latestProducts as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="card product-card h-100 clickable-card" onclick="window.location.href='index.php?page=product&id=<?php echo $product['id']; ?>'">
                            <?php
                            $images = json_decode($product['images'] ?: '[]', true);
                            if (!empty($images) && is_array($images) && isset($images[0]) && !empty($images[0])) {
                                $imagePath = $images[0];
                                if (strpos($imagePath, 'uploads/') === 0) {
                                    $image = $imagePath;
                                } else {
                                    $image = 'uploads/products/' . $imagePath;
                                }
                                if (!file_exists($image)) {
                                    $image = 'https://via.placeholder.com/300x200?text=No+Image';
                                }
                            } else {
                                $image = 'https://via.placeholder.com/300x200?text=No+Image';
                            }
                            ?>
                            <img src="<?php echo htmlspecialchars($image); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 200px; object-fit: cover;">
                            <div class="card-body">
                                <h6 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h6>
                                <p class="card-text text-muted small"><?php echo htmlspecialchars(substr($product['short_description'] ?: $product['description'], 0, 50)) . '...'; ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <?php if ($product['sale_price']): ?>
                                            <span class="text-danger fw-bold"><?php echo formatPrice($product['sale_price']); ?></span>
                                            <span class="text-muted text-decoration-line-through small"><?php echo formatPrice($product['price']); ?></span>
                                        <?php else: ?>
                                            <span class="fw-bold"><?php echo formatPrice($product['price']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <button class="btn btn-sm btn-primary" onclick="event.stopPropagation(); addToCart(<?php echo $product['id']; ?>)">
                                        <i class="fas fa-cart-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Newsletter Section -->
<section class="py-5 bg-primary text-white">
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                <h3>Subscribe to Our Newsletter</h3>
                <p>Get the latest updates on new products and exclusive offers.</p>
            </div>
            <div class="col-lg-6">
                <form class="d-flex">
                    <input type="email" class="form-control me-2" placeholder="Enter your email" required>
                    <button type="submit" class="btn btn-light">Subscribe</button>
                </form>
            </div>
        </div>
    </div>
</section>
