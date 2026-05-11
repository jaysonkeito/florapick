<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireAdmin();

// Stats
$totalOrders   = $conn->query("SELECT COUNT(*) FROM orders")->fetch_row()[0];
$pendingOrders = $conn->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetch_row()[0];
$totalProducts = $conn->query("SELECT COUNT(*) FROM products")->fetch_row()[0];
$totalCustomers= $conn->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetch_row()[0];
$revenue       = $conn->query("SELECT SUM(total) FROM orders WHERE status='delivered'")->fetch_row()[0] ?? 0;
$lowStock      = $conn->query("SELECT COUNT(*) FROM products WHERE stock < 5")->fetch_row()[0];

// Recent orders
$recentOrders = $conn->query("
    SELECT o.*, u.name as customer_name 
    FROM orders o JOIN users u ON o.user_id=u.id 
    ORDER BY o.created_at DESC LIMIT 8
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — FloraPick Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="layout-with-sidebar">
<?php include 'sidebar.php'; ?>
<div class="main-content">

    <div class="page-header">
        <h1>Dashboard</h1>
        <span style="font-size:13px;color:var(--gray-400);">Welcome back, <?= htmlspecialchars($_SESSION['name']) ?> 🌸</span>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-icon">🧾</div>
            <div class="stat-label">Total Orders</div>
            <div class="stat-value"><?= $totalOrders ?></div>
        </div>
        <div class="stat-card" style="border-left:3px solid var(--pink);">
            <div class="stat-icon">⏳</div>
            <div class="stat-label">Pending Orders</div>
            <div class="stat-value" style="color:var(--pink);"><?= $pendingOrders ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🌷</div>
            <div class="stat-label">Products</div>
            <div class="stat-value"><?= $totalProducts ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-label">Customers</div>
            <div class="stat-value"><?= $totalCustomers ?></div>
        </div>
        <div class="stat-card" style="border-left:3px solid #c0dd97;">
            <div class="stat-icon">💰</div>
            <div class="stat-label">Revenue (Delivered)</div>
            <div class="stat-value" style="font-size:1.3rem;"><?= formatPrice($revenue) ?></div>
        </div>
        <div class="stat-card" style="border-left:3px solid <?= $lowStock>0?'#e8527a':'#c0dd97' ?>;">
            <div class="stat-icon">⚠️</div>
            <div class="stat-label">Low Stock Items</div>
            <div class="stat-value" style="color:<?= $lowStock>0?'var(--pink)':'inherit' ?>;"><?= $lowStock ?></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Recent Orders</h2>
            <a href="orders.php" class="btn btn-secondary btn-sm" style="margin-left:auto;">View All</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#ID</th><th>Customer</th><th>Amount</th><th>Delivery Date</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($o = $recentOrders->fetch_assoc()): ?>
                <tr>
                    <td style="font-weight:500;">#<?= $o['id'] ?></td>
                    <td><?= htmlspecialchars($o['customer_name']) ?></td>
                    <td><?= formatPrice($o['total']) ?></td>
                    <td><?= $o['delivery_date'] ? date('M d, Y', strtotime($o['delivery_date'])) : '—' ?></td>
                    <td><?= statusBadge($o['status']) ?></td>
                    <td>
                        <a href="orders.php?view=<?= $o['id'] ?>" class="btn btn-secondary btn-sm">View</a>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
