<?php require_once 'includes/auth.php';
$u = require_role('member');
$s = $pdo->prepare("
    SELECT
        o.*,
        (
            SELECT p.payment_id
            FROM payments p
            WHERE p.order_id = o.order_id
            AND p.payment_status = 'Successful'
            ORDER BY p.payment_id DESC
            LIMIT 1
        ) AS successful_payment_id
    FROM orders o
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
");
$s->execute([$u['user_id']]);
$orders = $s->fetchAll();
page_start('My orders / Pesanan saya');
if (!$orders) echo '<p>No orders yet / Tiada pesanan.</p>';
foreach ($orders as $o) {
    echo '<section class="account-order"><h2>Order #' . e($o['order_id']) . '</h2><p>' . e($o['created_at']) . ' · RM ' . e($o['total_amount']) . ' · ' . e($o['order_status']) . '</p>';
    $s = $pdo->prepare('SELECT p.product_name,i.quantity,i.subtotal FROM order_items i JOIN products p ON p.product_id=i.product_id WHERE i.order_id=?');
    $s->execute([$o['order_id']]);
    foreach ($s as $i) echo '<p>' . e($i['product_name']) . ' × ' . e($i['quantity']) . ' — RM ' . e($i['subtotal']) . '</p>';
    $s = $pdo->prepare('SELECT new_status,changed_at FROM order_status_history WHERE order_id=? ORDER BY changed_at DESC');
    $s->execute([$o['order_id']]);
    foreach ($s as $h) echo '<p>' . e($h['changed_at']) . ': ' . e($h['new_status']) . '</p>';
    if (!empty($o['successful_payment_id'])) {
        echo '<p><a href="payment_result.php?payment_id=' .
            (int) $o['successful_payment_id'] .
            '">View Receipt / Lihat Resit</a></p>';
    }

    echo '</section>';
}
page_end();
