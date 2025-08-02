<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/supplier_functions.php';

// Check if user is logged in
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header("Location: ../../login.php");
    exit();
}

$supplierManager = new SupplierManager();

// Handle search and filters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$payment_filter = $_GET['payment_status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));

// Get suppliers with pagination
$suppliers = $supplierManager->getSuppliers($page, $search, $status_filter, $payment_filter);
$stats = $supplierManager->getSupplierStats();

// Handle success/error messages
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suppliers - Billing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background: linear-gradient(135deg, #00d4aa 0%, #00b894 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1rem;
            border-radius: 0.375rem;
            margin: 0.25rem 0;
            transition: all 0.3s ease;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }
        
        .main-content {
            background: white;
            border-radius: 15px;
            margin: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s ease;
            border-left: 4px solid;
            margin-bottom: 20px;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .stat-card.suppliers { border-left-color: #00d4aa; }
        .stat-card.purchases { border-left-color: #667eea; }
        .stat-card.paid { border-left-color: #28a745; }
        .stat-card.pending { border-left-color: #ffc107; }
        .stat-card.items { border-left-color: #764ba2; }
        
        .supplier-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid #e9ecef;
            overflow: hidden;
        }
        
        .supplier-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        
        .supplier-header {
            background: linear-gradient(135deg, #00d4aa 0%, #00b894 100%);
            color: white;
            padding: 20px;
            position: relative;
        }
        
        .supplier-info {
            padding: 20px;
        }
        
        .supplier-name {
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .supplier-id {
            font-size: 0.9rem;
            opacity: 0.8;
            margin-bottom: 10px;
        }
        
        .supplier-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e9ecef;
        }
        
        .stat-item {
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .stat-value {
            font-weight: bold;
            font-size: 1.1rem;
            margin-bottom: 2px;
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: #666;
        }
        
        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .btn-action {
            margin: 2px;
            border-radius: 20px;
            padding: 8px 16px;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
        }
        
        .search-filters {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .page-header {
            background: linear-gradient(135deg, #00d4aa 0%, #00b894 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #00d4aa 0%, #00b894 100%);
            border: none;
            border-radius: 25px;
            padding: 10px 25px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 212, 170, 0.4);
        }
        
        .contact-info {
            margin: 10px 0;
        }
        
        .contact-info i {
            width: 20px;
            color: #00d4aa;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../dashboard.php">
                <i class="fas fa-receipt me-2"></i>Billing System
            </a>
            
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-2"></i>Admin
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark">
                        <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar">
                <div class="p-3">
                    <h4 class="text-white mb-4">
                        <i class="fas fa-tachometer-alt me-2"></i>Admin Panel
                    </h4>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="../dashboard.php">
                                <i class="fas fa-home me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../customers/list.php">
                                <i class="fas fa-users me-2"></i>Customers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="suppliers.php">
                                <i class="fas fa-truck me-2"></i>Suppliers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10">
                <div class="main-content">
                    <!-- Page Header -->
                    <div class="page-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h1 class="h2 mb-2"><i class="fas fa-truck me-3"></i>Supplier Management</h1>
                                <p class="mb-0 opacity-75">Manage your suppliers and track purchases</p>
                            </div>
                            <a href="add_supplier.php" class="btn btn-light btn-lg">
                                <i class="fas fa-plus me-2"></i>Add New Supplier
                            </a>
                        </div>
                    </div>

                    <!-- Success/Error Messages -->
                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-2">
                            <div class="stat-card suppliers">
                                <div class="stat-value text-success">
                                    <i class="fas fa-truck me-2"></i><?php echo number_format($stats['total_suppliers']); ?>
                                </div>
                                <div class="stat-label">Total Suppliers</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card purchases">
                                <div class="stat-value" style="color: #667eea;">
                                    <i class="fas fa-shopping-cart me-2"></i>Rs. <?php echo number_format($stats['total_purchases'], 2); ?>
                                </div>
                                <div class="stat-label">Total Purchases</div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="stat-card paid">
                                <div class="stat-value text-success">
                                    <i class="fas fa-check-circle me-2"></i>Rs. <?php echo number_format($stats['total_paid'], 2); ?>
                                </div>
                                <div class="stat-label">Total Paid</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card pending">
                                <div class="stat-value text-warning">
                                    <i class="fas fa-clock me-2"></i>Rs. <?php echo number_format($stats['pending_payments'], 2); ?>
                                </div>
                                <div class="stat-label">Pending Payments</div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="stat-card items">
                                <div class="stat-value" style="color: #764ba2;">
                                    <i class="fas fa-boxes me-2"></i><?php echo number_format($stats['total_items']); ?>
                                </div>
                                <div class="stat-label">Total Items</div>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filters -->
                    <div class="search-filters">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label for="search" class="form-label">Search Suppliers</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="<?php echo htmlspecialchars($search); ?>" 
                                       placeholder="Search by name, email, phone, or ID...">
                            </div>
                            <div class="col-md-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="payment_status" class="form-label">Payment Status</label>
                                <select class="form-select" id="payment_status" name="payment_status">
                                    <option value="">All Payments</option>
                                    <option value="paid" <?php echo $payment_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                    <option value="partial" <?php echo $payment_filter === 'partial' ? 'selected' : ''; ?>>Partial</option>
                                    <option value="pending" <?php echo $payment_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-2"></i>Search
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Suppliers Grid -->
                    <div class="row">
                        <?php if (!empty($suppliers)): ?>
                            <?php foreach ($suppliers as $supplier): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="supplier-card">
                                        <div class="supplier-header">
                                            <span class="status-badge badge <?php echo $supplier['status'] == 'active' ? 'bg-light text-dark' : 'bg-secondary'; ?>">
                                                <?php echo ucfirst($supplier['status']); ?>
                                            </span>
                                            
                                            <div class="supplier-name"><?php echo htmlspecialchars($supplier['name']); ?></div>
                                            <div class="supplier-id">ID: <?php echo htmlspecialchars($supplier['supplier_id']); ?></div>
                                        </div>
                                        
                                        <div class="supplier-info">
                                            <div class="contact-info">
                                                <div class="mb-2">
                                                    <i class="fas fa-envelope"></i>
                                                    <small><?php echo htmlspecialchars($supplier['email'] ?: 'No email'); ?></small>
                                                </div>
                                                <div class="mb-2">
                                                    <i class="fas fa-phone"></i>
                                                    <small><?php echo htmlspecialchars($supplier['phone']); ?></small>
                                                </div>
                                                <?php if (!empty($supplier['address'])): ?>
                                                    <div class="mb-2">
                                                        <i class="fas fa-map-marker-alt"></i>
                                                        <small><?php echo htmlspecialchars(substr($supplier['address'], 0, 50)) . (strlen($supplier['address']) > 50 ? '...' : ''); ?></small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="supplier-stats">
                                                <div class="stat-item">
                                                    <div class="stat-value text-primary">Rs. <?php echo number_format($supplier['total_purchases'] ?? 0, 0); ?></div>
                                                    <div class="stat-label">Purchases</div>
                                                </div>
                                                <div class="stat-item">
                                                    <div class="stat-value text-success">Rs. <?php echo number_format($supplier['total_paid'] ?? 0, 0); ?></div>
                                                    <div class="stat-label">Paid</div>
                                                </div>
                                                <div class="stat-item">
                                                    <div class="stat-value text-warning">Rs. <?php echo number_format(($supplier['total_purchases'] ?? 0) - ($supplier['total_paid'] ?? 0), 0); ?></div>
                                                    <div class="stat-label">Balance</div>
                                                </div>
                                                <div class="stat-item">
                                                    <div class="stat-value text-info"><?php echo number_format($supplier['total_items'] ?? 0); ?></div>
                                                    <div class="stat-label">Items</div>
                                                </div>
                                            </div>
                                            
                                            <div class="mt-3 text-center">
                                                <a href="supplier_details.php?id=<?php echo $supplier['supplier_id']; ?>" class="btn btn-sm btn-outline-primary btn-action">
                                                    <i class="fas fa-eye me-1"></i>View
                                                </a>
                                                <a href="edit_supplier.php?id=<?php echo $supplier['id']; ?>" class="btn btn-sm btn-outline-warning btn-action">
                                                    <i class="fas fa-edit me-1"></i>Edit
                                                </a>
                                                <a href="add_purchase.php?supplier=<?php echo $supplier['supplier_id']; ?>" class="btn btn-sm btn-outline-success btn-action">
                                                    <i class="fas fa-plus me-1"></i>Purchase
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="empty-state">
                                    <i class="fas fa-truck"></i>
                                    <h4>No Suppliers Found</h4>
                                    <p class="text-muted mb-4">
                                        <?php if ($search || $status_filter || $payment_filter): ?>
                                            No suppliers match your search criteria. Try adjusting your filters.
                                        <?php else: ?>
                                            Start by adding your first supplier to the system.
                                        <?php endif; ?>
                                    </p>
                                    <?php if (!$search && !$status_filter && !$payment_filter): ?>
                                        <a href="add_supplier.php" class="btn btn-primary btn-lg">
                                            <i class="fas fa-plus me-2"></i>Add First Supplier
                                        </a>
                                    <?php else: ?>
                                        <a href="suppliers.php" class="btn btn-outline-primary">
                                            <i class="fas fa-times me-2"></i>Clear Filters
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/suppliers.js"></script>
</body>
</html>
