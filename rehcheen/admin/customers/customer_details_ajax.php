<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/customer_functions.php';

$auth = new Auth();
$auth->requireLogin();

$customer_id = $_GET['customer_id'] ?? '';

if (empty($customer_id)) {
    echo '<div class="alert alert-danger">Customer ID is required</div>';
    exit;
}

$customerManager = new CustomerManager();
$details = $customerManager->getCustomerDetails($customer_id);

if (!$details) {
    echo '<div class="alert alert-danger">Customer not found</div>';
    exit;
}

$customer = $details['customer'];
$purchases = $details['purchases'];
$payments = $details['payments'];
?>

<div class="row">
    <!-- Customer Information -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-user"></i> Customer Information</h6>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr>
                        <td><strong>Customer ID:</strong></td>
                        <td><?php echo htmlspecialchars($customer['customer_id']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Name:</strong></td>
                        <td><?php echo htmlspecialchars($customer['name']); ?></td>
                    </tr>
                    <?php if ($customer['email']): ?>
                    <tr>
                        <td><strong>Email:</strong></td>
                        <td><?php echo htmlspecialchars($customer['email']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($customer['phone']): ?>
                    <tr>
                        <td><strong>Phone:</strong></td>
                        <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($customer['address']): ?>
                    <tr>
                        <td><strong>Address:</strong></td>
                        <td><?php echo htmlspecialchars($customer['address']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td><strong>Status:</strong></td>
                        <td>
                            <span class="badge bg-<?php echo $customer['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($customer['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Created:</strong></td>
                        <td><?php echo date('M d, Y', strtotime($customer['created_at'])); ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Financial Summary -->
        <div class="card mt-3">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-money-bill-wave"></i> Financial Summary</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-12 mb-2">
                        <div class="border rounded p-2">
                            <div class="text-primary h5">Rs. <?php echo number_format($customer['total_amount'], 2); ?></div>
                            <small class="text-muted">Total Amount</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-2">
                            <div class="text-success h6">Rs. <?php echo number_format($customer['paid_amount'], 2); ?></div>
                            <small class="text-muted">Paid</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-2">
                            <div class="text-warning h6">Rs. <?php echo number_format($customer['pending_amount'], 2); ?></div>
                            <small class="text-muted">Pending</small>
                        </div>
                    </div>
                </div>
                <div class="mt-2 text-center">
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

    <!-- Purchases and Payments -->
    <div class="col-md-8">
        <!-- Purchases -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-shopping-cart"></i> Purchase History</h6>
            </div>
            <div class="card-body">
                <?php if (empty($purchases)): ?>
                    <p class="text-muted text-center">No purchases found</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Purchase ID</th>
                                    <th>Item</th>
                                    <th>Qty</th>
                                    <th>Unit Price</th>
                                    <th>Total</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($purchases as $purchase): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($purchase['purchase_id']); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($purchase['item_name']); ?></strong>
                                            <?php if ($purchase['item_description']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($purchase['item_description']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $purchase['quantity']; ?></td>
                                        <td>Rs. <?php echo number_format($purchase['unit_price'], 2); ?></td>
                                        <td><strong>Rs. <?php echo number_format($purchase['total_price'], 2); ?></strong></td>
                                        <td><?php echo date('M d, Y', strtotime($purchase['purchase_date'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Payments -->
        <div class="card mt-3">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-money-bill-wave"></i> Payment History</h6>
            </div>
            <div class="card-body">
                <?php if (empty($payments)): ?>
                    <p class="text-muted text-center">No payments found</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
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
                                        <td><?php echo htmlspecialchars($payment['payment_id']); ?></td>
                                        <td><strong class="text-success">Rs. <?php echo number_format($payment['amount'], 2); ?></strong></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($payment['reference_number'] ?? 'N/A'); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($payment['notes'] ?? ''); ?></td>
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
