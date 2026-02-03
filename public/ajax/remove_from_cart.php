<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if (!isset($_POST['item_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$item_id = (int)$_POST['item_id'];

if (isset($_SESSION['cart'][$item_id])) {
    unset($_SESSION['cart'][$item_id]);
    echo json_encode([
        'success' => true,
        'message' => 'Item removed',
        'cart_count' => count($_SESSION['cart'])
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Item not found']);
}
?>
