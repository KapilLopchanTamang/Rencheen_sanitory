<?php
require_once '../includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

$admin_info = $auth->getAdminInfo();

// Get database connection for statistics
require_once '../config/database.php';
$database = new Database();
$conn = $database->getConnection();

// Get statistics
try {
    // Customer stats
    $customer_query = "SELECT COUNT(*) as total_customers, 
                              COALESCE(SUM(total_amount), 0) as total_revenue,
                              COALESCE(SUM(pending_amount), 0) as pending_amount
                       FROM customers WHERE status = 'active'";
    $customer_stmt = $conn->prepare($customer_query);
    $customer_stmt->execute();
    $customer_stats = $customer_stmt->fetch();
    
    // Supplier stats
    $supplier_query = "SELECT COUNT(*) as total_suppliers,
                              COALESCE(SUM(total_purchases), 0) as total_purchases,
                              COALESCE(SUM(total_paid), 0) as total_paid,
                              COALESCE(SUM(balance), 0) as pending_payments,
                              COALESCE(SUM(total_items), 0) as total_items
                       FROM suppliers WHERE status = 'active'";
    $supplier_stmt = $conn->prepare($supplier_query);
    $supplier_stmt->execute();
    $supplier_stats = $supplier_stmt->fetch();
    
    // Recent activities
    $activity_query = "SELECT 'Purchase' as type, sp.item_name as description, 
                              s.name as entity, sp.total_cost as amount, 
                              sp.created_at as date, sp.status
                       FROM supplier_purchases sp
                       JOIN suppliers s ON sp.supplier_id = s.id
                       ORDER BY sp.created_at DESC LIMIT 5";
    $activity_stmt = $conn->prepare($activity_query);
    $activity_stmt->execute();
    $recent_activities = $activity_stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
    $customer_stats = ['total_customers' => 0, 'total_revenue' => 0, 'pending_amount' => 0];
    $supplier_stats = ['total_suppliers' => 0, 'total_purchases' => 0, 'total_paid' => 0, 'pending_payments' => 0, 'total_items' => 0];
    $recent_activities = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Billing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-receipt"></i> Billing System
            </a>
            
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <div class="user-avatar-small">
                            <i class="fas fa-user"></i>
                        </div>
                        <?php echo htmlspecialchars($admin_info['name']); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark">
                        <li><a class="dropdown-item" href="#"><i class="fas fa-user"></i> Profile</a></li>
                        <li><a class="dropdown-item" href="#"><i class="fas fa-cog"></i> Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="#">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="customers/list.php">
                                <i class="fas fa-users"></i> Customers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="suppliers/suppliers.php">
                                <i class="fas fa-truck"></i> Suppliers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#">
                                <i class="fas fa-file-invoice"></i> Invoices
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#">
                                <i class="fas fa-chart-bar"></i> Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#">
                                <i class="fas fa-cog"></i> Settings
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <!-- Welcome Message -->
                <div class="welcome-card">
                    <h3><i class="fas fa-home"></i> Welcome back, <?php echo htmlspecialchars($admin_info['name']); ?>!</h3>
                    <p>You have successfully logged in to the billing system dashboard.</p>
                    <small>
                        <i class="fas fa-clock"></i> 
                        Last login: <?php echo date('F j, Y g:i A', $admin_info['login_time']); ?>
                    </small>
                </div>

                <!-- Dashboard Stats -->
                <div class="row">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-icon bg-success">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Total Customers</div>
                                <div class="stat-value"><?php echo number_format($customer_stats['total_customers']); ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-icon bg-primary">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Total Revenue</div>
                                <div class="stat-value">Rs. <?php echo number_format($customer_stats['total_revenue'], 2); ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-icon bg-warning">
                                <i class="fas fa-truck"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Active Suppliers</div>
                                <div class="stat-value"><?php echo number_format($supplier_stats['total_suppliers']); ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-icon bg-info">
                                <i class="fas fa-boxes"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Total Items</div>
                                <div class="stat-value"><?php echo number_format($supplier_stats['total_items']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Supplier Financial Overview -->
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="stat-card">
                            <div class="stat-icon bg-primary">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Total Purchases</div>
                                <div class="stat-value">Rs. <?php echo number_format($supplier_stats['total_purchases'], 2); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-4">
                        <div class="stat-card">
                            <div class="stat-icon bg-success">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Total Paid</div>
                                <div class="stat-value">Rs. <?php echo number_format($supplier_stats['total_paid'], 2); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-4">
                        <div class="stat-card">
                            <div class="stat-icon bg-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Pending Payments</div>
                                <div class="stat-value">Rs. <?php echo number_format($supplier_stats['pending_payments'], 2); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="activity-card">
                    <div class="card-header">
                        <h5><i class="fas fa-clock"></i> Recent Activity</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Activity</th>
                                        <th>Entity</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($recent_activities)): ?>
                                        <?php foreach ($recent_activities as $activity): ?>
                                            <tr>
                                                <td><?php echo date('M j, Y', strtotime($activity['date'])); ?></td>
                                                <td><?php echo htmlspecialchars($activity['description']); ?></td>
                                                <td><?php echo htmlspecialchars($activity['entity']); ?></td>
                                                <td>Rs. <?php echo number_format($activity['amount'], 2); ?></td>
                                                <td>
                                                    <?php
                                                    $status_class = '';
                                                    switch($activity['status']) {
                                                        case 'delivered': $status_class = 'bg-success'; break;
                                                        case 'ordered': $status_class = 'bg-warning'; break;
                                                        case 'cancelled': $status_class = 'bg-danger'; break;
                                                        default: $status_class = 'bg-secondary';
                                                    }
                                                    ?>
                                                    <span class="badge <?php echo $status_class; ?>">
                                                        <?php echo ucfirst($activity['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No recent activities</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/dashboard.js"></script>
</body>
</html>
