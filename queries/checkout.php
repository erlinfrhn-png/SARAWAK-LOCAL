
<?php

function getCheckoutItems(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare("
        SELECT
            ci.cart_item_id,
            ci.product_id,
            ci.quantity,
            p.product_name,
            p.price,
            p.stock,
            p.image,
            p.is_available,
            (ci.quantity * p.price) AS subtotal
        FROM carts c
        INNER JOIN cart_items ci
            ON c.cart_id = ci.cart_id
        INNER JOIN products p
            ON ci.product_id = p.product_id
        WHERE c.user_id = ?
        ORDER BY ci.cart_item_id ASC
    ");

    $stmt->execute([$userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function validateCheckoutItems(array $items): array
{
    $errors = [];

    if (empty($items)) {
        $errors[] = 'Your shopping cart is empty.';
        return $errors;
    }

    foreach ($items as $item) {

        $name = $item['product_name'];
        $quantity = (int) $item['quantity'];
        $stock = (int) $item['stock'];

        if ((int) $item['is_available'] !== 1) {
            $errors[] = $name . ' is no longer available.';
        }

        if ($quantity < 1) {
            $errors[] = 'Invalid quantity for ' . $name;
        }

        if ($quantity > $stock) {
            $errors[] = 'Insufficient stock for ' . $name;
        }

        if ((float) $item['price'] <= 0) {
            $errors[] = 'Invalid price for ' . $name;
        }
    }

    return $errors;
}


function calculateCheckoutTotal(array $items): array
{
    $totalItems = 0;
    $totalCents = 0;

    foreach ($items as $item) {

        $quantity = (int) $item['quantity'];

        $unitCents = (int) round(
            (float) $item['price'] * 100
        );

        $totalItems += $quantity;
        $totalCents += $unitCents * $quantity;
    }

    return [
        'total_items' => $totalItems,
        'total_amount' => $totalCents / 100
    ];
}
