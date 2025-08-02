<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../config/database.php';

// Check if user is logged in
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header("Location: ../../login.php");
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: suppliers.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$action = $_POST['action'] ?? '';
$supplier_id = $_POST['supplier_id'] ?? null;

// Sanitize and validate input
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$address = trim($_POST['address'] ?? '');

$errors = [];

// Validation
if (empty($name)) {
    $errors[] = "Supplier name is required.";
} elseif (strlen($name) < 2) {
    $errors[] = "Supplier name must be at least 2 characters long.";
} elseif (strlen($name) > 100) {
    $errors[] = "Supplier name must not exceed 100 characters.";
}

if (empty($phone)) {
    $errors[] = "Phone number is required.";
} elseif (strlen($phone) < 10) {
    $errors[] = "Phone number must be at least 10 digits long.";
} elseif (strlen($phone) > 20) {
    $errors[] = "Phone number must not exceed 20 characters.";
}

if (!empty($email)) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please provide a valid email address.";
    } elseif (strlen($email) > 100) {
        $errors[] = "Email address must not exceed 100 characters.";
    }
}

if (strlen($address) > 500) {
    $errors[] = "Address must not exceed 500 characters.";
}

// Check for duplicate phone number
if (!empty($phone)) {
    try {
        if ($action === 'edit' && $supplier_id) {
            $stmt = $db->prepare("SELECT id FROM suppliers WHERE phone = ? AND id != ? AND status = 'active'");
            $stmt->execute([$phone, $supplier_id]);
        } else {
            $stmt = $db->prepare("SELECT id FROM suppliers WHERE phone = ? AND status = 'active'");
            $stmt->execute([$phone]);
        }
        
        if ($stmt->fetch()) {
            $errors[] = "A supplier with this phone number already exists.";
        }
    } catch (PDOException $e) {
        $errors[] = "Error checking phone number: " . $e->getMessage();
    }
}

// Check for duplicate email (if provided)
if (!empty($email)) {
    try {
        if ($action === 'edit' && $supplier_id) {
            $stmt = $db->prepare("SELECT id FROM suppliers WHERE email = ? AND id != ? AND status = 'active'");
            $stmt->execute([$email, $supplier_id]);
        } else {
            $stmt = $db->prepare("SELECT id FROM suppliers WHERE email = ? AND status = 'active'");
            $stmt->execute([$email]);
        }
        
        if ($stmt->fetch()) {
            $errors[] = "A supplier with this email address already exists.";
        }
    } catch (PDOException $e) {
        $errors[] = "Error checking email address: " . $e->getMessage();
    }
}

// If there are validation errors, redirect back with errors
if (!empty($errors)) {
    $_SESSION['validation_errors'] = $errors;
    $_SESSION['form_data'] = [
        'name' => $name,
        'phone' => $phone,
        'email' => $email,
        'address' => $address
    ];
    
    if ($action === 'edit' && $supplier_id) {
        header("Location: edit_supplier.php?id=" . $supplier_id);
    } else {
        header("Location: add_supplier.php");
    }
    exit();
}

// Process the action
try {
    if ($action === 'add') {
        // Insert new supplier
        $stmt = $db->prepare("INSERT INTO suppliers (name, phone, email, address, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([$name, $phone, $email ?: null, $address ?: null]);
        
        $_SESSION['success_message'] = "Supplier '" . htmlspecialchars($name) . "' has been added successfully!";
        
    } elseif ($action === 'edit' && $supplier_id) {
        // Update existing supplier
        $stmt = $db->prepare("UPDATE suppliers SET name = ?, phone = ?, email = ?, address = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$name, $phone, $email ?: null, $address ?: null, $supplier_id]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['success_message'] = "Supplier '" . htmlspecialchars($name) . "' has been updated successfully!";
        } else {
            $_SESSION['error_message'] = "No changes were made to the supplier.";
        }
        
    } else {
        $_SESSION['error_message'] = "Invalid action specified.";
    }
    
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
    error_log("Supplier process error: " . $e->getMessage());
}

// Redirect back to suppliers list
header("Location: suppliers.php");
exit();
?>
