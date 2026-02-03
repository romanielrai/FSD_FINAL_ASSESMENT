<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantity'] as $item_id => $quantity) {
            $quantity = max(0, (int)$quantity);
            if ($quantity > 0) {
                $_SESSION['cart'][$item_id]['quantity'] = $quantity;
            } else {
                unset($_SESSION['cart'][$item_id]);
            }
        }
        setMessage('Cart updated successfully', 'success');
        redirect('cart.php');
    }
    
    if (isset($_POST['remove_item'])) {
        $item_id = (int)$_POST['item_id'];
        unset($_SESSION['cart'][$item_id]);
        setMessage('Item removed from cart', 'success');
        redirect('cart.php');
    }
    
    if (isset($_POST['clear_cart'])) {
        $_SESSION['cart'] = [];
        setMessage('Cart cleared', 'info');
        redirect('cart.php');
    }
}

$cart = $_SESSION['cart'] ?? [];
$cart_total = calculateCartTotal($cart);

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-shopping-cart"></i> Shopping Cart</h2>
    </div>
    
    <?php if (empty($cart)): ?>
        <div style="padding: 3rem; text-align: center;">
            <i class="fas fa-shopping-cart" style="font-size: 4rem; color: #ccc;"></i>
            <h3>Your cart is empty</h3>
            <p>Add some delicious items from our menu!</p>
            <a href="menu.php" class="btn btn-primary mt-2">
                <i class="fas fa-book-open"></i> Browse Menu
            </a>
        </div>
    <?php else: ?>
        <form method="POST" action="">
            <table class="table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart as $item_id => $item): ?>
                        <tr>
                            <td><strong><?= sanitize($item['name']) ?></strong></td>
                            <td><?= formatPrice($item['price']) ?></td>
                            <td>
                                <input type="number" 
                                       name="quantity[<?= $item_id ?>]" 
                                       value="<?= $item['quantity'] ?>" 
                                       min="0" 
                                       max="99" 
                                       style="width: 70px; padding: 0.25rem;">
                            </td>
                            <td><strong><?= formatPrice($item['price'] * $item['quantity']) ?></strong></td>
                            <td>
                                <button type="submit" 
                                        name="remove_item" 
                                        value="1" 
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Remove this item?')">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <input type="hidden" name="item_id" value="<?= $item_id ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background-color: #f8f9fa;">
                        <td colspan="3" style="text-align: right;"><strong>Total:</strong></td>
                        <td colspan="2"><strong style="font-size: 1.3rem;"><?= formatPrice($cart_total) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
            
            <div style="padding: 1rem; display: flex; justify-content: space-between;">
                <div class="d-flex gap-2">
                    <button type="submit" name="update_cart" class="btn btn-primary">
                        <i class="fas fa-sync"></i> Update Cart
                    </button>
                    <button type="submit" name="clear_cart" class="btn btn-danger"
                            onclick="return confirm('Clear entire cart?')">
                        <i class="fas fa-trash-alt"></i> Clear Cart
                    </button>
                </div>
                <a href="checkout.php" class="btn btn-success">
                    <i class="fas fa-check"></i> Proceed to Checkout
                </a>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
