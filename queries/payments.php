
<?php

require_once __DIR__ . '/orders.php';

function paymentCents($amount): int
{
    $value = (string) $amount;

    if (!preg_match('/^\d{1,10}\.\d{2}$/D', $value)) {
        throw new DomainException('Invalid payment amount.');
    }

    return (int) str_replace('.', '', $value);
}


function processDummyPaymentOnce(
    PDO $pdo,
    int $orderId,
    int $userId,
    string $method,
    string $simulation,
    ?bool &$isNewPayment = null
): int {

    $isNewPayment = false;

    $allowedMethods = [
        'Dummy Online Banking',
        'Dummy Credit Card',
        'Dummy E-Wallet'
    ];

    if (!in_array($method, $allowedMethods, true)) {
        throw new DomainException('Invalid payment method.');
    }

    if (!in_array($simulation, ['success', 'failed'], true)) {
        throw new DomainException('Invalid simulation result.');
    }

    $pdo->beginTransaction();

    try {

        // 1. Lock and validate member account
        $stmt = $pdo->prepare("
            SELECT role, email_verified
            FROM users
            WHERE user_id = ?
            FOR UPDATE
        ");

        $stmt->execute([$userId]);
        $member = $stmt->fetch();

        if (!$member ||
            $member['role'] !== 'member' ||
            (int) $member['email_verified'] !== 1) {

            throw new DomainException('Invalid member account.');
        }

        // 2. Lock order and verify ownership
        $stmt = $pdo->prepare("
            SELECT *
            FROM orders
            WHERE order_id = ?
            AND user_id = ?
            FOR UPDATE
        ");

        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch();

        if (!$order) {
            throw new DomainException('Order not found.');
        }

        // 3. Prevent duplicate payment
        $stmt = $pdo->prepare("
            SELECT payment_id
            FROM payments
            WHERE order_id = ?
            AND payment_status IN ('Successful', 'Failed')
            ORDER BY payment_id DESC
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([$orderId]);
        $existingPayment = $stmt->fetchColumn();

        if ($existingPayment !== false) {

            $pdo->commit();

            $isNewPayment = false;

            return (int) $existingPayment;
        }

        if ($order['order_status'] !== 'Pending Payment') {

            throw new DomainException(
                'This order cannot be paid.'
            );
        }

        // 4. Retrieve saved order items
        $stmt = $pdo->prepare("
            SELECT *
            FROM order_items
            WHERE order_id = ?
            ORDER BY product_id ASC
            FOR UPDATE
        ");

        $stmt->execute([$orderId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($items)) {
            throw new DomainException('Order has no items.');
        }

        // 5. Validate saved order amount
        $totalCents = 0;
        $requiredStock = [];

        foreach ($items as $item) {

            $quantity = (int) $item['quantity'];
            $productId = (int) $item['product_id'];

            $priceCents = paymentCents($item['unit_price']);
            $subtotalCents = paymentCents($item['subtotal']);

            if ($quantity < 1 ||
                $quantity > 9999 ||
                $priceCents <= 0 ||
                $subtotalCents !== $quantity * $priceCents) {

                throw new DomainException(
                    'Invalid order item.'
                );
            }

            $totalCents += $subtotalCents;

            $requiredStock[$productId] =
                ($requiredStock[$productId] ?? 0)
                + $quantity;
        }

        if ($totalCents <= 0 ||
            $totalCents !== paymentCents($order['total_amount'])) {

            throw new DomainException(
                'Order amount does not match.'
            );
        }

        // 6. Process successful payment
        if ($simulation === 'success') {

            // Lock member cart
            $stmt = $pdo->prepare("
                SELECT cart_id
                FROM carts
                WHERE user_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$userId]);
            $cartId = $stmt->fetchColumn();

            if ($cartId === false) {
                throw new DomainException(
                    'Shopping cart not found.'
                );
            }

            // Lock and retrieve current cart items
            $stmt = $pdo->prepare("
                SELECT product_id, quantity
                FROM cart_items
                WHERE cart_id = ?
                ORDER BY product_id ASC
                FOR UPDATE
            ");

            $stmt->execute([$cartId]);

            $currentCart = [];

            foreach ($stmt->fetchAll() as $cartItem) {

                $currentCart[(int) $cartItem['product_id']] =
                    (int) $cartItem['quantity'];
            }

            ksort($requiredStock);
            ksort($currentCart);

            // Prevent payment for a changed cart
            if ($currentCart !== $requiredStock) {

                throw new DomainException(
                    'Your cart has changed. Restore the original
                    order quantities before payment.'
                );
            }

            // Recheck and lock product stock
            foreach ($requiredStock as $productId => $quantity) {

                $stmt = $pdo->prepare("
                    SELECT product_name, stock, is_available
                    FROM products
                    WHERE product_id = ?
                    FOR UPDATE
                ");

                $stmt->execute([$productId]);
                $product = $stmt->fetch();

                if (!$product ||
                    !(int) $product['is_available'] ||
                    (int) $product['stock'] < $quantity) {

                    throw new DomainException(
                        'Insufficient stock or unavailable product.'
                    );
                }
            }

            // Deduct stock safely
            $stmt = $pdo->prepare("
                UPDATE products
                SET stock = stock - ?
                WHERE product_id = ?
                AND stock >= ?
                AND is_available = 1
            ");

            foreach ($requiredStock as $productId => $quantity) {

                $stmt->execute([
                    $quantity,
                    $productId,
                    $quantity
                ]);

                if ($stmt->rowCount() !== 1) {

                    throw new DomainException(
                        'Unable to deduct product stock.'
                    );
                }
            }

            // Clear purchased cart
            $stmt = $pdo->prepare("
                DELETE FROM cart_items
                WHERE cart_id = ?
            ");

            $stmt->execute([$cartId]);

            $paymentStatus = 'Successful';
            $orderStatus = 'Confirmed';

        } else {

            // Failed simulation does not change stock or cart
            $paymentStatus = 'Failed';
            $orderStatus = 'Failed';
        }

        // 7. Generate unique transaction reference
        $reference = 'SL-' . $orderId . '-' .
            strtoupper(bin2hex(random_bytes(8)));

        // 8. Insert payment record
        $stmt = $pdo->prepare("
            INSERT INTO payments (
                order_id,
                amount,
                payment_method,
                payment_status,
                transaction_reference
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $orderId,
            $order['total_amount'],
            $method,
            $paymentStatus,
            $reference
        ]);

        $paymentId = (int) $pdo->lastInsertId();

        // 9. Update order status
        $stmt = $pdo->prepare("
            UPDATE orders
            SET order_status = ?
            WHERE order_id = ?
            AND order_status = 'Pending Payment'
        ");

        $stmt->execute([
            $orderStatus,
            $orderId
        ]);

        if ($stmt->rowCount() !== 1) {

            throw new DomainException(
                'Unable to update order status.'
            );
        }

        // 10. Record status history
        $stmt = $pdo->prepare("
            INSERT INTO order_status_history (
                order_id,
                changed_by,
                old_status,
                new_status,
                notes
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $orderId,
            $userId,
            'Pending Payment',
            $orderStatus,
            'Dummy payment: ' . $paymentStatus
        ]);

        // 11. Commit all changes together
        $pdo->commit();

        $isNewPayment = true;

        return $paymentId;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}


function getMemberPayment(
    PDO $pdo,
    int $paymentId,
    int $userId
): ?array {

    $stmt = $pdo->prepare("
        SELECT
            p.*,
            o.order_status,
            o.user_id
        FROM payments p
        INNER JOIN orders o
            ON p.order_id = o.order_id
        WHERE p.payment_id = ?
        AND o.user_id = ?
    ");

    $stmt->execute([
        $paymentId,
        $userId
    ]);

    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    return $payment ?: null;
}

// Retry payment transaction when a database deadlock occurs
function processDummyPayment(
    PDO $pdo,
    int $orderId,
    int $userId,
    string $method,
    string $simulation,
    ?bool &$isNewPayment = null
): int {

    $isNewPayment = false;

    $maxAttempts = 3;

    if ($pdo->inTransaction()) {
        throw new LogicException(
            'Payment requires an independent transaction.'
        );
    }

    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {

        try {

            return processDummyPaymentOnce(
                $pdo,
                $orderId,
                $userId,
                $method,
                $simulation,
                $isNewPayment
            );

        } catch (PDOException $e) {

            $sqlState = (string) (
                $e->errorInfo[0] ?? $e->getCode()
            );

            $driverCode = (int) (
                $e->errorInfo[1] ?? 0
            );

            $isDeadlock =
                $sqlState === '40001' &&
                $driverCode === 1213;

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // Do not retry unrelated database errors
            if (!$isDeadlock) {
                throw $e;
            }

            error_log(
                'Payment deadlock. Order ID: ' .
                $orderId .
                '. Attempt: ' . $attempt
            );

            if ($attempt === $maxAttempts) {
                throw new DomainException(
                    'Payment system is busy. Please try again.'
                );
            }

            // Short random delay before retry
            usleep(random_int(50000, 150000));
        }
    }

    throw new LogicException(
        'Unexpected payment retry state.'
    );
}