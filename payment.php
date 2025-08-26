<?php
// payment.php - Simulated payment + donation capture
require_once __DIR__ . '/db.php'; // brings $conn and tables

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
$method = isset($_POST['method']) ? trim($_POST['method']) : '';
$name   = isset($_POST['donor_name']) ? trim($_POST['donor_name']) : '';
$email  = isset($_POST['email']) ? trim($_POST['email']) : '';

if ($amount <= 0 || !in_array($method, PAYMENT_METHODS) || empty($name) || empty($email)) {
    echo json_encode(['ok' => false, 'error' => 'Invalid input']);
    exit;
}

// Store donation
$stmt = $conn->prepare("INSERT INTO donations(donor_name, email, method, amount) VALUES (?,?,?,?)");
$stmt->execute([$name, $email, $method, $amount]);

echo json_encode(['ok' => true, 'message' => 'Payment recorded', 'currency' => CURRENCY]);
