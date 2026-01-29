<?php
$pageTitle = "Product Details";
require_once 'config/config.php';

// Get product ID
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$productId) {
    header('Location: index.php?page=products');
    exit;
}

// Get product details
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ? AND p.status = 'active'
");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: index.php?page=products');
    exit;
}

// Increase view count
$stmt = $pdo->prepare("UPDATE products SET views = views + 1 WHERE id = ?");
$stmt->execute([$productId]);

// Get related products
$stmt = $pdo->prepare("
    SELECT * FROM products 
    WHERE category_id = ? AND id != ? AND status = 'active'
    ORDER BY RAND() 
    LIMIT 4
");
$stmt->execute([$product['category_id'], $productId]);
$relatedProducts = $stmt->fetchAll();

// Get product reviews
$stmt = $pdo->prepare("
    SELECT r.*, u.username 
    FROM reviews r 
    LEFT JOIN users u ON r.user_id = u.id 
    WHERE r.product_id = ? AND r.status = 'approved'
    ORDER BY r.created_at DESC
");
$stmt->execute([$productId]);
$reviews = $stmt->fetchAll();

// Calculate average rating
$averageRating = 0;
if (!empty($reviews)) {
    $totalRating = array_sum(array_column($reviews, 'rating'));
    $averageRating = $totalRating / count($reviews);
}

// Get product images
$productImages = json_decode($product['images'] ?: '[]', true);
if (!is_array($productImages)) {
    $productImages = [];
}

// Extract variant data from description
$colorVariants = [];
$variantData = null;

// Parse variant data from description
if ($product['description']) {
    // Look for variant data in the description
    if (preg_match('/<!-- VARIANTS -->(.*?)<!-- END VARIANTS -->/s', $product['description'], $matches)) {
        $variantJson = trim($matches[1]);
        $variantData = json_decode($variantJson, true);
        if (is_array($variantData)) {
            $colorVariants = $variantData;
        }
    }
}

// If no variants found, create default variant
if (empty($colorVariants)) {
    $colorVariants = [
        [
            'color_name' => 'Default',
            'color_code' => '#000000',
            'sku' => $product['sku'],
            'price' => $product['price'],
            'sale_price' => $product['sale_price'],
            'stock' => $product['stock_quantity'],
            'images' => $productImages,
            'is_default' => true
        ]
    ];
}

// Clean description (remove variant data)
$cleanDescription = $product['description'];
if (preg_match('/<!-- VARIANTS -->.*?<!-- END VARIANTS -->/s', $cleanDescription, $matches)) {
    $cleanDescription = str_replace($matches[0], '', $cleanDescription);
}
$cleanDescription = trim($cleanDescription);

// Get default variant
$defaultVariant = null;
foreach ($colorVariants as $index => $variant) {
    if (isset($variant['is_default']) && $variant['is_default']) {
        $defaultVariant = $variant;
        $defaultVariant['id'] = $index;
        break;
    }
}

// If no default variant, use first one
if (!$defaultVariant && !empty($colorVariants)) {
    $defaultVariant = $colorVariants[0];
    $defaultVariant['id'] = 0;
}

$selectedVariant = $defaultVariant;
?>

<!-- Product Detail Section -->
<section class="py-5">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="index.php?page=products">Products</a></li>
                <?php if ($product['category_name']): ?>
                    <li class="breadcrumb-item"><a href="index.php?page=products&category=<?php echo $product['category_id']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a></li>
                <?php endif; ?>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['name']); ?></li>
            </ol>
        </nav>

        <div class="row">
            <!-- Product Images -->
            <div class="col-lg-6 mb-4">
                <div class="product-images">
                    <div id="mainImage" class="mb-3">
                        <?php if (!empty($selectedVariant['images']) && is_array($selectedVariant['images'])): ?>
                            <img src="<?php echo htmlspecialchars($selectedVariant['images'][0]); ?>" 
                                 class="img-fluid rounded" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 id="mainProductImage">
                        <?php else: ?>
                            <img src="https://via.placeholder.com/600x400?text=No+Image" 
                                 class="img-fluid rounded" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($selectedVariant['images']) && is_array($selectedVariant['images']) && count($selectedVariant['images']) > 1): ?>
                        <div class="row" id="thumbnailContainer">
                            <?php foreach ($selectedVariant['images'] as $index => $image): ?>
                                <div class="col-3 mb-2">
                                    <img src="<?php echo htmlspecialchars($image); ?>" 
                                         class="img-thumbnail thumbnail" 
                                         alt="Thumbnail <?php echo $index + 1; ?>"
                                         onclick="changeMainImage('<?php echo htmlspecialchars($image); ?>')"
                                         style="cursor: pointer; width: 100%; height: 80px; object-fit: cover;">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Product Info -->
            <div class="col-lg-6 mb-4">
                <div class="product-info">
                    <h1 class="mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
                    
                    <?php if ($product['brand']): ?>
                        <p class="text-muted mb-2">Brand: <strong><?php echo htmlspecialchars($product['brand']); ?></strong></p>
                    <?php endif; ?>
                    
                    <p class="text-muted mb-2">SKU: <strong id="selectedSku"><?php echo htmlspecialchars($selectedVariant['sku']); ?></strong></p>
                    
                    <!-- Color Variants Section -->
                    <?php if (count($colorVariants) > 1): ?>
                        <div class="mb-3">
                            <h5>Color: <span id="selectedColorName"><?php echo htmlspecialchars($selectedVariant['color_name']); ?></span></h5>
                            <div class="d-flex gap-2 mb-3 flex-wrap">
                                <?php foreach ($colorVariants as $index => $variant): ?>
                                    <button type="button" 
                                            class="color-variant-btn <?php echo ($selectedVariant['id'] == $index) ? 'active' : ''; ?>"
                                            onclick="selectVariant(<?php echo $index; ?>)"
                                            data-variant-id="<?php echo $index; ?>"
                                            data-color-name="<?php echo htmlspecialchars($variant['color_name']); ?>"
                                            data-color-code="<?php echo htmlspecialchars($variant['color_code']); ?>"
                                            data-sku="<?php echo htmlspecialchars($variant['sku']); ?>"
                                            data-price="<?php echo $variant['price']; ?>"
                                            data-sale-price="<?php echo $variant['sale_price']; ?>"
                                            data-stock="<?php echo $variant['stock']; ?>"
                                            data-images='<?php echo json_encode($variant['images'] ?? []); ?>'
                                            title="<?php echo htmlspecialchars($variant['color_name']); ?>">
                                        <span class="color-swatch" style="background-color: <?php echo htmlspecialchars($variant['color_code']); ?>;"></span>
                                        <small><?php echo htmlspecialchars($variant['color_name']); ?></small>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <div id="variantPrice">
                            <?php if (!empty($selectedVariant['sale_price']) && $selectedVariant['sale_price'] > 0): ?>
                                <span class="h3 text-danger fw-bold"><?php echo formatPrice($selectedVariant['sale_price']); ?></span>
                                <span class="text-muted text-decoration-line-through ms-2"><?php echo formatPrice($selectedVariant['price']); ?></span>
                                <span class="badge bg-success ms-2">Sale</span>
                            <?php else: ?>
                                <span class="h3 fw-bold"><?php echo formatPrice($selectedVariant['price']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <span id="stockBadge" class="badge bg-<?php echo ($selectedVariant['stock'] ?? 0) > 0 ? 'success' : 'danger'; ?> fs-6">
                            <?php echo ($selectedVariant['stock'] ?? 0) > 0 ? 'In Stock (' . $selectedVariant['stock'] . ' available)' : 'Out of Stock'; ?>
                        </span>
                    </div>

                    <div class="mb-4">
                        <h5>Description</h5>
                        <p><?php echo nl2br(htmlspecialchars($cleanDescription ?: $product['short_description'])); ?></p>
                    </div>

                    <?php if ($product['weight'] || $product['dimensions']): ?>
                        <div class="mb-4">
                            <h5>Product Details</h5>
                            <ul class="list-unstyled">
                                <?php if ($product['weight']): ?>
                                    <li><strong>Weight:</strong> <?php echo $product['weight']; ?> kg</li>
                                <?php endif; ?>
                                <?php if ($product['dimensions']): ?>
                                    <li><strong>Dimensions:</strong> <?php echo htmlspecialchars($product['dimensions']); ?></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if ($product['tags']): ?>
                        <div class="mb-4">
                            <h5>Tags</h5>
                            <?php
                            $tags = explode(',', $product['tags']);
                            foreach ($tags as $tag): ?>
                                <span class="badge bg-secondary me-1"><?php echo htmlspecialchars(trim($tag)); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="d-grid gap-2">
                        <button class="btn btn-primary btn-lg" 
                                onclick="addToCart(<?php echo $product['id']; ?>, <?php echo $selectedVariant['id']; ?>)" 
                                id="addToCartBtn"
                                <?php echo ($selectedVariant['stock'] ?? 0) <= 0 ? 'disabled' : ''; ?>>
                            <i class="fas fa-cart-plus me-2"></i>Add to Cart
                        </button>
                        <button class="btn btn-outline-secondary" onclick="addToWishlist(<?php echo $product['id']; ?>)">
                            <i class="fas fa-heart me-2"></i>Add to Wishlist
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Product Reviews Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <h3>Customer Reviews</h3>
                
                <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5>Write a Review</h5>
                            <form method="POST" action="index.php?page=add_review">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <div class="mb-3">
                                    <label for="rating" class="form-label">Rating</label>
                                    <select name="rating" id="rating" class="form-select" required>
                                        <option value="">Select Rating</option>
                                        <option value="5">5 Stars</option>
                                        <option value="4">4 Stars</option>
                                        <option value="3">3 Stars</option>
                                        <option value="2">2 Stars</option>
                                        <option value="1">1 Star</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="review_title" class="form-label">Title</label>
                                    <input type="text" name="title" id="review_title" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label for="review_comment" class="form-label">Review</label>
                                    <textarea name="comment" id="review_comment" class="form-control" rows="4" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Submit Review</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($reviews)): ?>
                    <p class="text-muted">No reviews yet. Be the first to review this product!</p>
                <?php else: ?>
                    <div class="average-rating mb-4">
                        <h4>Average Rating: <?php echo number_format($averageRating, 1); ?> / 5.0</h4>
                        <div class="text-warning">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= round($averageRating) ? '' : 'text-muted'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <?php foreach ($reviews as $review): ?>
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($review['title']); ?></h6>
                                        <p class="mb-1"><?php echo htmlspecialchars($review['comment']); ?></p>
                                        <small class="text-muted">By <?php echo htmlspecialchars($review['username'] ?: 'Anonymous'); ?> on <?php echo isset($review['created_at']) ? date('M j, Y', strtotime($review['created_at'])) : 'Unknown date'; ?></small>
                                    </div>
                                    <div class="text-warning">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? '' : 'text-muted'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Related Products -->
            <div class="col-lg-4">
                <h4>Related Products</h4>
                <?php if (empty($relatedProducts)): ?>
                    <p class="text-muted">No related products found.</p>
                <?php else: ?>
                    <?php foreach ($relatedProducts as $relatedProduct): ?>
                        <div class="card mb-3">
                            <?php
                            $images = json_decode($relatedProduct['images'] ?: '[]', true);
                            if (!is_array($images)) {
                                $images = [];
                            }
                            $image = !empty($images) ? $images[0] : 'https://via.placeholder.com/300x200?text=Product';
                            ?>
                            <img src="<?php echo htmlspecialchars($image); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($relatedProduct['name']); ?>" style="height: 150px; object-fit: cover;">
                            <div class="card-body">
                                <h6 class="card-title"><?php echo htmlspecialchars($relatedProduct['name']); ?></h6>
                                <p class="card-text small text-muted"><?php echo htmlspecialchars(substr($relatedProduct['short_description'] ?: $relatedProduct['description'], 0, 50)) . '...'; ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold"><?php echo formatPrice($relatedProduct['sale_price'] ?: $relatedProduct['price']); ?></span>
                                    <button class="btn btn-sm btn-outline-primary" onclick="addToCart(<?php echo $relatedProduct['id']; ?>)">
                                        <i class="fas fa-cart-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<style>
    .thumbnail {
        border: 2px solid transparent;
        transition: border-color 0.3s ease;
    }
    .thumbnail:hover {
        border-color: #007bff;
    }
    .product-images {
        position: sticky;
        top: 20px;
    }
    .average-rating {
        text-align: center;
        padding: 20px;
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    /* Color Variant Styles */
    .color-variant-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 8px 12px;
        border: 2px solid #ddd;
        border-radius: 8px;
        background: white;
        cursor: pointer;
        transition: all 0.3s ease;
        min-width: 60px;
    }
    
    .color-variant-btn:hover {
        border-color: #007bff;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .color-variant-btn.active {
        border-color: #007bff;
        background: #e7f3ff;
        box-shadow: 0 4px 8px rgba(0,123,255,0.2);
    }
    
    .color-swatch {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        border: 2px solid #fff;
        box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        margin-bottom: 4px;
    }
    
    .color-variant-btn small {
        font-size: 11px;
        font-weight: 500;
        color: #333;
    }
    
    .color-variant-btn.active small {
        color: #007bff;
        font-weight: 600;
    }
</style>

<script>
    // Color variants data
    const variants = <?php echo json_encode($colorVariants); ?>;
    const productId = <?php echo $product['id']; ?>;
    
    function selectVariant(variantId) {
        const variant = variants[variantId];
        if (!variant) return;
        
        // Update UI
        document.getElementById('selectedSku').textContent = variant.sku || '';
        document.getElementById('selectedColorName').textContent = variant.color_name || '';
        
        // Update price
        const priceContainer = document.getElementById('variantPrice');
        if (variant.sale_price && variant.sale_price > 0) {
            priceContainer.innerHTML = `
                <span class="h3 text-danger fw-bold">${formatPrice(variant.sale_price)}</span>
                <span class="text-muted text-decoration-line-through ms-2">${formatPrice(variant.price)}</span>
                <span class="badge bg-success ms-2">Sale</span>
            `;
        } else {
            priceContainer.innerHTML = `<span class="h3 fw-bold">${formatPrice(variant.price)}</span>`;
        }
        
        // Update stock
        const stockBadge = document.getElementById('stockBadge');
        const addToCartBtn = document.getElementById('addToCartBtn');
        const stock = variant.stock || 0;
        
        if (stock > 0) {
            stockBadge.className = 'badge bg-success fs-6';
            stockBadge.textContent = `In Stock (${stock} available)`;
            addToCartBtn.disabled = false;
        } else {
            stockBadge.className = 'badge bg-danger fs-6';
            stockBadge.textContent = 'Out of Stock';
            addToCartBtn.disabled = true;
        }
        
        // Update images
        const images = variant.images || [];
        if (images.length > 0) {
            document.getElementById('mainProductImage').src = images[0];
            
            // Update thumbnails
            const thumbnailContainer = document.getElementById('thumbnailContainer');
            if (thumbnailContainer && images.length > 1) {
                thumbnailContainer.innerHTML = '';
                images.forEach((image, index) => {
                    thumbnailContainer.innerHTML += `
                        <div class="col-3 mb-2">
                            <img src="${image}" 
                                 class="img-thumbnail thumbnail" 
                                 alt="Thumbnail ${index + 1}"
                                 onclick="changeMainImage('${image}')"
                                 style="cursor: pointer; width: 100%; height: 80px; object-fit: cover;">
                        </div>
                    `;
                });
            } else if (thumbnailContainer && images.length <= 1) {
                thumbnailContainer.innerHTML = '';
            }
        }
        
        // Update active state
        document.querySelectorAll('.color-variant-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector(`[data-variant-id="${variantId}"]`).classList.add('active');
        
        // Update add to cart button
        addToCartBtn.setAttribute('onclick', `addToCart(${productId}, ${variantId})`);
    }
    
    function changeMainImage(imageSrc) {
        document.getElementById('mainProductImage').src = imageSrc;
    }
    
    function formatPrice(price) {
        return '₹' + parseInt(price).toLocaleString('en-IN');
    }
    
    function addToCart(productId, variantId) {
        // This would be implemented with actual cart functionality
        console.log('Adding to cart:', productId, 'Variant:', variantId);
        // Show success message
        alert('Product added to cart!');
    }
    
    function addToWishlist(productId) {
        // This would be implemented with actual wishlist functionality
        console.log('Adding to wishlist:', productId);
        // Show success message
        alert('Product added to wishlist!');
    }
</script>