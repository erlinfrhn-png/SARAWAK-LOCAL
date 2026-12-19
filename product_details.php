<?php require_once __DIR__.'/includes/auth.php'; ?>

<?php
require_once 'config/db.php';

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch product details
$stmt = $pdo->prepare("
    SELECT 
        p.*,
        c.category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE p.product_id = :id
    AND p.is_available = 1
");

$stmt->execute(['id' => $product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

// If product does not exist
if (!$product) {
    http_response_code(404);
    exit("Product not found / Produk tidak dijumpai.");
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo htmlspecialchars($product['product_name']); ?>
        | Sarawak Lokal
    </title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
</head>

<body>

<header class="navbar">
    <a href="index.php" class="logo">
        SARAWAK <span>LOKAL.</span>
    </a>

    <nav>
        <a href="index.php">Home / Utama</a>
        <a href="shop.php">Products / Produk</a>
    <?php require __DIR__.'/includes/account_nav.php'; ?>
        </nav>
</header>

<section class="product-detail-section">

    <a href="shop.php" class="back-link">
        ← Back to Shop / Kembali ke Kedai
    </a>

    <div class="product-detail-card">

        <div class="product-detail-image">
            <img
                src="images/<?php echo htmlspecialchars($product['image']); ?>"
                alt="<?php echo htmlspecialchars($product['product_name']); ?>"
            >
        </div>

        <div class="product-detail-info">

            <p class="product-category">
                <?php echo htmlspecialchars($product['category_name']); ?>
            </p>

            <h1>
                <?php echo htmlspecialchars($product['product_name']); ?>
            </h1>

            <p class="product-description">
                <?php echo htmlspecialchars($product['description']); ?>
            </p>

            <h2 class="product-price">
                RM <?php echo number_format($product['price'], 2); ?>
            </h2>

            <p>
                Stock / Stok:
                <?php echo (int)$product['stock']; ?>
            </p>

<!-- Shopping Cart Messages -->

<?php if (isset($_SESSION['cart_success'])): ?>

    <p style="color: green;" role="status">
        <?= e($_SESSION['cart_success']) ?>
    </p>

    <?php unset($_SESSION['cart_success']); ?>

<?php endif; ?>


<?php if (isset($_SESSION['cart_error'])): ?>

    <p style="color: red;" role="alert">
        <?= e($_SESSION['cart_error']) ?>
    </p>

    <?php unset($_SESSION['cart_error']); ?>

<?php endif; ?>


<!-- Add to Cart Form -->

<?php if ((int) $product['stock'] > 0): ?>

    <form action="cart_action.php" method="post">

        <?php token(); ?>

        <input
            type="hidden"
            name="action"
            value="add"
        >

        <input
            type="hidden"
            name="product_id"
            value="<?= (int) $product['product_id'] ?>"
        >

        <label for="quantity">
            Quantity / Kuantiti:
        </label>

        <input
            type="number"
            id="quantity"
            name="quantity"
            min="1"
            max="<?= (int) $product['stock'] ?>"
            value="1"
            required
            style="width: 80px; padding: 10px;"
        >

        <button type="submit" class="btn-primary">
            Add to Cart / Tambah ke Troli
        </button>

    </form>

<?php else: ?>

    <p style="color: red;">
        Out of Stock / Stok Habis
    </p>

<?php endif; ?>

<br>

<a href="cart.php" class="btn-primary">
    View Cart / Lihat Troli
</a>

<br><br>

            <a href="shop.php" class="btn-primary">
                Continue Shopping / Teruskan Membeli
            </a>

        </div>

    </div>

</section>

</body>
</html>
