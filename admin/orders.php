<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireAdmin();

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id     = (int)$_POST['order_id'];
    $status = sanitize($conn, $_POST['status']);
    $conn->query("UPDATE orders SET status='$status' WHERE id=$id");
    flashSet('orders', 'Order status updated.', 'success');
    header('Location: orders.php'); exit;
}

// View single order
$viewOrder = null;
$orderItems = null;
if (isset($_GET['view'])) {
    $vid = (int)$_GET['view'];
    $viewOrder = $conn->query("SELECT o.*, u.name as customer_name, u.email, u.phone FROM orders o JOIN users u ON o.user_id=u.id WHERE o.id=$vid")->fetch_assoc();
    if ($viewOrder) {
        $orderItems = $conn->query("SELECT oi.*, p.name as product_name, p.image FROM order_items oi JOIN products p ON oi.product_id=p.id WHERE oi.order_id=$vid");
    }
}

$statusFilter = sanitize($conn, $_GET['status'] ?? '');
$where = $statusFilter ? "WHERE o.status='$statusFilter'" : '';
$orders = $conn->query("SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id=u.id $where ORDER BY o.created_at DESC");

$statuses = ['pending','confirmed','preparing','out_for_delivery','delivered','cancelled'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Orders — FloraPick Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="layout-with-sidebar">
<?php include 'sidebar.php'; ?>
<div class="main-content">

    <?php if ($viewOrder): ?>
    <!-- Single Order View -->
    <div class="page-header">
        <h1>Order #<?= $viewOrder['id'] ?></h1>
        <a href="orders.php" class="btn btn-secondary">← Back to Orders</a>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
        <div class="card">
            <div class="card-header"><h2>Customer Info</h2></div>
            <p><strong>Name:</strong> <?= htmlspecialchars($viewOrder['customer_name']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($viewOrder['email']) ?></p>
            <p><strong>Phone:</strong> <?= htmlspecialchars($viewOrder['phone'] ?: '—') ?></p>
            <p><strong>Delivery Address:</strong> <?= htmlspecialchars($viewOrder['delivery_address'] ?: '—') ?></p>
            <?php if ($viewOrder['special_note']): ?>
            <p style="margin-top:8px;background:var(--pink-light);padding:8px 12px;border-radius:8px;font-size:13px;">
                💬 Note: <?= htmlspecialchars($viewOrder['special_note']) ?>
            </p>
            <?php endif; ?>
        </div>
        <div class="card">
            <div class="card-header"><h2>Update Status</h2></div>
            <p><strong>Current:</strong> <?= statusBadge($viewOrder['status']) ?></p>
            <p><strong>Delivery Date:</strong> <?= $viewOrder['delivery_date'] ? date('M d, Y', strtotime($viewOrder['delivery_date'])) : '—' ?></p>
            <form method="POST" style="margin-top:1rem;">
                <input type="hidden" name="order_id" value="<?= $viewOrder['id'] ?>">
                <input type="hidden" name="update_status" value="1">
                <div class="form-group">
                    <label>Change Status</label>
                    <select name="status">
                        <?php foreach($statuses as $s): ?>
                        <option value="<?= $s ?>" <?= $viewOrder['status']==$s?'selected':'' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Update Status</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Order Items</h2></div>
        <table><thead><tr><th>Product</th><th>Customization</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
        <tbody>
        <?php while($item = $orderItems->fetch_assoc()): ?>
        <tr>
            <td>
                <div class="flex align-center gap-1">
                    <img src="<?= getProductImage($item['image']) ?>" style="width:40px;height:40px;object-fit:cover;border-radius:6px;">
                    <span><?= htmlspecialchars($item['product_name']) ?></span>
                </div>
            </td>
            <td style="font-size:12px;color:var(--gray-400);"><?= htmlspecialchars($item['customization'] ?: '—') ?></td>
            <td><?= $item['quantity'] ?></td>
            <td><?= formatPrice($item['unit_price']) ?></td>
            <td><?= formatPrice($item['unit_price'] * $item['quantity']) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody></table>
        <div style="text-align:right;padding:12px 14px;font-size:1.1rem;font-weight:600;border-top:1px solid var(--gray-100);">
            Total: <?= formatPrice($viewOrder['total']) ?>
        </div>
    </div>

    <?php else: ?>
    <!-- Orders List -->
    <div class="page-header"><h1>🧾 Orders</h1></div>
    <?= flashHtml('orders') ?>

    <!-- Filter -->
    <div class="flex gap-1 mb-2" style="flex-wrap:wrap;">
        <a href="orders.php" class="btn <?= !$statusFilter?'btn-primary':'btn-secondary' ?> btn-sm">All</a>
        <?php foreach($statuses as $s): ?>
        <a href="orders.php?status=<?= $s ?>" class="btn <?= $statusFilter==$s?'btn-primary':'btn-secondary' ?> btn-sm">
            <?= ucwords(str_replace('_',' ',$s)) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="table-wrap">
        <table id="data-table">
            <thead><tr><th>#ID</th><th>Customer</th><th>Total</th><th>Delivery Date</th><th>Status</th><th>Placed On</th><th>Action</th></tr></thead>
            <tbody>
            <?php while($o = $orders->fetch_assoc()): ?>
            <tr>
                <td style="font-weight:600;">#<?= $o['id'] ?></td>
                <td><?= htmlspecialchars($o['customer_name']) ?></td>
                <td><?= formatPrice($o['total']) ?></td>
                <td><?= $o['delivery_date'] ? date('M d, Y', strtotime($o['delivery_date'])) : '—' ?></td>
                <td><?= statusBadge($o['status']) ?></td>
                <td style="font-size:12px;color:var(--gray-400);"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
                <td>
                    <a href="orders.php?view=<?= $o['id'] ?>" class="btn btn-secondary btn-sm">View / Edit</a>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        </div>
    </div>
    <?php endif; ?>

</div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
