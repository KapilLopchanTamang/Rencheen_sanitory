<?php
require_once __DIR__ . '/../config/database.php';

class SupplierManager {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function getAllSuppliers($status = 'all') {
        try {
            $query = "SELECT * FROM suppliers";
            if ($status !== 'all') {
                $query .= " WHERE status = ?";
            }
            $query .= " ORDER BY created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            if ($status !== 'all') {
                $stmt->execute([$status]);
            } else {
                $stmt->execute();
            }
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get suppliers error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getSupplierById($id) {
        try {
            $query = "SELECT * FROM suppliers WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$id]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get supplier error: " . $e->getMessage());
            return false;
        }
    }
    
    public function addSupplier($data) {
        try {
            $supplier_id = 'SUP' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            $query = "INSERT INTO suppliers (supplier_id, name, email, phone, address, status, total_purchases, total_paid, total_items, created_at, updated_at) 
                     VALUES (?, ?, ?, ?, ?, 'active', 0, 0, 0, NOW(), NOW())";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([
                $supplier_id,
                $data['name'],
                $data['email'] ?? null,
                $data['phone'],
                $data['address'] ?? null
            ]);
            
            return $result ? $this->conn->lastInsertId() : false;
        } catch (PDOException $e) {
            error_log("Add supplier error: " . $e->getMessage());
            return false;
        }
    }
    
    public function updateSupplier($id, $data) {
        try {
            $query = "UPDATE suppliers SET name = ?, email = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?";
            
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([
                $data['name'],
                $data['email'] ?? null,
                $data['phone'],
                $data['address'] ?? null,
                $id
            ]);
        } catch (PDOException $e) {
            error_log("Update supplier error: " . $e->getMessage());
            return false;
        }
    }
    
    public function deleteSupplier($id) {
        try {
            $query = "UPDATE suppliers SET status = 'inactive', updated_at = NOW() WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Delete supplier error: " . $e->getMessage());
            return false;
        }
    }
    
    public function getSupplierPurchases($supplier_id) {
        try {
            $query = "SELECT * FROM supplier_purchases WHERE supplier_id = ? ORDER BY purchase_date DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$supplier_id]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get supplier purchases error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getSupplierPayments($supplier_id) {
        try {
            $query = "SELECT * FROM supplier_payments WHERE supplier_id = ? ORDER BY payment_date DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$supplier_id]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get supplier payments error: " . $e->getMessage());
            return [];
        }
    }
    
    public function addPurchase($data, $admin_id) {
        try {
            $this->conn->beginTransaction();
            
            $purchase_id = 'PUR' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $total_cost = $data['quantity'] * $data['unit_cost'];
            
            // Insert purchase
            $query = "INSERT INTO supplier_purchases (purchase_id, supplier_id, item_name, item_description, quantity, unit_cost, total_cost, purchase_date, status, created_at, updated_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW(), NOW())";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                $purchase_id,
                $data['supplier_id'],
                $data['item_name'],
                $data['item_description'] ?? null,
                $data['quantity'],
                $data['unit_cost'],
                $total_cost,
                $data['purchase_date']
            ]);
            
            // Auto-add to inventory if item exists
            require_once __DIR__ . '/inventory_functions.php';
            $inventoryManager = new InventoryManager();

            // Check if item exists in inventory
            $item = $inventoryManager->getItemById($data['item_name']); // Assuming item_name is item_id
            if ($item) {
                // Add stock to inventory
                $inventoryManager->addStock(
                    $data['item_name'],
                    $data['quantity'],
                    $data['unit_cost'],
                    $data['supplier_id'],
                    $purchase_id,
                    'supplier_purchase',
                    'Purchase from supplier: ' . $data['notes'],
                    'system'
                );
            }
            
            // Update supplier totals
            $this->updateSupplierTotals($data['supplier_id']);
            
            $this->conn->commit();
            return ['success' => true, 'message' => 'Purchase added successfully', 'purchase_id' => $purchase_id];
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Add purchase error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function addPayment($data) {
        try {
            $this->conn->beginTransaction();
            
            $payment_id = 'PAY' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            // Insert payment
            $query = "INSERT INTO supplier_payments (payment_id, supplier_id, amount, payment_date, payment_method, reference_number, notes, status, created_at, updated_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'completed', NOW(), NOW())";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                $payment_id,
                $data['supplier_id'],
                $data['amount'],
                $data['payment_date'],
                $data['payment_method'],
                $data['reference_number'] ?? null,
                $data['notes'] ?? null
            ]);
            
            // Update supplier totals
            $this->updateSupplierTotals($data['supplier_id']);
            
            $this->conn->commit();
            return ['success' => true, 'message' => 'Payment added successfully'];
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Add payment error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    private function updateSupplierTotals($supplier_id) {
        try {
            // Calculate totals from actual data
            $purchaseQuery = "SELECT COALESCE(SUM(total_cost), 0) as total_purchases, COALESCE(SUM(quantity), 0) as total_items 
                             FROM supplier_purchases WHERE supplier_id = ? AND status = 'active'";
            $stmt = $this->conn->prepare($purchaseQuery);
            $stmt->execute([$supplier_id]);
            $purchaseData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $paymentQuery = "SELECT COALESCE(SUM(amount), 0) as total_paid 
                            FROM supplier_payments WHERE supplier_id = ? AND status = 'completed'";
            $stmt = $this->conn->prepare($paymentQuery);
            $stmt->execute([$supplier_id]);
            $paymentData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Update supplier record
            $updateQuery = "UPDATE suppliers SET 
                           total_purchases = ?, 
                           total_paid = ?, 
                           total_items = ?, 
                           updated_at = NOW() 
                           WHERE supplier_id = ?";
            
            $stmt = $this->conn->prepare($updateQuery);
            return $stmt->execute([
                $purchaseData['total_purchases'],
                $paymentData['total_paid'],
                $purchaseData['total_items'],
                $supplier_id
            ]);
            
        } catch (PDOException $e) {
            error_log("Update supplier totals error: " . $e->getMessage());
            return false;
        }
    }
    
    public function getSupplierStats() {
        try {
            $query = "SELECT 
                        COUNT(*) as total_suppliers,
                        COALESCE(SUM(total_purchases), 0) as total_purchases,
                        COALESCE(SUM(total_paid), 0) as total_paid,
                        COALESCE(SUM(total_purchases - total_paid), 0) as pending_payments,
                        COALESCE(SUM(total_items), 0) as total_items
                      FROM suppliers WHERE status = 'active'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ?: [
                'total_suppliers' => 0,
                'total_purchases' => 0,
                'total_paid' => 0,
                'pending_payments' => 0,
                'total_items' => 0
            ];
        } catch (PDOException $e) {
            error_log("Get supplier stats error: " . $e->getMessage());
            return [
                'total_suppliers' => 0,
                'total_purchases' => 0,
                'total_paid' => 0,
                'pending_payments' => 0,
                'total_items' => 0
            ];
        }
    }
    
    public function getSuppliers($page = 1, $search = '', $status_filter = '', $payment_filter = '') {
        try {
            $offset = ($page - 1) * 10;
            $conditions = [];
            $params = [];
            
            if (!empty($search)) {
                $conditions[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ? OR supplier_id LIKE ?)";
                $searchTerm = "%$search%";
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
            }
            
            if (!empty($status_filter)) {
                $conditions[] = "status = ?";
                $params[] = $status_filter;
            }
            
            $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
            
            $query = "SELECT *, 
                     CASE 
                         WHEN total_paid >= total_purchases AND total_purchases > 0 THEN 'paid'
                         WHEN total_paid > 0 THEN 'partial'
                         ELSE 'pending'
                     END as payment_status
                     FROM suppliers $whereClause ORDER BY created_at DESC LIMIT 10 OFFSET $offset";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Get suppliers error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getSupplierDetails($supplier_id) {
        try {
            // Get supplier info
            $query = "SELECT * FROM suppliers WHERE supplier_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$supplier_id]);
            $supplier = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$supplier) {
                return null;
            }
            
            // Get purchases
            $query = "SELECT * FROM supplier_purchases WHERE supplier_id = ? ORDER BY purchase_date DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$supplier_id]);
            $purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get payments
            $query = "SELECT * FROM supplier_payments WHERE supplier_id = ? ORDER BY payment_date DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$supplier_id]);
            $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'supplier' => $supplier,
                'purchases' => $purchases,
                'payments' => $payments
            ];
            
        } catch (PDOException $e) {
            error_log("Get supplier details error: " . $e->getMessage());
            return null;
        }
    }

    public function getSupplier($supplier_id) {
        try {
            $query = "SELECT * FROM suppliers WHERE supplier_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$supplier_id]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Get supplier error: " . $e->getMessage());
            return null;
        }
    }
    
    public function getTopSuppliers($limit = 5) {
        try {
            $query = "SELECT supplier_id, name, total_purchases, total_items, 
                     CASE 
                         WHEN total_paid >= total_purchases AND total_purchases > 0 THEN 'paid'
                         WHEN total_paid > 0 THEN 'partial'
                         ELSE 'pending'
                     END as payment_status
                     FROM suppliers 
                     WHERE status = 'active' 
                     ORDER BY total_purchases DESC 
                     LIMIT ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$limit]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Get top suppliers error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getRecentPurchases($limit = 10) {
        try {
            $query = "SELECT sp.*, s.name as supplier_name 
                     FROM supplier_purchases sp 
                     JOIN suppliers s ON sp.supplier_id = s.supplier_id 
                     WHERE sp.status = 'active' 
                     ORDER BY sp.created_at DESC 
                     LIMIT ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$limit]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Get recent purchases error: " . $e->getMessage());
            return [];
        }
    }
}
?>
