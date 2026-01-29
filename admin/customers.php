<?php
/**
 * Admin Customers Management
 */

require_once '../config/config.php';

if (!isAdmin()) {
    header('Location: ../index.php?page=login');
    exit;
}

// Handle customer status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $customerId = (int)$_POST['customer_id'];
    $status = sanitizeInput($_POST['status']);
    
    $stmt = $pdo->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $customerId]);
    
    header("Location: customers.php?success=1");
    exit;
}

// Handle customer deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_customer'])) {
    $customerId = (int)$_POST['customer_id'];
    
    // Debug: Log the deletion attempt
    error_log("Attempting to delete customer ID: $customerId");
    
    // Check if customer exists and is a customer role
    $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE id = ?");
    $stmt->execute([$customerId]);
    $customer = $stmt->fetch();
    
    if (!$customer) {
        error_log("Customer not found with ID: $customerId");
        header("Location: customers.php?error=not_found");
        exit;
    }
    
    if ($customer['role'] !== 'customer') {
        error_log("User is not a customer. Role: " . $customer['role']);
        header("Location: customers.php?error=not_customer");
        exit;
    }
    
    // Check if customer has orders
    $stmt = $pdo->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ?");
    $stmt->execute([$customerId]);
    $orderCount = $stmt->fetch()['order_count'];
    
    error_log("Customer $customer[username] has $orderCount orders");
    
    if ($orderCount > 0) {
        header("Location: customers.php?error=has_orders");
        exit;
    }
    
    // Delete customer
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'customer'");
    $result = $stmt->execute([$customerId]);
    
    if ($result) {
        $deletedRows = $stmt->rowCount();
        error_log("Delete operation executed. Rows affected: $deletedRows");
        
        if ($deletedRows > 0) {
            header("Location: customers.php?success=deleted");
        } else {
            error_log("No rows were deleted. Customer might not exist or role mismatch.");
            header("Location: customers.php?error=delete_failed");
        }
    } else {
        error_log("Delete operation failed for customer ID: $customerId");
        header("Location: customers.php?error=delete_failed");
    }
    exit;
}

// Get filter parameters
$status = sanitizeInput($_GET['status'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$limit = ADMIN_ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$where = ["role = 'customer'"];
$params = [];

if ($status) {
    $where[] = "u.status = ?";
    $params[] = $status;
}

if ($search) {
    $where[] = "(u.username LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereClause = "WHERE " . implode(" AND ", $where);

// Get customers
$query = "
    SELECT u.*, 
           COUNT(DISTINCT o.id) as order_count,
           COALESCE(SUM(o.total_amount), 0) as total_spent
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id AND o.payment_status = 'paid'
    $whereClause
    GROUP BY u.id
    ORDER BY u.created_at DESC
    LIMIT $limit OFFSET $offset
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$customers = $stmt->fetchAll();

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM users u $whereClause";
$stmt = $pdo->prepare($countQuery);
$stmt->execute($params);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $limit);

// Get status counts
$statusCounts = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM users 
    WHERE role = 'customer'
    GROUP BY status
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers Management - CarkCom Admin</title>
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
                    <h1 class="h2">Customers Management</h1>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <?php if ($_GET['success'] === 'deleted'): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>Customer deleted successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>Customer status updated successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <?php if ($_GET['error'] === 'has_orders'): ?>
                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>Cannot delete customer: Customer has existing orders. You can only delete customers without order history.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php elseif ($_GET['error'] === 'not_found'): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>Customer not found in the database.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php elseif ($_GET['error'] === 'not_customer'): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>Cannot delete: User is not a customer.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php elseif ($_GET['error'] === 'delete_failed'): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>Failed to delete customer. Please try again or check database connection.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>An error occurred while processing your request.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Search and Filter -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <form method="GET" class="d-flex">
                            <input type="text" name="search" class="form-control me-2" placeholder="Search customers..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-outline-primary">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                    <div class="col-md-4">
                        <div class="btn-group w-100" role="group">
                            <a href="customers.php" class="btn btn-outline-primary <?php echo !$status ? 'active' : ''; ?>">
                                All (<?php echo array_sum(array_column($statusCounts, 'count')); ?>)
                            </a>
                            <?php foreach ($statusCounts as $count): ?>
                                <a href="customers.php?status=<?php echo $count['status']; ?>" 
                                   class="btn btn-outline-primary <?php echo $status === $count['status'] ? 'active' : ''; ?>">
                                    <?php echo ucfirst($count['status']); ?> (<?php echo $count['count']; ?>)
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Customers Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($customers)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h5>No customers found</h5>
                                <p class="text-muted">No customers match the current search criteria.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Customer</th>
                                            <th>Contact</th>
                                            <th>Registration</th>
                                            <th>Orders</th>
                                            <th>Total Spent</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($customers as $customer): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                            <i class="fas fa-user"></i>
                                                        </div>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($customer['username']); ?></strong>
                                                            <?php if ($customer['first_name'] || $customer['last_name']): ?>
                                                                <div class="text-muted small">
                                                                    <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div><?php echo htmlspecialchars($customer['email']); ?></div>
                                                    <?php if ($customer['phone']): ?>
                                                        <small class="text-muted"><?php echo htmlspecialchars($customer['phone']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo formatDate($customer['created_at'], 'M j, Y'); ?></td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $customer['order_count']; ?></span>
                                                </td>
                                                <td><strong><?php echo formatPrice($customer['total_spent']); ?></strong></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $customer['status'] === 'active' ? 'success' : 
                                                             ($customer['status'] === 'banned' ? 'danger' : 'warning'); 
                                                    ?>">
                                                        <?php echo ucfirst($customer['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-primary" 
                                                                onclick="viewCustomer(<?php echo $customer['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-outline-secondary" 
                                                                onclick="updateCustomerStatus(<?php echo $customer['id']; ?>, '<?php echo $customer['status']; ?>')">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-outline-danger" 
                                                                onclick="deleteCustomer(<?php echo $customer['id']; ?>, '<?php echo htmlspecialchars($customer['username']); ?>')">
                                                            <i class="fas fa-trash"></i>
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
                                <nav aria-label="Customers pagination">
                                    <ul class="pagination justify-content-center">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=customers<?php echo $status ? "&status=$status" : ''; ?><?php echo $search ? "&search=" . urlencode($search) : ''; ?>&p=<?php echo $page - 1; ?>">Previous</a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                            <?php if ($i == $page || $i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=customers<?php echo $status ? "&status=$status" : ''; ?><?php echo $search ? "&search=" . urlencode($search) : ''; ?>&p=<?php echo $i; ?>"><?php echo $i; ?></a>
                                                </li>
                                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                                <li class="page-item disabled">
                                                    <span class="page-link">...</span>
                                                </li>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $totalPages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=customers<?php echo $status ? "&status=$status" : ''; ?><?php echo $search ? "&search=" . urlencode($search) : ''; ?>&p=<?php echo $page + 1; ?>">Next</a>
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
                    <h5 class="modal-title">Update Customer Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="customer_id" id="modalCustomerId">
                        <input type="hidden" name="update_status" value="1">
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Customer Status</label>
                            <select name="status" id="modalStatus" class="form-select" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="banned">Banned</option>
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

    <!-- Delete Customer Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="customer_id" id="deleteCustomerId">
                        <input type="hidden" name="delete_customer" value="1">
                        
                        <p>Are you sure you want to delete the customer <strong id="deleteCustomerName"></strong>?</p>
                        <p class="text-warning"><i class="fas fa-exclamation-triangle me-2"></i>This action cannot be undone.</p>
                        <p class="text-info"><i class="fas fa-info-circle me-2"></i>Note: Customers with existing orders cannot be deleted.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Customer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
    <script src="../assets/js/goto-top.js"></script>
    <script>
        function viewCustomer(customerId) {
            // This would open a detailed view of the customer
            alert('Customer details view would open here for Customer ID: ' + customerId);
        }

        function updateCustomerStatus(customerId, currentStatus) {
            document.getElementById('modalCustomerId').value = customerId;
            document.getElementById('modalStatus').value = currentStatus;
            new bootstrap.Modal(document.getElementById('statusModal')).show();
        }

        function deleteCustomer(customerId, customerName) {
            document.getElementById('deleteCustomerId').value = customerId;
            document.getElementById('deleteCustomerName').textContent = customerName;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
    </script>
</body>
</html>
