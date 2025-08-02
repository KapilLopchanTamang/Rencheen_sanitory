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

// Get supplier ID from URL if provided
$selected_supplier = $_GET['supplier'] ?? '';

// Get supplier details if ID provided
$supplier_info = null;
if ($selected_supplier) {
    $supplier_info = $supplierManager->getSupplier($selected_supplier);
}

// Get all active suppliers for dropdown
try {
    $suppliers = $supplierManager->getSuppliers(1, '', 'active');
} catch (Exception $e) {
    $suppliers = [];
    $error_message = "Error loading suppliers: " . $e->getMessage();
}

// Get form data if validation errors occurred
$form_data = $_SESSION['form_data'] ?? [];
$validation_errors = $_SESSION['validation_errors'] ?? [];
unset($_SESSION['form_data'], $_SESSION['validation_errors']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Payment - Billing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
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
        }
        .form-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .info-card {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 15px;
        }
        .required {
            color: #dc3545;
        }
        .supplier-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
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
                            <a class="nav-link" href="../inventory/inventory.php">
                                <i class="fas fa-boxes me-2"></i>Inventory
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
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Add Payment to Supplier</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="suppliers.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Suppliers
                        </a>
                    </div>
                </div>

                <!-- Validation Errors -->
                <?php if (!empty($validation_errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <h6><i class="fas fa-exclamation-triangle me-2"></i>Please fix the following errors:</h6>
                        <ul class="mb-0">
                            <?php foreach ($validation_errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card form-card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-money-bill me-2"></i>Payment Details</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="process_payment.php" class="needs-validation" novalidate>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="supplier_id" class="form-label">
                                                Select Supplier <span class="required">*</span>
                                            </label>
                                            <select class="form-select" id="supplier_id" name="supplier_id" required>
                                                <option value="">Choose a supplier...</option>
                                                <?php foreach ($suppliers as $supplier): ?>
                                                    <option value="<?php echo $supplier['supplier_id']; ?>" 
                                                            data-name="<?php echo htmlspecialchars($supplier['name']); ?>"
                                                            data-purchases="<?php echo $supplier['total_purchases']; ?>"
                                                            data-paid="<?php echo $supplier['total_paid']; ?>"
                                                            data-pending="<?php echo $supplier['total_purchases'] - $supplier['total_paid']; ?>"
                                                            <?php echo ($form_data['supplier_id'] ?? $selected_supplier) == $supplier['supplier_id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($supplier['name']); ?> (<?php echo $supplier['supplier_id']; ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="invalid-feedback">
                                                Please select a supplier.
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="payment_date" class="form-label">
                                                Payment Date <span class="required">*</span>
                                            </label>
                                            <input type="date" class="form-control" id="payment_date" name="payment_date" 
                                                   value="<?php echo $form_data['payment_date'] ?? date('Y-m-d'); ?>" 
                                                   required>
                                            <div class="invalid-feedback">
                                                Please provide a valid payment date.
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Supplier Info Display -->
                                    <div id="supplierInfo" class="supplier-info" style="display: none;">
                                        <h6><i class="fas fa-info-circle me-2"></i>Supplier Balance</h6>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <small class="text-muted">Total Purchases</small>
                                                <div class="fw-bold">Rs. <span id="totalPurchases">0.00</span></div>
                                            </div>
                                            <div class="col-md-4">
                                                <small class="text-muted">Total Paid</small>
                                                <div class="fw-bold text-success">Rs. <span id="totalPaid">0.00</span></div>
                                            </div>
                                            <div class="col-md-4">
                                                <small class="text-muted">Pending Amount</small>
                                                <div class="fw-bold text-danger">Rs. <span id="pendingAmount">0.00</span></div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="amount" class="form-label">
                                                Payment Amount (Rs.) <span class="required">*</span>
                                            </label>
                                            <input type="number" class="form-control" id="amount" name="amount" 
                                                   value="<?php echo $form_data['amount'] ?? ''; ?>" 
                                                   step="0.01" min="0.01" required>
                                            <div class="invalid-feedback">
                                                Please provide a valid payment amount.
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="payment_method" class="form-label">
                                                Payment Method <span class="required">*</span>
                                            </label>
                                            <select class="form-select" id="payment_method" name="payment_method" required>
                                                <option value="">Select method...</option>
                                                <option value="cash" <?php echo ($form_data['payment_method'] ?? '') == 'cash' ? 'selected' : ''; ?>>Cash</option>
                                                <option value="bank_transfer" <?php echo ($form_data['payment_method'] ?? '') == 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                                                <option value="cheque" <?php echo ($form_data['payment_method'] ?? '') == 'cheque' ? 'selected' : ''; ?>>Cheque</option>
                                                <option value="online" <?php echo ($form_data['payment_method'] ?? '') == 'online' ? 'selected' : ''; ?>>Online Payment</option>
                                                <option value="other" <?php echo ($form_data['payment_method'] ?? '') == 'other' ? 'selected' : ''; ?>>Other</option>
                                            </select>
                                            <div class="invalid-feedback">
                                                Please select a payment method.
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="reference_number" class="form-label">Reference Number</label>
                                        <input type="text" class="form-control" id="reference_number" name="reference_number" 
                                               value="<?php echo htmlspecialchars($form_data['reference_number'] ?? ''); ?>" 
                                               maxlength="100" placeholder="Transaction ID, Cheque number, etc.">
                                        <div class="form-text">Optional - Transaction reference or cheque number</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="notes" class="form-label">Notes</label>
                                        <textarea class="form-control" id="notes" name="notes" 
                                                  rows="3" maxlength="500"><?php echo htmlspecialchars($form_data['notes'] ?? ''); ?></textarea>
                                        <div class="form-text">Optional - Additional payment details</div>
                                    </div>
                                    
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <a href="suppliers.php" class="btn btn-secondary me-md-2">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </a>
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-save me-2"></i>Record Payment
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card info-card">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="fas fa-info-circle me-2"></i>Payment Information
                                </h6>
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <i class="fas fa-check me-2"></i>
                                        <small>Select supplier to see balance</small>
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check me-2"></i>
                                        <small>Amount and method are required</small>
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check me-2"></i>
                                        <small>Reference number is optional</small>
                                    </li>
                                    <li class="mb-0">
                                        <i class="fas fa-check me-2"></i>
                                        <small>Payment will update supplier balance</small>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="card mt-3">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="fas fa-lightbulb me-2"></i>Payment Methods
                                </h6>
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <small><strong>Cash:</strong> Direct cash payment</small>
                                    </li>
                                    <li class="mb-2">
                                        <small><strong>Bank Transfer:</strong> Electronic transfer</small>
                                    </li>
                                    <li class="mb-2">
                                        <small><strong>Cheque:</strong> Bank cheque payment</small>
                                    </li>
                                    <li class="mb-0">
                                        <small><strong>Online:</strong> Digital payment platforms</small>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Bootstrap form validation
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

            // Supplier selection handling
            const supplierSelect = document.getElementById('supplier_id');
            const supplierInfo = document.getElementById('supplierInfo');
            const amountInput = document.getElementById('amount');

            supplierSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                
                if (this.value) {
                    const purchases = parseFloat(selectedOption.dataset.purchases) || 0;
                    const paid = parseFloat(selectedOption.dataset.paid) || 0;
                    const pending = parseFloat(selectedOption.dataset.pending) || 0;
                    
                    document.getElementById('totalPurchases').textContent = purchases.toFixed(2);
                    document.getElementById('totalPaid').textContent = paid.toFixed(2);
                    document.getElementById('pendingAmount').textContent = pending.toFixed(2);
                    
                    // Suggest pending amount as payment
                    if (pending > 0) {
                        amountInput.value = pending.toFixed(2);
                    }
                    
                    supplierInfo.style.display = 'block';
                } else {
                    supplierInfo.style.display = 'none';
                    amountInput.value = '';
                }
            });

            // Initialize if supplier is pre-selected
            if (supplierSelect.value) {
                supplierSelect.dispatchEvent(new Event('change'));
            }
        });
    </script>
</body>
</html>
