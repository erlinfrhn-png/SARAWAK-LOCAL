<?php require_once __DIR__.'/includes/auth.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sarawak Lokal | Discover Local Treasures</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
</head>

<body>

<!-- NAVIGATION BAR -->
<header class="navbar">
    <div class="container nav-container">

        <a href="index.php" class="logo">
            SARAWAK <span>LOKAL.</span>
            <small>Local Treasures, Local Stories</small>
        </a>

        <nav class="nav-links">
            <a href="index.php">Home / Utama</a>
            <a href="shop.php">Products / Produk</a>
            <a href="#categories">Categories / Kategori</a>
            <a href="#about">About / Tentang Kami</a>
        <?php require __DIR__.'/includes/account_nav.php'; ?>
        </nav>

        <a href="shop.php" class="nav-button">
            Shop Now / Beli Sekarang
        </a>

    </div>
</header>


<!-- HERO SECTION -->
<section class="hero">
    <div class="container hero-content">

        <p class="hero-label">
            ✦ CELEBRATING SARAWAK'S HERITAGE
        </p>

        <h1>
            Discover the Beauty of
            <span>Sarawak Lokal.</span>
        </h1>

        <h2>
            Terokai Keindahan Sarawak.
        </h2>

        <p class="hero-description">
            Explore authentic local crafts, traditional food
            and handmade treasures from the heart of Sarawak.

            <br><br>

            Terokai kraftangan tempatan, makanan tradisional
            dan hasil seni buatan tangan dari bumi Sarawak.
        </p>

        <a href="shop.php" class="primary-button">
            Explore Products / Terokai Produk →
        </a>

    </div>
</section>


<!-- CATEGORIES SECTION -->
<section class="categories section" id="categories">

    <div class="container">

        <div class="section-heading">
            <p>EXPLORE OUR COLLECTION</p>

            <h2>Shop by Category</h2>

            <span>Pilih Mengikut Kategori</span>
        </div>

        <div class="category-grid">

            <a href="shop.php" class="category-card">
                <div class="category-icon">🍰</div>
                <h3>Local Food Products</h3>
                <p>Produk Makanan Tempatan</p>
            </a>

            <a href="shop.php" class="category-card">
                <div class="category-icon">🧺</div>
                <h3>Traditional Handicrafts</h3>
                <p>Kraftangan Tradisional</p>
            </a>

            <a href="shop.php" class="category-card">
                <div class="category-icon">🧵</div>
                <h3>Textiles & Traditional Clothing</h3>
                <p>Tekstil dan Pakaian Tradisional</p>
            </a>

            <a href="shop.php" class="category-card">
                <div class="category-icon">🎁</div>
                <h3>Souvenirs & Handmade Gifts</h3>
                <p>Cenderamata dan Hadiah Buatan Tangan</p>
            </a>

        </div>

    </div>
</section>


<!-- FEATURED PRODUCTS SECTION -->
<section class="featured section" id="featured">

    <div class="container">

        <div class="section-heading">
            <p>MADE WITH LOCAL PRIDE</p>

            <h2>Featured Products</h2>

            <span>Produk Pilihan Kami</span>
        </div>

        <div class="product-grid" id="featured-products">

            <p class="loading-message">
                Loading products... / Memuatkan produk...
            </p>

        </div>

        <div class="view-all">
            <a href="shop.php" class="secondary-button">
                View All Products / Lihat Semua Produk →
            </a>
        </div>

    </div>
</section>


<!-- ABOUT SECTION -->
<section class="about section" id="about">

    <div class="container about-content">

        <div>
            <p class="about-label">OUR STORY / CERITA KAMI</p>

            <h2>
                Bringing Sarawak's
                Local Treasures to You.
            </h2>

            <h3>Membawa Khazanah Tempatan Sarawak kepada Anda.</h3>
        </div>

        <div>
            <p>
                Sarawak Lokal is a digital marketplace dedicated
                to promoting authentic Sarawak products and
                supporting local businesses and artisans.
            </p>

            <br>

            <p>
                Sarawak Lokal merupakan platform digital yang
                mempromosikan produk asli Sarawak serta
                menyokong usahawan dan pengusaha kraftangan tempatan.
            </p>
        </div>

    </div>

</section>


<!-- FOOTER -->
<footer class="footer">

    <div class="container footer-content">

        <div>
            <h2>SARAWAK <span>LOKAL.</span></h2>

            <p>
                Local Treasures, Local Stories.
                <br>
                Khazanah Tempatan, Cerita Kita.
            </p>
        </div>

        <div>
            <h3>Quick Links / Pautan Pantas</h3>

            <a href="index.php">Home / Utama</a>
            <a href="shop.php">Products / Produk</a>
            <a href="#categories">Categories / Kategori</a>
            <a href="#about">About / Tentang Kami</a>
        </div>

        <div>
            <h3>Discover Sarawak</h3>

            <p>Supporting Local Businesses</p>
            <p>Menyokong Perniagaan Tempatan</p>
        </div>

    </div>

    <div class="footer-bottom">
        <p>
            © 2026 Sarawak Lokal. All Rights Reserved.
            Hak Cipta Terpelihara.
        </p>
    </div>

</footer>

<script src="js/main.js?v=3"></script>

</body>
</html>