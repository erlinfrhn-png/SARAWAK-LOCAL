<?php
require_once __DIR__ . '/../includes/auth.php';

$admin = require_role('admin');

$errors = [];
$success = '';

// Record admin activities
function logCategoryAction($pdo, $action, $categoryId, $description)
{
    $stmt = $pdo->prepare("
        INSERT INTO audit_logs
        (admin_user_id, action, table_name, record_id, description)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $_SESSION['uid'],
        $action,
        'categories',
        $categoryId,
        $description
    ]);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_post();

    $action = field('action');

    // ADD CATEGORY
    if ($action === 'add') {

        $name = field('category_name');
        $description = field('description');

        if ($name === '' || strlen($name) > 100) {
            $errors[] = 'Category name is required (maximum 100 characters).';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO categories (category_name, description)
                    VALUES (?, ?)
                ");

                $stmt->execute([$name, $description]);

                $id = (int)$pdo->lastInsertId();

                logCategoryAction(
                    $pdo,
                    'ADD',
                    $id,
                    'Added category: ' . $name
                );

                go('categories.php?added=1');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'This category already exists.';
                } else {
                    error_log($e->getMessage());
                    $errors[] = 'Unable to add category.';
                }
            }
        }
    }

    // UPDATE CATEGORY
    elseif ($action === 'update') {

        $id = filter_var(
            field('category_id'),
            FILTER_VALIDATE_INT
        );

        $name = field('category_name');
        $description = field('description');

        if (!$id || $name === '' || strlen($name) > 100) {
            $errors[] = 'Please enter valid category details.';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE categories
                    SET category_name = ?, description = ?
                    WHERE category_id = ?
                ");

                $stmt->execute([$name, $description, $id]);

                logCategoryAction(
                    $pdo,
                    'UPDATE',
                    $id,
                    'Updated category: ' . $name
                );

                go('categories.php?updated=1');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'This category name already exists.';
                } else {
                    error_log($e->getMessage());
                    $errors[] = 'Unable to update category.';
                }
            }
        }
    }

    // DELETE CATEGORY
    elseif ($action === 'delete') {

        $id = filter_var(
            field('category_id'),
            FILTER_VALIDATE_INT
        );

        if (!$id) {
            $errors[] = 'Invalid category ID.';
        } else {

            $stmt = $pdo->prepare("
                SELECT category_name
                FROM categories
                WHERE category_id = ?
            ");

            $stmt->execute([$id]);
            $category = $stmt->fetch();

            if (!$category) {
                $errors[] = 'Category not found.';
            } else {

                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM products
                    WHERE category_id = ?
                ");

                $stmt->execute([$id]);
                $productCount = (int)$stmt->fetchColumn();

                if ($productCount > 0) {

                    $errors[] =
                        'Cannot delete this category because products are linked to it.';
                } else {

                    $stmt = $pdo->prepare("
                        DELETE FROM categories
                        WHERE category_id = ?
                    ");

                    $stmt->execute([$id]);

                    logCategoryAction(
                        $pdo,
                        'DELETE',
                        $id,
                        'Deleted category: ' . $category['category_name']
                    );

                    go('categories.php?deleted=1');
                }
            }
        }
    }
}

// Load category for editing
$editCategory = null;

if (isset($_GET['edit'])) {

    $editId = filter_var(
        $_GET['edit'],
        FILTER_VALIDATE_INT
    );

    if ($editId) {
        $stmt = $pdo->prepare("
            SELECT *
            FROM categories
            WHERE category_id = ?
        ");

        $stmt->execute([$editId]);
        $editCategory = $stmt->fetch();
    }
}

// Retrieve all categories and product counts
$stmt = $pdo->query("
    SELECT
        c.category_id,
        c.category_name,
        c.description,
        c.created_at,
        COUNT(p.product_id) AS total_products
    FROM categories c
    LEFT JOIN products p
        ON c.category_id = p.category_id
    GROUP BY
        c.category_id,
        c.category_name,
        c.description,
        c.created_at
    ORDER BY c.category_id DESC
");

$categories = $stmt->fetchAll();

$totalCategories = count($categories);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Category Management | Sarawak Lokal</title>

    <link rel="stylesheet" href="admin.css">

    <style>
        .category-container {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-top: 25px;
        }

        .category-form {
            background: #f8f8f5;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .category-form label {
            display: block;
            margin: 12px 0 6px;
            font-weight: 600;
        }

        .category-form input,
        .category-form textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .category-form button {
            margin-top: 15px;
            padding: 11px 20px;
            background: #245746;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .category-table {
            width: 100%;
            border-collapse: collapse;
        }

        .category-table th,
        .category-table td {
            padding: 14px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .category-table th {
            background: #f2f5f1;
            color: #245746;
        }

        .edit-link {
            color: #245746;
            font-weight: bold;
        }

        .delete-button {
            background: #b94f45;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
        }

        .success-message {
            background: #e1f2e7;
            color: #245746;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        .error-message {
            background: #f8e3e3;
            color: #a33333;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        .table-scroll {
            overflow-x: auto;
        }
    </style>
</head>

<body>

    <div class="admin-layout">

        <aside class="sidebar">

            <h2>SARAWAK <span>LOKAL.</span></h2>

            <p class="sidebar-label">ADMINISTRATION</p>


            <nav>
                <a href="dashboard.php">Dashboard</a>

                <a href="../admin_orders.php">Orders</a>

                <a href="products.php">Products</a>

                <a href="categories.php" class="active">Categories</a>

                <a href="members.php">Members</a>

                <a href="reports.php">Reports</a>

                <a href="audit_logs.php">Audit Logs</a>

                <a href="../index.php">View Website</a>

                <a href="../logout.php">Logout</a>
            </nav>


        </aside>

        <main class="main-content">

            <div class="topbar">
                <div>
                    <h1>Category Management</h1>
                    <p>Manage Sarawak Lokal product categories.</p>
                </div>

                <span class="admin-badge">Administrator</span>
            </div>

            <div class="category-container">

                <?php if (isset($_GET['added'])): ?>
                    <p class="success-message">
                        Category added successfully!
                    </p>
                <?php endif; ?>

                <?php if (isset($_GET['updated'])): ?>
                    <p class="success-message">
                        Category updated successfully!
                    </p>
                <?php endif; ?>

                <?php if (isset($_GET['deleted'])): ?>
                    <p class="success-message">
                        Category deleted successfully!
                    </p>
                <?php endif; ?>

                <?php foreach ($errors as $error): ?>
                    <p class="error-message">
                        <?= e($error) ?>
                    </p>
                <?php endforeach; ?>

                <h2>
                    <?= $editCategory ? 'Edit Category' : 'Add New Category' ?>
                </h2>

                <form method="POST" class="category-form">

                    <?php token(); ?>

                    <input
                        type="hidden"
                        name="action"
                        value="<?= $editCategory ? 'update' : 'add' ?>">

                    <?php if ($editCategory): ?>
                        <input
                            type="hidden"
                            name="category_id"
                            value="<?= (int)$editCategory['category_id'] ?>">
                    <?php endif; ?>

                    <label>Category Name</label>

                    <input
                        type="text"
                        name="category_name"
                        maxlength="100"
                        required
                        value="<?= e($editCategory['category_name'] ?? '') ?>"
                        placeholder="Enter category name">

                    <label>Description</label>

                    <textarea
                        name="description"
                        rows="4"
                        placeholder="Enter category description"><?= e($editCategory['description'] ?? '') ?></textarea>

                    <button type="submit">
                        <?= $editCategory ? 'Update Category' : 'Add Category' ?>
                    </button>

                    <?php if ($editCategory): ?>
                        <a href="categories.php">Cancel</a>
                    <?php endif; ?>

                </form>

                <h2>All Categories</h2>

                <p>Total categories: <?= $totalCategories ?></p>

                <div class="table-scroll">

                    <table class="category-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Category Name</th>
                                <th>Description</th>
                                <th>Total Products</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!$categories): ?>

                                <tr>
                                    <td colspan="5">No categories found.</td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($categories as $category): ?>

                                    <tr>

                                        <td>
                                            #<?= (int)$category['category_id'] ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= e($category['category_name']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= e($category['description'] ?? '-') ?>
                                        </td>

                                        <td>
                                            <?= (int)$category['total_products'] ?>
                                        </td>

                                        <td>

                                            <a
                                                class="edit-link"
                                                href="categories.php?edit=<?= (int)$category['category_id'] ?>">
                                                Edit
                                            </a>

                                            <form
                                                method="POST"
                                                style="display:inline"
                                                onsubmit="return confirm('Are you sure you want to delete this category?');">

                                                <?php token(); ?>

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="delete">

                                                <input
                                                    type="hidden"
                                                    name="category_id"
                                                    value="<?= (int)$category['category_id'] ?>">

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

            </div>

        </main>

    </div>

</body>

</html>