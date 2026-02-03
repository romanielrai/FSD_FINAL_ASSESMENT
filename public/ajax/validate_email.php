<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_GET['email'])) {
    echo json_encode(['valid' => false, 'message' => 'Email required']);
    exit;
}

$email = cleanInput($_GET['email']);

// Validate email format
if (!validateEmail($email)) {
    echo json_encode(['valid' => false, 'message' => 'Invalid email format']);
    exit;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        echo json_encode(['valid' => false, 'message' => 'Email already registered']);
    } else {
        echo json_encode(['valid' => true, 'message' => 'Email available']);
    }
    
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['valid' => false, 'message' => 'Error checking email']);
}
?>
