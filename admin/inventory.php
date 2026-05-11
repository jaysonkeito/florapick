<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireAdmin();

// Update stock
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)($_POST['product_id'] ?? 0);
    $change     = (int)($_POST['change_qty'] ?? 0);
    $reason     = sanitize($conn, $_POST['reason'] ?? '');

    if ($product_id && $change != 0) {
        $conn->query("UPDATE products SET stock = stock + ($change) WHERE id=$product_id");
        $conn->query("INSERT INTO inventory_log (product_id, change_qty, reason) VALUES ($product_id,$change,'$reason')");
        flashSet('inv', 'Inventory updated.', 'success');
        header('Location: inventory.php'); exit;
    }
}

$products = $conn->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id ORDER BY p.stock ASC");
$logs     = $conn->query("SELECT il.*, p.name as product_name FROM inventory_log il JOIN products p ON il.product_id=p.id ORDER BY il.logged_at DESC LIMIT 30");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Inventory — FloraPick Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="layout-with-sidebar">
<?php include 'sidebar.php'; ?>
<div class="main-content">
    <div class="page-header"><h1>📦 Inventory</h1></div>
    <?= flashHtml('inv') ?>

    <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;">
        <div>
            <div class="card mb-3">
                <div class="card-header"><h2>Stock Levels</h2></div>
                <div class="table-wrap">
                <table>
                    <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Adjust</th></tr></thead>
                    <tbody>
                    <?php while($p = $products->fetch_assoc()): ?>
                    <tr>
                        <td style="font-weight:500;"><?= htmlspecialchars($p['name']) ?></td>
                        <td><?= htmlspecialchars($p['cat_name'] ?? '—') ?></td>
                        <td><?= formatPrice($p['price']) ?></td>
                        <td>
                            <?php if ($p['stock'] < 5): ?>
                            <span style="background:var(--red-light);color:var(--red);padding:2px 8px;border-radius:20px;font-size:12px;font-weight:600;">⚠️ <?= $p['stock'] ?></span>
                            <?php else: ?>
                            <span style="background:var(--pink-light);color:var(--pink);padding:2px 8px;border-radius:20px;font-size:12px;"><?= $p['stock'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-secondary btn-sm" onclick="openAdjust(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['name'])) ?>', <?= $p['stock'] ?>)">
                                Update Stock
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
        <div>
            <div class="card">
                <div class="card-header"><h2>Recent Adjustments</h2></div>
                <?php while($l = $logs->fetch_assoc()): ?>
                <div style="padding:8px 0;border-bottom:1px solid var(--gray-100);font-size:13px;">
                    <div style="font-weight:500;"><?= htmlspecialchars($l['product_name']) ?></div>
                    <div style="color:<?= $l['change_qty'] >= 0 ? '#3b6d11' : '#a32d2d' ?>;font-weight:600;">
                        <?= $l['change_qty'] > 0 ? '+' : '' ?><?= $l['change_qty'] ?>
                    </div>
                    <div style="color:var(--gray-400);"><?= htmlspecialchars($l['reason'] ?: 'No reason') ?></div>
                    <div style="color:var(--gray-400);font-size:11px;"><?= date('M d, Y H:i', strtotime($l['logged_at'])) ?></div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>
</div>

<!-- Adjust Modal -->
<div id="adjust-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:200;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;padding:2rem;width:380px;box-shadow:0 8px 32px rgba(0,0,0,.15);">
        <h3 style="font-family:'Playfair Display',serif;margin-bottom:1rem;" id="modal-title">Adjust Stock</h3>
        <form method="POST">
            <input type="hidden" name="product_id" id="modal-product-id">
            <div class="form-group">
                <label>Current Stock: <strong id="modal-current">0</strong></label>
            </div>
            <div class="form-group">
                <label>Change Quantity (use - to decrease)</label>
                <input type="number" name="change_qty" placeholder="e.g. +10 or -5" required>
            </div>
            <div class="form-group">
                <label>Reason</label>
                <input type="text" name="reason" placeholder="e.g. New stock arrival, Damage, etc.">
            </div>
            <div class="flex gap-1">
                <button type="submit" class="btn btn-primary">Update</button>
                <button type="button" class="btn btn-secondary" onclick="closeAdjust()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
function openAdjust(id, name, stock) {
    document.getElementById('modal-product-id').value = id;
    document.getElementById('modal-title').textContent = 'Adjust: ' + name;
    document.getElementById('modal-current').textContent = stock;
    document.getElementById('adjust-modal').style.display = 'flex';
}
function closeAdjust() {
    document.getElementById('adjust-modal').style.display = 'none';
}
</script>
</body>
</html>
