<?php
require_once __DIR__ . '/../includes/auth.php';

$admin = require_role('admin');

$errors = [];

// Get product ID
$productId = filter_var(
    $_GET['id'] ?? $_POST['product_id'] ?? null,
    FILTER_VALIDATE_INT
);

if ($productId === false || $productId === null || $productId < 1) {
    http_response_code(400);
    exit('Invalid product ID.');
}

// Retrieve existing product
$stmt = $pdo->prepare("
    SELECT *
    FROM products
    WHERE product_id = ?
");

$stmt->execute([$productId]);

$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}

// Retrieve categories
$categories = $pdo->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name
")->fetchAll();

// Handle form submission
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

        $checkCategory = $pdo->prepare("
            SELECT COUNT(*)
            FROM categories
            WHERE category_id = ?
        ");

        $checkCategory->execute([$categoryId]);

        if (!$checkCategory->fetchColumn()) {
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

    // Keep the existing image unless a new one is uploaded
    $filename = $product['image'];
    $uploadedPath = null;

    $image = $_FILES['image'] ?? null;

    if ($image && $image['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($image['error'] !== UPLOAD_ERR_OK) {

            $errors[] = 'Image upload failed. Please try again.';
        } else {

            // Maximum image size: 3 MB
            if ($image['size'] > 3 * 1024 * 1024) {
                $errors[] = 'Image must not exceed 3 MB.';
            }

            // Check actual image MIME type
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

            // Save new image
            if (!$errors) {

                $filename = bin2hex(random_bytes(16))
                    . '.' . $allowedTypes[$mime];

                $uploadDirectory = __DIR__ . '/../images/';

                $uploadedPath = $uploadDirectory . $filename;

                if (!is_dir($uploadDirectory)) {

                    $errors[] = 'Image folder does not exist.';
                } elseif (!move_uploaded_file(
                    $image['tmp_name'],
                    $uploadedPath
                )) {

                    $errors[] = 'Unable to save the new image.';
                    $uploadedPath = null;
                }
            }
        }
    }

    // Update database
    if (!$errors) {

        try {

            $pdo->beginTransaction();

            $update = $pdo->prepare("
                UPDATE products
                SET
                    category_id = ?,
                    product_name = ?,
                    description = ?,
                    price = ?,
                    stock = ?,
                    image = ?,
                    is_available = ?
                WHERE product_id = ?
            ");

            $update->execute([
                $categoryId,
                $name,
                $description,
                $priceInput,
                (int)$stockInput,
                $filename,
                (int)$availability,
                $productId
            ]);

            // Record administrator action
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
                'UPDATE_PRODUCT',
                'products',
                $productId,
                'Administrator updated product: ' . $name
            ]);

            $pdo->commit();

            go('products.php?updated=1');
        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // Remove new uploaded image if update failed
            if ($uploadedPath && file_exists($uploadedPath)) {
                unlink($uploadedPath);
            }

            error_log(
                'Edit product failed: ' . $e->getMessage()
            );

            $errors[] = 'Unable to update product. Please try again.';
        }
    }

    // Preserve entered values after validation errors
    $product = array_merge($product, [
        'product_name' => $name,
        'description' => $description,
        'category_id' => $categoryId ?: $product['category_id'],
        'price' => $priceInput,
        'stock' => $stockInput,
        'is_available' => $availability
    ]);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1">

    <title>Edit Product | Sarawak Lokal</title>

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
                    <h1>Edit Product</h1>
                    <p>Update Sarawak Lokal product information.</p>
                </div>

                <span class="admin-badge">Administrator</span>

            </header>


            <section class="table-card">

                <div class="product-heading">

                    <div>
                        <h3>
                            Edit Product #<?= (int)$product['product_id'] ?>
                        </h3>

                        <p>Modify the selected product details.</p>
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


                <!-- EDIT PRODUCT FORM -->

                <form method="POST"
                    enctype="multipart/form-data"
                    class="product-form">

                    <?php token(); ?>

                    <input
                        type="hidden"
                        name="product_id"
                        value="<?= (int)$product['product_id'] ?>">


                    <label>
                        Product Name

                        <input
                            type="text"
                            name="product_name"
                            maxlength="100"
                            required
                            value="<?= e($product['product_name']) ?>">
                    </label>


                    <label>
                        Category

                        <select name="category_id" required>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= (int)$category['category_id'] ?>"
                                    <?= (int)$product['category_id']
                                        === (int)$category['category_id']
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
                            required><?= e($product['description']) ?></textarea>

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
                                value="<?= e($product['price']) ?>">
                        </label>


                        <label>
                            Stock Quantity

                            <input
                                type="number"
                                name="stock"
                                min="0"
                                step="1"
                                required
                                value="<?= e($product['stock']) ?>">
                        </label>

                    </div>


                    <label>
                        Current Product Image

                        <?php if (!empty($product['image'])): ?>

                            <img
                                src="../images/<?= rawurlencode(basename($product['image'])) ?>"
                                alt="Current product image"
                                class="current-product-image">

                        <?php else: ?>

                            <small>No current image.</small>

                        <?php endif; ?>

                    </label>


                    <label>
                        Replace Product Image (Optional)

                        <input
                            type="file"
                            name="image"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                        <small>
                            Leave empty to keep the current image.
                            JPG, PNG or WEBP. Maximum 3 MB.
                        </small>

                    </label>


                    <label>
                        Availability

                        <select name="is_available" required>

                            <option
                                value="1"
                                <?= (int)$product['is_available'] === 1
                                    ? 'selected' : '' ?>>
                                Available
                            </option>

                            <option
                                value="0"
                                <?= (int)$product['is_available'] === 0
                                    ? 'selected' : '' ?>>
                                Unavailable
                            </option>

                        </select>

                    </label>


                    <div class="form-actions">

                        <button type="submit" class="add-button">
                            Update Product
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