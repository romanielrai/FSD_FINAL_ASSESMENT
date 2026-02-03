<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$results = [];
$search_performed = false;

try {
    $pdo = getDBConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['search'])) {
        $search_performed = true;
        
        // Get search parameters
        $keyword = cleanInput($_GET['keyword'] ?? '');
        $category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
        $cuisine = cleanInput($_GET['cuisine'] ?? '');
        $min_price = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : 0;
        $max_price = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : 999999;
        
        // Build search query with prepared statements
        $sql = "SELECT m.*, c.name as category_name 
                FROM menu_items m 
                JOIN categories c ON m.category_id = c.id 
                WHERE m.is_available = 1";
        $params = [];
        
        // Keyword search
        if (!empty($keyword)) {
            $sql .= " AND (m.name LIKE ? OR m.description LIKE ?)";
            $search_term = "%$keyword%";
            $params[] = $search_term;
            $params[] = $search_term;
        }
        
        // Category filter
        if ($category_id > 0) {
            $sql .= " AND m.category_id = ?";
            $params[] = $category_id;
        }
        
        // Cuisine filter
        if (!empty($cuisine)) {
            $sql .= " AND m.cuisine_type = ?";
            $params[] = $cuisine;
        }
        
        // Price range filter
        $sql .= " AND m.price BETWEEN ? AND ?";
        $params[] = $min_price;
        $params[] = $max_price;
        
        $sql .= " ORDER BY m.name";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
    }
    
    // Get categories for dropdown
    $stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name");
    $categories = $stmt->fetchAll();
    
    // Get cuisines for dropdown
    $stmt = $pdo->query("SELECT DISTINCT cuisine_type FROM menu_items WHERE is_available = 1 ORDER BY cuisine_type");
    $cuisines = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    error_log($e->getMessage());
    setMessage('An error occurred during search.', 'danger');
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-search"></i> Advanced Menu Search</h2>
    </div>
    
    <form method="GET" action="">
        <div style="padding: 1.5rem;">
            <!-- Keyword Search with Autocomplete -->
            <div class="form-group">
                <label for="searchInput">
                    <i class="fas fa-keyboard"></i> Search by Name or Description
                </label>
                <div class="search-box" style="position: relative;">
                    <input type="text" 
                           id="searchInput" 
                           name="keyword" 
                           class="form-control" 
                           placeholder="Try 'chicken', 'pasta', 'salad'..." 
                           value="<?= sanitize($_GET['keyword'] ?? '') ?>"
                           autocomplete="off">
                    <div id="autocompleteResults" class="autocomplete-results"></div>
                </div>
            </div>
            
            <!-- Advanced Filters -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div class="form-group">
                    <label for="category">
                        <i class="fas fa-tags"></i> Category
                    </label>
                    <select name="category" id="category" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" 
                                    <?= (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'selected' : '' ?>>
                                <?= sanitize($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="cuisine">
                        <i class="fas fa-globe"></i> Cuisine Type
                    </label>
                    <select name="cuisine" id="cuisine" class="form-control">
                        <option value="">All Cuisines</option>
                        <?php foreach ($cuisines as $cuisine): ?>
                            <option value="<?= sanitize($cuisine) ?>" 
                                    <?= (isset($_GET['cuisine']) && $_GET['cuisine'] == $cuisine) ? 'selected' : '' ?>>
                                <?= sanitize($cuisine) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="min_price">
                        <i class="fas fa-dollar-sign"></i> Min Price
                    </label>
                    <input type="number" 
                           name="min_price" 
                           id="min_price" 
                           class="form-control" 
                           step="0.01" 
                           min="0" 
                           placeholder="0.00"
                           value="<?= sanitize($_GET['min_price'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="max_price">
                        <i class="fas fa-dollar-sign"></i> Max Price
                    </label>
                    <input type="number" 
                           name="max_price" 
                           id="max_price" 
                           class="form-control" 
                           step="0.01" 
                           min="0" 
                           placeholder="999.99"
                           value="<?= sanitize($_GET['max_price'] ?? '') ?>">
                </div>
            </div>
            
            <!-- Search Buttons -->
            <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                <button type="submit" name="search" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
                <a href="search.php" class="btn btn-secondary">
                    <i class="fas fa-redo"></i> Reset
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Search Results -->
<?php if ($search_performed): ?>
    <div class="card mt-3">
        <div class="card-header">
            <h3>Search Results (<?= count($results) ?> found)</h3>
        </div>
        
        <?php if (empty($results)): ?>
            <p style="padding: 2rem; text-align: center;">
                <i class="fas fa-sad-tear" style="font-size: 3rem; color: #ccc;"></i>
                <br><br>
                No items found matching your criteria. Try adjusting your search.
            </p>
        <?php else: ?>
            <div class="menu-grid" style="padding: 1rem;">
                <?php foreach ($results as $item): ?>
                    <div class="menu-item">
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
                                    <i class="fas fa-tag"></i> <?= sanitize($item['category_name']) ?>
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
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
// Initialize autocomplete
setupAutocomplete('searchInput', 'autocompleteResults', 'ajax/autocomplete.php');
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
