<?php

// ==========================================
// SARAWAK LOKAL
// SHOPPING CART DATABASE QUERIES
// ==========================================

require_once __DIR__ . '/../config/db.php';

// Get or create a shopping cart
function getOrCreateCart(PDO $pdo): int
{
    $customer = user();

    if ($customer) {

        if ($customer['role'] !== 'member') {
            throw new DomainException(
                'Only members can use a shopping cart.'
            );
        }

        $stmt = $pdo->prepare("
            INSERT INTO carts (user_id)
            VALUES (?)
            ON DUPLICATE KEY UPDATE
                cart_id = LAST_INSERT_ID(cart_id)
        ");

        $stmt->execute([$customer['user_id']]);

    } else {

        $stmt = $pdo->prepare("
            INSERT INTO carts (session_id)
            VALUES (?)
            ON DUPLICATE KEY UPDATE
                cart_id = LAST_INSERT_ID(cart_id)
        ");

        $stmt->execute([session_id()]);
    }

    return (int) $pdo->lastInsertId();
}


// Add a product to the shopping cart
function addToCart(
    PDO $pdo,
    int $productId,
    int $quantity
): void {

    if ($productId < 1 || $quantity < 1) {
        throw new DomainException(
            'Invalid product or quantity.'
        );
    }

    $pdo->beginTransaction();

    try {

        $cartId = getOrCreateCart($pdo);

        // Retrieve and lock the product
        $stmt = $pdo->prepare("
            SELECT product_id, stock, is_available
            FROM products
            WHERE product_id = ?
            FOR UPDATE
        ");

        $stmt->execute([$productId]);

        $product = $stmt->fetch();

        if (!$product || !$product['is_available']) {
            throw new DomainException(
                'Product is not available.'
            );
        }

        // Check existing quantity in cart
        $stmt = $pdo->prepare("
            SELECT quantity
            FROM cart_items
            WHERE cart_id = ?
            AND product_id = ?
            FOR UPDATE
        ");

        $stmt->execute([$cartId, $productId]);

        $existingItem = $stmt->fetch();

        $currentQuantity = $existingItem
            ? (int) $existingItem['quantity']
            : 0;

        // Calculate new quantity
        $newQuantity = $currentQuantity + $quantity;

        // Validate available stock
        if ($newQuantity > (int) $product['stock']) {
            throw new DomainException(
                'Requested quantity exceeds available stock.'
            );
        }

        if ($existingItem) {

            // Update existing cart item
            $stmt = $pdo->prepare("
                UPDATE cart_items
                SET quantity = ?
                WHERE cart_id = ?
                AND product_id = ?
            ");

            $stmt->execute([
                $newQuantity,
                $cartId,
                $productId
            ]);

        } else {

            // Insert new cart item
            $stmt = $pdo->prepare("
                INSERT INTO cart_items
                    (cart_id, product_id, quantity)
                VALUES (?, ?, ?)
            ");

            $stmt->execute([
                $cartId,
                $productId,
                $quantity
            ]);
        }

        $pdo->commit();

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

// Find the current customer's cart
function getCurrentCartId(PDO $pdo): ?int
{
    $customer = user();

    if ($customer) {

        if ($customer['role'] !== 'member') {
            return null;
        }

        $stmt = $pdo->prepare("
            SELECT cart_id
            FROM carts
            WHERE user_id = ?
        ");

        $stmt->execute([$customer['user_id']]);

    } else {

        $stmt = $pdo->prepare("
            SELECT cart_id
            FROM carts
            WHERE session_id = ?
            AND user_id IS NULL
        ");

        $stmt->execute([session_id()]);
    }

    $cartId = $stmt->fetchColumn();

    return $cartId !== false
        ? (int) $cartId
        : null;
}


// Retrieve shopping cart items
function getCartItems(PDO $pdo): array
{
    $cartId = getCurrentCartId($pdo);

    if ($cartId === null) {
        return [];
    }

    $stmt = $pdo->prepare("
        SELECT
            ci.cart_item_id,
            ci.product_id,
            ci.quantity,
            p.product_name,
            p.image,
            p.price,
            p.stock,
            p.is_available,
            (p.price * ci.quantity) AS subtotal
        FROM cart_items ci
        INNER JOIN products p
            ON ci.product_id = p.product_id
        WHERE ci.cart_id = ?
        ORDER BY ci.cart_item_id ASC
    ");

    $stmt->execute([$cartId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Update shopping cart quantity
function updateCartItem(
    PDO $pdo,
    int $cartItemId,
    int $quantity
): void {

    if ($cartItemId < 1 || $quantity < 1) {
        throw new DomainException(
            'Invalid item or quantity.'
        );
    }

    $pdo->beginTransaction();

    try {

        $cartId = getCurrentCartId($pdo);

        if ($cartId === null) {
            throw new DomainException(
                'Shopping cart not found.'
            );
        }

        // Check ownership and available stock
        $stmt = $pdo->prepare("
            SELECT ci.cart_item_id,
                   p.stock,
                   p.is_available
            FROM cart_items ci
            INNER JOIN products p
                ON ci.product_id = p.product_id
            WHERE ci.cart_item_id = ?
            AND ci.cart_id = ?
            FOR UPDATE
        ");

        $stmt->execute([$cartItemId, $cartId]);

        $item = $stmt->fetch();

        if (!$item) {
            throw new DomainException(
                'Cart item not found.'
            );
        }

        if (!$item['is_available']) {
            throw new DomainException(
                'Product is no longer available.'
            );
        }

        if ($quantity > (int) $item['stock']) {
            throw new DomainException(
                'Requested quantity exceeds available stock.'
            );
        }

        // Update quantity
        $stmt = $pdo->prepare("
            UPDATE cart_items
            SET quantity = ?
            WHERE cart_item_id = ?
            AND cart_id = ?
        ");

        $stmt->execute([
            $quantity,
            $cartItemId,
            $cartId
        ]);

        $pdo->commit();

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}


// Remove product from shopping cart
function removeCartItem(
    PDO $pdo,
    int $cartItemId
): void {

    $cartId = getCurrentCartId($pdo);

    if ($cartId === null) {
        throw new DomainException(
            'Shopping cart not found.'
        );
    }

    $stmt = $pdo->prepare("
        DELETE FROM cart_items
        WHERE cart_item_id = ?
        AND cart_id = ?
    ");

    $stmt->execute([
        $cartItemId,
        $cartId
    ]);

    if ($stmt->rowCount() === 0) {
        throw new DomainException(
            'Cart item not found.'
        );
    }
}

// Transfer guest cart to member account
function mergeGuestCart(
    PDO $pdo,
    string $guestSessionId,
    int $userId
): bool {

    $adjusted = false;

    $pdo->beginTransaction();

    try {

        // Find and lock guest cart
        $stmt = $pdo->prepare("
            SELECT cart_id
            FROM carts
            WHERE session_id = ?
            AND user_id IS NULL
            FOR UPDATE
        ");

        $stmt->execute([$guestSessionId]);

        $guestCartId = $stmt->fetchColumn();

        if ($guestCartId === false) {
            $pdo->commit();
            return false;
        }

        // Find or create member cart
        $stmt = $pdo->prepare("
            INSERT INTO carts (user_id)
            VALUES (?)
            ON DUPLICATE KEY UPDATE
                cart_id = LAST_INSERT_ID(cart_id)
        ");

        $stmt->execute([$userId]);

        $memberCartId = (int) $pdo->lastInsertId();

        // Retrieve guest cart products
        $stmt = $pdo->prepare("
            SELECT product_id, quantity
            FROM cart_items
            WHERE cart_id = ?
            ORDER BY product_id
            FOR UPDATE
        ");

        $stmt->execute([$guestCartId]);

        $guestItems = $stmt->fetchAll();

        foreach ($guestItems as $item) {

            $productId = (int) $item['product_id'];

            // Check current product stock
            $stmt = $pdo->prepare("
                SELECT stock, is_available
                FROM products
                WHERE product_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$productId]);

            $product = $stmt->fetch();

            if (
                !$product ||
                !$product['is_available'] ||
                (int) $product['stock'] < 1
            ) {
                $adjusted = true;
                continue;
            }

            // Check existing member quantity
            $stmt = $pdo->prepare("
                SELECT quantity
                FROM cart_items
                WHERE cart_id = ?
                AND product_id = ?
                FOR UPDATE
            ");

            $stmt->execute([
                $memberCartId,
                $productId
            ]);

            $existing = (int) $stmt->fetchColumn();

            $requested =
                $existing + (int) $item['quantity'];

            $newQuantity = min(
                $requested,
                (int) $product['stock']
            );

            if ($newQuantity < $requested) {
                $adjusted = true;
            }

            // Insert or merge cart item
            $stmt = $pdo->prepare("
                INSERT INTO cart_items
                    (cart_id, product_id, quantity)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    quantity = VALUES(quantity)
            ");

            $stmt->execute([
                $memberCartId,
                $productId,
                $newQuantity
            ]);
        }

        // Delete old guest cart
        $stmt = $pdo->prepare("
            DELETE FROM carts
            WHERE cart_id = ?
            AND user_id IS NULL
        ");

        $stmt->execute([$guestCartId]);

        $pdo->commit();

        return $adjusted;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}