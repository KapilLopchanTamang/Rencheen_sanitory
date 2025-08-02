<?php
session_start();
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
$customer = $customerManager->getCustomer($customer_id);

if (!$customer) {
    $_SESSION['error_message'] = 'Customer not found';
    header("Location: list.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer - Billing System</title>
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
                        <i class="fas fa-user-edit"></i> Edit Customer
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="list.php" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-arrow-left"></i> Back to Customers
                        </a>
                        <a href="details.php?id=<?php echo $customer['customer_id']; ?>" class="btn btn-info">
                            <i class="fas fa-eye"></i> View Details
                        </a>
                    </div>
                </div>

                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($_SESSION['error_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>

                <div class="row">
                    <!-- Customer Form -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-user-edit"></i> Customer Information</h5>
                            </div>
                            <div class="card-body">
                                <form action="process_customer.php" method="POST" id="editCustomerForm">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="customer_id" value="<?php echo htmlspecialchars($customer['customer_id']); ?>">
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="customerName" class="form-label">Customer Name *</label>
                                                <input type="text" class="form-control" id="customerName" name="name" value="<?php echo htmlspecialchars($customer['name']); ?>" required>
                                                <div class="invalid-feedback">
                                                    Please provide a valid customer name.
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="customerEmail" class="form-label">Email Address</label>
                                                <input type="email" class="form-control" id="customerEmail" name="email" value="<?php echo htmlspecialchars($customer['email'] ?? ''); ?>">
                                                <div class="invalid-feedback">
                                                    Please provide a valid email address.
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="customerPhone" class="form-label">Phone Number</label>
                                                <input type="tel" class="form-control" id="customerPhone" name="phone" value="<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>" placeholder="e.g., 9841234567">
                                                <div class="invalid-feedback">
                                                    Please provide a valid phone number.
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="customerStatus" class="form-label">Status</label>
                                                <select class="form-select" id="customerStatus" name="status">
                                                    <option value="active" <?php echo $customer['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="inactive" <?php echo $customer['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="customerAddress" class="form-label">Address</label>
                                        <textarea class="form-control" id="customerAddress" name="address" rows="3" placeholder="Enter customer address"><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea>
                                        <div class="invalid-feedback">
                                            Please provide a valid address.
                                        </div>
                                    </div>

                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <a href="list.php" class="btn btn-secondary me-md-2">
                                            <i class="fas fa-times"></i> Cancel
                                        </a>
                                        <button type="submit" class="btn btn-warning">
                                            <i class="fas fa-save"></i> Update Customer
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Customer Summary -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-info-circle"></i> Customer Summary</h6>
                            </div>
                            <div class="card-body">
                                <div class="customer-summary-item">
                                    <strong>Customer ID:</strong>
                                    <span class="text-primary"><?php echo htmlspecialchars($customer['customer_id']); ?></span>
                                </div>
                                <div class="customer-summary-item">
                                    <strong>Member Since:</strong>
                                    <span><?php echo date('F j, Y', strtotime($customer['created_at'])); ?></span>
                                </div>
                                <div class="customer-summary-item">
                                    <strong>Last Updated:</strong>
                                    <span><?php echo date('F j, Y g:i A', strtotime($customer['updated_at'])); ?></span>
                                </div>
                                <hr>
                                <div class="customer-summary-item">
                                    <strong>Total Amount:</strong>
                                    <span class="text-primary">रू <?php echo number_format($customer['total_amount'], 2); ?></span>
                                </div>
                                <div class="customer-summary-item">
                                    <strong>Paid Amount:</strong>
                                    <span class="text-success">रू <?php echo number_format($customer['paid_amount'], 2); ?></span>
                                </div>
                                <div class="customer-summary-item">
                                    <strong>Pending Amount:</strong>
                                    <span class="text-warning">रू <?php echo number_format($customer['pending_amount'], 2); ?></span>
                                </div>
                                <div class="customer-summary-item">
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
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/dashboard.js"></script>
    <script>
        // Form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();

        // Phone number formatting
        document.getElementById('customerPhone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 10) {
                value = value.substring(0, 10);
            }
            e.target.value = value;
        });

        function toggleMobileMenu() {
            const sidebar = document.getElementById("sidebar");
            if (sidebar) {
                sidebar.classList.toggle("show");
            }
        }
    </script>
</body>
</html>
