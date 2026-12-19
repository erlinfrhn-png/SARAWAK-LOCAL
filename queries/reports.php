
<?php

require_once __DIR__ . '/../config/db.php';

// 1. TOTAL PRODUCTS
function getTotalProducts(PDO $pdo): int
{
    $sql = "SELECT COUNT(*) FROM products";
    return (int)$pdo->query($sql)->fetchColumn();
}

// 2. TOTAL CATEGORIES
function getTotalCategories(PDO $pdo): int
{
    $sql = "SELECT COUNT(*) FROM categories";
    return (int)$pdo->query($sql)->fetchColumn();
}

// 3. PRODUCT PRICE STATISTICS
function getProductStatistics(PDO $pdo): array
{
    $sql = "
        SELECT
            COUNT(*) AS total_products,
            AVG(price) AS average_price,
            MIN(price) AS lowest_price,
            MAX(price) AS highest_price,
            SUM(stock) AS total_stock
        FROM products
    ";

    return $pdo->query($sql)->fetch();
}

// 4. PRODUCTS GROUPED BY CATEGORY
function getProductsByCategory(PDO $pdo): array
{
    $sql = "
        SELECT
            c.category_name,
            COUNT(p.product_id) AS total_products,
            SUM(p.stock) AS total_stock,
            AVG(p.price) AS average_price

        FROM categories c

        LEFT JOIN products p
            ON c.category_id = p.category_id

        GROUP BY c.category_id, c.category_name

        ORDER BY total_products DESC
    ";

    return $pdo->query($sql)->fetchAll();
}

// 5. LOW STOCK PRODUCTS
function getLowStockProducts(PDO $pdo, int $threshold = 10): array
{
    $sql = "
        SELECT product_id, product_name, stock, price
        FROM products
        WHERE stock <= :threshold
        ORDER BY stock ASC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->bindValue(':threshold', $threshold, PDO::PARAM_INT);

    $stmt->execute();

    return $stmt->fetchAll();
}

// 6. TOTAL SALES BY CATEGORY
function getSalesByCategory(PDO $pdo): array
{
    $sql = "
        SELECT
            c.category_name,
            SUM(oi.quantity) AS total_quantity_sold,
            SUM(oi.subtotal) AS total_sales

        FROM categories c

        INNER JOIN products p
            ON c.category_id = p.category_id

        INNER JOIN order_items oi
            ON p.product_id = oi.product_id

        INNER JOIN orders o
            ON oi.order_id = o.order_id

        WHERE o.order_status IN (
            'Confirmed',
            'Processing',
            'Completed'
        )

        GROUP BY c.category_id, c.category_name

        ORDER BY total_sales DESC
    ";

    return $pdo->query($sql)->fetchAll();
}

?>
