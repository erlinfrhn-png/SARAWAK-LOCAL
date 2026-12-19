
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/queries/payments.php';

$u = require_role('member');

check_post();

if ((int) $u['email_verified'] !== 1) {

    http_response_code(403);

    exit('Please verify your email.');
}

$orderId = filter_var(
    $_POST['order_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($orderId === false) {

    http_response_code(400);

    exit('Invalid order ID.');
}

$method = field('payment_method');
$simulation = field('simulation');

unset($_SESSION['payment_error']);

$isNewPayment = false;

// 1. Process payment transaction
try {

    $paymentId = processDummyPayment(
        $pdo,
        $orderId,
        (int) $u['user_id'],
        $method,
        $simulation,
        $isNewPayment
    );
} catch (DomainException $e) {

    $_SESSION['payment_error'] = $e->getMessage();

    go('payment.php?order_id=' . $orderId);
} catch (Throwable $e) {

    error_log(
        'Payment processing failed: ' . $e->getMessage()
    );

    $_SESSION['payment_error'] =
        'Unable to process payment. Please try again.';

    go('payment.php?order_id=' . $orderId);
}

// 2. Send notification only for newly committed payments
if ($isNewPayment) {

    try {

        require_once __DIR__ . '/includes/email.php';

        $payment = getMemberPayment(
            $pdo,
            $paymentId,
            (int) $u['user_id']
        );

        if (!$payment) {

            throw new RuntimeException(
                'Payment record unavailable for notification.'
            );
        }


        // Successful payment confirmation
        if ($payment['payment_status'] === 'Successful') {

            $items = getOrderItems(
                $pdo,
                (int) $payment['order_id']
            );

            $emailSent = send_payment_confirmation_email(
                $u['email'],
                $u['full_name'],
                $payment,
                $items
            );

            if (!$emailSent) {

                error_log(
                    'Payment confirmation email failed. ' .
                        'Payment ID: ' . $paymentId
                );
            } else {

                error_log(
                    'Payment confirmation email accepted by SMTP. ' .
                        'Payment ID: ' . $paymentId
                );
            }

            // Failed payment notification
        } elseif ($payment['payment_status'] === 'Failed') {

            $emailSent = send_failed_payment_email(
                $u['email'],
                $u['full_name'],
                $payment
            );

            if (!$emailSent) {

                error_log(
                    'Failed payment email delivery failed. ' .
                        'Payment ID: ' . $paymentId
                );
            } else {

                error_log(
                    'Failed payment email accepted by SMTP. ' .
                        'Payment ID: ' . $paymentId
                );
            }
        }
    } catch (Throwable $e) {

        error_log(
            'Payment notification error. Payment ID: ' .
                $paymentId . '. Error: ' . $e->getMessage()
        );
    }
}

// 3. Display original payment result
go('payment_result.php?payment_id=' . $paymentId);
