<?php

require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

// ==========================================
// 1. SEARCH AND FILTER
// ==========================================

$keyword = trim($_GET['search'] ?? '');
$actionFilter = trim($_GET['action'] ?? '');
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

$allowedActions = [
    'ADD',
    'UPDATE',
    'DELETE',
    'CREATE_PRODUCT',
    'UPDATE_PRODUCT',
    'DELETE_PRODUCT'
];

$conditions = [];
$params = [];

if ($keyword !== '') {

    $conditions[] = "
        (
            a.description LIKE :description
            OR a.table_name LIKE :table_name
            OR a.action LIKE :search_action
        )
    ";

    $params['description'] = "%$keyword%";
    $params['table_name'] = "%$keyword%";
    $params['search_action'] = "%$keyword%";
}

if (in_array($actionFilter, $allowedActions, true)) {
    $conditions[] = "a.action = :action";
    $params['action'] = $actionFilter;
} else {
    $actionFilter = '';
}

// Validate date filters
if (
    $startDate !== '' &&
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)
) {
    $conditions[] = "a.created_at >= :start_date";
    $params['start_date'] = $startDate . ' 00:00:00';
} else {
    $startDate = '';
}

if (
    $endDate !== '' &&
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)
) {
    $conditions[] = "a.created_at < :end_date";
    $params['end_date'] = date(
        'Y-m-d',
        strtotime($endDate . ' +1 day')
    ) . ' 00:00:00';
} else {
    $endDate = '';
}

if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
    $conditions = ['1 = 0'];
    $params = [];
}

$where = $conditions
    ? 'WHERE ' . implode(' AND ', $conditions)
    : '';

// ==========================================
// 2. PAGINATION
// ==========================================

$page = max(1, (int)($_GET['page'] ?? 1));

$perPage = 10;
$offset = ($page - 1) * $perPage;

// ==========================================
// 3. TOTAL ACTIVITIES
// ==========================================

$countSql = "
    SELECT COUNT(*)
    FROM audit_logs a
    $where
";

$stmt = $pdo->prepare($countSql);
$stmt->execute($params);

$totalLogs = (int)$stmt->fetchColumn();

$totalPages = (int)ceil($totalLogs / $perPage);

// ==========================================
// 4. TOTAL ACTIVITY STATISTICS
// ==========================================

$totalActivities = (int)$pdo->query("
    SELECT COUNT(*) FROM audit_logs
")->fetchColumn();

$todayActivities = (int)$pdo->query("
    SELECT COUNT(*)
    FROM audit_logs
    WHERE DATE(created_at) = CURDATE()
")->fetchColumn();

// ==========================================
// 5. RETRIEVE AUDIT LOGS
// ==========================================

$sql = "
    SELECT
        a.log_id,
        a.admin_user_id,
        a.action,
        a.table_name,
        a.record_id,
        a.description,
        a.created_at,
        u.full_name AS admin_name

    FROM audit_logs a

    LEFT JOIN users u
        ON a.admin_user_id = u.user_id

    $where

    ORDER BY a.created_at DESC, a.log_id DESC

    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$logs = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1">

    <title>Audit Logs | Sarawak Lokal</title>

    <link rel="stylesheet" href="admin.css">

    <style>
        .audit-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .audit-stat {
            background: white;
            padding: 22px;
            border-radius: 12px;
            border-left: 5px solid #245443;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.04);
        }

        .audit-stat p {
            color: #777;
            margin-bottom: 10px;
        }

        .audit-stat h2 {
            color: #245443;
            font-size: 26px;
        }

        .audit-filter {
            margin-bottom: 25px;
        }

        .action-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            background: #e4eee7;
            color: #245443;
        }

        .audit-pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            margin-top: 25px;
        }

        .audit-pagination a {
            background: #245443;
            color: white;
            padding: 9px 15px;
            border-radius: 6px;
            text-decoration: none;
        }

        .audit-pagination span {
            color: #555;
        }

        @media (max-width: 600px) {
            .audit-stats {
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

            <nav>

                <a href="dashboard.php">Dashboard</a>
                <a href="../admin_orders.php">Orders</a>
                <a href="products.php">Products</a>
                <a href="categories.php">Categories</a>
                <a href="members.php">Members</a>
                <a href="reports.php">Reports</a>
                <a href="audit_logs.php" class="active">Audit Logs</a>
                <a href="../index.php">View Website</a>
                <a href="../logout.php">Logout</a>

            </nav>

        </aside>

        <!-- MAIN CONTENT -->

        <main class="main-content">

            <div class="topbar">

                <div>

                    <h1>Audit Logs</h1>

                    <p>Monitor administrator activities and system changes.</p>

                </div>

                <span class="admin-badge">Administrator</span>

            </div>

            <!-- STATISTICS -->

            <div class="audit-stats">

                <div class="audit-stat">

                    <p>Total Recorded Activities</p>

                    <h2><?= $totalActivities ?></h2>

                </div>

                <div class="audit-stat">

                    <p>Activities Today</p>

                    <h2><?= $todayActivities ?></h2>

                </div>

            </div>

            <!-- AUDIT TABLE -->

            <section class="table-card">

                <h3>Administrator Activity History</h3>

                <p style="color:#777; margin-bottom:20px;">
                    Showing <?= count($logs) ?> of <?= $totalLogs ?> matching records.
                </p>

                <!-- SEARCH AND FILTER -->

                <form method="GET" class="filter-form audit-filter">

                    <label>

                        Search Activity

                        <input
                            type="text"
                            name="search"
                            placeholder="Search description or table..."
                            value="<?= e($keyword) ?>">

                    </label>

                    <label>

                        Action

                        <select name="action">

                            <option value="">All Actions</option>

                            <?php foreach ($allowedActions as $action): ?>

                                <option
                                    value="<?= e($action) ?>"
                                    <?= $actionFilter === $action ? 'selected' : '' ?>>

                                    <?= e($action) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </label>

                    <label>

                        Start Date

                        <input
                            type="date"
                            name="start_date"
                            value="<?= e($startDate) ?>">

                    </label>

                    <label>

                        End Date

                        <input
                            type="date"
                            name="end_date"
                            value="<?= e($endDate) ?>">

                    </label>

                    <button type="submit">Apply Filters</button>

                    <a href="audit_logs.php" class="reset-button">
                        Reset
                    </a>

                </form>

                <!-- ACTIVITY TABLE -->

                <div class="table-scroll">

                    <table>

                        <thead>

                            <tr>
                                <th>Log ID</th>
                                <th>Administrator</th>
                                <th>Action</th>
                                <th>Table</th>
                                <th>Record ID</th>
                                <th>Description</th>
                                <th>Date & Time</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!$logs): ?>

                                <tr>
                                    <td colspan="7">
                                        No audit records found.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($logs as $log): ?>

                                    <tr>

                                        <td>
                                            #<?= (int)$log['log_id'] ?>
                                        </td>

                                        <td>
                                            <?= e($log['admin_name'] ?? 'Unknown Admin') ?>
                                        </td>

                                        <td>
                                            <span class="action-badge">
                                                <?= e($log['action']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= e($log['table_name']) ?>
                                        </td>

                                        <td>
                                            <?= $log['record_id'] !== null
                                                ? '#' . (int)$log['record_id']
                                                : '-' ?>
                                        </td>

                                        <td>
                                            <?= e($log['description'] ?? '-') ?>
                                        </td>

                                        <td>
                                            <?= e($log['created_at']) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <!-- PAGINATION -->

                <?php if ($totalPages > 1): ?>

                    <div class="audit-pagination">

                        <?php if ($page > 1): ?>

                            <a href="?<?= e(http_build_query([
                                            'search' => $keyword,
                                            'action' => $actionFilter,
                                            'start_date' => $startDate,
                                            'end_date' => $endDate,
                                            'page' => $page - 1
                                        ])) ?>">
                                Previous
                            </a>

                        <?php endif; ?>

                        <span>
                            Page <?= $page ?> of <?= $totalPages ?>
                        </span>

                        <?php if ($page < $totalPages): ?>

                            <a href="?<?= e(http_build_query([
                                            'search' => $keyword,
                                            'action' => $actionFilter,
                                            'start_date' => $startDate,
                                            'end_date' => $endDate,
                                            'page' => $page + 1
                                        ])) ?>">
                                Next
                            </a>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

</body>

</html>