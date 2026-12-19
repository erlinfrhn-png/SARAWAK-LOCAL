
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/queries/orders.php';

// Only members can create orders
$u = require_role('member');

// Validate POST request and CSRF token
check_post();

if ((int) $u['email_verified'] !== 1) {

    http_response_code(403);

    exit('Please verify your email.');
}

unset($_SESSION['checkout_error']);

try {

    $orderId = createPendingOrder(
        $pdo,
        (int) $u['user_id']
    );

    go('payment.php?order_id=' . $orderId);

} catch (DomainException $e) {

    $_SESSION['checkout_error'] = $e->getMessage();

    go('checkout.php');

} catch (Throwable $e) {

    error_log(
        'Order creation failed: ' . $e->getMessage()
    );

    $_SESSION['checkout_error'] =
        'Unable to create order. Please try again.';

    go('checkout.php');
}
