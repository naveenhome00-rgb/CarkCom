<?php
$pageTitle = "My Wishlist";
require_once 'config/config.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: index.php?page=login&redirect=wishlist');
    exit;
}

// Get user's wishlist items
$stmt = $pdo->prepare("
    SELECT w.*, p.name, p.price, p.sale_price, p.description, p.stock_quantity, p.status,
           (SELECT image_path FROM product_images WHERE product_id = p.id LIMIT 1) as image
    FROM wishlist w
    JOIN products p ON w.product_id = p.id
    WHERE w.user_id = ? AND p.status = 'active'
    ORDER BY w.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$wishlistItems = $stmt->fetchAll();
?>

<!-- Page Header -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">My Wishlist</h1>
                <p class="lead">Save your favorite products for later</p>
            </div>
            <div class="col-lg-6">
                <div class="text-center">
                    <i class="fas fa-heart fa-5x text-danger mb-3"></i>
                    <h3><?php echo count($wishlistItems); ?> Items</h3>
                    <p class="lead">Your saved favorites</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Wishlist Items -->
<section class="py-5">
    <div class="container">
        <?php if (empty($wishlistItems)): ?>
            <div class="text-center py-5">
                <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                <h4>Your wishlist is empty</h4>
                <p class="text-muted">Start adding products to your wishlist to save them for later!</p>
                <a href="index.php?page=products" class="btn btn-primary">
                    <i class="fas fa-shopping-bag me-2"></i>Browse Products
                </a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($wishlistItems as $item): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="card h-100 wishlist-card">
                            <div class="position-relative">
                                <?php
                                $image = !empty($item['image']) ? $item['image'] : 'https://picsum.photos/seed/' . $item['product_id'] . '/300x200.jpg';
                                ?>
                                <img src="<?php echo htmlspecialchars($image); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($item['name']); ?>" style="height: 200px; object-fit: cover;">
                                <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-2" 
                                        onclick="removeFromWishlist(<?php echo $item['id']; ?>)"
                                        title="Remove from wishlist">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="card-body">
                                <h6 class="card-title"><?php echo htmlspecialchars($item['name']); ?></h6>
                                <p class="card-text text-muted small">
                                    <?php echo htmlspecialchars(substr($item['description'], 0, 80)) . '...'; ?>
                                </p>
                                
                                <div class="mb-2">
                                    <span class="badge bg-<?php echo $item['stock_quantity'] > 0 ? 'success' : 'danger'; ?>">
                                        <?php echo $item['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                                    </span>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <?php if ($item['sale_price']): ?>
                                            <span class="text-danger fw-bold"><?php echo formatPrice($item['sale_price']); ?></span>
                                            <span class="text-muted text-decoration-line-through small"><?php echo formatPrice($item['price']); ?></span>
                                        <?php else: ?>
                                            <span class="fw-bold"><?php echo formatPrice($item['price']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="d-grid gap-2 mt-3">
                                    <a href="index.php?page=product&id=<?php echo $item['product_id']; ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-eye me-1"></i> View Details
                                    </a>
                                    <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $item['product_id']; ?>)" 
                                            <?php echo $item['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                                        <i class="fas fa-shopping-cart me-1"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
    .wishlist-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .wishlist-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    }
    .wishlist-card .card-img-top {
        transition: transform 0.3s ease;
    }
    .wishlist-card:hover .card-img-top {
        transform: scale(1.05);
    }
</style>

<script>
function removeFromWishlist(wishlistId) {
    if (confirm('Are you sure you want to remove this item from your wishlist?')) {
        fetch('api/wishlist.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=remove&wishlist_id=' + wishlistId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error removing item from wishlist');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error removing item from wishlist');
        });
    }
}

function addToCart(productId) {
    fetch('api/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=add&product_id=' + productId + '&quantity=1'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update cart count in header
            updateCartCount(data.cart_count);
            
            // Show success message
            const message = document.createElement('div');
            message.className = 'alert alert-success alert-dismissible fade show position-fixed top-0 end-0 m-3';
            message.style.zIndex = '9999';
            message.innerHTML = `
                <i class="fas fa-check-circle me-2"></i>Product added to cart!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(message);
            
            // Auto-remove after 3 seconds
            setTimeout(() => {
                message.remove();
            }, 3000);
        } else {
            alert(data.message || 'Error adding to cart');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error adding to cart');
    });
}

function updateCartCount(count) {
    const cartCountElement = document.getElementById('cart-count');
    if (cartCountElement) {
        cartCountElement.textContent = count;
    }
}
</script>
