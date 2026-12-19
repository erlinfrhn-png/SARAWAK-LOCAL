<?php
require_once __DIR__ . '/../includes/auth.php';

$admin = require_role('admin');

$errors = [];
$success = false;

// Load categories
$categories = $pdo->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name
")->fetchAll();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_post();

    $name = field('product_name');
    $description = field('description');
    $categoryId = filter_var(
        $_POST['category_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $priceInput = field('price');
    $stockInput = field('stock');
    $availability = field('is_available');

    // Validate product name
    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Product name is required (maximum 100 characters).';
    }

    // Validate description
    if ($description === '' || strlen($description) > 1000) {
        $errors[] = 'Description is required (maximum 1000 characters).';
    }

    // Validate category
    if ($categoryId === false || $categoryId < 1) {
        $errors[] = 'Please select a valid category.';
    } else {
        $categoryCheck = $pdo->prepare("
            SELECT COUNT(*)
            FROM categories
            WHERE category_id = ?
        ");

        $categoryCheck->execute([$categoryId]);

        if (!$categoryCheck->fetchColumn()) {
            $errors[] = 'Selected category does not exist.';
        }
    }

    // Validate price
    if (
        $priceInput === '' ||
        !is_numeric($priceInput) ||
        !is_finite((float)$priceInput) ||
        (float)$priceInput < 0 ||
        (float)$priceInput > 99999999.99
    ) {
        $errors[] = 'Enter a valid product price.';
    }

    // Validate stock
    if (
        $stockInput === '' ||
        !ctype_digit($stockInput) ||
        (int)$stockInput > 2147483647
    ) {
        $errors[] = 'Enter a valid stock quantity.';
    }

    // Validate availability
    if (!in_array($availability, ['0', '1'], true)) {
        $errors[] = 'Select a valid availability status.';
    }

    // Validate uploaded image
    $image = $_FILES['image'] ?? null;
    $uploadedPath = null;
    $filename = null;

    if (!$image || $image['error'] !== UPLOAD_ERR_OK) {

        $errors[] = 'Please upload a product image.';
    } else {

        $maxSize = 3 * 1024 * 1024;

        if ($image['size'] > $maxSize) {
            $errors[] = 'Image must not exceed 3 MB.';
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($image['tmp_name']);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowedTypes[$mime])) {
            $errors[] = 'Only JPG, PNG and WEBP images are allowed.';
        }

        if (
            !is_uploaded_file($image['tmp_name']) ||
            @getimagesize($image['tmp_name']) === false
        ) {
            $errors[] = 'Uploaded file is not a valid image.';
        }

        if (!$errors) {

            $filename = bin2hex(random_bytes(16))
                . '.' . $allowedTypes[$mime];

            $uploadDirectory = __DIR__ . '/../images/';


            if (!is_dir($uploadDirectory)) {

                $errors[] = 'Image folder does not exist.';
            } else {

                $uploadedPath = $uploadDirectory . $filename;

                if (!move_uploaded_file(
                    $image['tmp_name'],
                    $uploadedPath
                )) {

                    $errors[] = 'Unable to save uploaded image.';
                    $uploadedPath = null;
                }
            }
        }
    }

    // Insert product into database
    if (!$errors) {

        try {

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO products
                (
                    category_id,
                    product_name,
                    description,
                    price,
                    stock,
                    image,
                    is_available
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $categoryId,
                $name,
                $description,
                $priceInput,
                (int)$stockInput,
                $filename,
                (int)$availability
            ]);

            $productId = (int)$pdo->lastInsertId();

            // Record administrator activity
            $audit = $pdo->prepare("
                INSERT INTO audit_logs
                (
                    admin_user_id,
                    action,
                    table_name,
                    record_id,
                    description
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $audit->execute([
                $admin['user_id'],
                'CREATE_PRODUCT',
                'products',
                $productId,
                'Administrator added product: ' . $name
            ]);

            $pdo->commit();

            go('products.php?added=1');
        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // Remove uploaded image if database operation fails
            if ($uploadedPath && file_exists($uploadedPath)) {
                unlink($uploadedPath);
            }

            error_log(
                'Add product failed: ' . $e->getMessage()
            );

            $errors[] = 'Unable to add product. Please try again.';
        }
    }

    // Preserve form values after validation errors
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1">

    <title>Add Product | Sarawak Lokal</title>

    <link rel="stylesheet" href="admin.css">

</head>

<body>

    <div class="admin-layout">

        <!-- SIDEBAR -->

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


        <!-- MAIN CONTENT -->

        <main class="main-content">

            <header class="topbar">

                <div>
                    <h1>Add New Product</h1>
                    <p>Add a new Sarawak Lokal product.</p>
                </div>

                <span class="admin-badge">Administrator</span>

            </header>


            <section class="table-card">

                <div class="product-heading">

                    <div>
                        <h3>Product Information</h3>
                        <p>Enter the details of the new product.</p>
                    </div>

                    <a href="products.php" class="reset-button">
                        Back to Products
                    </a>

                </div>


                <!-- ERROR MESSAGES -->

                <?php foreach ($errors as $error): ?>

                    <p class="form-error">
                        <?= e($error) ?>
                    </p>

                <?php endforeach; ?>


                <!-- ADD PRODUCT FORM -->

                <form method="POST"
                    enctype="multipart/form-data"
                    class="product-form">

                    <?php token(); ?>

                    <label>
                        Product Name

                        <input
                            type="text"
                            name="product_name"
                            maxlength="100"
                            required
                            value="<?= e($_POST['product_name'] ?? '') ?>"
                            placeholder="Enter product name">
                    </label>


                    <label>
                        Category

                        <select name="category_id" required>

                            <option value="">Select Category</option>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= (int)$category['category_id'] ?>"
                                    <?= (string)($_POST['category_id'] ?? '')
                                        === (string)$category['category_id']
                                        ? 'selected' : '' ?>>
                                    <?= e($category['category_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </label>


                    <label>
                        Product Description

                        <textarea
                            name="description"
                            maxlength="1000"
                            rows="5"
                            required
                            placeholder="Describe your product..."><?= e($_POST['description'] ?? '') ?></textarea>

                    </label>


                    <div class="form-row">

                        <label>
                            Price (RM)

                            <input
                                type="number"
                                name="price"
                                min="0"
                                max="99999999.99"
                                step="0.01"
                                required
                                value="<?= e($_POST['price'] ?? '') ?>"
                                placeholder="0.00">
                        </label>


                        <label>
                            Stock Quantity

                            <input
                                type="number"
                                name="stock"
                                min="0"
                                step="1"
                                required
                                value="<?= e($_POST['stock'] ?? '') ?>"
                                placeholder="0">
                        </label>

                    </div>


                    <label>
                        Product Image

                        <input
                            type="file"
                            name="image"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            required>

                        <small>
                            Accepted formats: JPG, PNG, WEBP. Maximum size: 3 MB.
                        </small>

                    </label>


                    <label>
                        Availability

                        <select name="is_available" required>

                            <option value="1"
                                <?= ($_POST['is_available'] ?? '1') === '1'
                                    ? 'selected' : '' ?>>
                                Available
                            </option>

                            <option value="0"
                                <?= ($_POST['is_available'] ?? '1') === '0'
                                    ? 'selected' : '' ?>>
                                Unavailable
                            </option>

                        </select>

                    </label>


                    <div class="form-actions">

                        <button type="submit" class="add-button">
                            Save Product
                        </button>

                        <a href="products.php" class="reset-button">
                            Cancel
                        </a>

                    </div>

                </form>

            </section>

        </main>

    </div>

</body>

</html>