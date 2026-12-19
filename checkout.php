
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/queries/checkout.php';

// Only members can access checkout
$u = require_role('member');

// Require verified member account
if ((int) $u['email_verified'] !== 1) {
    http_response_code(403);
    exit('Please verify your email before checkout.');
}

// Retrieve member cart from database
$items = getCheckoutItems(
    $pdo,
    (int) $u['user_id']
);

// Validate cart items
$errors = validateCheckoutItems($items);
if (isset($_SESSION['checkout_error'])) {

    $errors[] = $_SESSION['checkout_error'];

    unset($_SESSION['checkout_error']);
}

// Validate delivery information
$errors = array_merge(
    $errors,
    validate_account($u)
);

// Calculate order total
$summary = calculateCheckoutTotal($items);

if ($summary['total_amount'] > 9999999999.99) {
    $errors[] = 'Order total exceeds the allowed limit.';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Checkout | Sarawak Lokal</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/checkout.css">
</head>

<body>

<header class="checkout-header">

    <a href="index.php" class="checkout-logo">
        SARAWAK <span>LOKAL.</span>
    </a>

    <nav class="checkout-nav">
        <a href="index.php">Home / Utama</a>
        <a href="shop.php">Products / Produk</a>
        <a href="cart.php">Cart / Troli</a>
    </nav>

</header>

<main class="checkout-container">

    <h1>Checkout / Pembayaran</h1>

    <p class="checkout-description">
        Review your details before placing your order.
    </p>

    <?php if (!empty($errors)): ?>

        <div class="checkout-error">

            <strong>
                Please resolve the following issues:
            </strong>

            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>

        </div>

    <?php endif; ?>

    <div class="checkout-layout">

        <!-- Delivery Details -->

        <section class="checkout-card">

            <h2>Delivery Details</h2>

            <div class="checkout-field">
                <label>Full Name</label>
                <p><?= e($u['full_name']) ?></p>
            </div>

            <div class="checkout-field">
                <label>Email Address</label>
                <p><?= e($u['email']) ?></p>
            </div>

            <div class="checkout-field">
                <label>Contact Number</label>
                <p><?= e($u['contact_number']) ?></p>
            </div>

            <div class="checkout-field">
                <label>Delivery Address</label>

                <p>
                    <?= nl2br(e($u['delivery_address'])) ?>
                    <br>

                    <?= e($u['postcode']) ?>
                    <?= e($u['city']) ?>

                    <br>

                    <?= e($u['state']) ?>
                </p>
            </div>

            <a href="profile.php"
               class="checkout-edit-link">
                Edit Profile / Edit Profil
            </a>

        </section>

        <!-- Order Summary -->

        <section class="checkout-card">

            <h2>Order Summary</h2>

            <?php foreach ($items as $item): ?>

                <div class="checkout-product">

                    <div>

                        <h3>
                            <?= e($item['product_name']) ?>
                        </h3>

                        <p>
                            <?= (int) $item['quantity'] ?>
                            × RM
                            <?= number_format(
                                (float) $item['price'], 2
                            ) ?>
                        </p>

                    </div>

                    <strong>
                        RM <?= number_format(
                            (float) $item['subtotal'], 2
                        ) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

            <div class="checkout-summary-row">

                <span>Total Items</span>

                <strong>
                    <?= $summary['total_items'] ?>
                </strong>

            </div>

            <div class="checkout-summary-row">

                <span>Subtotal</span>

                <strong>
                    RM <?= number_format(
                        $summary['total_amount'], 2
                    ) ?>
                </strong>

            </div>

            <hr>

            <div class="checkout-grand-total">

                <span>Grand Total</span>

                <strong>
                    RM <?= number_format(
                        $summary['total_amount'], 2
                    ) ?>
                </strong>

            </div>

            <div class="checkout-payment-note">
                This is a demo checkout.
                No real payment will be collected.
            </div>

           
<form action="create_order.php" method="POST">

    <?php token(); ?>

    <button type="submit"
            class="checkout-button"
            <?= !empty($errors) ? 'disabled' : '' ?>>

        Continue to Payment

    </button>

</form>


            <a href="cart.php"
               class="checkout-back-link">

                Back to Cart / Kembali ke Troli

            </a>

        </section>

    </div>

</main>

</body>
</html>
