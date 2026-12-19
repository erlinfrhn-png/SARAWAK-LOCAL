<?php
require_once __DIR__ . '/../includes/auth.php';

// Check administrator access
$admin = user();

if (!$admin) {
    go('../login.php');
}

if ($admin['role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

// Date filters
$today = date('Y-m-d');

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? $today;

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = date('Y-m-01');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = $today;
}

if ($startDate > $endDate) {
    [$startDate, $endDate] = [$endDate, $startDate];
}

// Category filter
$categoryId = isset($_GET['category_id'])
    && ctype_digit((string)$_GET['category_id'])
    ? (int)$_GET['category_id']
    : 0;

// Get categories for filter
$categories = $pdo->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name"
)->fetchAll();

// Reusable date parameters
function executeDashboardQuery(
    PDO $pdo,
    string $sql,
    string $startDate,
    string $endDate,
    int $categoryId = 0
): PDOStatement {

    $stmt = $pdo->prepare($sql);

    $stmt->bindValue(':start_date', $startDate);
    $stmt->bindValue(':end_date', $endDate);

    if (strpos($sql, ':category_id') !== false) {
        $stmt->bindValue(
            ':category_id',
            $categoryId,
            PDO::PARAM_INT
        );
    }

    $stmt->execute();

    return $stmt;
}

// Category condition
$categoryCondition = $categoryId > 0
    ? " AND p.category_id = :category_id "
    : "";

// 1. TOTAL SALES
$salesSQL = "
    SELECT COALESCE(SUM(oi.subtotal), 0)
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN products p ON oi.product_id = p.product_id
    WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
    AND o.order_status IN ('Confirmed', 'Processing', 'Completed')
    $categoryCondition
";

$totalSales = executeDashboardQuery(
    $pdo,
    $salesSQL,
    $startDate,
    $endDate,
    $categoryId
)->fetchColumn();

// 2. TOTAL TRANSACTIONS
$transactionSQL = "
    SELECT COUNT(DISTINCT o.order_id)
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN products p ON oi.product_id = p.product_id
    WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
    AND o.order_status IN ('Confirmed', 'Processing', 'Completed')
    $categoryCondition
";

$totalTransactions = executeDashboardQuery(
    $pdo,
    $transactionSQL,
    $startDate,
    $endDate,
    $categoryId
)->fetchColumn();

// 3. TOTAL MEMBERS
$totalMembers = $pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'member'
")->fetchColumn();

// 4. TOTAL PRODUCTS
$totalProducts = $pdo->query("
    SELECT COUNT(*)
    FROM products
")->fetchColumn();

// 5. LOW STOCK COUNT
$lowStockCount = $pdo->query("
    SELECT COUNT(*)
    FROM products
    WHERE stock <= 10
")->fetchColumn();

// 6. LOW STOCK PRODUCT LIST
$lowStockProducts = $pdo->query("
    SELECT product_name, stock, price
    FROM products
    WHERE stock <= 10
    ORDER BY stock ASC
    LIMIT 8
")->fetchAll();

// 7. SALES BY CATEGORY
$categorySQL = "
    SELECT
        c.category_name,
        SUM(oi.subtotal) AS total_sales
    FROM categories c
    JOIN products p ON c.category_id = p.category_id
    JOIN order_items oi ON p.product_id = oi.product_id
    JOIN orders o ON oi.order_id = o.order_id
    WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
    AND o.order_status IN ('Confirmed', 'Processing', 'Completed')
    $categoryCondition
    GROUP BY c.category_id, c.category_name
    ORDER BY total_sales DESC
";

$salesByCategory = executeDashboardQuery(
    $pdo,
    $categorySQL,
    $startDate,
    $endDate,
    $categoryId
)->fetchAll();

// 8. SALES OVER TIME
$timeSQL = "
    SELECT
        DATE(o.created_at) AS sales_date,
        SUM(oi.subtotal) AS daily_sales
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN products p ON oi.product_id = p.product_id
    WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
    AND o.order_status IN ('Confirmed', 'Processing', 'Completed')
    $categoryCondition
    GROUP BY DATE(o.created_at)
    ORDER BY sales_date ASC
";

$salesOverTime = executeDashboardQuery(
    $pdo,
    $timeSQL,
    $startDate,
    $endDate,
    $categoryId
)->fetchAll();

// 9. ORDER STATUS DISTRIBUTION
$statusSQL = "
    SELECT o.order_status, COUNT(DISTINCT o.order_id) AS total
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN products p ON oi.product_id = p.product_id
    WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
    $categoryCondition
    GROUP BY o.order_status
";

$orderStatuses = executeDashboardQuery(
    $pdo,
    $statusSQL,
    $startDate,
    $endDate,
    $categoryId
)->fetchAll();

// 10. RECENT ORDERS
$recentOrders = $pdo->query("
    SELECT
        o.order_id,
        u.full_name,
        o.total_amount,
        o.order_status,
        o.created_at
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    ORDER BY o.created_at DESC
    LIMIT 8
")->fetchAll();

function money($amount): string
{
    return 'RM ' . number_format((float)$amount, 2);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Admin Dashboard | Sarawak Lokal</title>

    <link rel="stylesheet" href="admin.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>

<body>

    <div class="admin-layout">

        <!-- SIDEBAR -->

        <aside class="sidebar">

            <h2>SARAWAK <span>LOKAL.</span></h2>

            <p class="sidebar-label">ADMINISTRATION</p>

            <a class="active" href="dashboard.php">
                Dashboard
            </a>

            <a href="../admin_orders.php">
                Orders
            </a>

            <a href="products.php">
                Products
            </a>

            <a href="categories.php">
                Categories
            </a>

            <a href="members.php">
                Members
            </a>

            <a href="reports.php">
                Reports
            </a>

            <a href="audit_logs.php">
                Audit Logs
            </a>

            <a href="../index.php">
                View Website
            </a>

            <a href="../logout.php">
                Logout
            </a>

        </aside>


        <!-- MAIN CONTENT -->

        <main class="main-content">

            <header class="topbar">

                <div>
                    <h1>Admin Dashboard</h1>
                    <p>Welcome, <?= e($admin['full_name']) ?>!</p>
                </div>

                <span class="admin-badge">Administrator</span>

            </header>


            <!-- FILTERS -->

            <section class="filter-section">

                <h3>Dashboard Filters</h3>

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
                            required>
                    </label>

                    <label>
                        Category
                        <select name="category_id">

                            <option value="0">All Categories</option>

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

                    <a href="dashboard.php" class="reset-button">
                        Reset
                    </a>

                </form>

            </section>


            <!-- STATISTICS CARDS -->

            <section class="stats-grid">

                <div class="stat-card">
                    <p>Total Sales</p>
                    <h2><?= money($totalSales) ?></h2>
                </div>

                <div class="stat-card">
                    <p>Total Transactions</p>
                    <h2><?= number_format((int)$totalTransactions) ?></h2>
                </div>

                <div class="stat-card">
                    <p>Registered Members</p>
                    <h2><?= number_format((int)$totalMembers) ?></h2>
                </div>

                <div class="stat-card">
                    <p>Total Products</p>
                    <h2><?= number_format((int)$totalProducts) ?></h2>
                </div>

                <div class="stat-card warning-card">
                    <p>Low Stock Products</p>
                    <h2><?= number_format((int)$lowStockCount) ?></h2>
                    <small>Stock of 10 or below</small>
                </div>

            </section>


            <!-- CHARTS -->

            <section class="charts-grid">

                <div class="chart-card">
                    <h3>Sales by Category</h3>
                    <canvas id="categoryChart"></canvas>
                </div>

                <div class="chart-card">
                    <h3>Sales Over Time</h3>
                    <canvas id="salesChart"></canvas>
                </div>

                <div class="chart-card">
                    <h3>Order Status Distribution</h3>
                    <canvas id="statusChart"></canvas>
                </div>

            </section>


            <!-- LOW STOCK TABLE -->

            <section class="table-card">

                <h3>Low Stock Products</h3>

                <div class="table-scroll">

                    <table>

                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Stock</th>
                                <th>Price</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!$lowStockProducts): ?>

                                <tr>
                                    <td colspan="3">No low-stock products.</td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($lowStockProducts as $product): ?>

                                    <tr>
                                        <td><?= e($product['product_name']) ?></td>
                                        <td><?= (int)$product['stock'] ?></td>
                                        <td><?= money($product['price']) ?></td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>


            <!-- RECENT ORDERS -->

            <section class="table-card">

                <h3>Recent Orders</h3>

                <div class="table-scroll">

                    <table>

                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!$recentOrders): ?>

                                <tr>
                                    <td colspan="5">No orders found.</td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($recentOrders as $order): ?>

                                    <tr>
                                        <td>#<?= (int)$order['order_id'] ?></td>
                                        <td><?= e($order['full_name']) ?></td>
                                        <td><?= money($order['total_amount']) ?></td>
                                        <td><?= e($order['order_status']) ?></td>
                                        <td><?= e($order['created_at']) ?></td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </main>
    </div>


    <!-- CHART.JS -->

    <script>
        const categoryLabels = <?= json_encode(
                                    array_column($salesByCategory, 'category_name'),
                                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                                ) ?>;

        const categoryValues = <?= json_encode(
                                    array_map('floatval', array_column($salesByCategory, 'total_sales'))
                                ) ?>;

        const dateLabels = <?= json_encode(
                                array_column($salesOverTime, 'sales_date')
                            ) ?>;

        const dateValues = <?= json_encode(
                                array_map('floatval', array_column($salesOverTime, 'daily_sales'))
                            ) ?>;

        const statusLabels = <?= json_encode(
                                    array_column($orderStatuses, 'order_status'),
                                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                                ) ?>;

        const statusValues = <?= json_encode(
                                    array_map('intval', array_column($orderStatuses, 'total'))
                                ) ?>;


        // Chart 1: Sales by Category

        new Chart(document.getElementById('categoryChart'), {
            type: 'bar',
            data: {
                labels: categoryLabels,
                datasets: [{
                    label: 'Sales (RM)',
                    data: categoryValues,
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
                labels: dateLabels,
                datasets: [{
                    label: 'Daily Sales (RM)',
                    data: dateValues,
                    borderColor: '#245443',
                    backgroundColor: 'rgba(36,84,67,0.15)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true
            }
        });


        // Chart 3: Order Status

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusValues,
                    backgroundColor: [
                        '#d9a441',
                        '#245443',
                        '#b76e48',
                        '#739b79',
                        '#bd5555',
                        '#888888'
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