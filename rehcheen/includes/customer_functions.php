<?php
require_once __DIR__ . '/../config/database.php';

class CustomerManager {
    public $conn;
    
    public function __construct() {
        try {
            $database = new Database();
            $this->conn = $database->getConnection();
        
            if (!$this->conn) {
                throw new Exception("Failed to establish database connection");
            }
        } catch (Exception $e) {
            error_log("Database connection error: " . $e->getMessage());
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    public function generateCustomerId() {
        try {
            $query = "SELECT customer_id FROM customers ORDER BY id DESC LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $lastId = $row['customer_id'];
                $number = (int)substr($lastId, 4) + 1;
                return 'CUST' . str_pad($number, 3, '0', STR_PAD_LEFT);
            }
            
            return 'CUST001';
        } catch (Exception $e) {
            error_log("Generate customer ID error: " . $e->getMessage());
            return 'CUST001';
        }
    }
    
    public function generatePurchaseId() {
        try {
            $query = "SELECT purchase_id FROM purchases ORDER BY id DESC LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $lastId = $row['purchase_id'];
                $number = (int)substr($lastId, 3) + 1;
                return 'PUR' . str_pad($number, 3, '0', STR_PAD_LEFT);
            }
            
            return 'PUR001';
        } catch (Exception $e) {
            error_log("Generate purchase ID error: " . $e->getMessage());
            return 'PUR001';
        }
    }
    
    public function generatePaymentId() {
        try {
            $query = "SELECT payment_id FROM payments ORDER BY id DESC LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $lastId = $row['payment_id'];
                $number = (int)substr($lastId, 3) + 1;
                return 'PAY' . str_pad($number, 3, '0', STR_PAD_LEFT);
            }
            
            return 'PAY001';
        } catch (Exception $e) {
            error_log("Generate payment ID error: " . $e->getMessage());
            return 'PAY001';
        }
    }
    
    public function addCustomer($data, $created_by) {
        try {
            // Validate required fields
            if (empty($data['name']) || !trim($data['name'])) {
                return ['success' => false, 'message' => 'Customer name is required'];
            }
            
            // Validate email if provided
            if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Invalid email address format'];
            }
            
            $customer_id = $this->generateCustomerId();
            
            $query = "INSERT INTO customers (customer_id, name, email, phone, address, status, created_by) 
                     VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([
                $customer_id,
                trim($data['name']),
                !empty($data['email']) ? trim($data['email']) : null,
                !empty($data['phone']) ? trim($data['phone']) : null,
                !empty($data['address']) ? trim($data['address']) : null,
                $data['status'] ?? 'active',
                $created_by
            ]);
            
            if ($result) {
                return ['success' => true, 'message' => 'Customer added successfully', 'customer_id' => $customer_id];
            }
            
            return ['success' => false, 'message' => 'Failed to add customer'];
            
        } catch (PDOException $e) {
            error_log("Add customer error: " . $e->getMessage());
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                return ['success' => false, 'message' => 'Customer ID already exists'];
            }
            return ['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()];
        }
    }
    
    public function updateCustomer($data) {
        try {
            if (empty($data['customer_id'])) {
                return ['success' => false, 'message' => 'Customer ID is required'];
            }
            
            // Validate email if provided
            if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Invalid email address format'];
            }
            
            $query = "UPDATE customers SET name = ?, email = ?, phone = ?, address = ?, status = ?, updated_at = NOW() 
                     WHERE customer_id = ?";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([
                trim($data['name']),
                !empty($data['email']) ? trim($data['email']) : null,
                !empty($data['phone']) ? trim($data['phone']) : null,
                !empty($data['address']) ? trim($data['address']) : null,
                $data['status'] ?? 'active',
                $data['customer_id']
            ]);
            
            if ($result && $stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Customer updated successfully'];
            }
            
            return ['success' => false, 'message' => 'No changes made or customer not found'];
            
        } catch (PDOException $e) {
            error_log("Update customer error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()];
        }
    }
    
    public function deleteCustomer($customer_id) {
        try {
            // Check if customer has any purchases or payments
            $query = "SELECT COUNT(*) as count FROM purchases WHERE customer_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$customer_id]);
            $purchases = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $query = "SELECT COUNT(*) as count FROM payments WHERE customer_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$customer_id]);
            $payments = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            if ($purchases > 0 || $payments > 0) {
                // Soft delete - mark as inactive
                $query = "UPDATE customers SET status = 'inactive', updated_at = NOW() WHERE customer_id = ?";
                $stmt = $this->conn->prepare($query);
                $result = $stmt->execute([$customer_id]);
                
                if ($result) {
                    return ['success' => true, 'message' => 'Customer marked as inactive (has transaction history)'];
                }
            } else {
                // Hard delete
                $query = "DELETE FROM customers WHERE customer_id = ?";
                $stmt = $this->conn->prepare($query);
                $result = $stmt->execute([$customer_id]);
                
                if ($result) {
                    return ['success' => true, 'message' => 'Customer deleted successfully'];
                }
            }
            
            return ['success' => false, 'message' => 'Failed to delete customer'];
            
        } catch (PDOException $e) {
            error_log("Delete customer error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred'];
        }
    }
    
    public function addPurchase($data) {
        try {
            $this->conn->beginTransaction();
            
            $purchase_id = $this->generatePurchaseId();
            $quantity = (int)($data['quantity'] ?? 1);
            $unit_price = (float)($data['unit_price'] ?? 0);
            $total_price = $quantity * $unit_price;
            
            // Add purchase
            $query = "INSERT INTO purchases (purchase_id, customer_id, item_name, item_description, quantity, unit_price, total_price, purchase_date) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([
                $purchase_id,
                $data['customer_id'],
                $data['item_name'],
                $data['item_description'] ?? null,
                $quantity,
                $unit_price,
                $total_price,
                $data['purchase_date'] ?? date('Y-m-d')
            ]);
            
            if ($result) {
                // Auto-reduce from inventory if item exists
                if (file_exists(__DIR__ . '/inventory_functions.php')) {
                    require_once __DIR__ . '/inventory_functions.php';
                    $inventoryManager = new InventoryManager();

                    // Check if item exists in inventory and reduce stock
                    $item = $inventoryManager->getItemByName($data['item_name']);
                    if ($item) {
                        // Reduce stock from inventory
                        $result = $inventoryManager->reduceStock(
                            $item['item_id'],
                            $quantity,
                            $unit_price,
                            $data['customer_id'],
                            $purchase_id,
                            'customer_sale',
                            'Sale to customer',
                            'system'
                        );
                        
                        if (!$result['success']) {
                            // If stock reduction fails, rollback the purchase
                            $this->conn->rollBack();
                            return $result;
                        }
                    }
                }
                
                // Update customer totals
                if ($this->updateCustomerTotals($data['customer_id'])) {
                    $this->conn->commit();
                    return ['success' => true, 'message' => 'Purchase added successfully', 'purchase_id' => $purchase_id];
                }
            }
            
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Failed to add purchase'];
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Add purchase error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()];
        }
    }
    
    public function addPayment($data, $created_by) {
        try {
            $this->conn->beginTransaction();
            
            $payment_id = $this->generatePaymentId();
            $amount = (float)($data['amount'] ?? 0);
            
            if ($amount <= 0) {
                return ['success' => false, 'message' => 'Payment amount must be greater than zero'];
            }
            
            // Add payment
            $query = "INSERT INTO payments (payment_id, customer_id, amount, payment_method, payment_date, reference_number, notes, created_by) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([
                $payment_id,
                $data['customer_id'],
                $amount,
                $data['payment_method'] ?? 'cash',
                $data['payment_date'] ?? date('Y-m-d'),
                $data['reference_number'] ?? null,
                $data['notes'] ?? null,
                $created_by
            ]);
            
            if ($result) {
                // Update customer totals
                if ($this->updateCustomerTotals($data['customer_id'])) {
                    $this->conn->commit();
                    return ['success' => true, 'message' => 'Payment added successfully', 'payment_id' => $payment_id];
                }
            }
            
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Failed to add payment'];
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Add payment error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()];
        }
    }
    
    private function updateCustomerTotals($customer_id) {
        try {
            // Calculate total amount from purchases
            $query = "SELECT COALESCE(SUM(total_price), 0) as total FROM purchases WHERE customer_id = ? AND status = 'active'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$customer_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $total_amount = $result ? (float)$result['total'] : 0;
            
            // Calculate paid amount from payments
            $query = "SELECT COALESCE(SUM(amount), 0) as paid FROM payments WHERE customer_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$customer_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $paid_amount = $result ? (float)$result['paid'] : 0;
            
            $pending_amount = $total_amount - $paid_amount;
            
            // Determine payment status
            $payment_status = 'pending';
            if ($total_amount > 0) {
                if ($paid_amount >= $total_amount) {
                    $payment_status = 'paid';
                } elseif ($paid_amount > 0) {
                    $payment_status = 'partial';
                }
            }
            
            // Update customer record
            $query = "UPDATE customers SET total_amount = ?, paid_amount = ?, pending_amount = ?, payment_status = ?, updated_at = NOW() 
                 WHERE customer_id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$total_amount, $paid_amount, $pending_amount, $payment_status, $customer_id]);
            
        } catch (PDOException $e) {
            error_log("Update customer totals error: " . $e->getMessage());
            return false;
        }
    }
    
    public function getCustomers($page = 1, $search = '', $status_filter = '', $payment_filter = '') {
        try {
            $offset = ($page - 1) * 10;
            $conditions = [];
            $params = [];
            
            if (!empty($search)) {
                $conditions[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ? OR customer_id LIKE ?)";
                $searchTerm = "%$search%";
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
            }
            
            if (!empty($status_filter)) {
                $conditions[] = "status = ?";
                $params[] = $status_filter;
            }
            
            if (!empty($payment_filter)) {
                $conditions[] = "payment_status = ?";
                $params[] = $payment_filter;
            }
            
            $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
            
            $query = "SELECT * FROM customers $whereClause ORDER BY created_at DESC LIMIT 10 OFFSET $offset";
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Get customers error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getTotalCustomers($search = '', $status_filter = '', $payment_filter = '') {
        try {
            $conditions = [];
            $params = [];
            
            if (!empty($search)) {
                $conditions[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ? OR customer_id LIKE ?)";
                $searchTerm = "%$search%";
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
            }
            
            if (!empty($status_filter)) {
                $conditions[] = "status = ?";
                $params[] = $status_filter;
            }
            
            if (!empty($payment_filter)) {
                $conditions[] = "payment_status = ?";
                $params[] = $payment_filter;
            }
            
            $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
            
            $query = "SELECT COUNT(*) as total FROM customers $whereClause";
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            
            return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
        } catch (PDOException $e) {
            error_log("Get total customers error: " . $e->getMessage());
            return 0;
        }
    }
    
    public function getCustomerStats() {
        try {
            if (!$this->conn) {
                throw new Exception("No database connection");
            }
        
            $query = "SELECT 
                        COUNT(*) as total_customers,
                        COALESCE(SUM(total_amount), 0) as total_revenue,
                        COALESCE(SUM(paid_amount), 0) as paid_amount,
                        COALESCE(SUM(pending_amount), 0) as pending_amount
                      FROM customers WHERE status = 'active'";
        
            $stmt = $this->conn->prepare($query);
            if (!$stmt) {
                throw new Exception("Failed to prepare statement");
            }
        
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
            return $result ?: [
                'total_customers' => 0,
                'total_revenue' => 0,
                'paid_amount' => 0,
                'pending_amount' => 0
            ];
        
        } catch (Exception $e) {
            error_log("Get customer stats error: " . $e->getMessage());
            return [
                'total_customers' => 0,
                'total_revenue' => 0,
                'paid_amount' => 0,
                'pending_amount' => 0
            ];
        }
    }
    
    public function getCustomerDetails($customer_id) {
        try {
            // Get customer info
            $query = "SELECT * FROM customers WHERE customer_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$customer_id]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$customer) {
                return null;
            }
            
            // Get purchases
            $query = "SELECT * FROM purchases WHERE customer_id = ? ORDER BY purchase_date DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$customer_id]);
            $purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get payments
            $query = "SELECT * FROM payments WHERE customer_id = ? ORDER BY payment_date DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$customer_id]);
            $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'customer' => $customer,
                'purchases' => $purchases,
                'payments' => $payments
            ];
            
        } catch (PDOException $e) {
            error_log("Get customer details error: " . $e->getMessage());
            return null;
        }
    }

    public function getCustomer($customer_id) {
        try {
            $query = "SELECT * FROM customers WHERE customer_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$customer_id]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Get customer error: " . $e->getMessage());
            return null;
        }
    }
}
?>
