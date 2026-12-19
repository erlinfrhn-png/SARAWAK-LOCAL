<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/email.php';

$admin = require_role('admin');

$statuses = [
    'Pending Payment',
    'Confirmed',
    'Processing',
    'Completed',
    'Cancelled',
    'Failed'
];

$errors = [];

// ==========================================
// 1. UPDATE ORDER STATUS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_post();

    $id = filter_var(field('order_id'), FILTER_VALIDATE_INT);
    $status = field('status');

    if (!$id || !in_array($status, $statuses, true)) {

        $errors[] = 'Invalid order or status.';
    } else {

        try {

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT o.*, u.email
                FROM orders o
                JOIN users u ON u.user_id = o.user_id
                WHERE o.order_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$id]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                throw new RuntimeException('Order not found.');
            }

            $oldStatus = $order['order_status'];

            if ($oldStatus !== $status) {

                // Update order
                $stmt = $pdo->prepare("
                    UPDATE orders
                    SET order_status = ?
                    WHERE order_id = ?
                ");

                $stmt->execute([$status, $id]);

                // Save status history
                $stmt = $pdo->prepare("
                    INSERT INTO order_status_history
                    (order_id, changed_by, old_status, new_status, notes)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $id,
                    $admin['user_id'],
                    $oldStatus,
                    $status,
                    'Order status updated by administrator.'
                ]);

                // Save audit log
                $stmt = $pdo->prepare("
                    INSERT INTO audit_logs
                    (admin_user_id, action, table_name, record_id, description)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $admin['user_id'],
                    'UPDATE_ORDER_STATUS',
                    'orders',
                    $id,
                    "Order #$id changed from $oldStatus to $status."
                ]);

                $pdo->commit();

                // Send email after database transaction
                $emailSent = notify_order(
                    $order['email'],
                    $id,
                    $status
                );

                header('Location: admin_orders.php?updated=1&email=' .
                    ($emailSent ? 'sent' : 'failed'));
                exit;
            } else {

                $pdo->commit();

                header('Location: admin_orders.php?unchanged=1');
                exit;
            }
        } catch (Throwable $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($ex->getMessage());

            $errors[] = 'Unable to update order. Please try again.';
        }
    }
}

// ==========================================
// 2. NOTIFICATIONS
// ==========================================

$notice = '';

if (isset($_GET['updated'])) {

    $notice = ($_GET['email'] ?? '') === 'sent'
        ? 'Order updated successfully. Email accepted by mail system.'
        : 'Order updated successfully, but email was not sent.';
}

if (isset($_GET['unchanged'])) {
    $notice = 'No status changes were made.';
}

// ==========================================
// 3. SEARCH AND FILTER
// ==========================================

$keyword = trim($_GET['search'] ?? '');

$statusFilter = $_GET['status'] ?? '';

if (!in_array($statusFilter, $statuses, true)) {
    $statusFilter = '';
}

$conditions = [];
$params = [];

if ($keyword !== '') {

    $conditions[] = "
        (
            CAST(o.order_id AS CHAR) LIKE :order_id
            OR u.full_name LIKE :name
            OR u.email LIKE :email
        )
    ";

    $params['order_id'] = "%$keyword%";
    $params['name'] = "%$keyword%";
    $params['email'] = "%$keyword%";
}

if ($statusFilter !== '') {

    $conditions[] = "o.order_status = :status";

    $params['status'] = $statusFilter;
}

$where = $conditions
    ? 'WHERE ' . implode(' AND ', $conditions)
    : '';

// ==========================================
// 4. ORDER STATISTICS
// ==========================================

$totalOrders = (int)$pdo->query("
    SELECT COUNT(*) FROM orders
")->fetchColumn();

$pendingOrders = (int)$pdo->query("
    SELECT COUNT(*) FROM orders
    WHERE order_status = 'Pending Payment'
")->fetchColumn();

$processingOrders = (int)$pdo->query("
    SELECT COUNT(*) FROM orders
    WHERE order_status = 'Processing'
")->fetchColumn();

$completedOrders = (int)$pdo->query("
    SELECT COUNT(*) FROM orders
    WHERE order_status = 'Completed'
")->fetchColumn();

// ==========================================
// 5. RETRIEVE ORDERS
// ==========================================

$sql = "
    SELECT
        o.order_id,
        o.total_amount,
        o.order_status,
        o.created_at,
        u.full_name,
        u.email,
        u.contact_number

    FROM orders o

    INNER JOIN users u
        ON o.user_id = u.user_id

    $where

    ORDER BY o.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 6. ORDER ITEMS
// ==========================================

$itemStmt = $pdo->prepare("
    SELECT
        oi.product_id,
        oi.quantity,
        oi.unit_price,
        oi.subtotal,
        p.product_name
    FROM order_items oi
    LEFT JOIN products p
        ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Order Management | Sarawak Lokal</title>

    <link rel="stylesheet" href="admin/admin.css">

    <style>
        .order-status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            background: #e1f2e5;
            color: #245443;
        }

        .order-update {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .order-update select {
            padding: 9px;
            border: 1px solid #ddd;
            border-radius: 6px;
            min-width: 145px;
        }

        .order-update button {
            background: #245443;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 9px;
            cursor: pointer;
        }

        .order-details {
            margin-top: 8px;
        }

        .order-details summary {
            color: #245443;
            cursor: pointer;
            font-weight: bold;
        }

        .order-details p {
            font-size: 13px;
            line-height: 1.7;
        }

        .order-message {
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .order-success {
            background: #e1f2e5;
            color: #245443;
        }

        .order-error {
            background: #f9e2e2;
            color: #a33333;
        }

        .order-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .order-stats .stat-card {
            min-width: 0;
        }

        @media(max-width: 900px) {
            .order-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 600px) {
            .order-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>

</head>

<body>

    <div class="admin-layout">

        <!-- SIDEBAR -->

        <aside class="sidebar">

            <h2>SARAWAK <span>LOKAL.</span></h2>

            <p class="sidebar-label">ADMINISTRATION</p>

            <a href="admin/dashboard.php">Dashboard</a>

            <a href="admin_orders.php" class="active">Orders</a>

            <a href="admin/products.php">Products</a>

            <a href="admin/categories.php">Categories</a>

            <a href="admin/members.php">Members</a>

            <a href="admin/reports.php">Reports</a>

            <a href="admin/audit_logs.php">Audit Logs</a>

            <a href="index.php">View Website</a>

            <a href="logout.php">Logout</a>

        </aside>

        <!-- MAIN CONTENT -->

        <main class="main-content">

            <header class="topbar">

                <div>

                    <h1>Order Management</h1>

                    <p>View and manage customer orders.</p>

                </div>

                <span class="admin-badge">Administrator</span>

            </header>

            <?php if ($notice): ?>

                <p class="order-message order-success">
                    <?= e($notice) ?>
                </p>

            <?php endif; ?>

            <?php foreach ($errors as $error): ?>

                <p class="order-message order-error">
                    <?= e($error) ?>
                </p>

            <?php endforeach; ?>

            <!-- ORDER STATISTICS -->

            <div class="order-stats">

                <div class="stat-card">
                    <p>Total Orders</p>
                    <h2><?= $totalOrders ?></h2>
                </div>

                <div class="stat-card warning-card">
                    <p>Pending Payment</p>
                    <h2><?= $pendingOrders ?></h2>
                </div>

                <div class="stat-card">
                    <p>Processing</p>
                    <h2><?= $processingOrders ?></h2>
                </div>

                <div class="stat-card">
                    <p>Completed</p>
                    <h2><?= $completedOrders ?></h2>
                </div>

            </div>

            <!-- ORDER TABLE -->

            <section class="table-card">

                <h3>All Customer Orders</h3>

                <p style="color:#777; margin-bottom:20px;">
                    Total matching orders: <?= count($orders) ?>
                </p>

                <!-- SEARCH AND FILTER -->

                <form method="GET" class="filter-form">

                    <label>

                        Search Order

                        <input
                            type="text"
                            name="search"
                            placeholder="Order ID, customer or email"
                            value="<?= e($keyword) ?>">

                    </label>

                    <label>

                        Order Status

                        <select name="status">

                            <option value="">All Statuses</option>

                            <?php foreach ($statuses as $status): ?>

                                <option
                                    value="<?= e($status) ?>"
                                    <?= $statusFilter === $status ? 'selected' : '' ?>>

                                    <?= e($status) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </label>

                    <button type="submit">Apply Filter</button>

                    <a href="admin_orders.php" class="reset-button">
                        Reset
                    </a>

                </form>

                <div class="table-scroll">

                    <table>

                        <thead>

                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Contact</th>
                                <th>Amount</th>
                                <th>Order Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!$orders): ?>

                                <tr>
                                    <td colspan="7">
                                        No orders found.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($orders as $order): ?>

                                    <tr>

                                        <td>

                                            #<?= (int)$order['order_id'] ?>

                                            <details class="order-details">

                                                <summary>View Items</summary>

                                                <?php
                                                $itemStmt->execute([
                                                    $order['order_id']
                                                ]);

                                                $items = $itemStmt->fetchAll(
                                                    PDO::FETCH_ASSOC
                                                );
                                                ?>

                                                <?php foreach ($items as $item): ?>

                                                    <p>

                                                        <?= e(
                                                            $item['product_name']
                                                                ?? 'Product unavailable'
                                                        ) ?>

                                                        <br>

                                                        Quantity:
                                                        <?= (int)$item['quantity'] ?>

                                                        <br>

                                                        Subtotal: RM
                                                        <?= number_format(
                                                            (float)$item['subtotal'],
                                                            2
                                                        ) ?>

                                                    </p>

                                                <?php endforeach; ?>

                                            </details>

                                        </td>

                                        <td>

                                            <strong>
                                                <?= e($order['full_name']) ?>
                                            </strong>

                                            <br>

                                            <small>
                                                <?= e($order['email']) ?>
                                            </small>

                                        </td>

                                        <td>
                                            <?= e($order['contact_number']) ?>
                                        </td>

                                        <td>
                                            RM <?= number_format(
                                                    (float)$order['total_amount'],
                                                    2
                                                ) ?>
                                        </td>

                                        <td>
                                            <?= e($order['created_at']) ?>
                                        </td>

                                        <td>

                                            <span class="order-status">
                                                <?= e($order['order_status']) ?>
                                            </span>

                                        </td>

                                        <td>

                                            <form
                                                method="POST"
                                                class="order-update"
                                                onsubmit="return confirm('Update this order status?');">

                                                <?php token(); ?>

                                                <input
                                                    type="hidden"
                                                    name="order_id"
                                                    value="<?= (int)$order['order_id'] ?>">

                                                <select name="status" required>

                                                    <?php foreach ($statuses as $status): ?>

                                                        <option
                                                            value="<?= e($status) ?>"
                                                            <?= $order['order_status'] === $status
                                                                ? 'selected' : '' ?>>

                                                            <?= e($status) ?>

                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                                <button type="submit">
                                                    Update Status
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </main>

    </div>

</body>

</html>