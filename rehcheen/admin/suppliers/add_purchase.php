<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/supplier_functions.php';
require_once '../../includes/inventory_functions.php';

// Check if user is logged in
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header("Location: ../../login.php");
    exit();
}

$supplierManager = new SupplierManager();
$inventoryManager = new InventoryManager();

// Get supplier ID from URL if provided
$selected_supplier = $_GET['supplier'] ?? '';

// Get all active suppliers for dropdown
try {
    $suppliers = $supplierManager->getSuppliers(1, '', 'active');
} catch (Exception $e) {
    $suppliers = [];
    $error_message = "Error loading suppliers: " . $e->getMessage();
}

// Get all inventory items for selection
try {
    $inventory_items = $inventoryManager->getItems(1, '', '', 'active');
} catch (Exception $e) {
    $inventory_items = [];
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
    <title>Add Purchase - Billing System</title>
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
            background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
            color: white;
            border-radius: 15px;
        }
        .required {
            color: #dc3545;
        }
        .total-display {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            font-size: 1.2rem;
            font-weight: bold;
        }
        .item-selection-card {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        .item-selection-card.active {
            border-color: #00d4aa;
            background-color: rgba(0, 212, 170, 0.1);
        }
        .stock-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 0.5rem;
            margin-top: 0.5rem;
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
                    <h1 class="h2">Add Purchase from Supplier</h1>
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
                                <h5 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Purchase Details</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="process_purchase.php" class="needs-validation" novalidate>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="supplier_id" class="form-label">
                                                Select Supplier <span class="required">*</span>
                                            </label>
                                            <select class="form-select" id="supplier_id" name="supplier_id" required>
                                                <option value="">Choose a supplier...</option>
                                                <?php foreach ($suppliers as $supplier): ?>
                                                    <option value="<?php echo $supplier['supplier_id']; ?>" 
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
                                            <label for="purchase_date" class="form-label">
                                                Purchase Date <span class="required">*</span>
                                            </label>
                                            <input type="date" class="form-control" id="purchase_date" name="purchase_date" 
                                                   value="<?php echo $form_data['purchase_date'] ?? date('Y-m-d'); ?>" 
                                                   required>
                                            <div class="invalid-feedback">
                                                Please provide a valid purchase date.
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Item Selection -->
                                    <div class="mb-4">
                                        <h6 class="mb-3">Item Selection</h6>
                                        
                                        <!-- Existing Item Option -->
                                        <div class="item-selection-card" id="existingItemCard">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="item_selection" id="existing_item" value="existing" checked>
                                                <label class="form-check-label fw-bold" for="existing_item">
                                                    Select Existing Inventory Item
                                                </label>
                                            </div>
                                            
                                            <div class="mt-3" id="existingItemFields">
                                                <div class="row">
                                                    <div class="col-md-8">
                                                        <label for="item_id" class="form-label">Inventory Item</label>
                                                        <select class="form-select" id="item_id" name="item_id">
                                                            <option value="">Select an item...</option>
                                                            <?php foreach ($inventory_items as $item): ?>
                                                                <option value="<?php echo $item['item_id']; ?>" 
                                                                        data-name="<?php echo htmlspecialchars($item['name']); ?>"
                                                                        data-description="<?php echo htmlspecialchars($item['description'] ?? ''); ?>"
                                                                        data-unit="<?php echo htmlspecialchars($item['unit']); ?>"
                                                                        data-stock="<?php echo $item['current_stock']; ?>"
                                                                        data-cost="<?php echo $item['unit_cost']; ?>"
                                                                        <?php echo ($form_data['item_id'] ?? '') == $item['item_id'] ? 'selected' : ''; ?>>
                                                                    <?php echo htmlspecialchars($item['name']); ?> (<?php echo $item['item_id']; ?>)
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <div id="itemStockInfo" class="stock-info mt-2" style="display: none;">
                                                            <small class="text-muted">
                                                                <strong>Current Stock:</strong> <span id="currentStock">0</span> <span id="stockUnit">pcs</span><br>
                                                                <strong>Last Cost:</strong> Rs. <span id="lastCost">0.00</span>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- New Item Option -->
                                        <div class="item-selection-card" id="newItemCard">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="item_selection" id="new_item" value="new">
                                                <label class="form-check-label fw-bold" for="new_item">
                                                    Create New Inventory Item
                                                </label>
                                            </div>
                                            
                                            <div class="mt-3" id="newItemFields" style="display: none;">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <label for="category" class="form-label">Category</label>
                                                        <input type="text" class="form-control" id="category" name="category" 
                                                               value="<?php echo htmlspecialchars($form_data['category'] ?? 'General'); ?>">
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label for="unit" class="form-label">Unit</label>
                                                        <select class="form-select" id="unit" name="unit">
                                                            <option value="pcs" <?php echo ($form_data['unit'] ?? 'pcs') == 'pcs' ? 'selected' : ''; ?>>Pieces</option>
                                                            <option value="kg" <?php echo ($form_data['unit'] ?? '') == 'kg' ? 'selected' : ''; ?>>Kilograms</option>
                                                            <option value="ltr" <?php echo ($form_data['unit'] ?? '') == 'ltr' ? 'selected' : ''; ?>>Liters</option>
                                                            <option value="box" <?php echo ($form_data['unit'] ?? '') == 'box' ? 'selected' : ''; ?>>Box</option>
                                                            <option value="pack" <?php echo ($form_data['unit'] ?? '') == 'pack' ? 'selected' : ''; ?>>Pack</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="row mt-3">
                                                    <div class="col-md-4">
                                                        <label for="minimum_stock" class="form-label">Min Stock</label>
                                                        <input type="number" class="form-control" id="minimum_stock" name="minimum_stock" 
                                                               value="<?php echo $form_data['minimum_stock'] ?? '10'; ?>" min="0">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label for="maximum_stock" class="form-label">Max Stock</label>
                                                        <input type="number" class="form-control" id="maximum_stock" name="maximum_stock" 
                                                               value="<?php echo $form_data['maximum_stock'] ?? '1000'; ?>" min="0">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label for="selling_price" class="form-label">Selling Price (Rs.)</label>
                                                        <input type="number" class="form-control" id="selling_price" name="selling_price" 
                                                               value="<?php echo $form_data['selling_price'] ?? ''; ?>" step="0.01" min="0">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="item_name" class="form-label">
                                            Item Name <span class="required">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="item_name" name="item_name" 
                                               value="<?php echo htmlspecialchars($form_data['item_name'] ?? ''); ?>" 
                                               required maxlength="200">
                                        <div class="invalid-feedback">
                                            Please provide an item name.
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="item_description" class="form-label">Item Description</label>
                                        <textarea class="form-control" id="item_description" name="item_description" 
                                                  rows="3" maxlength="500"><?php echo htmlspecialchars($form_data['item_description'] ?? ''); ?></textarea>
                                        <div class="form-text">Optional - Additional details about the item</div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label for="quantity" class="form-label">
                                                Quantity <span class="required">*</span>
                                            </label>
                                            <input type="number" class="form-control" id="quantity" name="quantity" 
                                                   value="<?php echo $form_data['quantity'] ?? '1'; ?>" 
                                                   min="1" required>
                                            <div class="invalid-feedback">
                                                Please provide a valid quantity.
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4 mb-3">
                                            <label for="unit_cost" class="form-label">
                                                Unit Cost (Rs.) <span class="required">*</span>
                                            </label>
                                            <input type="number" class="form-control" id="unit_cost" name="unit_cost" 
                                                   value="<?php echo $form_data['unit_cost'] ?? ''; ?>" 
                                                   step="0.01" min="0.01" required>
                                            <div class="invalid-feedback">
                                                Please provide a valid unit cost.
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Total Cost</label>
                                            <div class="total-display" id="total_cost">Rs. 0.00</div>
                                        </div>
                                    </div>

                                    <input type="hidden" id="create_new_item" name="create_new_item" value="0">
                                    
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <a href="suppliers.php" class="btn btn-secondary me-md-2">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </a>
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-save me-2"></i>Add Purchase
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
                                    <i class="fas fa-info-circle me-2"></i>Purchase Information
                                </h6>
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <i class="fas fa-check me-2"></i>
                                        <small>Select supplier from active list</small>
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check me-2"></i>
                                        <small>Choose existing item or create new</small>
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check me-2"></i>
                                        <small>Stock will be automatically updated</small>
                                    </li>
                                    <li class="mb-0">
                                        <i class="fas fa-check me-2"></i>
                                        <small>Total cost is calculated automatically</small>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="card mt-3">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="fas fa-lightbulb me-2"></i>Quick Tips
                                </h6>
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <small><strong>Existing Items:</strong> Stock will be added to current inventory</small>
                                    </li>
                                    <li class="mb-2">
                                        <small><strong>New Items:</strong> Will be created in inventory automatically</small>
                                    </li>
                                    <li class="mb-0">
                                        <small><strong>Cost:</strong> Include taxes and shipping if applicable</small>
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

            // Item selection handling
            const existingItemRadio = document.getElementById('existing_item');
            const newItemRadio = document.getElementById('new_item');
            const existingItemCard = document.getElementById('existingItemCard');
            const newItemCard = document.getElementById('newItemCard');
            const existingItemFields = document.getElementById('existingItemFields');
            const newItemFields = document.getElementById('newItemFields');
            const createNewItemInput = document.getElementById('create_new_item');
            const itemSelect = document.getElementById('item_id');
            const itemNameInput = document.getElementById('item_name');
            const itemDescInput = document.getElementById('item_description');
            const unitCostInput = document.getElementById('unit_cost');

            function toggleItemSelection() {
                if (existingItemRadio.checked) {
                    existingItemCard.classList.add('active');
                    newItemCard.classList.remove('active');
                    existingItemFields.style.display = 'block';
                    newItemFields.style.display = 'none';
                    createNewItemInput.value = '0';
                } else {
                    newItemCard.classList.add('active');
                    existingItemCard.classList.remove('active');
                    newItemFields.style.display = 'block';
                    existingItemFields.style.display = 'none';
                    createNewItemInput.value = '1';
                }
            }

            existingItemRadio.addEventListener('change', toggleItemSelection);
            newItemRadio.addEventListener('change', toggleItemSelection);

            // Handle existing item selection
            itemSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const stockInfo = document.getElementById('itemStockInfo');
                
                if (this.value) {
                    // Auto-fill item details
                    itemNameInput.value = selectedOption.dataset.name || '';
                    itemDescInput.value = selectedOption.dataset.description || '';
                    unitCostInput.value = selectedOption.dataset.cost || '';
                    
                    // Show stock info
                    document.getElementById('currentStock').textContent = selectedOption.dataset.stock || '0';
                    document.getElementById('stockUnit').textContent = selectedOption.dataset.unit || 'pcs';
                    document.getElementById('lastCost').textContent = parseFloat(selectedOption.dataset.cost || 0).toFixed(2);
                    stockInfo.style.display = 'block';
                    
                    calculateTotal();
                } else {
                    stockInfo.style.display = 'none';
                    itemNameInput.value = '';
                    itemDescInput.value = '';
                    unitCostInput.value = '';
                }
            });

            // Calculate total cost
            function calculateTotal() {
                const quantity = parseFloat(document.getElementById('quantity').value) || 0;
                const unitCost = parseFloat(document.getElementById('unit_cost').value) || 0;
                const total = quantity * unitCost;
                document.getElementById('total_cost').textContent = 'Rs. ' + total.toFixed(2);
            }

            // Add event listeners for calculation
            document.getElementById('quantity').addEventListener('input', calculateTotal);
            document.getElementById('unit_cost').addEventListener('input', calculateTotal);

            // Auto-calculate selling price for new items (30% markup)
            document.getElementById('unit_cost').addEventListener('input', function() {
                if (newItemRadio.checked) {
                    const unitCost = parseFloat(this.value) || 0;
                    const sellingPrice = unitCost * 1.3; // 30% markup
                    document.getElementById('selling_price').value = sellingPrice.toFixed(2);
                }
            });

            // Initialize
            toggleItemSelection();
            calculateTotal();
        });
    </script>
</body>
</html>
