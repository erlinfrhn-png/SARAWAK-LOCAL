<?php
require_once __DIR__ . '/../includes/auth.php';

// Protect administrator page
$admin = user();

if (!$admin) {
    go('../login.php');
}

if ($admin['role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

// Search and filter
$keyword = trim($_GET['search'] ?? '');

$categoryId = filter_var(
    $_GET['category_id'] ?? 0,
    FILTER_VALIDATE_INT
);

$categoryId = ($categoryId !== false && $categoryId > 0)
    ? $categoryId : 0;

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Get categories
$categories = $pdo->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name
")->fetchAll();

// Build conditions
$conditions = [];
$params = [];

if ($keyword !== '') {
    $conditions[] = "
        (p.product_name LIKE :keyword1
        OR p.description LIKE :keyword2)
    ";

    $params['keyword1'] = "%$keyword%";
    $params['keyword2'] = "%$keyword%";
}

if ($categoryId > 0) {
    $conditions[] = "p.category_id = :category_id";
    $params['category_id'] = $categoryId;
}

$where = $conditions
    ? 'WHERE ' . implode(' AND ', $conditions)
    : '';

// Count products
$countSQL = "
    SELECT COUNT(*)
    FROM products p
    $where
";

$stmt = $pdo->prepare($countSQL);
$stmt->execute($params);

$totalProducts = (int)$stmt->fetchColumn();

$totalPages = max(
    1,
    (int)ceil($totalProducts / $perPage)
);

$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// Retrieve all products, including unavailable and zero-stock products
$sql = "
    SELECT
        p.product_id,
        p.product_name,
        p.price,
        p.stock,
        p.image,
        p.is_available,
        c.category_name

    FROM products p

    LEFT JOIN categories c
        ON p.category_id = c.category_id

    $where

    ORDER BY p.product_id DESC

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

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Product Management | Sarawak Lokal</title>

    <link rel="stylesheet" href="admin.css">

</head>

<body>

    <div class="admin-layout">

        <aside class="sidebar">

            <h2>SARAWAK <span>LOKAL.</span></h2>

            <p class="sidebar-label">ADMINISTRATION</p>

            <a href="dashboard.php">Dashboard</a>
            <a href="../admin_orders.php">Orders</a>
            <a href="products.php" class="active">Products</a>
            <a href="categories.php">Categories</a>
            <a href="members.php">Members</a>
            <a href="reports.php">Reports</a>
            <a href="audit_logs.php">Audit Logs</a>
            <a href="../index.php">View Website</a>
            <a href="../logout.php">Logout</a>

        </aside>

        <main class="main-content">

            <header class="topbar">

                <div>
                    <h1>Product Management</h1>
                    <p>Manage Sarawak Lokal products.</p>
                </div>

                <span class="admin-badge">Administrator</span>

            </header>

            <section class="table-card">

                <?php if (isset($_GET['added'])): ?>

                    <p class="form-success">
                        Product added successfully!
                    </p>

                <?php endif; ?>


                <?php if (isset($_GET['updated'])): ?>

                    <p class="form-success">
                        Product updated successfully!
                    </p>

                <?php endif; ?>

                <div class="product-heading">

                    <div>
                        <h3>All Products</h3>
                        <p>Total products: <?= $totalProducts ?></p>
                    </div>

                    <a href="add_product.php" class="add-button">
                        + Add Product
                    </a>

                </div>

                <!-- SEARCH AND CATEGORY FILTER -->

                <form method="GET" class="filter-form product-filter">

                    <label>
                        Search Product

                        <input
                            type="text"
                            name="search"
                            placeholder="Enter product name..."
                            value="<?= e($keyword) ?>">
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

                    <button type="submit">Search</button>

                    <a href="products.php" class="reset-button">Reset</a>

                </form>

                <!-- PRODUCT TABLE -->

                <?php if (isset($_GET['added'])): ?>

                    <p class="form-success">
                        Product added successfully!
                    </p>

                <?php endif; ?>

                <?php if (isset($_GET['deleted'])): ?>

                    <p class="form-success">
                        Product deleted successfully!
                    </p>

                <?php endif; ?>


                <?php if (isset($_GET['archived'])): ?>

                    <p class="form-success">
                        Product marked unavailable because it is linked to existing records.
                    </p>

                <?php endif; ?>


                <div class="table-scroll">

                    <table>

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Availability</th>
                                <th>Actions</th>
                            </tr>

                        </thead>


                        <tbody>

                            <?php if (!$products): ?>

                                <tr>
                                    <td colspan="7">No products found.</td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($products as $product): ?>

                                    <tr>

                                        <!-- PRODUCT ID -->

                                        <td>
                                            #<?= (int)$product['product_id'] ?>
                                        </td>


                                        <!-- PRODUCT NAME -->

                                        <td>
                                            <strong>
                                                <?= e($product['product_name']) ?>
                                            </strong>
                                        </td>


                                        <!-- CATEGORY -->

                                        <td>
                                            <?= e($product['category_name'] ?? 'Uncategorised') ?>
                                        </td>


                                        <!-- PRICE -->

                                        <td>
                                            RM <?= number_format(
                                                    (float)$product['price'],
                                                    2
                                                ) ?>
                                        </td>


                                        <!-- STOCK -->

                                        <td>
                                            <?= (int)$product['stock'] ?>
                                        </td>


                                        <!-- AVAILABILITY STATUS -->

                                        <td>

                                            <?php if (!(int)$product['is_available']): ?>

                                                <span class="status-unavailable">
                                                    Unavailable
                                                </span>

                                            <?php elseif ((int)$product['stock'] === 0): ?>

                                                <span class="status-unavailable">
                                                    Out of Stock
                                                </span>

                                            <?php elseif ((int)$product['stock'] <= 10): ?>

                                                <span class="status-warning">
                                                    Low Stock
                                                </span>

                                            <?php else: ?>

                                                <span class="status-available">
                                                    Available
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- ACTION BUTTONS -->

                                        <td class="action-buttons">

                                            <!-- EDIT BUTTON -->

                                            <a
                                                href="edit_product.php?id=<?= (int)$product['product_id'] ?>"
                                                class="edit-link">
                                                Edit
                                            </a>


                                            <!-- DELETE BUTTON -->

                                            <form
                                                method="POST"
                                                action="delete_product.php"
                                                onsubmit="return confirm('Are you sure you want to delete this product?');">

                                                <?php token(); ?>

                                                <input
                                                    type="hidden"
                                                    name="product_id"
                                                    value="<?= (int)$product['product_id'] ?>">

                                                <button
                                                    type="submit"
                                                    class="delete-button">
                                                    Delete
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>


                <!-- PAGINATION -->

                <div class="pagination">

                    <?php if ($page > 1): ?>

                        <a href="?<?= http_build_query([
                                        'search' => $keyword,
                                        'category_id' => $categoryId,
                                        'page' => $page - 1
                                    ]) ?>">
                            Previous
                        </a>

                    <?php endif; ?>


                    <span>
                        Page <?= $page ?> of <?= $totalPages ?>
                    </span>


                    <?php if ($page < $totalPages): ?>

                        <a href="?<?= http_build_query([
                                        'search' => $keyword,
                                        'category_id' => $categoryId,
                                        'page' => $page + 1
                                    ]) ?>">
                            Next
                        </a>

                    <?php endif; ?>

                </div>