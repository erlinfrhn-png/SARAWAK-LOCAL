
<?php

// ==========================================
// SARAWAK LOKAL
// MEMBER 1: PRODUCT DATABASE QUERIES
// ==========================================

require_once __DIR__ . '/../config/db.php';

/**
 * Retrieve products with:
 * - Keyword search
 * - Category filtering
 * - Price filtering
 * - Sorting
 * - Pagination
 */

function getProducts(PDO $pdo, array $filters = []): array
{
    // 1. GET FILTER VALUES

    $keyword = trim($filters['keyword'] ?? '');

    $categoryId = filter_var(
        $filters['category_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $minPrice = $filters['min_price'] ?? null;
    $maxPrice = $filters['max_price'] ?? null;

    // 2. VALIDATE PAGINATION

    $page = max(1, (int)($filters['page'] ?? 1));

    $perPage = (int)($filters['per_page'] ?? 8);
    $perPage = min(50, max(1, $perPage));

    $offset = ($page - 1) * $perPage;

    // 3. SORTING OPTIONS

    $allowedSorts = [
        'name' => 'p.product_name',
        'price' => 'p.price',
        'newest' => 'p.created_at'
    ];

    $sort = $filters['sort'] ?? 'name';

    if (!array_key_exists($sort, $allowedSorts)) {
        $sort = 'name';
    }

    $sortColumn = $allowedSorts[$sort];

    $direction = strtoupper($filters['direction'] ?? 'ASC');

    if (!in_array($direction, ['ASC', 'DESC'], true)) {
        $direction = 'ASC';
    }

    // 4. BUILD FILTER CONDITIONS

    $conditions = [
        'p.is_available = 1',
        'p.stock > 0'
    ];

    $params = [];

    // Keyword search

    if ($keyword !== '') {
        $conditions[] = '(p.product_name LIKE :search_name
                         OR p.description LIKE :search_description)';

        $params['search_name'] = "%$keyword%";
        $params['search_description'] = "%$keyword%";
    }

    // Category filter

    if ($categoryId !== false && $categoryId !== null && $categoryId > 0) {
        $conditions[] = 'p.category_id = :category_id';
        $params['category_id'] = $categoryId;
    }

    // Minimum price

    if ($minPrice !== null && $minPrice !== '' && is_numeric($minPrice)) {
        if ((float)$minPrice >= 0) {
            $conditions[] = 'p.price >= :min_price';
            $params['min_price'] = (float)$minPrice;
        }
    }

    // Maximum price

    if ($maxPrice !== null && $maxPrice !== '' && is_numeric($maxPrice)) {
        if ((float)$maxPrice >= 0) {
            $conditions[] = 'p.price <= :max_price';
            $params['max_price'] = (float)$maxPrice;
        }
    }

    // Prevent minimum price exceeding maximum price

    if (
        isset($params['min_price'], $params['max_price']) &&
        $params['min_price'] > $params['max_price']
    ) {
        throw new InvalidArgumentException(
            'Minimum price cannot exceed maximum price.'
        );
    }

    $whereClause = implode(' AND ', $conditions);

    // 5. COUNT TOTAL MATCHING PRODUCTS

    $countSql = "
        SELECT COUNT(*)
        FROM products p
        INNER JOIN categories c
            ON p.category_id = c.category_id
        WHERE $whereClause
    ";

    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);

    $totalProducts = (int)$countStmt->fetchColumn();

    // 6. CALCULATE TOTAL PAGES

    $totalPages = (int)ceil($totalProducts / $perPage);

    // 7. RETRIEVE PRODUCT INFORMATION USING JOIN

    $sql = "
        SELECT
            p.product_id,
            p.product_name,
            p.description,
            p.price,
            p.stock,
            p.image,
            p.is_available,
            c.category_name

        FROM products p

        INNER JOIN categories c
            ON p.category_id = c.category_id

        WHERE $whereClause

        ORDER BY $sortColumn $direction

        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);

    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }

    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();

    $products = $stmt->fetchAll();

    // 8. RETURN RESULTS

    return [
        'products' => $products,
        'total_products' => $totalProducts,
        'current_page' => $page,
        'per_page' => $perPage,
        'total_pages' => $totalPages
    ];
}

?>
