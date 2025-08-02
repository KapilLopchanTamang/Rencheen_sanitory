<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/customer_functions.php';

$auth = new Auth();
$auth->requireLogin();

$admin_info = $auth->getAdminInfo();
$customerManager = new CustomerManager();

// Check if this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'Invalid request method';
    header("Location: list.php");
    exit;
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'add':
            $result = handleAddCustomer($customerManager, $_POST, $admin_info['admin_id']);
            break;
            
        case 'update':
            $result = handleUpdateCustomer($customerManager, $_POST);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['error_message'] = $result['message'];
    }
    
} catch (Exception $e) {
    error_log("Process customer error: " . $e->getMessage());
    $_SESSION['error_message'] = 'An error occurred: ' . $e->getMessage();
}

// Redirect back to customers list
header("Location: list.php");
exit;

function handleAddCustomer($customerManager, $data, $created_by) {
    // Validate required fields
    $errors = validateCustomerData($data);
    
    if (!empty($errors)) {
        return ['success' => false, 'message' => 'Validation errors: ' . implode(', ', $errors)];
    }
    
    // Sanitize data
    $sanitizedData = sanitizeCustomerData($data);
    
    // Add customer
    return $customerManager->addCustomer($sanitizedData, $created_by);
}

function handleUpdateCustomer($customerManager, $data) {
    // Validate required fields
    $errors = validateCustomerData($data, true);
    
    if (!empty($errors)) {
        return ['success' => false, 'message' => 'Validation errors: ' . implode(', ', $errors)];
    }
    
    // Sanitize data
    $sanitizedData = sanitizeCustomerData($data);
    
    // Update customer
    return $customerManager->updateCustomer($sanitizedData);
}

function validateCustomerData($data, $isUpdate = false) {
    $errors = [];
    
    // Customer ID validation (for updates)
    if ($isUpdate && empty($data['customer_id'])) {
        $errors[] = 'Customer ID is required for updates';
    }
    
    // Name validation
    if (empty($data['name']) || !trim($data['name'])) {
        $errors[] = 'Customer name is required';
    } elseif (strlen(trim($data['name'])) < 2) {
        $errors[] = 'Customer name must be at least 2 characters long';
    } elseif (strlen(trim($data['name'])) > 100) {
        $errors[] = 'Customer name must not exceed 100 characters';
    }
    
    // Email validation (if provided)
    if (!empty($data['email']) && trim($data['email'])) {
        if (!filter_var(trim($data['email']), FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address format';
        } elseif (strlen(trim($data['email'])) > 100) {
            $errors[] = 'Email address must not exceed 100 characters';
        }
    }
    
    // Phone validation (if provided)
    if (!empty($data['phone']) && trim($data['phone'])) {
        $phone = preg_replace('/\D/', '', trim($data['phone']));
        if (strlen($phone) < 10 || strlen($phone) > 15) {
            $errors[] = 'Phone number must be between 10-15 digits';
        }
    }
    
    // Status validation
    if (!empty($data['status']) && !in_array($data['status'], ['active', 'inactive'])) {
        $errors[] = 'Invalid status value';
    }
    
    // Address validation (if provided)
    if (!empty($data['address']) && strlen(trim($data['address'])) > 500) {
        $errors[] = 'Address must not exceed 500 characters';
    }
    
    return $errors;
}

function sanitizeCustomerData($data) {
    return [
        'customer_id' => isset($data['customer_id']) ? trim($data['customer_id']) : null,
        'name' => trim($data['name']),
        'email' => !empty($data['email']) ? trim($data['email']) : null,
        'phone' => !empty($data['phone']) ? preg_replace('/\D/', '', trim($data['phone'])) : null,
        'address' => !empty($data['address']) ? trim($data['address']) : null,
        'status' => $data['status'] ?? 'active'
    ];
}

// Additional validation functions
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidPhone($phone) {
    $cleanPhone = preg_replace('/\D/', '', $phone);
    return strlen($cleanPhone) >= 10 && strlen($cleanPhone) <= 15;
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function logActivity($action, $customer_id, $admin_id) {
    $logMessage = "Admin {$admin_id} performed {$action} on customer {$customer_id} at " . date('Y-m-d H:i:s');
    error_log($logMessage);
}
?>
