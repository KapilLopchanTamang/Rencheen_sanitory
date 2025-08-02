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

// Get supplier ID
$supplier_id = $_GET['id'] ?? null;
if (!$supplier_id) {
    $_SESSION['error_message'] = "Supplier ID is required.";
    header("Location: suppliers.php");
    exit();
}

$supplierManager = new SupplierManager();

// Get supplier details
try {
    $details = $supplierManager->getSupplierDetails($supplier_id);
    if (!$details) {
        $_SESSION['error_message'] = "Supplier not found.";
        header("Location: suppliers.php");
        exit();
    }
    
    $supplier = $details['supplier'];
    $purchases = $details['purchases'];
    $payments = $details['payments'];
} catch (Exception $e) {
    $_SESSION['error_message'] = "Error loading supplier details: " . $e->getMessage();
    header("Location: suppliers.php");
    exit();
}

// Calculate totals
$total_purchases = array_sum(array_column($purchases, 'total_cost'));
$total_paid = array_sum(array_column($payments, 'amount'));
$pending_amount = $total_purchases - $total_paid;
$total_items = array_sum(array_column($purchases, 'quantity'));

// Determine payment status
$payment_status = 'pending';
if ($total_paid >= $total_purchases && $total_purchases > 0) {
    $payment_status = 'paid';
} elseif ($total_paid > 0) {
    $payment_status = 'partial';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Details - <?php echo htmlspecialchars($supplier['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .details-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #00d4aa 0%, #00b894 100%);
            color: white;
            border-radius: 15px;
            border: none;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-card-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .stat-card-warning {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }
        
        .stat-card-info {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
        }
        
        .chart-container {
            position: relative;
            height: 300px;
        }
        
        .payment-status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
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
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 212, 170, 0.4);
        }
        
        .btn-outline-secondary {
            border-color: #00d4aa;
            color: #00d4aa;
            border-radius: 25px;
        }
        
        .btn-outline-secondary:hover {
            background-color: #00d4aa;
            border-color: #00d4aa;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(0, 212, 170, 0.1);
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
                                <h1 class="h2 mb-2"><?php echo htmlspecialchars($supplier['name']); ?></h1>
                                <p class="mb-0 opacity-75">Supplier ID: <?php echo htmlspecialchars($supplier['supplier_id']); ?></p>
                            </div>
                            <div>
                                <a href="suppliers.php" class="btn btn-outline-secondary me-2">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Suppliers
                                </a>
                                <a href="edit_supplier.php?id=<?php echo $supplier['id']; ?>" class="btn btn-light">
                                    <i class="fas fa-edit me-2"></i>Edit Supplier
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Supplier Info and Payment Status -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <div class="card details-card">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Supplier Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Supplier ID:</strong> <?php echo htmlspecialchars($supplier['supplier_id']); ?></p>
                                            <p><strong>Name:</strong> <?php echo htmlspecialchars($supplier['name']); ?></p>
                                            <p><strong>Phone:</strong> 
                                                <a href="tel:<?php echo htmlspecialchars($supplier['phone']); ?>" class="text-decoration-none">
                                                    <?php echo htmlspecialchars($supplier['phone']); ?>
                                                </a>
                                            </p>
                                            <?php if (!empty($supplier['email'])): ?>
                                                <p><strong>Email:</strong> 
                                                    <a href="mailto:<?php echo htmlspecialchars($supplier['email']); ?>" class="text-decoration-none">
                                                        <?php echo htmlspecialchars($supplier['email']); ?>
                                                    </a>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-6">
                                            <?php if (!empty($supplier['address'])): ?>
                                                <p><strong>Address:</strong><br><?php echo nl2br(htmlspecialchars($supplier['address'])); ?></p>
                                            <?php endif; ?>
                                            <p><strong>Status:</strong> 
                                                <span class="badge bg-<?php echo $supplier['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                    <?php echo ucfirst($supplier['status']); ?>
                                                </span>
                                            </p>
                                            <p><strong>Created:</strong> <?php echo date('M j, Y g:i A', strtotime($supplier['created_at'])); ?></p>
                                            <p><strong>Last Updated:</strong> <?php echo date('M j, Y g:i A', strtotime($supplier['updated_at'])); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <h6 class="card-title">Payment Status</h6>
                                    <?php
                                    $badgeClass = $payment_status == 'paid' ? 'success' : 
                                                 ($payment_status == 'partial' ? 'warning' : 'danger');
                                    ?>
                                    <h3 class="mb-0">
                                        <span class="badge bg-<?php echo $badgeClass; ?> payment-status-badge fs-6">
                                            <?php echo ucfirst($payment_status); ?>
                                        </span>
                                    </h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card stat-card-info">
                                <div class="card-body text-center text-white">
                                    <i class="fas fa-boxes fa-2x mb-2"></i>
                                    <h4 class="mb-0"><?php echo number_format($total_items); ?></h4>
                                    <small>Total Items</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card stat-card">
                                <div class="card-body text-center text-white">
                                    <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                                    <h4 class="mb-0">Rs. <?php echo number_format($total_purchases, 2); ?></h4>
                                    <small>Total Purchases</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card stat-card-success">
                                <div class="card-body text-center text-white">
                                    <i class="fas fa-check-circle fa-2x mb-2"></i>
                                    <h4 class="mb-0">Rs. <?php echo number_format($total_paid, 2); ?></h4>
                                    <small>Paid Amount</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card stat-card-warning">
                                <div class="card-body text-center text-white">
                                    <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                                    <h4 class="mb-0">Rs. <?php echo number_format($pending_amount, 2); ?></h4>
                                    <small>Pending Amount</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Row -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card details-card">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Payment Overview</h5>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="paymentChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card details-card">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Purchase Timeline</h5>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="timelineChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Purchases Table -->
                    <div class="card details-card mb-4">
                        <div class="card-header bg-light d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Purchase History</h5>
                            <a href="add_purchase.php?supplier=<?php echo $supplier['supplier_id']; ?>" class="btn btn-sm btn-success">
                                <i class="fas fa-plus me-2"></i>Add Purchase
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($purchases)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-shopping-cart"></i>
                                    <h6>No purchases found</h6>
                                    <p class="text-muted">Start by adding the first purchase from this supplier.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Purchase ID</th>
                                                <th>Item</th>
                                                <th>Quantity</th>
                                                <th>Unit Cost</th>
                                                <th>Total Cost</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($purchases as $purchase): ?>
                                                <tr>
                                                    <td><code><?php echo htmlspecialchars($purchase['purchase_id']); ?></code></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($purchase['item_name']); ?></strong>
                                                        <?php if (!empty($purchase['item_description'])): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($purchase['item_description']); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><span class="badge bg-info"><?php echo number_format($purchase['quantity']); ?></span></td>
                                                    <td>Rs. <?php echo number_format($purchase['unit_cost'], 2); ?></td>
                                                    <td><strong>Rs. <?php echo number_format($purchase['total_cost'], 2); ?></strong></td>
                                                    <td><?php echo date('M j, Y', strtotime($purchase['purchase_date'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Payments Table -->
                    <div class="card details-card">
                        <div class="card-header bg-light d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-money-bill me-2"></i>Payment History</h5>
                            <a href="add_payment.php?supplier=<?php echo $supplier['supplier_id']; ?>" class="btn btn-sm btn-info">
                                <i class="fas fa-plus me-2"></i>Add Payment
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($payments)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-money-bill"></i>
                                    <h6>No payments found</h6>
                                    <p class="text-muted">Start by recording the first payment to this supplier.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Payment ID</th>
                                                <th>Amount</th>
                                                <th>Method</th>
                                                <th>Reference</th>
                                                <th>Date</th>
                                                <th>Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($payments as $payment): ?>
                                                <tr>
                                                    <td><code><?php echo htmlspecialchars($payment['payment_id']); ?></code></td>
                                                    <td><strong class="text-success">Rs. <?php echo number_format($payment['amount'], 2); ?></strong></td>
                                                    <td>
                                                        <span class="badge bg-secondary">
                                                            <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($payment['reference_number'])): ?>
                                                            <code><?php echo htmlspecialchars($payment['reference_number']); ?></code>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('M j, Y', strtotime($payment['payment_date'])); ?></td>
                                                    <td>
                                                        <?php if (!empty($payment['notes'])): ?>
                                                            <?php echo htmlspecialchars($payment['notes']); ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Payment Overview Chart
        const paymentCtx = document.getElementById('paymentChart').getContext('2d');
        const paymentChart = new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: ['Paid', 'Pending'],
                datasets: [{
                    data: [
                        <?php echo $total_paid; ?>,
                        <?php echo $pending_amount; ?>
                    ],
                    backgroundColor: ['#28a745', '#dc3545'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Purchase Timeline Chart
        const timelineCtx = document.getElementById('timelineChart').getContext('2d');
        
        // Prepare timeline data
        const purchaseData = <?php echo json_encode($purchases); ?>;
        const monthlyData = {};
        
        purchaseData.forEach(purchase => {
            const date = new Date(purchase.purchase_date);
            const monthKey = date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0');
            
            if (!monthlyData[monthKey]) {
                monthlyData[monthKey] = 0;
            }
            monthlyData[monthKey] += parseFloat(purchase.total_cost);
        });
        
        const sortedMonths = Object.keys(monthlyData).sort();
        const timelineLabels = sortedMonths.map(month => {
            const [year, monthNum] = month.split('-');
            const date = new Date(year, monthNum - 1);
            return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
        });
        const timelineValues = sortedMonths.map(month => monthlyData[month]);

        const timelineChart = new Chart(timelineCtx, {
            type: 'line',
            data: {
                labels: timelineLabels,
                datasets: [{
                    label: 'Monthly Purchases (Rs.)',
                    data: timelineValues,
                    borderColor: '#00d4aa',
                    backgroundColor: 'rgba(0, 212, 170, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rs. ' + value.toFixed(2);
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>
