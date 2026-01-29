<?php
$pageTitle = "My Orders";
require_once 'config/config.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: index.php?page=login&redirect=orders');
    exit;
}

// Get filter parameters
$status = sanitizeInput($_GET['status'] ?? '');
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$where = ["o.user_id = ?"];
$params = [$_SESSION['user_id']];

if ($status) {
    $where[] = "o.status = ?";
    $params[] = $status;
}

$whereClause = "WHERE " . implode(" AND ", $where);

// Get orders
$query = "
    SELECT o.*, COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    $whereClause
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT $limit OFFSET $offset
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get total count
$countQuery = "SELECT COUNT(DISTINCT o.id) as total FROM orders o $whereClause";
$stmt = $pdo->prepare($countQuery);
$stmt->execute($params);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $limit);

// Get status counts
$statusCounts = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM orders 
    WHERE user_id = " . $_SESSION['user_id'] . "
    GROUP BY status
")->fetchAll();
?>

<div class="container py-5">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Account Menu</h5>
                </div>
                <div class="list-group list-group-flush">
                    <a href="index.php?page=account" class="list-group-item list-group-item-action">
                        <i class="fas fa-user me-2"></i>Profile
                    </a>
                    <a href="index.php?page=orders" class="list-group-item list-group-item-action active">
                        <i class="fas fa-shopping-bag me-2"></i>My Orders
                    </a>
                    <a href="index.php?page=wishlist" class="list-group-item list-group-item-action">
                        <i class="fas fa-heart me-2"></i>Wishlist
                    </a>
                    <a href="index.php?page=addresses" class="list-group-item list-group-item-action">
                        <i class="fas fa-map-marker-alt me-2"></i>Addresses
                    </a>
                    <a href="index.php?page=reviews" class="list-group-item list-group-item-action">
                        <i class="fas fa-star me-2"></i>My Reviews
                    </a>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>My Orders</h2>
                <div class="btn-group" role="group">
                    <a href="index.php?page=orders" class="btn btn-outline-primary <?php echo !$status ? 'active' : ''; ?>">
                        All (<?php echo array_sum(array_column($statusCounts, 'count')); ?>)
                    </a>
                    <?php foreach ($statusCounts as $count): ?>
                        <a href="index.php?page=orders&status=<?php echo $count['status']; ?>" 
                           class="btn btn-outline-primary <?php echo $status === $count['status'] ? 'active' : ''; ?>">
                            <?php echo ucfirst($count['status']); ?> (<?php echo $count['count']; ?>)
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (empty($orders)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                    <h4>No orders found</h4>
                    <p class="text-muted">You haven't placed any orders yet.</p>
                    <a href="index.php?page=products" class="btn btn-primary">Start Shopping</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $order['order_number']; ?></strong>
                                        <?php if ($order['created_at'] > date('Y-m-d H:i:s', strtotime('-7 days'))): ?>
                                            <span class="badge bg-warning ms-2">New</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo formatDate($order['created_at'], 'M j, Y'); ?></td>
                                    <td><?php echo $order['item_count']; ?></td>
                                    <td><strong><?php echo formatPrice($order['total_amount']); ?></strong></td>
                                    <td>
                                        <span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($order['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $order['status'] === 'delivered' ? 'success' : 
                                                 ($order['status'] === 'cancelled' ? 'danger' : 'warning'); 
                                        ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="index.php?page=order-details&id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">View Details</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Orders pagination">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=orders<?php echo $status ? "&status=$status" : ''; ?>&p=<?php echo $page - 1; ?>">Previous</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if ($i == $page || $i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=orders<?php echo $status ? "&status=$status" : ''; ?>&p=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">...</span>
                                    </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=orders<?php echo $status ? "&status=$status" : ''; ?>&p=<?php echo $page + 1; ?>">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
