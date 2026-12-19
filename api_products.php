
<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/queries/products.php';

try {
    // Get filters from JavaScript
    $filters = [
        'keyword'    => $_GET['keyword'] ?? '',
        'category_id'=> $_GET['category_id'] ?? '',
        'min_price'  => $_GET['min_price'] ?? '',
        'max_price'  => $_GET['max_price'] ?? '',
        'sort'       => $_GET['sort'] ?? 'name',
        'direction'  => $_GET['direction'] ?? 'ASC',
        'page'       => $_GET['page'] ?? 1,
        'per_page'   => $_GET['per_page'] ?? 8
    ];

    // Retrieve products using Member 1's function
    $result = getProducts($pdo, $filters);

    // Retrieve available categories
    $categoryStmt = $pdo->query("
        SELECT category_id, category_name
        FROM categories
        ORDER BY category_name ASC
    ");

    $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

    // Return JSON response
    echo json_encode([
        'success' => true,
        'products' => $result['products'],
        'categories' => $categories,
        'total_products' => $result['total_products'],
        'current_page' => $result['current_page'],
        'per_page' => $result['per_page'],
        'total_pages' => $result['total_pages']
    ], JSON_UNESCAPED_UNICODE);

} catch (InvalidArgumentException $e) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    error_log($e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => 'Unable to retrieve products. Please try again.'
    ]);
}
?>
