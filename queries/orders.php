
<?php

require_once __DIR__ . '/checkout.php';

function createPendingOrder(PDO $pdo, int $userId): int
{
    $pdo->beginTransaction();

    try {

        // Lock and validate member account
        $stmt = $pdo->prepare("
            SELECT * FROM users
            WHERE user_id = ?
            FOR UPDATE
        ");

        $stmt->execute([$userId]);
        $member = $stmt->fetch();

        if (!$member ||
            $member['role'] !== 'member' ||
            (int) $member['email_verified'] !== 1) {

            throw new DomainException(
                'Invalid member account.'
            );
        }

        $profileErrors = validate_account($member);

        if (!empty($profileErrors)) {
            throw new DomainException(
                'Please update your delivery details.'
            );
        }

        // Prevent multiple pending orders
        $stmt = $pdo->prepare("
            SELECT order_id
            FROM orders
            WHERE user_id = ?
            AND order_status = 'Pending Payment'
            ORDER BY order_id DESC
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([$userId]);

        $existingOrder = $stmt->fetchColumn();

        if ($existingOrder !== false) {

            $pdo->commit();

            return (int) $existingOrder;
        }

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
                'Your shopping cart is empty.'
            );
        }

        // Retrieve and lock cart items and products
        $stmt = $pdo->prepare("
            SELECT
                ci.product_id,
                ci.quantity,
                p.product_name,
                p.price,
                p.stock,
                p.is_available,
                (ci.quantity * p.price) AS subtotal
            FROM cart_items ci
            INNER JOIN products p
                ON ci.product_id = p.product_id
            WHERE ci.cart_id = ?
            ORDER BY ci.product_id ASC
            FOR UPDATE
        ");

        $stmt->execute([$cartId]);

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Validate stock, quantity and availability
        $errors = validateCheckoutItems($items);

        if (!empty($errors)) {
            throw new DomainException(
                implode(' ', $errors)
            );
        }

        // Calculate order total on server
        $summary = calculateCheckoutTotal($items);

        $totalAmount = number_format(
            $summary['total_amount'],
            2,
            '.',
            ''
        );

        if ($summary['total_amount'] <= 0 ||
            $summary['total_amount'] > 9999999999.99) {

            throw new DomainException(
                'Invalid order total.'
            );
        }

        // Create order
        $stmt = $pdo->prepare("
            INSERT INTO orders (
                user_id,
                total_amount,
                order_status
            )
            VALUES (?, ?, 'Pending Payment')
        ");

        $stmt->execute([
            $userId,
            $totalAmount
        ]);

        $orderId = (int) $pdo->lastInsertId();

        // Save order items
        $stmt = $pdo->prepare("
            INSERT INTO order_items (
                order_id,
                product_id,
                quantity,
                unit_price,
                subtotal
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        foreach ($items as $item) {

            $stmt->execute([
                $orderId,
                $item['product_id'],
                $item['quantity'],
                $item['price'],
                $item['subtotal']
            ]);
        }

        // Record initial order status
        $stmt = $pdo->prepare("
            INSERT INTO order_status_history (
                order_id,
                changed_by,
                old_status,
                new_status,
                notes
            )
            VALUES (
                ?,
                ?,
                NULL,
                'Pending Payment',
                'Order created by member.'
            )
        ");

        $stmt->execute([
            $orderId,
            $userId
        ]);

        // Save all changes
        $pdo->commit();

        return $orderId;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}


function getMemberOrder(
    PDO $pdo,
    int $orderId,
    int $userId
): ?array
{
    $stmt = $pdo->prepare("
        SELECT *
        FROM orders
        WHERE order_id = ?
        AND user_id = ?
    ");

    $stmt->execute([
        $orderId,
        $userId
    ]);

    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    return $order ?: null;
}


function getOrderItems(PDO $pdo, int $orderId): array
{
    $stmt = $pdo->prepare("
        SELECT
            oi.*,
            p.product_name
        FROM order_items oi
        INNER JOIN products p
            ON oi.product_id = p.product_id
        WHERE oi.order_id = ?
        ORDER BY oi.order_item_id ASC
    ");

    $stmt->execute([$orderId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
