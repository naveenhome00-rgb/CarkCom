<?php
$pageTitle = "Product Reviews";
require_once 'config/config.php';

// Get product ID if specified
$productId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

// Get product details if product ID is specified
$product = null;
if ($productId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $productId = (int)$_POST['product_id'];
    $rating = (int)$_POST['rating'];
    $title = sanitizeInput($_POST['title']);
    $comment = sanitizeInput($_POST['comment']);
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        header("Location: index.php?page=product&id=$productId&error=invalid_rating");
        exit;
    }
    
    // Insert review
    $stmt = $pdo->prepare("
        INSERT INTO reviews (product_id, user_id, rating, title, comment, name, email, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->execute([$productId, $_SESSION['user_id'] ?? null, $rating, $title, $comment, $name, $email]);
    
    header("Location: index.php?page=product&id=$productId&success=1");
    exit;
}

// Get reviews
if ($productId > 0) {
    $stmt = $pdo->prepare("
        SELECT r.*, u.username, u.first_name, u.last_name 
        FROM reviews r 
        LEFT JOIN users u ON r.user_id = u.id 
        WHERE r.product_id = ? AND r.status = 'approved'
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$productId]);
    $reviews = $stmt->fetchAll();
    
    // Calculate average rating
    $stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM reviews WHERE product_id = ? AND status = 'approved'");
    $stmt->execute([$productId]);
    $ratingData = $stmt->fetch();
    $averageRating = $ratingData['avg_rating'] ?: 0;
    $totalReviews = $ratingData['count'] ?: 0;
} else {
    // Get all reviews for admin view
    $stmt = $pdo->query("
        SELECT r.*, u.username, u.first_name, u.last_name, p.name as product_name, p.id as product_id
        FROM reviews r 
        LEFT JOIN users u ON r.user_id = u.id 
        LEFT JOIN products p ON r.product_id = p.id
        ORDER BY r.created_at DESC
        LIMIT 50
    ");
    $reviews = $stmt->fetchAll();
    $averageRating = 0;
    $totalReviews = 0;
}
?>

<!-- Page Header -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <?php if ($product): ?>
                    <h1 class="display-4 fw-bold mb-4"><?php echo htmlspecialchars($product['name']); ?> - Reviews</h1>
                    <p class="lead">Customer reviews and ratings</p>
                <?php else: ?>
                    <h1 class="display-4 fw-bold mb-4">Product Reviews</h1>
                    <p class="lead">Customer feedback and ratings</p>
                <?php endif; ?>
            </div>
            <div class="col-lg-6">
                <div class="text-center">
                    <i class="fas fa-star fa-5x text-warning mb-3"></i>
                    <h3>
                        <?php if ($averageRating > 0): ?>
                            <?php echo number_format($averageRating, 1); ?> / 5
                        <?php else: ?>
                            No Ratings Yet
                        <?php endif; ?>
                    </h3>
                    <p class="lead"><?php echo $totalReviews; ?> Reviews</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Reviews Section -->
<section class="py-5">
    <div class="container">
        <?php if ($product): ?>
            <!-- Product Summary -->
            <div class="row mb-4">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="text-muted"><?php echo htmlspecialchars($product['short_description'] ?: $product['description']); ?></p>
                            <div class="d-flex align-items-center mb-3">
                                <div class="me-3">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= $averageRating ? 'text-warning' : 'text-muted'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <div>
                                    <span class="badge bg-primary"><?php echo number_format($averageRating, 1); ?> out of 5</span>
                                    <span class="text-muted">(<?php echo $totalReviews; ?> reviews)</span>
                                </div>
                            </div>
                            <div class="text-center">
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reviewModal">
                                    <i class="fas fa-star me-2"></i>Write a Review
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Success/Error Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                Your review has been submitted and is pending approval!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid_rating'): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                Invalid rating. Please select a rating between 1 and 5.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Reviews List -->
        <?php if (empty($reviews)): ?>
            <div class="text-center py-5">
                <i class="fas fa-star fa-3x text-muted mb-3"></i>
                <h4>No reviews yet</h4>
                <p class="text-muted">Be the first to share your experience!</p>
                <?php if ($product): ?>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reviewModal">
                        <i class="fas fa-star me-2"></i>Write a Review
                    </button>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($reviews as $review): ?>
                    <div class="col-lg-6 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h6 class="card-title"><?php echo htmlspecialchars($review['title']); ?></h6>
                                        <div class="mb-2">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo date('F j, Y', strtotime($review['created_at'])); ?>
                                            <?php if ($review['name']): ?>
                                                by <?php echo htmlspecialchars($review['name']); ?>
                                            <?php elseif ($review['username']): ?>
                                                by <?php echo htmlspecialchars($review['username']); ?>
                                            <?php else: ?>
                                                by Anonymous
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <p><?php echo htmlspecialchars($review['comment']); ?></p>
                                </div>
                                
                                <?php if ($product): ?>
                                    <div class="text-center">
                                        <a href="index.php?page=product&id=<?php echo $product['id']; ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-eye me-2"></i>View Product
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination (for admin view) -->
            <?php if (!$productId && count($reviews) >= 50): ?>
                <div class="text-center mt-4">
                    <button class="btn btn-outline-primary">Load More Reviews</button>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Write a Review</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="submit_review" value="1">
                    <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
                    
                    <?php if (!isLoggedIn()): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Please <a href="index.php?page=login">log in</a> to write a review.
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="rating" class="form-label">Rating *</label>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="btn-group" role="group">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <button type="button" class="btn btn-outline-primary rating-btn" data-rating="<?php echo $i; ?>">
                                        <i class="fas fa-star"></i>
                                    </button>
                                <?php endfor; ?>
                            </div>
                            <span class="ms-3">Click to rate</span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="title" class="form-label">Review Title *</label>
                        <input type="text" name="title" id="title" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="comment" class="form-label">Your Review *</label>
                        <textarea name="comment" id="comment" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" name="name" id="name" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" name="email" id="email" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" <?php echo !isLoggedIn() ? 'disabled' : ''; ?>>
                        <i class="fas fa-paper-plane me-2"></i>Submit Review
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Rating functionality
document.addEventListener('DOMContentLoaded', function() {
    const ratingBtns = document.querySelectorAll('.rating-btn');
    const ratingInput = document.createElement('input');
    ratingInput.type = 'hidden';
    ratingInput.name = 'rating';
    ratingInput.id = 'rating';
    document.querySelector('form').appendChild(ratingInput);
    
    ratingBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const rating = this.getAttribute('data-rating');
            ratingInput.value = rating;
            
            // Update visual state
            ratingBtns.forEach(b => {
                const btnRating = b.getAttribute('data-rating');
                b.classList.remove('btn-primary');
                b.classList.add('btn-outline-primary');
                if (btnRating <= rating) {
                    b.classList.add('btn-primary');
                    b.classList.remove('btn-outline-primary');
                }
            });
        });
    });
});
</script>
