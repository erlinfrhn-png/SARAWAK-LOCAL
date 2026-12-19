
<?php

require_once __DIR__ . '/../includes/auth.php';

// Only administrators can delete products
$admin = require_role('admin');

// Deletion must use POST
check_post();

// Validate product ID
$productId = filter_var(
    $_POST['product_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$productId || $productId < 1) {
    http_response_code(400);
    exit('Invalid product ID.');
}

try {

    $pdo->beginTransaction();

    // Find and lock the product
    $stmt = $pdo->prepare("
        SELECT product_id, product_name
        FROM products
        WHERE product_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$productId]);

    $product = $stmt->fetch();

    if (!$product) {
        $pdo->rollBack();
        exit('Product not found.');
    }

    // Check whether product is used in historical orders
    $orderCheck = $pdo->prepare("
        SELECT COUNT(*)
        FROM order_items
        WHERE product_id = ?
    ");

    $orderCheck->execute([$productId]);

    $hasOrders = (int)$orderCheck->fetchColumn() > 0;

    // Check whether product exists in shopping carts
    $cartCheck = $pdo->prepare("
        SELECT COUNT(*)
        FROM cart_items
        WHERE product_id = ?
    ");

    $cartCheck->execute([$productId]);

    $hasCartItems = (int)$cartCheck->fetchColumn() > 0;

    if ($hasOrders || $hasCartItems) {

        // Preserve historical and cart records
        $delete = $pdo->prepare("
            UPDATE products
            SET is_available = 0
            WHERE product_id = ?
        ");

        $delete->execute([$productId]);

        $actionDescription =
            'Product marked unavailable instead of permanently deleted: '
            . $product['product_name'];

        $redirect = 'products.php?archived=1';
    } else {

        // Permanently delete an unreferenced product
        $delete = $pdo->prepare("
            DELETE FROM products
            WHERE product_id = ?
        ");

        $delete->execute([$productId]);

        $actionDescription =
            'Product permanently deleted: '
            . $product['product_name'];

        $redirect = 'products.php?deleted=1';
    }

    // Record administrator activity
    $audit = $pdo->prepare("
        INSERT INTO audit_logs
        (
            admin_user_id,
            action,
            table_name,
            record_id,
            description
        )
        VALUES (?, ?, ?, ?, ?)
    ");

    $audit->execute([
        $admin['user_id'],
        'DELETE_PRODUCT',
        'products',
        $productId,
        $actionDescription
    ]);

    $pdo->commit();

    go($redirect);
} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Delete product failed: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to delete product. Please try again.');
}
