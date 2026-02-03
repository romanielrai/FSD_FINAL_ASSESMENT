<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$action = $_GET['action'] ?? 'list';
$item_id = $_GET['id'] ?? 0;

try {
    $pdo = getDBConnection();
    
    // DELETE
    if ($action === 'delete' && $item_id > 0) {
        $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
        $stmt->execute([$item_id]);
        redirect('admin_menu.php', message: 'Item deleted successfully', type: 'success');
    }
    
    // ADD/EDIT
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCSRFToken(token: $_POST['csrf_token'] ?? '')) {
            setMessage('Invalid security token', 'danger');
        } else {
            $name = cleanInput($_POST['name']);
            $description = cleanInput($_POST['description']);
            $price = (float)$_POST['price'];
            $category_id = (int)$_POST['category_id'];
            $cuisine_type = cleanInput($_POST['cuisine_type']);
            $preparation_time = (int)$_POST['preparation_time'];
            $is_available = isset($_POST['is_available']) ? 1 : 0;
            
            if ($action === 'edit' && $item_id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE menu_items SET name=?, description=?, price=?, category_id=?, 
                    cuisine_type=?, preparation_time=?, is_available=? WHERE id=?
                ");
                $stmt->execute([$name, $description, $price, $category_id, $cuisine_type, $preparation_time, $is_available, $item_id]);
                redirect('admin_menu.php', 'Item updated successfully', 'success');
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO menu_items (name, description, price, category_id, cuisine_type, preparation_time, is_available)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $description, $price, $category_id, $cuisine_type, $preparation_time, $is_available]);
                redirect('admin_menu.php', 'Item added successfully', 'success');
            }
        }
    }
    
    // Get all menu items
    $stmt = $pdo->query("
        SELECT m.*, c.name as category_name 
        FROM menu_items m 
        JOIN categories c ON m.category_id = c.id 
        ORDER BY c.name, m.name
    ");
    $menu_items = $stmt->fetchAll();
    
    // Get categories
    $stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name");
    $categories = $stmt->fetchAll();
    
    // Get single item for editing
    $edit_item = null;
    if ($action === 'edit' && $item_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id = ?");
        $stmt->execute([$item_id]);
        $edit_item = $stmt->fetch();
    }
    
} catch (PDOException $e) {
    error_log($e->getMessage());
    setMessage('Database error occurred', 'danger');
}

$csrf_token = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-utensils"></i> Manage Menu Items</h2>
    </div>
    
    <?php if ($action === 'add' || $action === 'edit'): ?>
        <form method="POST" action="" style="padding: 1.5rem;">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            
            <h3><?= $action === 'edit' ? 'Edit' : 'Add New' ?> Menu Item</h3>
            
            <div class="form-group">
                <label>Item Name *</label>
                <input type="text" name="name" class="form-control" 
                       value="<?= sanitize($edit_item['name'] ?? '') ?>" required>
            </div>
            
            <div class="form-group">
                <label>Description *</label>
                <textarea name="description" class="form-control" rows="3" required><?= sanitize($edit_item['description'] ?? '') ?></textarea>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label>Price *</label>
                    <input type="number" name="price" class="form-control" step="0.01" 
                           value="<?= $edit_item['price'] ?? '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" class="form-control" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" 
                                    <?= (isset($edit_item) && $edit_item['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                <?= sanitize($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Cuisine Type *</label>
                    <input type="text" name="cuisine_type" class="form-control" 
                           value="<?= sanitize($edit_item['cuisine_type'] ?? '') ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>Preparation Time (minutes) *</label>
                <input type="number" name="preparation_time" class="form-control" 
                       value="<?= $edit_item['preparation_time'] ?? '15' ?>" required>
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_available" 
                           <?= (!isset($edit_item) || $edit_item['is_available']) ? 'checked' : '' ?>>
                    Available for order
                </label>
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save
                </button>
                <a href="admin_menu.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    <?php else: ?>
        <div style="padding: 1rem;">
            <a href="?action=add" class="btn btn-success mb-3">
                <i class="fas fa-plus"></i> Add New Item
            </a>
        </div>
        
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Cuisine</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($menu_items as $item): ?>
                    <tr>
                        <td><?= $item['id'] ?></td>
                        <td><strong><?= sanitize($item['name']) ?></strong></td>
                        <td><?= sanitize($item['category_name']) ?></td>
                        <td><?= formatPrice($item['price']) ?></td>
                        <td><?= sanitize($item['cuisine_type']) ?></td>
                        <td>
                            <?php if ($item['is_available']): ?>
                                <span class="status-badge" style="background: #d4edda; color: #155724;">Available</span>
                            <?php else: ?>
                                <span class="status-badge" style="background: #f8d7da; color: #721c24;">Unavailable</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?action=edit&id=<?= $item['id'] ?>" class="btn btn-sm btn-secondary">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="?action=delete&id=<?= $item['id'] ?>" 
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('Delete this item?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
