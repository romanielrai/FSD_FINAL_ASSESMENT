<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if (!isset($_POST['item_id']) || !isset($_POST['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$item_id = (int)$_POST['item_id'];
$quantity = max(0, (int)$_POST['quantity']);

if (!isset($_SESSION['cart'][$item_id])) {
    echo json_encode(['success' => false, 'message' => 'Item not in cart']);
    exit;
}

if ($quantity === 0) {
    unset($_SESSION['cart'][$item_id]);
    echo json_encode([
        'success' => true,
        'message' => 'Item removed',
        'cart_count' => count($_SESSION['cart'])
    ]);
} else {
    $_SESSION['cart'][$item_id]['quantity'] = $quantity;
    echo json_encode([
        'success' => true,
        'message' => 'Cart updated',
        'cart_count' => count($_SESSION['cart'])
    ]);
}
?>
