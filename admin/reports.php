<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireAdmin();

$from = sanitize($conn, $_GET['from'] ?? date('Y-m-01'));
$to   = sanitize($conn, $_GET['to']   ?? date('Y-m-d'));

// Summary stats for range
$summary = $conn->query("
    SELECT 
        COUNT(*) as total_orders,
        SUM(total) as revenue,
        SUM(CASE WHEN status='delivered' THEN total ELSE 0 END) as delivered_revenue,
        SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM orders
    WHERE DATE(created_at) BETWEEN '$from' AND '$to'
")->fetch_assoc();

// Daily sales
$dailySales = $conn->query("
    SELECT DATE(created_at) as day, COUNT(*) as orders, SUM(total) as revenue
    FROM orders
    WHERE DATE(created_at) BETWEEN '$from' AND '$to' AND status != 'cancelled'
    GROUP BY day ORDER BY day ASC
");

// Top products
$topProducts = $conn->query("
    SELECT p.name, SUM(oi.quantity) as total_qty, SUM(oi.quantity * oi.unit_price) as total_revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE DATE(o.created_at) BETWEEN '$from' AND '$to' AND o.status != 'cancelled'
    GROUP BY p.id ORDER BY total_revenue DESC LIMIT 10
");

$days = [];
$revenues = [];
$tmp = $dailySales;
while($row = $tmp->fetch_assoc()) {
    $days[] = date('M d', strtotime($row['day']));
    $revenues[] = (float)$row['revenue'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports — FloraPick Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="layout-with-sidebar">
<?php include 'sidebar.php'; ?>
<div class="main-content">

    <div class="page-header">
        <h1>📈 Sales Reports</h1>
    </div>

    <!-- Date filter -->
    <div class="card mb-3">
        <form method="GET" class="flex align-center gap-2" style="flex-wrap:wrap;">
            <div class="form-group" style="margin:0;">
                <label style="display:block;font-size:12px;margin-bottom:3px;">From</label>
                <input type="date" name="from" value="<?= $from ?>" style="padding:7px 10px;width:auto;">
            </div>
            <div class="form-group" style="margin:0;">
                <label style="display:block;font-size:12px;margin-bottom:3px;">To</label>
                <input type="date" name="to" value="<?= $to ?>" style="padding:7px 10px;width:auto;">
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top:16px;">Generate Report</button>
            <a href="reports.php" class="btn btn-secondary" style="margin-top:16px;">Reset</a>
        </form>
    </div>

    <!-- Summary -->
    <div class="stat-grid mb-3">
        <div class="stat-card">
            <div class="stat-label">Total Orders</div>
            <div class="stat-value"><?= $summary['total_orders'] ?></div>
        </div>
        <div class="stat-card" style="border-left:3px solid var(--pink);">
            <div class="stat-label">Total Revenue</div>
            <div class="stat-value" style="font-size:1.25rem;"><?= formatPrice($summary['revenue'] ?? 0) ?></div>
        </div>
        <div class="stat-card" style="border-left:3px solid #c0dd97;">
            <div class="stat-label">Delivered Revenue</div>
            <div class="stat-value" style="font-size:1.25rem;"><?= formatPrice($summary['delivered_revenue'] ?? 0) ?></div>
        </div>
        <div class="stat-card" style="border-left:3px solid #f7c1c1;">
            <div class="stat-label">Cancelled Orders</div>
            <div class="stat-value"><?= $summary['cancelled'] ?></div>
        </div>
    </div>

    <!-- Sales Chart -->
    <?php if (!empty($days)): ?>
    <div class="card mb-3">
        <div class="card-header"><h2>Daily Sales — <?= date('M d', strtotime($from)) ?> to <?= date('M d', strtotime($to)) ?></h2></div>
        <canvas id="sales-chart" height="100"></canvas>
    </div>
    <?php endif; ?>

    <!-- Top Products -->
    <div class="card">
        <div class="card-header"><h2>Top Selling Products</h2></div>
        <table><thead><tr><th>Rank</th><th>Product</th><th>Units Sold</th><th>Revenue</th></tr></thead>
        <tbody>
        <?php $rank = 1; while($p = $topProducts->fetch_assoc()): ?>
        <tr>
            <td>
                <span style="background:var(--pink-light);color:var(--pink);width:28px;height:28px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:13px;font-weight:600;"><?= $rank++ ?></span>
            </td>
            <td style="font-weight:500;"><?= htmlspecialchars($p['name']) ?></td>
            <td><?= $p['total_qty'] ?></td>
            <td style="font-weight:600;color:var(--pink);"><?= formatPrice($p['total_revenue']) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody></table>
    </div>

</div>
</div>
<script src="../assets/js/main.js"></script>
<?php if (!empty($days)): ?>
<script>
const ctx = document.getElementById('sales-chart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($days) ?>,
        datasets: [{
            label: 'Revenue (₱)',
            data: <?= json_encode($revenues) ?>,
            backgroundColor: 'rgba(232,82,122,.25)',
            borderColor: 'rgba(232,82,122,1)',
            borderWidth: 1.5,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { callback: v => '₱'+v.toLocaleString() } }
        }
    }
});
</script>
<?php endif; ?>
</body>
</html>
