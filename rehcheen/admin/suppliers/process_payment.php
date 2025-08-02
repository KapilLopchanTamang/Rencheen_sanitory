<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/supplier_functions.php';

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

$supplierManager = new SupplierManager();

// Sanitize and validate input
$supplier_id = trim($_POST['supplier_id'] ?? '');
$amount = (float)($_POST['amount'] ?? 0);
$payment_date = $_POST['payment_date'] ?? '';
$payment_method = $_POST['payment_method'] ?? '';
$reference_number = trim($_POST['reference_number'] ?? '');
$notes = trim($_POST['notes'] ?? '');

$errors = [];

// Validation
if (empty($supplier_id)) {
    $errors[] = "Please select a supplier.";
}

if ($amount <= 0) {
    $errors[] = "Payment amount must be greater than zero.";
}

if (empty($payment_date)) {
    $errors[] = "Payment date is required.";
} elseif (!strtotime($payment_date)) {
    $errors[] = "Please provide a valid payment date.";
}

if (empty($payment_method)) {
    $errors[] = "Please select a payment method.";
}

if (strlen($reference_number) > 100) {
    $errors[] = "Reference number must not exceed 100 characters.";
}

if (strlen($notes) > 500) {
    $errors[] = "Notes must not exceed 500 characters.";
}

// If there are validation errors, redirect back with errors
if (!empty($errors)) {
    $_SESSION['validation_errors'] = $errors;
    $_SESSION['form_data'] = [
        'supplier_id' => $supplier_id,
        'amount' => $amount,
        'payment_date' => $payment_date,
        'payment_method' => $payment_method,
        'reference_number' => $reference_number,
        'notes' => $notes
    ];
    
    header("Location: add_payment.php");
    exit();
}

// Process the payment
try {
    $result = $supplierManager->addPayment([
        'supplier_id' => $supplier_id,
        'amount' => $amount,
        'payment_date' => $payment_date,
        'payment_method' => $payment_method,
        'reference_number' => $reference_number,
        'notes' => $notes
    ]);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'] . " Amount: Rs. " . number_format($amount, 2);
    } else {
        $_SESSION['error_message'] = $result['message'];
    }
    
} catch (Exception $e) {
    $_SESSION['error_message'] = "Error processing payment: " . $e->getMessage();
}

// Redirect back to suppliers list
header("Location: suppliers.php");
exit();
?>
