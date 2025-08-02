<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/inventory_functions.php';

$auth = new Auth();
$auth->requireLogin();

$admin_info = $auth->getAdminInfo();
$inventoryManager = new InventoryManager();

// Handle pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';
$stock_filter = $_GET['stock_filter'] ?? '';

// Get items
$items = $inventoryManager->getItems($page, $search, $category_filter, $status_filter, $stock_filter);
$categories = $inventoryManager->getCategories();
$stats = $inventoryManager->getInventoryStats();

// Handle AJAX requests
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'add_item':
            $result = $inventoryManager->addItem($_POST, $admin_info['admin_id']);
            echo json_encode($result);
            exit;
            
        case 'update_item':
            $result = $inventoryManager->updateItem($_POST);
            echo json_encode($result);
            exit;
            
        case 'adjust_stock':
            $result = $inventoryManager->adjustStock(
                $_POST['item_id'],
                (int)$_POST['new_quantity'],
                $_POST['reason'],
                $_POST['notes'] ?? '',
                $admin_info['admin_id']
            );
            echo json_encode($result);
            exit;
            
        case 'check_stock':
            $result = $inventoryManager->checkStockAvailability($_POST['item_id'], (int)$_POST['quantity']);
            echo json_encode($result);
            exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - Billing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        .inventory-card {
            background: linear-gradient(135deg, #00d4aa 0%, #00b894 100%);
            border: none;
            border-radius: 15px;
            color: white;
            margin-bottom: 2rem;
        }
        
        .stock-status {
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .stock-normal { background-color: #28a745; }
        .stock-low { background-color: #ffc107; color: #000; }
        .stock-out { background-color: #dc3545; }
        .stock-over { background-color: #17a2b8; }
        
        .item-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            border: 1px solid #e9ecef;
            border-radius: 10px;
        }
        
        .item-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 212, 170, 0.2);
        }
        
        .category-badge {
            background: linear-gradient(45deg, #00d4aa, #00b894);
            color: white;
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
        }
        
        .stock-indicator {
            width: 100%;
            height: 4px;
            background-color: #e9ecef;
            border-radius: 2px;
            overflow: hidden;
        }
        
        .stock-bar {
            height: 100%;
            transition: width 0.3s ease;
        }
        
        .filter-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .btn-inventory {
            background: linear-gradient(45deg, #00d4aa, #00b894);
            border: none;
            color: white;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            transition: all 0.3s ease;
        }
        
        .btn-inventory:hover {
            background: linear-gradient(45deg, #00b894, #009975);
            color: white;
            transform: translateY(-1px);
        }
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="fas fa-boxes"></i> Inventory Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-inventory me-2" onclick="showAddItemModal()">
                            <i class="fas fa-plus"></i> Add Item
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="exportInventory()">
                            <i class="fas fa-download"></i> Export
                        </button>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon bg-primary">
                                <i class="fas fa-boxes"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Total Items</div>
                                <div class="stat-value"><?php echo number_format($stats['total_items']); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon bg-success">
                                <i class="fas fa-cubes"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Total Stock</div>
                                <div class="stat-value"><?php echo number_format($stats['total_stock']); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon bg-info">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Total Value</div>
                                <div class="stat-value">Rs. <?php echo number_format($stats['total_value'], 2); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon bg-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Low Stock</div>
                                <div class="stat-value"><?php echo number_format($stats['low_stock_items']); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon bg-danger">
                                <i class="fas fa-times-circle"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Out of Stock</div>
                                <div class="stat-value"><?php echo number_format($stats['out_of_stock_items']); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon bg-secondary">
                                <i class="fas fa-tags"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Categories</div>
                                <div class="stat-value"><?php echo number_format($stats['total_categories']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filter-section">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="search" class="form-label">Search Items</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Search by name, ID, or description">
                        </div>
                        
                        <div class="col-md-2">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select" id="category" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo htmlspecialchars($category); ?>" 
                                            <?php echo $category_filter === $category ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Status</option>
                                <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="discontinued" <?php echo $status_filter === 'discontinued' ? 'selected' : ''; ?>>Discontinued</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="stock_filter" class="form-label">Stock Level</label>
                            <select class="form-select" id="stock_filter" name="stock_filter">
                                <option value="">All Levels</option>
                                <option value="low_stock" <?php echo $stock_filter === 'low_stock' ? 'selected' : ''; ?>>Low Stock</option>
                                <option value="out_of_stock" <?php echo $stock_filter === 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock</option>
                                <option value="overstock" <?php echo $stock_filter === 'overstock' ? 'selected' : ''; ?>>Overstock</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-inventory me-2">
                                <i class="fas fa-search"></i> Filter
                            </button>
                            <a href="inventory.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Items Grid -->
                <div class="row">
                    <?php if (empty($items)): ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-boxes fa-3x text-muted mb-3"></i>
                                <h4 class="text-muted">No items found</h4>
                                <p class="text-muted">Try adjusting your search criteria or add new items to get started.</p>
                                <button type="button" class="btn btn-inventory" onclick="showAddItemModal()">
                                    <i class="fas fa-plus"></i> Add First Item
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($items as $item): ?>
                            <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                                <div class="card item-card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                                            <span class="badge stock-<?php echo $item['stock_status']; ?> stock-status">
                                                <?php echo ucfirst(str_replace('_', ' ', $item['stock_status'])); ?>
                                            </span>
                                        </div>
                                        
                                        <p class="text-muted small mb-2"><?php echo htmlspecialchars($item['item_id']); ?></p>
                                        
                                        <?php if ($item['category']): ?>
                                            <span class="category-badge mb-2 d-inline-block">
                                                <?php echo htmlspecialchars($item['category']); ?>
                                            </span>
                                        <?php endif; ?>
                                        
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between small text-muted mb-1">
                                                <span>Stock Level</span>
                                                <span><?php echo number_format($item['current_stock']); ?> / <?php echo number_format($item['maximum_stock']); ?> <?php echo htmlspecialchars($item['unit']); ?></span>
                                            </div>
                                            <div class="stock-indicator">
                                                <?php 
                                                $percentage = $item['maximum_stock'] > 0 ? ($item['current_stock'] / $item['maximum_stock']) * 100 : 0;
                                                $percentage = min(100, $percentage);
                                                $barClass = $item['stock_status'] === 'normal' ? 'bg-success' : 
                                                           ($item['stock_status'] === 'low_stock' ? 'bg-warning' : 
                                                           ($item['stock_status'] === 'out_of_stock' ? 'bg-danger' : 'bg-info'));
                                                ?>
                                                <div class="stock-bar <?php echo $barClass; ?>" style="width: <?php echo $percentage; ?>%"></div>
                                            </div>
                                        </div>
                                        
                                        <div class="row text-center mb-3">
                                            <div class="col-6">
                                                <small class="text-muted d-block">Cost</small>
                                                <strong>Rs. <?php echo number_format($item['unit_cost'], 2); ?></strong>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted d-block">Price</small>
                                                <strong>Rs. <?php echo number_format($item['selling_price'], 2); ?></strong>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-outline-primary flex-fill" 
                                                    onclick="viewItem('<?php echo $item['item_id']; ?>')">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            <button class="btn btn-sm btn-outline-success" 
                                                    onclick="adjustStock('<?php echo $item['item_id']; ?>', '<?php echo htmlspecialchars($item['name']); ?>', <?php echo $item['current_stock']; ?>)">
                                                <i class="fas fa-edit"></i> Adjust
                                            </button>
                                            <button class="btn btn-sm btn-outline-secondary" 
                                                    onclick="editItem('<?php echo $item['item_id']; ?>')">
                                                <i class="fas fa-cog"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Item Modal -->
    <div class="modal fade" id="addItemModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Add New Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addItemForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="itemName" class="form-label">Item Name *</label>
                                    <input type="text" class="form-control" id="itemName" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="itemCategory" class="form-label">Category</label>
                                    <input type="text" class="form-control" id="itemCategory" name="category" 
                                           list="categoryList" placeholder="Enter or select category">
                                    <datalist id="categoryList">
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo htmlspecialchars($category); ?>">
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="itemDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="itemDescription" name="description" rows="2"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="itemUnit" class="form-label">Unit</label>
                                    <select class="form-select" id="itemUnit" name="unit">
                                        <option value="pcs">Pieces</option>
                                        <option value="kg">Kilograms</option>
                                        <option value="ltr">Liters</option>
                                        <option value="box">Box</option>
                                        <option value="pack">Pack</option>
                                        <option value="set">Set</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="currentStock" class="form-label">Initial Stock</label>
                                    <input type="number" class="form-control" id="currentStock" name="current_stock" min="0" value="0">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="minimumStock" class="form-label">Minimum Stock</label>
                                    <input type="number" class="form-control" id="minimumStock" name="minimum_stock" min="0" value="10">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="maximumStock" class="form-label">Maximum Stock</label>
                                    <input type="number" class="form-control" id="maximumStock" name="maximum_stock" min="0" value="1000">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="unitCost" class="form-label">Unit Cost (Rs.)</label>
                                    <input type="number" class="form-control" id="unitCost" name="unit_cost" min="0" step="0.01">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="sellingPrice" class="form-label">Selling Price (Rs.)</label>
                                    <input type="number" class="form-control" id="sellingPrice" name="selling_price" min="0" step="0.01">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="itemStatus" class="form-label">Status</label>
                                    <select class="form-select" id="itemStatus" name="status">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-inventory">
                            <i class="fas fa-save"></i> Add Item
                        </button>
                    </div>
                </form>
            </div>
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
</body>
</html>
