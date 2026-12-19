
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/queries/orders.php';

$u = require_role('member');

if ((int) $u['email_verified'] !== 1) {

    http_response_code(403);

    exit('Please verify your email.');
}

// Validate Order ID
$orderId = filter_var(
    $_GET['order_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($orderId === false) {

    http_response_code(400);

    exit('Invalid order ID.');
}

// Retrieve order belonging to current member
$order = getMemberOrder(
    $pdo,
    $orderId,
    (int) $u['user_id']
);

if (!$order) {

    http_response_code(404);

    exit('Order not found.');
}

if ($order['order_status'] !== 'Pending Payment') {

    go('order_history.php');
}

$items = getOrderItems($pdo, $orderId);
$paymentError = $_SESSION['payment_error'] ?? '';

unset($_SESSION['payment_error']);

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Payment | Sarawak Lokal</title>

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

        <a href="cart.php">Cart / Troli</a>

        <a href="order_history.php">
            My Orders / Pesanan
        </a>

    </nav>

</header>

<main class="checkout-container">

    <h1>Payment / Pembayaran</h1>

    <p class="checkout-description">
        Your order has been successfully created.
    </p>

    <?php if ($paymentError !== ''): ?>

    <div class="payment-error">

        <?= e($paymentError) ?>

    </div>

<?php endif; ?>
    <div class="checkout-layout">

        <section class="checkout-card">

            <h2>Order Information</h2>

            <div class="checkout-field">

                <label>Order ID</label>

                <p>
                    #<?= str_pad(
                        (string) $orderId,
                        6,
                        '0',
                        STR_PAD_LEFT
                    ) ?>
                </p>

            </div>

            <div class="checkout-field">

                <label>Customer Name</label>

                <p><?= e($u['full_name']) ?></p>

            </div>

            <div class="checkout-field">

                <label>Order Status</label>

                <p style="color:#b7791f;font-weight:bold;">

                    <?= e($order['order_status']) ?>

                </p>

            </div>

            <div class="checkout-field">

                <label>Order Date</label>

                <p><?= e($order['created_at']) ?></p>

            </div>

            <div class="checkout-payment-note">

                Your order is awaiting payment.
                Stock is not reserved yet.

            </div>

        </section>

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
                                (float) $item['unit_price'],
                                2
                            ) ?>

                        </p>

                    </div>

                    <strong>

                        RM <?= number_format(
                            (float) $item['subtotal'],
                            2
                        ) ?>

                    </strong>

                </div>

            <?php endforeach; ?>

            <div class="checkout-grand-total">

                <span>Amount to Pay</span>

                <strong>

                    RM <?= number_format(
                        (float) $order['total_amount'],
                        2
                    ) ?>

                </strong>

            </div>

            
<div class="checkout-payment-note">

    This is a simulated payment.
    No real money will be collected.

</div>

<form action="process_payment.php"
      method="POST"
      class="payment-form">

    <?php token(); ?>

    <input type="hidden"
           name="order_id"
           value="<?= (int) $orderId ?>">

    <div class="payment-field">

        <label for="payment_method">
            Payment Method
        </label>

        <select name="payment_method"
                id="payment_method"
                required>

            <option value="">
                Select Payment Method
            </option>

            <option value="Dummy Online Banking">
                Online Banking (Demo)
            </option>

            <option value="Dummy Credit Card">
                Credit Card (Demo)
            </option>

            <option value="Dummy E-Wallet">
                E-Wallet (Demo)
            </option>

        </select>

    </div>

    <div class="payment-field">

        <label for="simulation">
            Simulation Result
        </label>

        <select name="simulation"
                id="simulation"
                required>

            <option value="success">
                Simulate Successful Payment
            </option>

            <option value="failed">
                Simulate Failed Payment
            </option>

        </select>

    </div>

    <button type="submit"
            class="checkout-button">

        Pay RM <?= number_format(
            (float) $order['total_amount'],
            2
        ) ?>

    </button>

</form>


            <a href="order_history.php"
               class="checkout-back-link">

                View My Orders

            </a>

        </section>

    </div>

</main>

</body>

</html>
