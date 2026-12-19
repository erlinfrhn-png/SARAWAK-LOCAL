<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

require_once __DIR__ . '/../queries/reports.php';

global $pdo;

// ==========================================
// 1. GET FILTER VALUES
// ==========================================

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

$categoryId = filter_var(
    $_GET['category_id'] ?? '',
    FILTER_VALIDATE_INT
);

if ($categoryId === false || $categoryId < 1) {
    $categoryId = null;
}

// Validate dates
if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) ||
    $startDate > $endDate
) {
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-d');
}

$startDateTime = $startDate . ' 00:00:00';
$endDateTime = $endDate . ' 23:59:59';

// ==========================================
// 2. GET CATEGORIES
// ==========================================

$categories = $pdo->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name"
)->fetchAll();

// ==========================================
// 3. BUILD FILTER CONDITIONS
// ==========================================

$conditions = [
    "o.order_status IN ('Confirmed', 'Processing', 'Completed')",
    "o.created_at BETWEEN :start_date AND :end_date"
];

$params = [
    'start_date' => $startDateTime,
    'end_date' => $endDateTime
];

if ($categoryId !== null) {
    $conditions[] = "p.category_id = :category_id";
    $params['category_id'] = $categoryId;
}

$where = implode(' AND ', $conditions);

// ==========================================
// 4. SALES SUMMARY
// ==========================================

$sql = "
    SELECT
        COUNT(DISTINCT o.order_id) AS total_transactions,
        COALESCE(SUM(oi.subtotal), 0) AS total_sales
    FROM orders o
    INNER JOIN order_items oi
        ON o.order_id = oi.order_id
    INNER JOIN products p
        ON oi.product_id = p.product_id
    WHERE $where
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$summary = $stmt->fetch();

// ==========================================
// 5. SALES BY CATEGORY
// ==========================================

$sql = "
    SELECT
        c.category_name,
        SUM(oi.subtotal) AS total_sales
    FROM orders o
    INNER JOIN order_items oi
        ON o.order_id = oi.order_id
    INNER JOIN products p
        ON oi.product_id = p.product_id
    INNER JOIN categories c
        ON p.category_id = c.category_id
    WHERE $where
    GROUP BY c.category_id, c.category_name
    ORDER BY total_sales DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$salesByCategory = $stmt->fetchAll();

// ==========================================
// 6. SALES OVER TIME
// ==========================================

$sql = "
    SELECT
        DATE(o.created_at) AS sales_date,
        SUM(oi.subtotal) AS daily_sales
    FROM orders o
    INNER JOIN order_items oi
        ON o.order_id = oi.order_id
    INNER JOIN products p
        ON oi.product_id = p.product_id
    WHERE $where
    GROUP BY DATE(o.created_at)
    ORDER BY sales_date ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$salesOverTime = $stmt->fetchAll();

// ==========================================
// 7. PRODUCT STOCK BY CATEGORY
// ==========================================

$stockParams = [];
$stockCondition = '';

if ($categoryId !== null) {
    $stockCondition = 'WHERE c.category_id = :category_id';
    $stockParams['category_id'] = $categoryId;
}

$sql = "
    SELECT
        c.category_name,
        COUNT(p.product_id) AS total_products,
        COALESCE(SUM(p.stock), 0) AS total_stock
    FROM categories c
    LEFT JOIN products p
        ON c.category_id = p.category_id
    $stockCondition
    GROUP BY c.category_id, c.category_name
    ORDER BY total_stock DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($stockParams);
$stockByCategory = $stmt->fetchAll();

// ==========================================
// 8. LOW STOCK PRODUCTS
// ==========================================

$sql = "
    SELECT
        product_id,
        product_name,
        stock,
        price
    FROM products
    WHERE stock <= 10
";

$lowStockParams = [];

if ($categoryId !== null) {
    $sql .= " AND category_id = :category_id";
    $lowStockParams['category_id'] = $categoryId;
}

$sql .= " ORDER BY stock ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($lowStockParams);
$lowStockProducts = $stmt->fetchAll();

$totalProducts = getTotalProducts($pdo);
$totalCategories = getTotalCategories($pdo);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Reports Management - Sarawak Lokal</title>

    <link rel="stylesheet" href="admin.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

    <div class="admin-layout">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <h2>SARAWAK <span>LOKAL.</span></h2>

            <p class="sidebar-label">ADMINISTRATION</p>

            <a href="dashboard.php">Dashboard</a>
            <a href="../admin_orders.php">Orders</a>
            <a href="products.php">Products</a>
            <a href="categories.php">Categories</a>
            <a href="members.php">Members</a>
            <a href="reports.php" class="active">Reports</a>
            <a href="audit_logs.php">Audit Logs</a>
            <a href="../index.php">View Website</a>
            <a href="../logout.php">Logout</a>

        </aside>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <div class="topbar">

                <div>
                    <h1>Reports Management</h1>
                    <p>View and analyse Sarawak Lokal business performance.</p>
                </div>

                <span class="admin-badge">Administrator</span>

            </div>

            <!-- FILTER SECTION -->
            <section class="filter-section">

                <h3>Report Filters</h3>

                <form method="GET" class="filter-form">

                    <label>
                        Start Date

                        <input
                            type="date"
                            name="start_date"
                            value="<?= e($startDate) ?>"
                            required>
                    </label>

                    <label>
                        End Date

                        <input
                            type="date"
                            name="end_date"
                            value="<?= e($endDate) ?>"
                            min="<?= e($startDate) ?>"
                            required>
                    </label>

                    <label>
                        Category

                        <select name="category_id">

                            <option value="">All Categories</option>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= (int)$category['category_id'] ?>"
                                    <?= $categoryId === (int)$category['category_id']
                                        ? 'selected' : '' ?>>

                                    <?= e($category['category_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>
                    </label>

                    <button type="submit">Apply Filters</button>

                    <a href="reports.php" class="reset-button">Reset</a>

                </form>

            </section>

            <!-- SUMMARY CARDS -->
            <div class="stats-grid">

                <div class="stat-card">

                    <p>Total Sales</p>

                    <h2>
                        RM <?= number_format(
                                (float)$summary['total_sales'],
                                2
                            ) ?>
                    </h2>

                </div>

                <div class="stat-card">

                    <p>Total Transactions</p>

                    <h2>
                        <?= (int)$summary['total_transactions'] ?>
                    </h2>

                </div>

                <div class="stat-card">

                    <p>Total Products</p>

                    <h2><?= $totalProducts ?></h2>

                </div>

                <div class="stat-card">

                    <p>Total Categories</p>

                    <h2><?= $totalCategories ?></h2>

                </div>

                <div class="stat-card warning-card">

                    <p>Low Stock Products</p>

                    <h2><?= count($lowStockProducts) ?></h2>

                    <small>Stock of 10 or below</small>

                </div>

            </div>

            <!-- CHARTS -->
            <div class="charts-grid">

                <section class="chart-card">

                    <h3>Sales by Category</h3>

                    <canvas id="categoryChart"></canvas>

                </section>

                <section class="chart-card">

                    <h3>Sales Over Time</h3>

                    <canvas id="salesChart"></canvas>

                </section>

                <section class="chart-card">

                    <h3>Product Stock by Category</h3>

                    <canvas id="stockChart"></canvas>

                </section>

            </div>

            <!-- SALES CATEGORY TABLE -->
            <section class="table-card">

                <h3>Sales by Category Details</h3>

                <div class="table-scroll">

                    <table>

                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Total Sales (RM)</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!$salesByCategory): ?>

                                <tr>
                                    <td colspan="2">No sales records found.</td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($salesByCategory as $row): ?>

                                    <tr>

                                        <td>
                                            <?= e($row['category_name']) ?>
                                        </td>

                                        <td>
                                            RM <?= number_format(
                                                    (float)$row['total_sales'],
                                                    2
                                                ) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

            <!-- LOW STOCK TABLE -->
            <section class="table-card">

                <h3>Low Stock Products</h3>

                <div class="table-scroll">

                    <table>

                        <thead>
                            <tr>
                                <th>Product ID</th>
                                <th>Product Name</th>
                                <th>Price (RM)</th>
                                <th>Stock</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!$lowStockProducts): ?>

                                <tr>
                                    <td colspan="5">
                                        No low stock products found.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($lowStockProducts as $product): ?>

                                    <tr>

                                        <td>
                                            #<?= (int)$product['product_id'] ?>
                                        </td>

                                        <td>
                                            <?= e($product['product_name']) ?>
                                        </td>

                                        <td>
                                            RM <?= number_format(
                                                    (float)$product['price'],
                                                    2
                                                ) ?>
                                        </td>

                                        <td>
                                            <?= (int)$product['stock'] ?>
                                        </td>

                                        <td>
                                            <span class="status-warning">
                                                Low Stock
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </main>

    </div>

    <!-- CHART JAVASCRIPT -->
    <script>
        const categoryLabels = <?= json_encode(
                                    array_column($salesByCategory, 'category_name')
                                ) ?>;

        const categorySales = <?= json_encode(
                                    array_map('floatval', array_column($salesByCategory, 'total_sales'))
                                ) ?>;

        const salesDates = <?= json_encode(
                                array_column($salesOverTime, 'sales_date')
                            ) ?>;

        const dailySales = <?= json_encode(
                                array_map('floatval', array_column($salesOverTime, 'daily_sales'))
                            ) ?>;

        const stockLabels = <?= json_encode(
                                array_column($stockByCategory, 'category_name')
                            ) ?>;

        const stockValues = <?= json_encode(
                                array_map('intval', array_column($stockByCategory, 'total_stock'))
                            ) ?>;


        // Chart 1: Sales by Category
        new Chart(document.getElementById('categoryChart'), {

            type: 'bar',

            data: {
                labels: categoryLabels,

                datasets: [{
                    label: 'Sales (RM)',
                    data: categorySales,
                    backgroundColor: '#b76e48'
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: true
            }

        });


        // Chart 2: Sales Over Time
        new Chart(document.getElementById('salesChart'), {

            type: 'line',

            data: {
                labels: salesDates,

                datasets: [{
                    label: 'Daily Sales (RM)',
                    data: dailySales,
                    borderColor: '#245443',
                    backgroundColor: 'rgba(36,84,67,0.12)',
                    fill: true,
                    tension: 0.3
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: true
            }

        });


        // Chart 3: Stock by Category
        new Chart(document.getElementById('stockChart'), {

            type: 'doughnut',

            data: {
                labels: stockLabels,

                datasets: [{
                    label: 'Total Stock',
                    data: stockValues,
                    backgroundColor: [
                        '#245443',
                        '#b76e48',
                        '#dba477',
                        '#8ca99a',
                        '#d5c5a5'
                    ]
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: true
            }

        });
    </script>

</body>

</html>