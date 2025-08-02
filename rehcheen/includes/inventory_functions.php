<?php
require_once __DIR__ . '/../config/database.php';

class InventoryManager {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function generateItemId() {
        try {
            $query = "SELECT item_id FROM inventory_items ORDER BY id DESC LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $lastId = $row['item_id'];
                $number = (int)substr($lastId, 3) + 1;
                return 'ITM' . str_pad($number, 3, '0', STR_PAD_LEFT);
            }
            
            return 'ITM001';
        } catch (Exception $e) {
            error_log("Generate item ID error: " . $e->getMessage());
            return 'ITM001';
        }
    }
    
    public function generateTransactionId() {
        try {
            $query = "SELECT transaction_id FROM inventory_transactions ORDER BY id DESC LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $lastId = $row['transaction_id'];
                $number = (int)substr($lastId, 3) + 1;
                return 'TXN' . str_pad($number, 4, '0', STR_PAD_LEFT);
            }
            
            return 'TXN0001';
        } catch (Exception $e) {
            error_log("Generate transaction ID error: " . $e->getMessage());
            return 'TXN0001';
        }
    }
    
    public function addItem($data, $created_by) {
        try {
            if (empty($data['name'])) {
                return ['success' => false, 'message' => 'Item name is required'];
            }
            
            $item_id = $this->generateItemId();
            
            $query = "INSERT INTO inventory_items (item_id, name, description, category, unit, current_stock, minimum_stock, maximum_stock, unit_cost, selling_price, supplier_id, status) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([
                $item_id,
                trim($data['name']),
                $data['description'] ?? null,
                $data['category'] ?? 'General',
                $data['unit'] ?? 'pcs',
                (int)($data['current_stock'] ?? 0),
                (int)($data['minimum_stock'] ?? 10),
                (int)($data['maximum_stock'] ?? 1000),
                (float)($data['unit_cost'] ?? 0),
                (float)($data['selling_price'] ?? 0),
                $data['supplier_id'] ?? null,
                $data['status'] ?? 'active'
            ]);
            
            if ($result) {
                // Log initial stock if any
                if ((int)($data['current_stock'] ?? 0) > 0) {
                    $this->logTransaction([
                        'item_id' => $item_id,
                        'transaction_type' => 'adjustment',
                        'quantity' => (int)$data['current_stock'],
                        'unit_cost' => (float)($data['unit_cost'] ?? 0),
                        'reference_type' => 'initial_stock',
                        'notes' => 'Initial stock entry',
                        'created_by' => $created_by
                    ]);
                }
                
                return ['success' => true, 'message' => 'Item added successfully', 'item_id' => $item_id];
            }
            
            return ['success' => false, 'message' => 'Failed to add item'];
            
        } catch (PDOException $e) {
            error_log("Add item error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()];
        }
    }
    
    public function updateItem($data) {
        try {
            if (empty($data['item_id'])) {
                return ['success' => false, 'message' => 'Item ID is required'];
            }
            
            $query = "UPDATE inventory_items SET name = ?, description = ?, category = ?, unit = ?, minimum_stock = ?, maximum_stock = ?, unit_cost = ?, selling_price = ?, supplier_id = ?, status = ?, updated_at = NOW() 
                     WHERE item_id = ?";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([
                $data['name'],
                $data['description'] ?? null,
                $data['category'] ?? 'General',
                $data['unit'] ?? 'pcs',
                (int)($data['minimum_stock'] ?? 10),
                (int)($data['maximum_stock'] ?? 1000),
                (float)($data['unit_cost'] ?? 0),
                (float)($data['selling_price'] ?? 0),
                $data['supplier_id'] ?? null,
                $data['status'] ?? 'active',
                $data['item_id']
            ]);
            
            if ($result && $stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Item updated successfully'];
            }
            
            return ['success' => false, 'message' => 'No changes made or item not found'];
            
        } catch (PDOException $e) {
            error_log("Update item error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()];
        }
    }
    
    public function adjustStock($item_id, $new_quantity, $reason, $notes, $adjusted_by) {
        try {
            $this->conn->beginTransaction();
            
            // Get current stock
            $query = "SELECT current_stock FROM inventory_items WHERE item_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$item_id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$item) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Item not found'];
            }
            
            $old_quantity = (int)$item['current_stock'];
            $adjustment_quantity = $new_quantity - $old_quantity;
            
            // Update stock
            $query = "UPDATE inventory_items SET current_stock = ?, updated_at = NOW() WHERE item_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$new_quantity, $item_id]);
            
            // Log adjustment
            $adjustment_id = 'ADJ' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $query = "INSERT INTO inventory_adjustments (adjustment_id, item_id, old_quantity, new_quantity, adjustment_quantity, reason, notes, adjusted_by, adjustment_date) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE())";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                $adjustment_id,
                $item_id,
                $old_quantity,
                $new_quantity,
                $adjustment_quantity,
                $reason,
                $notes,
                $adjusted_by
            ]);
            
            // Log transaction
            $this->logTransaction([
                'item_id' => $item_id,
                'transaction_type' => 'adjustment',
                'quantity' => abs($adjustment_quantity),
                'reference_id' => $adjustment_id,
                'reference_type' => 'stock_adjustment',
                'notes' => $reason . ': ' . $notes,
                'created_by' => $adjusted_by
            ]);
            
            $this->conn->commit();
            return ['success' => true, 'message' => 'Stock adjusted successfully'];
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Adjust stock error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()];
        }
    }
    
    public function addStock($item_id, $quantity, $unit_cost, $supplier_id, $reference_id, $reference_type, $notes = '', $created_by = '') {
        try {
            $this->conn->beginTransaction();
            
            // Update current stock
            $query = "UPDATE inventory_items SET current_stock = current_stock + ?, unit_cost = ?, updated_at = NOW() WHERE item_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$quantity, $unit_cost, $item_id]);
            
            // Log transaction
            $result = $this->logTransaction([
                'item_id' => $item_id,
                'transaction_type' => 'purchase',
                'quantity' => $quantity,
                'unit_cost' => $unit_cost,
                'supplier_id' => $supplier_id,
                'reference_id' => $reference_id,
                'reference_type' => $reference_type,
                'notes' => $notes,
                'created_by' => $created_by
            ]);
            
            if ($result) {
                $this->conn->commit();
                return ['success' => true, 'message' => 'Stock added successfully'];
            }
            
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Failed to log transaction'];
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Add stock error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()];
        }
    }
    
    public function reduceStock($item_id, $quantity, $selling_price, $customer_id, $reference_id, $reference_type, $notes = '', $created_by = '') {
        try {
            $this->conn->beginTransaction();
            
            // Check current stock
            $query = "SELECT current_stock, name FROM inventory_items WHERE item_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$item_id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$item) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Item not found'];
            }
            
            if ($item['current_stock'] < $quantity) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Insufficient stock. Available: ' . $item['current_stock'] . ' ' . $item['name']];
            }
            
            // Update current stock
            $query = "UPDATE inventory_items SET current_stock = current_stock - ?, updated_at = NOW() WHERE item_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$quantity, $item_id]);
            
            // Log transaction
            $result = $this->logTransaction([
                'item_id' => $item_id,
                'transaction_type' => 'sale',
                'quantity' => $quantity,
                'unit_cost' => $selling_price,
                'customer_id' => $customer_id,
                'reference_id' => $reference_id,
                'reference_type' => $reference_type,
                'notes' => $notes,
                'created_by' => $created_by
            ]);
            
            if ($result) {
                $this->conn->commit();
                return ['success' => true, 'message' => 'Stock reduced successfully'];
            }
            
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Failed to log transaction'];
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Reduce stock error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()];
        }
    }
    
    private function logTransaction($data) {
        try {
            $transaction_id = $this->generateTransactionId();
            $total_cost = $data['quantity'] * $data['unit_cost'];
            
            $query = "INSERT INTO inventory_transactions (transaction_id, item_id, transaction_type, quantity, unit_cost, total_cost, reference_id, reference_type, supplier_id, customer_id, notes, transaction_date, created_by) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?)";
            
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([
                $transaction_id,
                $data['item_id'],
                $data['transaction_type'],
                $data['quantity'],
                $data['unit_cost'],
                $total_cost,
                $data['reference_id'] ?? null,
                $data['reference_type'] ?? null,
                $data['supplier_id'] ?? null,
                $data['customer_id'] ?? null,
                $data['notes'] ?? null,
                $data['created_by'] ?? null
            ]);
            
        } catch (PDOException $e) {
            error_log("Log transaction error: " . $e->getMessage());
            return false;
        }
    }
    
    public function getItems($page = 1, $search = '', $category_filter = '', $status_filter = '', $stock_filter = '') {
        try {
            $offset = ($page - 1) * 10;
            $conditions = [];
            $params = [];
            
            if (!empty($search)) {
                $conditions[] = "(i.name LIKE ? OR i.item_id LIKE ? OR i.description LIKE ?)";
                $searchTerm = "%$search%";
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
            }
            
            if (!empty($category_filter)) {
                $conditions[] = "i.category = ?";
                $params[] = $category_filter;
            }
            
            if (!empty($status_filter)) {
                $conditions[] = "i.status = ?";
                $params[] = $status_filter;
            }
            
            if (!empty($stock_filter)) {
                switch ($stock_filter) {
                    case 'low_stock':
                        $conditions[] = "i.current_stock <= i.minimum_stock";
                        break;
                    case 'out_of_stock':
                        $conditions[] = "i.current_stock = 0";
                        break;
                    case 'overstock':
                        $conditions[] = "i.current_stock > i.maximum_stock";
                        break;
                }
            }
            
            $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
            
            $query = "SELECT i.*, s.name as supplier_name,
                     CASE 
                         WHEN i.current_stock = 0 THEN 'out_of_stock'
                         WHEN i.current_stock <= i.minimum_stock THEN 'low_stock'
                         WHEN i.current_stock > i.maximum_stock THEN 'overstock'
                         ELSE 'normal'
                     END as stock_status
                     FROM inventory_items i
                     LEFT JOIN suppliers s ON i.supplier_id = s.supplier_id
                     $whereClause 
                     ORDER BY i.created_at DESC 
                     LIMIT 10 OFFSET $offset";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Get items error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getItemById($item_id) {
        try {
            $query = "SELECT i.*, s.name as supplier_name 
                     FROM inventory_items i
                     LEFT JOIN suppliers s ON i.supplier_id = s.supplier_id
                     WHERE i.item_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$item_id]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Get item error: " . $e->getMessage());
            return null;
        }
    }
    
    public function getItemTransactions($item_id, $limit = 20) {
        try {
            $query = "SELECT t.*, s.name as supplier_name, c.name as customer_name
                     FROM inventory_transactions t
                     LEFT JOIN suppliers s ON t.supplier_id = s.supplier_id
                     LEFT JOIN customers c ON t.customer_id = c.customer_id
                     WHERE t.item_id = ?
                     ORDER BY t.created_at DESC
                     LIMIT ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$item_id, $limit]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Get item transactions error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getInventoryStats() {
        try {
            $query = "SELECT 
                        COUNT(*) as total_items,
                        SUM(current_stock) as total_stock,
                        SUM(current_stock * unit_cost) as total_value,
                        SUM(CASE WHEN current_stock <= minimum_stock THEN 1 ELSE 0 END) as low_stock_items,
                        SUM(CASE WHEN current_stock = 0 THEN 1 ELSE 0 END) as out_of_stock_items,
                        COUNT(DISTINCT category) as total_categories
                      FROM inventory_items WHERE status = 'active'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ?: [
                'total_items' => 0,
                'total_stock' => 0,
                'total_value' => 0,
                'low_stock_items' => 0,
                'out_of_stock_items' => 0,
                'total_categories' => 0
            ];
            
        } catch (PDOException $e) {
            error_log("Get inventory stats error: " . $e->getMessage());
            return [
                'total_items' => 0,
                'total_stock' => 0,
                'total_value' => 0,
                'low_stock_items' => 0,
                'out_of_stock_items' => 0,
                'total_categories' => 0
            ];
        }
    }
    
    public function getCategories() {
        try {
            $query = "SELECT DISTINCT category FROM inventory_items WHERE status = 'active' ORDER BY category";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
            
        } catch (PDOException $e) {
            error_log("Get categories error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getLowStockItems($limit = 10) {
        try {
            $query = "SELECT item_id, name, current_stock, minimum_stock, unit 
                     FROM inventory_items 
                     WHERE current_stock <= minimum_stock AND status = 'active'
                     ORDER BY (current_stock - minimum_stock) ASC
                     LIMIT ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$limit]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Get low stock items error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getRecentTransactions($limit = 10) {
        try {
            $query = "SELECT t.*, i.name as item_name, s.name as supplier_name, c.name as customer_name
                     FROM inventory_transactions t
                     JOIN inventory_items i ON t.item_id = i.item_id
                     LEFT JOIN suppliers s ON t.supplier_id = s.supplier_id
                     LEFT JOIN customers c ON t.customer_id = c.customer_id
                     ORDER BY t.created_at DESC
                     LIMIT ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$limit]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Get recent transactions error: " . $e->getMessage());
            return [];
        }
    }
    
    public function checkStockAvailability($item_id, $required_quantity) {
        try {
            $query = "SELECT current_stock, name, unit FROM inventory_items WHERE item_id = ? AND status = 'active'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$item_id]);
            
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$item) {
                return ['available' => false, 'message' => 'Item not found'];
            }
            
            if ($item['current_stock'] >= $required_quantity) {
                return ['available' => true, 'current_stock' => $item['current_stock'], 'item_name' => $item['name'], 'unit' => $item['unit']];
            } else {
                return ['available' => false, 'current_stock' => $item['current_stock'], 'item_name' => $item['name'], 'unit' => $item['unit'], 'message' => 'Insufficient stock'];
            }
            
        } catch (PDOException $e) {
            error_log("Check stock availability error: " . $e->getMessage());
            return ['available' => false, 'message' => 'Database error'];
        }
    }
}
?>
