<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/queries/payments.php';

$u = require_role('member');

$paymentId = filter_var(
    $_GET['payment_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($paymentId === false) {

    http_response_code(400);

    exit('Invalid payment ID.');
}

$payment = getMemberPayment(
    $pdo,
    $paymentId,
    (int) $u['user_id']
);

if (!$payment) {

    http_response_code(404);

    exit('Payment not found.');
}

$success = $payment['payment_status'] === 'Successful';

$receiptItems = [];

if ($success) {
    $receiptItems = getOrderItems(
        $pdo,
        (int) $payment['order_id']
    );
}


?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Payment Result | Sarawak Lokal</title>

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


        <section class="payment-result-card <?= $success ? 'receipt-success' : 'receipt-failed' ?>">

            <div class="payment-result-icon
            <?= $success ? 'result-success' : 'result-failed' ?>">

                <?= $success ? '&#10003;' : '&#10005;' ?>

            </div>

            <h1>

                <?= $success
                    ? 'Payment Successful!'
                    : 'Payment Failed' ?>

            </h1>

            <p>

                <?= $success
                    ? 'Your order has been confirmed.'
                    : 'Your shopping cart has been retained.' ?>

            </p>

            <div class="payment-result-details">

                <?php if ($success): ?>

                    <div class="checkout-field">

                        <label>Customer Name</label>

                        <p><?= e($u['full_name']) ?></p>

                    </div>

                <?php endif; ?>


                <div class="checkout-field">

                    <label>Order ID</label>

                    <p>

                        #<?= str_pad(
                                (string) $payment['order_id'],
                                6,
                                '0',
                                STR_PAD_LEFT
                            ) ?>

                    </p>

                </div>

                <div class="checkout-field">

                    <label>Transaction Reference</label>

                    <p>
                        <?= e($payment['transaction_reference']) ?>
                    </p>

                </div>

                <div class="checkout-field">

                    <label>Payment Method</label>

                    <p><?= e($payment['payment_method']) ?></p>

                </div>

                <div class="checkout-field">

                    <label>Payment Status</label>

                    <p><?= e($payment['payment_status']) ?></p>

                </div>

                <div class="checkout-field">

                    <label>Order Status</label>

                    <p><?= e($payment['order_status']) ?></p>

                </div>

                <div class="checkout-field">

                    <label>Transaction Date</label>

                    <p><?= e($payment['payment_date']) ?></p>

                </div>


                <?php if ($success): ?>

                    <div class="receipt-items">

                        <h2>Purchased Items</h2>

                        <div class="receipt-table-wrapper">

                            <table class="receipt-table">

                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Qty</th>
                                        <th>Unit Price</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($receiptItems as $item): ?>

                                        <tr>
                                            <td>
                                                <?= e($item['product_name']) ?>
                                            </td>

                                            <td>
                                                <?= (int) $item['quantity'] ?>
                                            </td>

                                            <td>
                                                RM <?= number_format(
                                                        (float) $item['unit_price'],
                                                        2
                                                    ) ?>
                                            </td>

                                            <td>
                                                RM <?= number_format(
                                                        (float) $item['subtotal'],
                                                        2
                                                    ) ?>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    </div>

                <?php endif; ?>

                <div class="checkout-grand-total">

                    <span>
                        <?= $success
                            ? 'Simulated Amount Paid'
                            : 'Attempted Amount' ?>
                    </span>

                    <strong>

                        RM <?= number_format(
                                (float) $payment['amount'],
                                2
                            ) ?>

                    </strong>

                </div>

            </div>

            <div class="checkout-payment-note">

                Demo transaction only.
                No real money was collected.

            </div>

            <?php if ($success): ?>

                <button type="button"
                    class="receipt-print-button"
                    onclick="window.print()">

                    Print Receipt

                </button>


                <a href="order_history.php"
                    class="checkout-button">

                    View My Orders

                </a>

                <a href="shop.php"
                    class="checkout-back-link">

                    Continue Shopping

                </a>

            <?php else: ?>

                <a href="cart.php"
                    class="checkout-button">

                    Return to Cart

                </a>

                <a href="order_history.php"
                    class="checkout-back-link">

                    View My Orders

                </a>

            <?php endif; ?>

        </section>

    </main>

</body>

</html>