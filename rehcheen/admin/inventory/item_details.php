<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/inventory_functions.php';

$auth = new Auth();
$auth->requireLogin();

$admin_info = $auth->getAdminInfo();
$inventoryManager = new InventoryManager();

$item_id = $_GET['item_id'] ?? '';

if (empty($item_id)) {
    header("Location: inventory.php");
    exit;
}

$item = $inventoryManager->getItemById($item_id);
$transactions = $inventoryManager->getItemTransactions($item_id);

if (!$item) {
    $_SESSION['error_message'] = 'Item not found';
    header("Location: inventory.php");
    exit;
}

// Calculate stock status
$stock_status = 'normal';
if ($item['current_stock'] == 0) {
    $stock_status = 'out_of_stock';
} elseif ($item['current_stock'] <= $item['minimum_stock']) {
    $stock_status = 'low_stock';
} elseif ($item['current_stock'] > $item['maximum_stock']) {
    $stock_status = 'overstock';
}

// Calculate profit margin
$profit_margin = 0;
if ($item['unit_cost'] > 0 && $item['selling_price'] > 0) {
    $profit_margin = (($item['selling_price'] - $item['unit_cost']) / $item['selling_price']) * 100;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($item['name']); ?> - Item Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .item-header {
            background: linear-gradient(135deg, #00d4aa 0%, #00b894 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .stock-indicator-large {
            height: 8px;
            background-color: rgba(255,255,255,0.3);
            border-radius: 4px;
            overflow: hidden;
        }
        
        .stock-bar-large {
            height: 100%;
            transition: width 0.3s ease;
        }
        
        .transaction-card {
            border-left: 4px solid #00d4aa;
            transition: transform 0.2s ease;
        }
        
        .transaction-card:hover {
            transform: translateX(5px);
        }
        
        .transaction-purchase { border-left-color: #28a745; }
        .transaction-sale { border-left-color: #dc3545; }
        .transaction-adjustment { border-left-color: #ffc107; }
        .transaction-return { border-left-color: #17a2b8; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../dashboard.php">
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
                        <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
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
                            <a class="nav-link" href="../dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../customers/list.php">
                                <i class="fas fa-users"></i> Customers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../suppliers/suppliers.php">
                                <i class="fas fa-truck"></i> Suppliers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="inventory.php">
                                <i class="fas fa-boxes"></i> Inventory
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
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <!-- Header -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="inventory.php">Inventory</a></li>
                            <li class="breadcrumb-item active"><?php echo htmlspecialchars($item['name']); ?></li>
                        </ol>
                    </nav>
                    <div class="btn-toolbar">
                        <a href="edit_item.php?item_id=<?php echo urlencode($item['item_id']); ?>" class="btn btn-outline-primary me-2">
                            <i class="fas fa-edit"></i> Edit Item
                        </a>
                        <button type="button" class="btn btn-outline-success" 
                                onclick="adjustStock('<?php echo $item['item_id']; ?>', '<?php echo htmlspecialchars($item['name']); ?>', <?php echo $item['current_stock']; ?>)">
                            <i class="fas fa-edit"></i> Adjust Stock
                        </button>
                    </div>
                </div>

                <!-- Item Header -->
                <div class="item-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="mb-2"><?php echo htmlspecialchars($item['name']); ?></h1>
                            <p class="mb-2 opacity-75"><?php echo htmlspecialchars($item['item_id']); ?></p>
                            <?php if ($item['description']): ?>
                                <p class="mb-3 opacity-90"><?php echo htmlspecialchars($item['description']); ?></p>
                            <?php endif; ?>
                            
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <?php if ($item['category']): ?>
                                    <span class="badge bg-light text-dark">
                                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($item['category']); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <span class="badge bg-light text-dark">
                                    <i class="fas fa-balance-scale"></i> <?php echo htmlspecialchars($item['unit']); ?>
                                </span>
                                
                                <?php if ($item['supplier_name']): ?>
                                    <span class="badge bg-light text-dark">
                                        <i class="fas fa-truck"></i> <?php echo htmlspecialchars($item['supplier_name']); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <span class="badge <?php echo $stock_status === 'normal' ? 'bg-success' : ($stock_status === 'low_stock' ? 'bg-warning text-dark' : ($stock_status === 'out_of_stock' ? 'bg-danger' : 'bg-info')); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $stock_status)); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="col-md-4 text-md-end">
                            <div class="row text-center">
                                <div class="col-6">
                                    <h3 class="mb-0"><?php echo number_format($item['current_stock']); ?></h3>
                                    <small class="opacity-75">Current Stock</small>
                                </div>
                                <div class="col-6">
                                    <h3 class="mb-0">Rs. <?php echo number_format($item['selling_price'], 2); ?></h3>
                                    <small class="opacity-75">Selling Price</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Stock Level Indicator -->
                    <div class="mt-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Stock Level</span>
                            <span><?php echo number_format($item['current_stock']); ?> / <?php echo number_format($item['maximum_stock']); ?> <?php echo htmlspecialchars($item['unit']); ?></span>
                        </div>
                        <div class="stock-indicator-large">
                            <?php 
                            $percentage = $item['maximum_stock'] > 0 ? ($item['current_stock'] / $item['maximum_stock']) * 100 : 0;
                            $percentage = min(100, $percentage);
                            $barClass = $stock_status === 'normal' ? 'bg-success' : 
                                       ($stock_status === 'low_stock' ? 'bg-warning' : 
                                       ($stock_status === 'out_of_stock' ? 'bg-danger' : 'bg-info'));
                            ?>
                            <div class="stock-bar-large <?php echo $barClass; ?>" style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon bg-primary">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Unit Cost</div>
                                <div class="stat-value">Rs. <?php echo number_format($item['unit_cost'], 2); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon bg-success">
                                <i class="fas fa-percentage"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Profit Margin</div>
                                <div class="stat-value <?php echo $profit_margin > 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo number_format($profit_margin, 1); ?>%
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon bg-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Minimum Stock</div>
                                <div class="stat-value"><?php echo number_format($item['minimum_stock']); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon bg-info">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Stock Value</div>
                                <div class="stat-value">Rs. <?php echo number_format($item['current_stock'] * $item['unit_cost'], 2); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Transactions -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-history"></i> Recent Transactions</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($transactions)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-history fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No transactions found</h5>
                                <p class="text-muted">This item has no transaction history yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($transactions as $transaction): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card transaction-card transaction-<?php echo $transaction['transaction_type']; ?>">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 class="card-title mb-0">
                                                        <i class="fas fa-<?php echo $transaction['transaction_type'] === 'purchase' ? 'plus' : ($transaction['transaction_type'] === 'sale' ? 'minus' : 'edit'); ?>"></i>
                                                        <?php echo ucfirst($transaction['transaction_type']); ?>
                                                    </h6>
                                                    <small class="text-muted"><?php echo date('M j, Y', strtotime($transaction['transaction_date'])); ?></small>
                                                </div>
                                                
                                                <div class="row">
                                                    <div class="col-6">
                                                        <small class="text-muted d-block">Quantity</small>
                                                        <strong><?php echo number_format($transaction['quantity']); ?> <?php echo htmlspecialchars($item['unit']); ?></strong>
                                                    </div>
                                                    <div class="col-6">
                                                        <small class="text-muted d-block">Amount</small>
                                                        <strong>Rs. <?php echo number_format($transaction['total_cost'], 2); ?></strong>
                                                    </div>
                                                </div>
                                                
                                                <?php if ($transaction['supplier_name'] || $transaction['customer_name']): ?>
                                                    <div class="mt-2">
                                                        <small class="text-muted">
                                                            <?php if ($transaction['supplier_name']): ?>
                                                                <i class="fas fa-truck"></i> <?php echo htmlspecialchars($transaction['supplier_name']); ?>
                                                            <?php elseif ($transaction['customer_name']): ?>
                                                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($transaction['customer_name']); ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if ($transaction['notes']): ?>
                                                    <div class="mt-2">
                                                        <small class="text-muted"><?php echo htmlspecialchars($transaction['notes']); ?></small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Stock Adjustment Modal -->
    <div class="modal fade" id="adjustStockModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit"></i> Adjust Stock</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="adjustStockForm">
                    <div class="modal-body">
                        <input type="hidden" id="adjustItemId" name="item_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Item</label>
                            <p class="form-control-plaintext" id="adjustItemName"></p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Current Stock</label>
                            <p class="form-control-plaintext" id="adjustCurrentStock"></p>
                        </div>
                        
                        <div class="mb-3">
                            <label for="newQuantity" class="form-label">New Quantity *</label>
                            <input type="number" class="form-control" id="newQuantity" name="new_quantity" min="0" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="adjustReason" class="form-label">Reason *</label>
                            <select class="form-select" id="adjustReason" name="reason" required>
                                <option value="">Select reason</option>
                                <option value="Stock Count">Physical Stock Count</option>
                                <option value="Damaged">Damaged Items</option>
                                <option value="Expired">Expired Items</option>
                                <option value="Lost">Lost Items</option>
                                <option value="Found">Found Items</option>
                                <option value="Return">Return from Customer</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="adjustNotes" class="form-label">Notes</label>
                            <textarea class="form-control" id="adjustNotes" name="notes" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-edit"></i> Adjust Stock
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/inventory.js"></script>
    <script>
        function adjustStock(itemId, itemName, currentStock) {
            document.getElementById("adjustItemId").value = itemId
            document.getElementById("adjustItemName").textContent = itemName
            document.getElementById("adjustCurrentStock").textContent = currentStock + " units"
            document.getElementById("newQuantity").value = currentStock
            
            const modal = new window.bootstrap.Modal(document.getElementById("adjustStockModal"))
            modal.show()
        }

        // Handle stock adjustment form submission
        document.getElementById("adjustStockForm").addEventListener("submit", function(e) {
            e.preventDefault()
            
            const formData = new FormData(this)
            formData.append("action", "adjust_stock")
            
            fetch("inventory.php", {
                method: "POST",
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.InventoryManager.showNotification(data.message, "success")
                    setTimeout(() => {
                        window.location.reload()
                    }, 1500)
                } else {
                    window.InventoryManager.showNotification(data.message, "error")
                }
            })
            .catch(error => {
                console.error("Error:", error)
                window.InventoryManager.showNotification("An error occurred", "error")
            })
        })
    </script>
</body>
</html>
