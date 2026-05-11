<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireCustomer();

$uid = (int)$_SESSION['user_id'];

// Single order track
$trackOrder = null;
$trackItems = null;
if (isset($_GET['id'])) {
    $oid = (int)$_GET['id'];
    $trackOrder = $conn->query("SELECT * FROM orders WHERE id=$oid AND user_id=$uid")->fetch_assoc();
    if ($trackOrder) {
        $trackItems = $conn->query("SELECT oi.*, p.name as product_name, p.image FROM order_items oi JOIN products p ON oi.product_id=p.id WHERE oi.order_id=$oid");
    }
}

$orders = $conn->query("SELECT * FROM orders WHERE user_id=$uid ORDER BY created_at DESC");

$statusSteps = ['pending','confirmed','preparing','out_for_delivery','delivered'];
function stepIndex($status) {
    global $statusSteps;
    $i = array_search($status, $statusSteps);
    return $i === false ? 0 : $i;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Orders — FloraPick</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div style="max-width:900px;margin:2rem auto;padding:0 1.5rem;">

<?php if ($trackOrder): ?>
<!-- Track Order -->
<div class="page-header">
    <h1 style="font-family:'Playfair Display',serif;">Track Order #<?= $trackOrder['id'] ?></h1>
    <a href="my-orders.php" style="color:var(--pink);font-size:13px;text-decoration:none;">← All Orders</a>
</div>

<?php if ($trackOrder['status'] !== 'cancelled'): ?>
<!-- Tracker -->
<div class="card mb-3">
    <div class="tracker">
        <?php
        $stepLabels = ['⏳ Pending','✅ Confirmed','🌸 Preparing','🚚 On the Way','🎉 Delivered'];
        $current = stepIndex($trackOrder['status']);
        foreach ($stepLabels as $i => $label):
        ?>
        <div class="tracker-step">
            <div class="tracker-dot <?= $i < $current ? 'done' : ($i == $current ? 'active' : '') ?>">
                <?= $i < $current ? '✓' : ($i == $current ? '●' : '') ?>
            </div>
            <div class="tracker-label"><?= $label ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php else: ?>
<div style="background:var(--red-light);color:var(--red);border:1px solid #f7c1c1;border-radius:10px;padding:12px 16px;margin-bottom:16px;">
    ❌ This order was cancelled.
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
    <div class="card">
        <div class="card-header"><h2>Order Info</h2></div>
        <p style="font-size:14px;margin-bottom:6px;"><strong>Status:</strong> <?= statusBadge($trackOrder['status']) ?></p>
        <p style="font-size:14px;margin-bottom:6px;"><strong>Delivery Date:</strong> <?= $trackOrder['delivery_date'] ? date('F d, Y', strtotime($trackOrder['delivery_date'])) : '—' ?></p>
        <p style="font-size:14px;margin-bottom:6px;"><strong>Address:</strong> <?= htmlspecialchars($trackOrder['delivery_address']) ?></p>
        <?php if ($trackOrder['special_note']): ?>
        <p style="font-size:13px;background:var(--pink-light);padding:8px 12px;border-radius:8px;margin-top:8px;">
            💬 <?= htmlspecialchars($trackOrder['special_note']) ?>
        </p>
        <?php endif; ?>
    </div>
    <div class="card">
        <div class="card-header"><h2>Payment</h2></div>
        <p style="font-size:14px;margin-bottom:6px;"><strong>Method:</strong> Cash on Delivery</p>
        <p style="font-size:14px;margin-bottom:6px;"><strong>Placed on:</strong> <?= date('F d, Y', strtotime($trackOrder['created_at'])) ?></p>
        <p style="font-size:1.25rem;font-weight:700;color:var(--pink);margin-top:8px;"><?= formatPrice($trackOrder['total']) ?></p>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2>Items Ordered</h2></div>
    <table><thead><tr><th>Product</th><th>Customization</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
    <tbody>
    <?php while($item = $trackItems->fetch_assoc()): ?>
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
        <td style="font-weight:600;"><?= formatPrice($item['unit_price'] * $item['quantity']) ?></td>
    </tr>
    <?php endwhile; ?>
    </tbody></table>
</div>

<?php else: ?>
<!-- Orders List -->
<div class="page-header">
    <h1 style="font-family:'Playfair Display',serif;">🧾 My Orders</h1>
</div>

<?php if ($orders->num_rows === 0): ?>
<div style="text-align:center;padding:4rem;color:var(--gray-400);">
    <div style="font-size:3rem;margin-bottom:1rem;">🌸</div>
    <div>You haven't placed any orders yet.</div>
    <a href="shop.php" class="btn btn-primary" style="margin-top:1rem;display:inline-flex;">Browse Shop</a>
</div>
<?php else: ?>
<div class="card">
    <div class="table-wrap">
    <table>
        <thead><tr><th>#Order</th><th>Items</th><th>Total</th><th>Delivery Date</th><th>Status</th><th>Placed</th><th></th></tr></thead>
        <tbody>
        <?php while($o = $orders->fetch_assoc()):
            $itemCount = $conn->query("SELECT COUNT(*) FROM order_items WHERE order_id={$o['id']}")->fetch_row()[0];
        ?>
        <tr>
            <td style="font-weight:600;">#<?= $o['id'] ?></td>
            <td><?= $itemCount ?> item<?= $itemCount!=1?'s':'' ?></td>
            <td style="font-weight:600;"><?= formatPrice($o['total']) ?></td>
            <td><?= $o['delivery_date'] ? date('M d, Y', strtotime($o['delivery_date'])) : '—' ?></td>
            <td><?= statusBadge($o['status']) ?></td>
            <td style="font-size:12px;color:var(--gray-400);"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
            <td>
                <a href="my-orders.php?id=<?= $o['id'] ?>" class="btn btn-primary btn-sm">Track</a>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
