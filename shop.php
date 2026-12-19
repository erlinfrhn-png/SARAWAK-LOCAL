<?php require_once __DIR__.'/includes/auth.php'; ?>

<?php
require_once 'config/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop | Sarawak Lokal</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>

    <header class="shop-header">
        <a href="index.php" class="shop-logo">
            SARAWAK <span>LOKAL.</span>
        </a>

        <nav>
            <a href="index.php">Home / Utama</a>
            <a href="shop.php">Products / Produk</a>
            <a href="index.php#categories">Categories / Kategori</a>
        <?php require __DIR__.'/includes/account_nav.php'; ?>
        </nav>
    </header>

    <main class="shop-container">

        <section class="shop-hero">
            <p>DISCOVER SARAWAK / TEROKAI SARAWAK</p>
            <h1>Our Products / Produk Kami</h1>
            <p>Discover authentic Sarawak treasures.
               Temui khazanah asli Sarawak.</p>
        </section>

        <section class="shop-filters">

            <input
                type="search"
                id="search-input"
                placeholder="Search products / Cari produk..."
            >

            <select id="category-filter">
                <option value="">All Categories / Semua Kategori</option>
            </select>

            <input
                type="number"
                id="min-price"
                placeholder="Min RM"
                min="0"
            >

            <input
                type="number"
                id="max-price"
                placeholder="Max RM"
                min="0"
            >

            <select id="sort-filter">
            <option value="name">Name / Nama</option>
            <option value="price_asc">Price: Low to High</option>
            <option value="price_desc">Price: High to Low</option>
            <option value="newest">Newest First</option>
        </select>

        </section>

        <section class="shop-products">
            <h2>Product Catalogue / Katalog Produk</h2>

            <p id="product-count"></p>

            <div id="product-grid" class="product-grid">
                <p>Loading products... / Memuatkan produk...</p>
            </div>

            <div id="pagination"></div>
        </section>

    </main>

    <footer class="shop-footer">
        <p>© 2026 Sarawak Lokal. All Rights Reserved.</p>
        <p>Hak Cipta Terpelihara.</p>
    </footer>

    <script src="js/shop.js"></script>

</body>
</html>
