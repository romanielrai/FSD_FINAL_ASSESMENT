<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    $pdo = getDBConnection();
    
    // Get active categories with item count
    $stmt = $pdo->query(query: "
        SELECT c.*, COUNT(m.id) as item_count 
        FROM categories c 
        LEFT JOIN menu_items m ON c.id = m.category_id AND m.is_available = 1
        WHERE c.is_active = 1 
        GROUP BY c.id
        ORDER BY c.name
    ");
    $categories = $stmt->fetchAll();
    
    // Get featured items (random 6 available items)
    $stmt = $pdo->query(query: "
        SELECT m.*, c.name as category_name 
        FROM menu_items m 
        JOIN categories c ON m.category_id = c.id 
        WHERE m.is_available = 1 
        ORDER BY RAND() 
        LIMIT 6
    ");
    $featured_items = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log(message: $e->getMessage());
    $categories = [];
    $featured_items = [];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div style="text-align: center; padding: 2rem 0;">
        <h1><i class="fas fa-utensils"></i> Welcome to Our Restaurant</h1>
        <p style="font-size: 1.2rem; color: #666;">
            Discover delicious food from our extensive menu
        </p>
    </div>
</div>

<!-- Categories Section -->
<div class="card mt-3">
    <div class="card-header">
        <h2><i class="fas fa-tags"></i> Browse by Category</h2>
    </div>
    
    <?php if (empty($categories)): ?>
        <p>No categories available at the moment.</p>
    <?php else: ?>
        <div class="menu-grid">
            <?php foreach ($categories as $category): ?>
                <div class="menu-item">
                    <div class="menu-item-image">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <div class="menu-item-content">
                        <h3 class="menu-item-title"><?= sanitize(data: $category['name']) ?></h3>
                        <p class="menu-item-description">
                            <?= sanitize(data: $category['description']) ?>
                        </p>
                        <div style="margin-top: 1rem;">
                            <span class="menu-item-cuisine">
                                <?= $category['item_count'] ?> items
                            </span>
                        </div>
                        <a href="menu.php?category=<?= $category['id'] ?>" class="btn btn-primary" style="margin-top: 1rem; width: 100%;">
                            <i class="fas fa-eye"></i> View Menu
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Featured Items Section -->
<?php if (!empty($featured_items)): ?>
<div class="card mt-3">
    <div class="card-header">
        <h2><i class="fas fa-star"></i> Featured Items</h2>
    </div>
    
    <div class="menu-grid">
        <?php foreach ($featured_items as $item): ?>
            <div class="menu-item" data-category="<?= $item['category_id'] ?>" data-price="<?= $item['price'] ?>">
                <div class="menu-item-image">
                    <i class="fas fa-pizza-slice"></i>
                </div>
                <div class="menu-item-content">
                    <h3 class="menu-item-title"><?= sanitize(data: $item['name']) ?></h3>
                    <p class="menu-item-description">
                        <?= sanitize(data: substr(string: $item['description'], offset: 0, length: 100)) ?>...
                    </p>
                    <div class="menu-item-meta">
                        <span class="menu-item-price"><?= formatPrice(price: $item['price']) ?></span>
                        <span class="menu-item-cuisine"><?= sanitize(data: $item['cuisine_type']) ?></span>
                    </div>
                    <?php if (isLoggedIn()): ?>
                        <button onclick="addToCart(<?= $item['id'] ?>, '<?= sanitize(data: $item['name']) ?>')" 
                                class="btn btn-success" style="width: 100%;">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-secondary" style="width: 100%;">
                            <i class="fas fa-sign-in-alt"></i> Login to Order
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Call to Action -->
<div class="card mt-3 text-center">
    <div style="padding: 2rem;">
        <h2>Ready to Order?</h2>
        <p style="font-size: 1.1rem; color: #666; margin: 1rem 0;">
            Browse our full menu and place your order today!
        </p>
        <div style="display: flex; justify-content: center; gap: 1rem;">
            <a href="menu.php" class="btn btn-primary">
                <i class="fas fa-book-open"></i> View Full Menu
            </a>
            <a href="search.php" class="btn btn-secondary">
                <i class="fas fa-search"></i> Search Menu
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
