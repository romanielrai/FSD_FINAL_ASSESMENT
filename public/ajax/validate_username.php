<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_GET['username'])) {
    echo json_encode(['available' => false, 'message' => 'Username required']);
    exit;
}

$username = cleanInput($_GET['username']);

if (strlen($username) < 3) {
    echo json_encode(['available' => false, 'message' => 'Username too short']);
    exit;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    
    if ($stmt->fetch()) {
        echo json_encode(['available' => false, 'message' => 'Username taken']);
    } else {
        echo json_encode(['available' => true, 'message' => 'Username available']);
    }
    
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['available' => false, 'message' => 'Error checking username']);
}
?>
