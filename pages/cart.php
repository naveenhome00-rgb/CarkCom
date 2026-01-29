<?php
$pageTitle = "Shopping Cart";
require_once 'config/config.php';

// Initialize cart session if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add_to_cart':
            $productId = (int)$_POST['product_id'];
            $quantity = (int)$_POST['quantity'];
            $variantId = (int)($_POST['variant_id'] ?? 0);
            
            if ($quantity > 0) {
                // Get product details
                $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
                $stmt->execute([$productId]);
                $product = $stmt->fetch();
                
                if ($product) {
                    $cartKey = $productId . '_' . $variantId;
                    
                    if (isset($_SESSION['cart'][$cartKey])) {
                        $_SESSION['cart'][$cartKey]['quantity'] += $quantity;
                    } else {
                        $_SESSION['cart'][$cartKey] = [
                            'product_id' => $productId,
                            'variant_id' => $variantId,
                            'quantity' => $quantity,
                            'name' => $product['name'],
                            'price' => $product['price'],
                            'sale_price' => $product['sale_price'],
                            'image' => json_decode($product['images'] ?: '[]', true)[0] ?? 'https://via.placeholder.com/100x100?text=Product',
                            'slug' => $product['slug']
                        ];
                    }
                }
            }
            
            // Check if this is an AJAX request
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Product added to cart']);
                exit;
            }
            
            header("Location: index.php?page=cart");
            exit;
            
        case 'get_count':
            $totalItems = 0;
            foreach ($_SESSION['cart'] as $item) {
                $totalItems += $item['quantity'];
            }
            
            header('Content-Type: application/json');
            echo json_encode(['count' => $totalItems]);
            exit;
            
        case 'update_cart':
            if (isset($_POST['quantities']) && is_array($_POST['quantities'])) {
                foreach ($_POST['quantities'] as $cartKey => $quantity) {
                    $quantity = (int)$quantity;
                    if ($quantity > 0) {
                        $_SESSION['cart'][$cartKey]['quantity'] = $quantity;
                    } else {
                        unset($_SESSION['cart'][$cartKey]);
                    }
                }
            }
            
            header("Location: index.php?page=cart&updated=1");
            exit;
            
        case 'remove_from_cart':
            $cartKey = $_POST['cart_key'] ?? '';
            if (isset($_SESSION['cart'][$cartKey])) {
                unset($_SESSION['cart'][$cartKey]);
            }
            
            header("Location: index.php?page=cart&removed=1");
            exit;
            
        case 'clear_cart':
            $_SESSION['cart'] = [];
            header("Location: index.php?page=cart&cleared=1");
            exit;
    }
}

// Calculate cart totals
$cartItems = $_SESSION['cart'];
$totalItems = 0;
$subtotal = 0;
$shipping = 0;
$tax = 0;
$total = 0;

foreach ($cartItems as $item) {
    $totalItems += $item['quantity'];
    $price = $item['sale_price'] > 0 ? $item['sale_price'] : $item['price'];
    $subtotal += $price * $item['quantity'];
}

// Calculate shipping (free for orders over 1000)
$shipping = $subtotal > 1000 ? 0 : 50;

// Calculate tax (assuming 18% GST)
$tax = $subtotal * 0.18;

$total = $subtotal + $shipping + $tax;
?>

<!-- Cart Section -->
<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4">Shopping Cart</h1>
                
                <?php if (isset($_GET['added'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>Product added to cart successfully!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['updated'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>Cart updated successfully!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['removed'])): ?>
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="fas fa-info-circle me-2"></i>Item removed from cart!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['cleared'])): ?>
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="fas fa-info-circle me-2"></i>Cart cleared successfully!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($cartItems)): ?>
            <div class="row">
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
                        <h3 class="text-muted">Your cart is empty</h3>
                        <p class="text-muted">Looks like you haven't added any products to your cart yet.</p>
                        <a href="index.php?page=products" class="btn btn-primary">
                            <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row">
                <!-- Cart Items -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="index.php?page=cart">
                                <input type="hidden" name="action" value="update_cart">
                                
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Price</th>
                                                <th>Quantity</th>
                                                <th>Total</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($cartItems as $cartKey => $item): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                                                 class="me-3" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;">
                                                            <div>
                                                                <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                                                <small class="text-muted">SKU: <?php echo htmlspecialchars($item['slug']); ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php if ($item['sale_price'] > 0): ?>
                                                            <span class="text-danger fw-bold"><?php echo formatPrice($item['sale_price']); ?></span>
                                                            <br><small class="text-muted text-decoration-line-through"><?php echo formatPrice($item['price']); ?></small>
                                                        <?php else: ?>
                                                            <span class="fw-bold"><?php echo formatPrice($item['price']); ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <input type="number" name="quantities[<?php echo $cartKey; ?>]" 
                                                               value="<?php echo $item['quantity']; ?>" 
                                                               min="1" max="99" class="form-control" style="width: 80px;">
                                                    </td>
                                                    <td>
                                                        <span class="fw-bold">
                                                            <?php 
                                                            $price = $item['sale_price'] > 0 ? $item['sale_price'] : $item['price'];
                                                            echo formatPrice($price * $item['quantity']); 
                                                            ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <form method="POST" action="index.php?page=cart" style="display: inline;">
                                                            <input type="hidden" name="action" value="remove_from_cart">
                                                            <input type="hidden" name="cart_key" value="<?php echo $cartKey; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-sync me-2"></i>Update Cart
                                    </button>
                                    <form method="POST" action="index.php?page=cart" style="display: inline;">
                                        <input type="hidden" name="action" value="clear_cart">
                                        <button type="submit" class="btn btn-outline-secondary">
                                            <i class="fas fa-trash me-2"></i>Clear Cart
                                        </button>
                                    </form>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Cart Summary -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Order Summary</h5>
                            
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal (<?php echo $totalItems; ?> items):</span>
                                <span><?php echo formatPrice($subtotal); ?></span>
                            </div>
                            
                            <div class="d-flex justify-content-between mb-2">
                                <span>Shipping:</span>
                                <span><?php echo $shipping > 0 ? formatPrice($shipping) : 'FREE'; ?></span>
                            </div>
                            
                            <?php if ($shipping > 0): ?>
                                <small class="text-muted d-block mb-2">Free shipping on orders above ₹1000</small>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between mb-2">
                                <span>Tax (18% GST):</span>
                                <span><?php echo formatPrice($tax); ?></span>
                            </div>
                            
                            <hr>
                            
                            <div class="d-flex justify-content-between mb-3">
                                <h5>Total:</h5>
                                <h5 class="text-primary"><?php echo formatPrice($total); ?></h5>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <a href="index.php?page=checkout" class="btn btn-primary btn-lg">
                                    <i class="fas fa-credit-card me-2"></i>Proceed to Checkout
                                </a>
                                <a href="index.php?page=products" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
    .cart-item-image {
        transition: transform 0.3s ease;
    }
    
    .cart-item-image:hover {
        transform: scale(1.05);
    }
    
    .table th {
        border-top: none;
        font-weight: 600;
        color: #495057;
    }
    
    .btn-outline-danger:hover {
        transform: scale(1.1);
    }
</style>

<script>
    // Auto-update cart when quantity changes
    document.addEventListener('DOMContentLoaded', function() {
        const quantityInputs = document.querySelectorAll('input[name^="quantities"]');
        
        quantityInputs.forEach(input => {
            input.addEventListener('change', function() {
                if (this.value < 1) this.value = 1;
                if (this.value > 99) this.value = 99;
            });
        });
    });
</script>
