<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    redirect('cart.php', 'Your cart is empty', 'warning');
}

$cart_total = calculateCartTotal($cart);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token';
    } else {
        $customer_name = cleanInput($_POST['customer_name'] ?? '');
        $customer_phone = cleanInput($_POST['customer_phone'] ?? '');
        $delivery_address = cleanInput($_POST['delivery_address'] ?? '');
        $notes = cleanInput($_POST['notes'] ?? '');
        
        if (empty($customer_name) || empty($customer_phone) || empty($delivery_address)) {
            $error = 'Please fill in all required fields';
        } elseif (!validatePhone($customer_phone)) {
            $error = 'Please enter a valid phone number';
        } else {
            try {
                $pdo = getDBConnection();
                $pdo->beginTransaction();
                
                $order_number = generateOrderNumber();
                
                $stmt = $pdo->prepare("
                    INSERT INTO orders (user_id, order_number, total_amount, customer_name, customer_phone, delivery_address, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $_SESSION['user_id'],
                    $order_number,
                    $cart_total,
                    $customer_name,
                    $customer_phone,
                    $delivery_address,
                    $notes
                ]);
                
                $order_id = $pdo->lastInsertId();
                
                foreach ($cart as $item) {
                    $subtotal = $item['price'] * $item['quantity'];
                    $stmt = $pdo->prepare("
                        INSERT INTO order_items (order_id, menu_item_id, quantity, price, subtotal)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $order_id,
                        $item['id'],
                        $item['quantity'],
                        $item['price'],
                        $subtotal
                    ]);
                }
                
                $pdo->commit();
                $_SESSION['cart'] = [];
                
                redirect('order_confirmation.php?order=' . $order_number, 'Order placed successfully!', 'success');
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log($e->getMessage());
                $error = 'An error occurred while processing your order';
            }
        }
    }
}

$csrf_token = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-shopping-bag"></i> Checkout</h2>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= sanitize($error) ?></div>
    <?php endif; ?>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; padding: 1.5rem;">
        <div>
            <h3>Order Summary</h3>
            <?php foreach ($cart as $item): ?>
                <div class="cart-item">
                    <div>
                        <strong><?= sanitize($item['name']) ?></strong>
                        <br><small>Qty: <?= $item['quantity'] ?> × <?= formatPrice($item['price']) ?></small>
                    </div>
                    <div><strong><?= formatPrice($item['price'] * $item['quantity']) ?></strong></div>
                </div>
            <?php endforeach; ?>
            <div class="cart-total">
                <span>Total:</span>
                <span><?= formatPrice($cart_total) ?></span>
            </div>
        </div>
        
        <div>
            <h3>Delivery Information</h3>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                
                <div class="form-group">
                    <label for="customer_name">Full Name *</label>
                    <input type="text" id="customer_name" name="customer_name" 
                           class="form-control" value="<?= sanitize($_SESSION['full_name']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="customer_phone">Phone Number *</label>
                    <input type="tel" id="customer_phone" name="customer_phone" 
                           class="form-control" placeholder="+1234567890" required>
                </div>
                
                <div class="form-group">
                    <label for="delivery_address">Delivery Address *</label>
                    <textarea id="delivery_address" name="delivery_address" 
                              class="form-control" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="notes">Special Instructions (Optional)</label>
                    <textarea id="notes" name="notes" class="form-control" rows="2" 
                              placeholder="E.g., No onions, extra spicy..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-success" style="width: 100%;">
                    <i class="fas fa-check-circle"></i> Place Order
                </button>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
