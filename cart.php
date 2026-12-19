<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/queries/cart.php';

$items = getCartItems($pdo);

$totalItems = 0;
$totalCents = 0;

foreach ($items as $item) {

    $totalItems += (int) $item['quantity'];

    $totalCents += (int) round(
        $item['subtotal'] * 100
    );
}

$grandTotal = $totalCents / 100;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Shopping Cart | Sarawak Lokal</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="css/cart.css">

</head>

<body>

    <header class="navbar">

        <div class="container nav-container">

            <a href="index.php" class="logo">
                SARAWAK <span>LOKAL.</span>
            </a>

            <nav class="nav-links">

                <a href="index.php">Home / Utama</a>

                <a href="shop.php">Products / Produk</a>

                <?php require __DIR__ . '/includes/account_nav.php'; ?>

            </nav>

        </div>

    </header>

    <main class="cart-container">

        <h1>Shopping Cart / Troli</h1>

        <p>Review your selected products.</p>

        <?php if (isset($_SESSION['cart_success'])): ?>

            <div class="cart-alert-success" role="status">

                <?= e($_SESSION['cart_success']) ?>

            </div>

            <?php unset($_SESSION['cart_success']); ?>

        <?php endif; ?>


        <?php if (isset($_SESSION['cart_error'])): ?>

            <div class="cart-alert-error" role="alert">

                <?= e($_SESSION['cart_error']) ?>

            </div>

            <?php unset($_SESSION['cart_error']); ?>

        <?php endif; ?>

        <?php if (empty($items)): ?>

            <div class="cart-empty">

                <h2>Your cart is empty.</h2>

                <p>Troli anda masih kosong.</p>

                <a href="shop.php" class="cart-button">
                    Continue Shopping
                </a>

            </div>

        <?php else: ?>

            <div class="cart-layout">

                <div class="cart-products">

                    <?php foreach ($items as $item): ?>

                        <article class="cart-item">

                            <img
                                src="images/<?= e(rawurlencode(basename($item['image'] ?? ''))) ?>"
                                alt="<?= e($item['product_name']) ?>"
                                class="cart-image">

                            <div class="cart-item-info">

                                <h3>
                                    <?= e($item['product_name']) ?>
                                </h3>

                                <p>
                                    Unit Price:
                                    RM <?= number_format($item['price'], 2) ?>
                                </p>

                                <!-- Update Quantity Form -->

                                <form action="cart_action.php"
                                    method="post"
                                    class="cart-update-form">

                                    <?php token(); ?>

                                    <input type="hidden"
                                        name="action"
                                        value="update">

                                    <input type="hidden"
                                        name="cart_item_id"
                                        value="<?= (int) $item['cart_item_id'] ?>">

                                    <label for="qty-<?= (int) $item['cart_item_id'] ?>">
                                        Quantity:
                                    </label>

                                    <input
                                        type="number"
                                        id="qty-<?= (int) $item['cart_item_id'] ?>"
                                        name="quantity"
                                        min="1"
                                        max="<?= (int) $item['stock'] ?>"
                                        value="<?= (int) $item['quantity'] ?>"
                                        required
                                        class="cart-quantity">

                                    <button type="submit"
                                        class="cart-update-btn">
                                        Update
                                    </button>

                                </form>


                                <!-- Remove Item Form -->

                                <form action="cart_action.php"
                                    method="post"
                                    onsubmit="return confirm('Remove this product from your cart?');">

                                    <?php token(); ?>

                                    <input type="hidden"
                                        name="action"
                                        value="remove">

                                    <input type="hidden"
                                        name="cart_item_id"
                                        value="<?= (int) $item['cart_item_id'] ?>">

                                    <button type="submit"
                                        class="cart-remove-btn">
                                        Remove Item
                                    </button>

                                </form>

                                <p>
                                    Available Stock:
                                    <?= (int) $item['stock'] ?>
                                </p>

                                <?php if (
                                    !$item['is_available'] ||
                                    $item['quantity'] > $item['stock']
                                ): ?>

                                    <p class="cart-warning">
                                        Product unavailable or insufficient stock.
                                    </p>

                                <?php endif; ?>

                            </div>

                            <div class="cart-subtotal">

                                <strong>
                                    RM <?= number_format($item['subtotal'], 2) ?>
                                </strong>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

                <aside class="cart-summary">

                    <h2>Order Summary</h2>

                    <div class="summary-row">

                        <span>Total Items</span>

                        <strong><?= $totalItems ?></strong>

                    </div>

                    <div class="summary-row">

                        <span>Subtotal</span>

                        <strong>
                            RM <?= number_format($grandTotal, 2) ?>
                        </strong>

                    </div>

                    <hr>

                    <div class="summary-row grand-total">

                        <span>Grand Total</span>

                        <strong>
                            RM <?= number_format($grandTotal, 2) ?>
                        </strong>

                    </div>



                    <?php if (!user()): ?>

                        <a href="login.php" class="cart-button">
                            Login to Checkout
                        </a>

                    <?php else: ?>

                        <a href="checkout.php" class="cart-button">
                            Proceed to Checkout
                        </a>

                    <?php endif; ?>

                    <a href="shop.php" class="continue-shopping">
                        Continue Shopping
                    </a>

                </aside>

            </div>

        <?php endif; ?>

    </main>

</body>

</html>