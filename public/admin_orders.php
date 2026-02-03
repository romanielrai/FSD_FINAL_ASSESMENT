<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $order_id = (int)$_POST['order_id'];
        $new_status = cleanInput($_POST['status']);
        
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $order_id]);
            setMessage('Order status updated', 'success');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            setMessage('Error updating status', 'danger');
        }
    }
}

try {
    $pdo = getDBConnection();
    
    $status_filter = $_GET['status'] ?? '';
    $sql = "
        SELECT o.*, u.username, u.full_name, COUNT(oi.id) as item_count
        FROM orders o
        JOIN users u ON o.user_id = u.id
        LEFT JOIN order_items oi ON o.id = oi.order_id
    ";
    
    if ($status_filter) {
        $sql .= " WHERE o.status = ?";
        $stmt = $pdo->prepare($sql . " GROUP BY o.id ORDER BY o.order_date DESC");
        $stmt->execute([$status_filter]);
    } else {
        $stmt = $pdo->query($sql . " GROUP BY o.id ORDER BY o.order_date DESC");
    }
    
    $orders = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log($e->getMessage());
    $orders = [];
}

$csrf_token = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-clipboard-list"></i> Manage Orders</h2>
    </div>
    
    <div style="padding: 1rem; background: #f8f9fa; border-bottom: 1px solid #ddd;">
        <form method="GET" style="display: flex; gap: 1rem; align-items: center;">
            <label>Filter by Status:</label>
            <select name="status" class="form-control" style="width: 200px;">
                <option value="">All Orders</option>
                <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="confirmed" <?= $status_filter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                <option value="preparing" <?= $status_filter === 'preparing' ? 'selected' : '' ?>>Preparing</option>
                <option value="ready" <?= $status_filter === 'ready' ? 'selected' : '' ?>>Ready</option>
                <option value="delivered" <?= $status_filter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="admin_orders.php" class="btn btn-secondary">Reset</a>
        </form>
    </div>
    
    <?php if (empty($orders)): ?>
        <p style="padding: 2rem; text-align: center;">No orders found.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><strong><?= sanitize($order['order_number']) ?></strong></td>
                        <td>
                            <?= sanitize($order['full_name']) ?>
                            <br><small><?= sanitize($order['customer_phone']) ?></small>
                        </td>
                        <td><?= date('M d, Y H:i', strtotime($order['order_date'])) ?></td>
                        <td><?= $order['item_count'] ?> items</td>
                        <td><strong><?= formatPrice($order['total_amount']) ?></strong></td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <select name="status" class="form-control" style="display: inline; width: auto; padding: 0.25rem 0.5rem;" onchange="this.form.submit()">
                                    <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="confirmed" <?= $order['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                    <option value="preparing" <?= $order['status'] === 'preparing' ? 'selected' : '' ?>>Preparing</option>
                                    <option value="ready" <?= $order['status'] === 'ready' ? 'selected' : '' ?>>Ready</option>
                                    <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                    <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                </select>
                                <input type="hidden" name="update_status" value="1">
                            </form>
                        </td>
                        <td>
                            <a href="order_details.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
