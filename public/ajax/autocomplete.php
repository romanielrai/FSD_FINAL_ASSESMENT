<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_GET['query']) || strlen($_GET['query']) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $pdo = getDBConnection();
    $query = cleanInput($_GET['query']);
    $search_term = "%$query%";
    
    $stmt = $pdo->prepare("
        SELECT id, name, description, price, cuisine_type 
        FROM menu_items 
        WHERE is_available = 1 
        AND (name LIKE ? OR description LIKE ?)
        ORDER BY name 
        LIMIT 10
    ");
    $stmt->execute([$search_term, $search_term]);
    $results = $stmt->fetchAll();
    
    // Format results
    $formatted = array_map(function($item) {
        return [
            'id' => $item['id'],
            'name' => $item['name'],
            'description' => $item['description'],
            'price' => formatPrice($item['price']),
            'cuisine_type' => $item['cuisine_type']
        ];
    }, $results);
    
    echo json_encode($formatted);
    
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode([]);
}
?>
