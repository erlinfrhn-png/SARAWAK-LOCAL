<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/queries/cart.php';

// Validate POST and CSRF token
check_post();

$action = field('action');

$productId = filter_var(
    $_POST['product_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$cartItemId = filter_var(
    $_POST['cart_item_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$quantity = filter_var(
    $_POST['quantity'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$redirect = 'cart.php';

if ($action === 'add' && $productId !== false) {
    $redirect = 'product_details.php?id=' . $productId;
}

unset(
    $_SESSION['cart_success'],
    $_SESSION['cart_error']
);

try {

    switch ($action) {

        case 'add':

            if ($productId === false ||
                $quantity === false) {

                throw new DomainException(
                    'Invalid product or quantity.'
                );
            }

            addToCart(
                $pdo,
                $productId,
                $quantity
            );

            $_SESSION['cart_success'] =
                'Product successfully added to cart!';

            break;


        case 'update':

            if ($cartItemId === false ||
                $quantity === false) {

                throw new DomainException(
                    'Invalid item or quantity.'
                );
            }

            updateCartItem(
                $pdo,
                $cartItemId,
                $quantity
            );

            $_SESSION['cart_success'] =
                'Cart quantity successfully updated!';

            break;


        case 'remove':

            if ($cartItemId === false) {

                throw new DomainException(
                    'Invalid cart item.'
                );
            }

            removeCartItem(
                $pdo,
                $cartItemId
            );

            $_SESSION['cart_success'] =
                'Product removed from cart!';

            break;


        default:

            throw new DomainException(
                'Invalid cart action.'
            );
    }

} catch (DomainException $e) {

    $_SESSION['cart_error'] =
        $e->getMessage();

} catch (Throwable $e) {

    error_log($e->getMessage());

    $_SESSION['cart_error'] =
        'Unable to process cart request. Please try again.';
}

go($redirect);