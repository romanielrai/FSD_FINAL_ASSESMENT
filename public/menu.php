<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    $pdo = getDBConnection();
    
    // Get filter parameters
    $category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
    $cuisine_filter = isset($_GET['cuisine']) ? cleanInput($_GET['cuisine']) : '';
    
    // Build query
    $sql = "SELECT m.*, c.name as category_name 
            FROM menu_items m 
            JOIN categories c ON m.category_id = c.id 
            WHERE m.is_available = 1";
    $params = [];
    
    if ($category_filter > 0) {
        $sql .= " AND m.category_id = ?";
        $params[] = $category_filter;
    }
    
    if (!empty($cuisine_filter)) {
        $sql .= " AND m.cuisine_type = ?";
        $params[] = $cuisine_filter;
    }
    
    $sql .= " ORDER BY c.name, m.name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $menu_items = $stmt->fetchAll();
    
    // Get all categories for filter
    $stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name");
    $categories = $stmt->fetchAll();
    
    // Get unique cuisines
    $stmt = $pdo->query("SELECT DISTINCT cuisine_type FROM menu_items WHERE is_available = 1 ORDER BY cuisine_type");
    $cuisines = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    error_log($e->getMessage());
    $menu_items = [];
    $categories = [];
    $cuisines = [];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-book-open"></i> Our Menu</h2>
    </div>
    
    <!-- Filters -->
    <div style="padding: 1rem; background-color: #f8f9fa; border-bottom: 1px solid #ddd;">
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 1rem;">
                <div>
                    <label for="category">Category:</label>
                    <select name="category" id="category" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $category_filter == $cat['id'] ? 'selected' : '' ?>>
                                <?= sanitize($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="cuisine">Cuisine Type:</label>
                    <select name="cuisine" id="cuisine" class="form-control">
                        <option value="">All Cuisines</option>
                        <?php foreach ($cuisines as $cuisine): ?>
                            <option value="<?= sanitize($cuisine) ?>" <?= $cuisine_filter == $cuisine ? 'selected' : '' ?>>
                                <?= sanitize($cuisine) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="display: flex; align-items: flex-end; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <a href="menu.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Menu Items -->
    <?php if (empty($menu_items)): ?>
        <p style="padding: 2rem; text-align: center;">No menu items found.</p>
    <?php else: ?>
        <div class="menu-grid" style="padding: 1rem;">
            <?php foreach ($menu_items as $item): ?>
                <div class="menu-item" data-category="<?= $item['category_id'] ?>" data-price="<?= $item['price'] ?>">
                    <div class="menu-item-image">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <div class="menu-item-content">
                        <h3 class="menu-item-title"><?= sanitize($item['name']) ?></h3>
                        <p class="menu-item-description">
                            <?= sanitize($item['description']) ?>
                        </p>
                        <div class="menu-item-meta">
                            <span class="menu-item-price"><?= formatPrice($item['price']) ?></span>
                            <span class="menu-item-cuisine"><?= sanitize($item['cuisine_type']) ?></span>
                        </div>
                        <div style="margin-top: 0.5rem;">
                            <small style="color: #666;">
                                <i class="fas fa-clock"></i> <?= $item['preparation_time'] ?> mins
                            </small>
                        </div>
                        
                        <?php if (isLoggedIn()): ?>
                            <button onclick="addToCart(<?= $item['id'] ?>, '<?= sanitize($item['name']) ?>')" 
                                    class="btn btn-success" style="width: 100%; margin-top: 1rem;">
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-secondary" style="width: 100%; margin-top: 1rem;">
                                <i class="fas fa-sign-in-alt"></i> Login to Order
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div style="padding: 1rem; text-align: center; background-color: #f8f9fa;">
            <p>Showing <?= count($menu_items) ?> items</p>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
