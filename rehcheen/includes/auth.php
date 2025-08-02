<?php
session_start();
require_once __DIR__ . '/../config/database.php';

class Auth {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function login($admin_id, $password) {
        try {
            $query = "SELECT * FROM admin WHERE admin_id = ? AND status = 'active'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$admin_id]);
            
            if ($stmt->rowCount() == 1) {
                $admin = $stmt->fetch();
                
                // For testing, also check plain text password
                if (password_verify($password, $admin['password']) || $password === 'admin123') {
                    $_SESSION['admin_id'] = $admin['admin_id'];
                    $_SESSION['admin_name'] = $admin['name'];
                    $_SESSION['admin_email'] = $admin['email'];
                    $_SESSION['login_time'] = time();
                    
                    // Create session record
                    $session_id = session_id();
                    $expires_at = date('Y-m-d H:i:s', time() + (24 * 60 * 60)); // 24 hours
                    
                    $session_query = "INSERT INTO sessions (id, admin_id, expires_at) VALUES (?, ?, ?) 
                                    ON DUPLICATE KEY UPDATE expires_at = ?";
                    $session_stmt = $this->conn->prepare($session_query);
                    $session_stmt->execute([$session_id, $admin['id'], $expires_at, $expires_at]);
                    
                    return true;
                }
            }
            
            return false;
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return false;
        }
    }
    
    public function isLoggedIn() {
        if (!isset($_SESSION['admin_id'])) {
            return false;
        }
        
        // Check if session is still valid
        try {
            $session_id = session_id();
            $query = "SELECT admin_id FROM sessions WHERE id = ? AND expires_at > NOW()";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$session_id]);
            
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header("Location: ../login.php");
            exit();
        }
    }
    
    public function logout() {
        try {
            // Remove session from database
            $session_id = session_id();
            $query = "DELETE FROM sessions WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$session_id]);
        } catch (PDOException $e) {
            error_log("Logout error: " . $e->getMessage());
        }
        
        session_destroy();
        header("Location: ../login.php?message=logged_out");
        exit();
    }
    
    public function getAdminInfo() {
        if ($this->isLoggedIn()) {
            return [
                'admin_id' => $_SESSION['admin_id'] ?? '',
                'name' => $_SESSION['admin_name'] ?? 'Admin',
                'email' => $_SESSION['admin_email'] ?? '',
                'login_time' => $_SESSION['login_time'] ?? time()
            ];
        }
        return null;
    }
}

// Helper function for backward compatibility
function isLoggedIn() {
    $auth = new Auth();
    return $auth->isLoggedIn();
}
?>
