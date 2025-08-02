<?php
require_once '../../includes/auth.php';
require_once '../../includes/customer_functions.php';

$auth = new Auth();
$auth->requireLogin();

$admin_info = $auth->getAdminInfo();
$customerManager = new CustomerManager();

// Get customer ID from URL
$customer_id = $_GET['id'] ?? '';

if (empty($customer_id)) {
    $_SESSION['error_message'] = 'Invalid customer ID';
    header("Location: list.php");
    exit;
}

// Get customer details
$details = $customerManager->getCustomerDetails($customer_id);

if (!$details) {
    $_SESSION['error_message'] = 'Customer not found';
    header("Location: list.php");
    exit;
}

$customer = $details['customer'];
$purchases = $details['purchases'];
$payments = $details['payments'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Details - Billing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <link href="../../assets/css/customers.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../dashboard.php">
                <i class="fas fa-receipt"></i> Billing System
            </a>
            
            <button class="navbar-toggler d-md-none" type="button" onclick="toggleMobileMenu()">
                <span class="navbar-toggler-icon"></span>
            </button>
            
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
                        <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar" id="sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="../dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="list.php">
                                <i class="fas fa-users"></i> Customers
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-user"></i> Customer Details
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="list.php" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-arrow-left"></i> Back to Customers
                        </a>
                        <a href="edit_customer.php?id=<?php echo $customer['customer_id']; ?>" class="btn btn-warning">
                            <i class="fas fa-edit"></i> Edit Customer
                        </a>
                    </div>
                </div>

                <div class="row">
                    <!-- Customer Information -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-user"></i> Customer Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="customer-detail-item">
                                    <strong>Customer ID:</strong>
                                    <span class="text-primary"><?php echo htmlspecialchars($customer['customer_id']); ?></span>
                                </div>
                                <div class="customer-detail-item">
                                    <strong>Name:</strong>
                                    <span><?php echo htmlspecialchars($customer['name']); ?></span>
                                </div>
                                <?php if (!empty($customer['email'])): ?>
                                <div class="customer-detail-item">
                                    <strong>Email:</strong>
                                    <span><?php echo htmlspecialchars($customer['email']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($customer['phone'])): ?>
                                <div class="customer-detail-item">
                                    <strong>Phone:</strong>
                                    <span><?php echo htmlspecialchars($customer['phone']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($customer['address'])): ?>
                                <div class="customer-detail-item">
                                    <strong>Address:</strong>
                                    <span><?php echo htmlspecialchars($customer['address']); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="customer-detail-item">
                                    <strong>Status:</strong>
                                    <span class="badge bg-<?php echo $customer['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($customer['status']); ?>
                                    </span>
                                </div>
                                <div class="customer-detail-item">
                                    <strong>Member Since:</strong>
                                    <span><?php echo date('F j, Y', strtotime($customer['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Summary -->
                        <div class="card mt-3">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-money-bill-wave"></i> Payment Summary</h6>
                            </div>
                            <div class="card-body">
                                <div class="payment-summary-item">
                                    <div class="d-flex justify-content-between">
                                        <strong>Total Amount:</strong>
                                        <span class="text-primary">रू <?php echo number_format($customer['total_amount'], 2); ?></span>
                                    </div>
                                </div>
                                <div class="payment-summary-item">
                                    <div class="d-flex justify-content-between">
                                        <strong>Paid Amount:</strong>
                                        <span class="text-success">रू <?php echo number_format($customer['paid_amount'], 2); ?></span>
                                    </div>
                                </div>
                                <div class="payment-summary-item">
                                    <div class="d-flex justify-content-between">
                                        <strong>Pending Amount:</strong>
                                        <span class="text-warning">रू <?php echo number_format($customer['pending_amount'], 2); ?></span>
                                    </div>
                                </div>
                                <hr>
                                <div class="payment-summary-item">
                                    <div class="d-flex justify-content-between">
                                        <strong>Payment Status:</strong>
                                        <?php
                                        $payment_colors = [
                                            'paid' => 'success',
                                            'partial' => 'warning',
                                            'pending' => 'info',
                                            'overdue' => 'danger'
                                        ];
                                        $color = $payment_colors[$customer['payment_status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?php echo $color; ?>">
                                            <?php echo ucfirst($customer['payment_status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Purchases and Payments -->
                    <div class="col-md-8">
                        <!-- Purchases Tab -->
                        <ul class="nav nav-tabs" id="customerTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="purchases-tab" data-bs-toggle="tab" data-bs-target="#purchases" type="button" role="tab">
                                    <i class="fas fa-shopping-cart"></i> Purchases (<?php echo count($purchases); ?>)
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="payments-tab" data-bs-toggle="tab" data-bs-target="#payments" type="button" role="tab">
                                    <i class="fas fa-money-bill-wave"></i> Payments (<?php echo count($payments); ?>)
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content" id="customerTabsContent">
                            <!-- Purchases Tab Content -->
                            <div class="tab-pane fade show active" id="purchases" role="tabpanel">
                                <div class="card">
                                    <div class="card-body p-0">
                                        <?php if (empty($purchases)): ?>
                                            <div class="text-center py-4">
                                                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">No purchases found</p>
                                            </div>
                                        <?php else: ?>
                                            <div class="table-responsive">
                                                <table class="table table-hover mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>Purchase ID</th>
                                                            <th>Item</th>
                                                            <th>Quantity</th>
                                                            <th>Unit Price</th>
                                                            <th>Total</th>
                                                            <th>Date</th>
                                                            <th>Status</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($purchases as $purchase): ?>
                                                            <tr>
                                                                <td>
                                                                    <strong><?php echo htmlspecialchars($purchase['purchase_id']); ?></strong>
                                                                </td>
                                                                <td>
                                                                    <div>
                                                                        <strong><?php echo htmlspecialchars($purchase['item_name']); ?></strong>
                                                                        <?php if (!empty($purchase['item_description'])): ?>
                                                                            <br><small class="text-muted"><?php echo htmlspecialchars($purchase['item_description']); ?></small>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                </td>
                                                                <td><?php echo number_format($purchase['quantity']); ?></td>
                                                                <td>रू <?php echo number_format($purchase['unit_price'], 2); ?></td>
                                                                <td><strong>रू <?php echo number_format($purchase['total_price'], 2); ?></strong></td>
                                                                <td><?php echo date('M j, Y', strtotime($purchase['purchase_date'])); ?></td>
                                                                <td>
                                                                    <span class="badge bg-<?php echo $purchase['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                                        <?php echo ucfirst($purchase['status']); ?>
                                                                    </span>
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

                            <!-- Payments Tab Content -->
                            <div class="tab-pane fade" id="payments" role="tabpanel">
                                <div class="card">
                                    <div class="card-body p-0">
                                        <?php if (empty($payments)): ?>
                                            <div class="text-center py-4">
                                                <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">No payments found</p>
                                            </div>
                                        <?php else: ?>
                                            <div class="table-responsive">
                                                <table class="table table-hover mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>Payment ID</th>
                                                            <th>Amount</th>
                                                            <th>Method</th>
                                                            <th>Date</th>
                                                            <th>Reference</th>
                                                            <th>Notes</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($payments as $payment): ?>
                                                            <tr>
                                                                <td>
                                                                    <strong><?php echo htmlspecialchars($payment['payment_id']); ?></strong>
                                                                </td>
                                                                <td>
                                                                    <strong class="text-success">रू <?php echo number_format($payment['amount'], 2); ?></strong>
                                                                </td>
                                                                <td>
                                                                    <span class="badge bg-info">
                                                                        <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?>
                                                                    </span>
                                                                </td>
                                                                <td><?php echo date('M j, Y', strtotime($payment['payment_date'])); ?></td>
                                                                <td>
                                                                    <?php if (!empty($payment['reference_number'])): ?>
                                                                        <code><?php echo htmlspecialchars($payment['reference_number']); ?></code>
                                                                    <?php else: ?>
                                                                        <span class="text-muted">-</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td>
                                                                    <?php if (!empty($payment['notes'])): ?>
                                                                        <small><?php echo htmlspecialchars($payment['notes']); ?></small>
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
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/dashboard.js"></script>
    <script>
        function toggleMobileMenu() {
            const sidebar = document.getElementById("sidebar");
            if (sidebar) {
                sidebar.classList.toggle("show");
            }
        }
    </script>
</body>
</html>
