<?php
/**
 * Admin Orders Management
 */

require_once '../config/config.php';

if (!isAdmin()) {
    header('Location: ../index.php?page=login');
    exit;
}

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = (int)$_POST['order_id'];
    $status = sanitizeInput($_POST['status']);
    
    $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $orderId]);
    
    header("Location: orders.php?success=1");
    exit;
}

// Get filter parameters
$status = sanitizeInput($_GET['status'] ?? '');
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$limit = ADMIN_ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$where = [];
$params = [];

if ($status) {
    $where[] = "o.status = ?";
    $params[] = $status;
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Get orders
$query = "
    SELECT o.*, u.username, u.email,
           COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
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
    GROUP BY status
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management - CarkCom Admin</title>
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
                    <h1 class="h2">Orders Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                            <i class="fas fa-print"></i> Print
                        </button>
                    </div>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>Order status updated successfully!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Status Filter -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-body">
                                <h6 class="card-title">Filter by Status</h6>
                                <div class="btn-group" role="group">
                                    <a href="orders.php" class="btn btn-outline-primary <?php echo !$status ? 'active' : ''; ?>">
                                        All (<?php echo array_sum(array_column($statusCounts, 'count')); ?>)
                                    </a>
                                    <?php foreach ($statusCounts as $count): ?>
                                        <a href="orders.php?status=<?php echo $count['status']; ?>" 
                                           class="btn btn-outline-primary <?php echo $status === $count['status'] ? 'active' : ''; ?>">
                                            <?php echo ucfirst($count['status']); ?> (<?php echo $count['count']; ?>)
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($orders)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                <h5>No orders found</h5>
                                <p class="text-muted">No orders match the current filter criteria.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Order #</th>
                                            <th>Customer</th>
                                            <th>Date</th>
                                            <th>Items</th>
                                            <th>Total</th>
                                            <th>Payment</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $order): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo $order['order_number']; ?></strong>
                                                </td>
                                                <td>
                                                    <?php if ($order['username']): ?>
                                                        <div><?php echo htmlspecialchars($order['username']); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($order['email']); ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted">Guest Customer</span>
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
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-primary" 
                                                                onclick="viewOrder(<?php echo $order['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-outline-secondary" 
                                                                onclick="updateOrderStatus(<?php echo $order['id']; ?>, '<?php echo $order['status']; ?>')">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                    </div>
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
            </main>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Order Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="order_id" id="modalOrderId">
                        <input type="hidden" name="update_status" value="1">
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Order Status</label>
                            <select name="status" id="modalStatus" class="form-select" required>
                                <option value="pending">Pending</option>
                                <option value="processing">Processing</option>
                                <option value="shipped">Shipped</option>
                                <option value="delivered">Delivered</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Theme Management -->
    <script src="../assets/js/theme.js"></script>
    
    <style>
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
    <script>
        function viewOrder(orderId) {
            // This would open a detailed view of the order
            alert('Order details view would open here for Order ID: ' + orderId);
        }

        function updateOrderStatus(orderId, currentStatus) {
            document.getElementById('modalOrderId').value = orderId;
            document.getElementById('modalStatus').value = currentStatus;
            new bootstrap.Modal(document.getElementById('statusModal')).show();
        }
    </script>
</body>
</html>
