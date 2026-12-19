<?php

require_once __DIR__ . '/../includes/auth.php';

$admin = require_role('admin');

// SEARCH FILTER
$keyword = trim($_GET['search'] ?? '');

$verification = $_GET['verification'] ?? 'all';

if (!in_array($verification, ['all', 'verified', 'unverified'], true)) {
    $verification = 'all';
}

// PAGINATION
$page = max(1, (int)($_GET['page'] ?? 1));

$perPage = 10;
$offset = ($page - 1) * $perPage;

// BUILD CONDITIONS
$conditions = ["role = 'member'"];
$params = [];

if ($keyword !== '') {

    $conditions[] = "
        (
            full_name LIKE :name
            OR email LIKE :email
            OR contact_number LIKE :phone
        )
    ";

    $params['name'] = "%$keyword%";
    $params['email'] = "%$keyword%";
    $params['phone'] = "%$keyword%";
}

if ($verification === 'verified') {
    $conditions[] = 'email_verified = 1';
}

if ($verification === 'unverified') {
    $conditions[] = 'email_verified = 0';
}

$whereClause = implode(' AND ', $conditions);

// TOTAL MEMBERS
$countSql = "
    SELECT COUNT(*)
    FROM users
    WHERE $whereClause
";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);

$totalMembers = (int)$countStmt->fetchColumn();

$totalPages = (int)ceil($totalMembers / $perPage);

// GET MEMBER INFORMATION
$sql = "
    SELECT
        user_id,
        full_name,
        email,
        contact_number,
        city,
        state,
        email_verified,
        created_at
    FROM users
    WHERE $whereClause
    ORDER BY created_at DESC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$members = $stmt->fetchAll();

// TOTAL VERIFIED MEMBERS
$verifiedCount = (int)$pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'member'
    AND email_verified = 1
")->fetchColumn();

// TOTAL UNVERIFIED MEMBERS
$unverifiedCount = (int)$pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'member'
    AND email_verified = 0
")->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Member Management | Sarawak Lokal</title>

    <link rel="stylesheet" href="admin.css">

    <style>
        .member-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .member-stat {
            background: white;
            padding: 22px;
            border-radius: 12px;
            border-left: 5px solid #245443;
        }

        .member-stat p {
            color: #777;
            margin-bottom: 10px;
        }

        .member-stat h2 {
            color: #245443;
            font-size: 26px;
        }

        .member-filter {
            margin-bottom: 25px;
        }

        .member-filter input,
        .member-filter select {
            min-width: 180px;
        }

        .member-verified,
        .member-unverified {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .member-verified {
            background: #e1f2e5;
            color: #245443;
        }

        .member-unverified {
            background: #fff0d8;
            color: #a56520;
        }

        .member-pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            margin-top: 25px;
        }

        .member-pagination a {
            background: #245443;
            color: white;
            padding: 9px 15px;
            border-radius: 6px;
            text-decoration: none;
        }

        .member-pagination span {
            color: #555;
        }

        @media (max-width: 600px) {
            .member-stats {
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

                <a href="members.php" class="active">Members</a>

                <a href="reports.php">Reports</a>

                <a href="audit_logs.php">Audit Logs</a>

                <a href="../index.php">View Website</a>

                <a href="../logout.php">Logout</a>

            </nav>

        </aside>

        <!-- MAIN CONTENT -->

        <main class="main-content">

            <div class="topbar">

                <div>

                    <h1>Member Management</h1>

                    <p>View and manage registered Sarawak Lokal members.</p>

                </div>

                <span class="admin-badge">Administrator</span>

            </div>

            <!-- STATISTICS -->

            <div class="member-stats">

                <div class="member-stat">

                    <p>Total Members</p>

                    <h2><?= $totalMembers ?></h2>

                </div>

                <div class="member-stat">

                    <p>Verified Members</p>

                    <h2><?= $verifiedCount ?></h2>

                </div>

                <div class="member-stat">

                    <p>Unverified Members</p>

                    <h2><?= $unverifiedCount ?></h2>

                </div>

            </div>

            <!-- MEMBER TABLE -->

            <section class="table-card">

                <h3>Registered Members</h3>

                <p style="color:#777; margin-bottom:20px;">
                    Showing <?= count($members) ?> of <?= $totalMembers ?> matching members.
                </p>

                <!-- SEARCH AND FILTER -->

                <form method="GET" class="filter-form member-filter">

                    <label>

                        Search Member

                        <input
                            type="text"
                            name="search"
                            placeholder="Name, email or phone..."
                            value="<?= e($keyword) ?>">

                    </label>

                    <label>

                        Email Verification

                        <select name="verification">

                            <option value="all"
                                <?= $verification === 'all' ? 'selected' : '' ?>>
                                All Members
                            </option>

                            <option value="verified"
                                <?= $verification === 'verified' ? 'selected' : '' ?>>
                                Verified
                            </option>

                            <option value="unverified"
                                <?= $verification === 'unverified' ? 'selected' : '' ?>>
                                Unverified
                            </option>

                        </select>

                    </label>

                    <button type="submit">Apply Filter</button>

                    <a href="members.php" class="reset-button">
                        Reset
                    </a>

                </form>

                <!-- TABLE -->

                <div class="table-scroll">

                    <table>

                        <thead>

                            <tr>

                                <th>ID</th>

                                <th>Full Name</th>

                                <th>Email</th>

                                <th>Contact Number</th>

                                <th>Location</th>

                                <th>Email Status</th>

                                <th>Registered Date</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!$members): ?>

                                <tr>

                                    <td colspan="7">
                                        No members found.
                                    </td>

                                </tr>

                            <?php else: ?>

                                <?php foreach ($members as $member): ?>

                                    <tr>

                                        <td>
                                            #<?= (int)$member['user_id'] ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= e($member['full_name']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= e($member['email']) ?>
                                        </td>

                                        <td>
                                            <?= e($member['contact_number']) ?>
                                        </td>

                                        <td>
                                            <?= e(
                                                trim(
                                                    ($member['city'] ?? '') .
                                                        ', ' .
                                                        ($member['state'] ?? ''),
                                                    ', '
                                                ) ?: '-'
                                            ) ?>
                                        </td>

                                        <td>

                                            <?php if ((int)$member['email_verified'] === 1): ?>

                                                <span class="member-verified">
                                                    Verified
                                                </span>

                                            <?php else: ?>

                                                <span class="member-unverified">
                                                    Unverified
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>
                                            <?= e($member['created_at'] ?? '-') ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <!-- PAGINATION -->

                <?php if ($totalPages > 1): ?>

                    <div class="member-pagination">

                        <?php if ($page > 1): ?>

                            <a href="?<?= e(http_build_query([
                                            'search' => $keyword,
                                            'verification' => $verification,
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
                                            'verification' => $verification,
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