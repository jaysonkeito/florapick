<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireCustomer();

$uid  = (int)$_SESSION['user_id'];
$user = getCurrentUser($conn);

$success = false;
$newOrderId = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delivery_address = sanitize($conn, $_POST['delivery_address'] ?? '');
    $delivery_date    = sanitize($conn, $_POST['delivery_date'] ?? '');
    $special_note     = sanitize($conn, $_POST['special_note'] ?? '');
    $items_json       = $_POST['items_json'] ?? '[]';
    $total            = (float)($_POST['total'] ?? 0);

    $items = json_decode($items_json, true);

    if ($delivery_address && $delivery_date && !empty($items) && $total > 0) {
        // Insert order
        $stmt = $conn->prepare("INSERT INTO orders (user_id, total, status, delivery_date, delivery_address, special_note) VALUES (?, ?, 'pending', ?, ?, ?)");
        $stmt->bind_param('idsss', $uid, $total, $delivery_date, $delivery_address, $special_note);
        $stmt->execute();
        $orderId = $conn->insert_id;

        foreach ($items as $item) {
            $pid   = (int)$item['id'];
            $qty   = (int)$item['qty'];
            $price = (float)$item['price'];
            $custom = $conn->real_escape_string($item['customization'] ?? '');
            $conn->query("INSERT INTO order_items (order_id, product_id, quantity, unit_price, customization) VALUES ($orderId,$pid,$qty,$price,'$custom')");
            // Deduct stock
            $conn->query("UPDATE products SET stock = stock - $qty WHERE id=$pid AND stock >= $qty");
        }

        $newOrderId = $orderId;
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout — FloraPick</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div style="max-width:820px;margin:2rem auto;padding:0 1.5rem;">

<?php if ($success): ?>
<!-- Success -->
<div style="text-align:center;padding:3rem 2rem;">
    <div style="font-size:4rem;margin-bottom:1rem;">🌸</div>
    <h1 style="font-family:'Playfair Display',serif;font-size:1.75rem;margin-bottom:.5rem;">Order Placed!</h1>
    <p style="color:var(--gray-400);margin-bottom:1.5rem;">Thank you! Your order #<?= $newOrderId ?> has been received and is being prepared.</p>
    <div class="flex gap-1" style="justify-content:center;flex-wrap:wrap;">
        <a href="track-order.php?id=<?= $newOrderId ?>" class="btn btn-primary">Track My Order</a>
        <a href="shop.php" class="btn btn-secondary">Continue Shopping</a>
    </div>
</div>
<script>
// Clear cart after successful order
if (window.Cart) Cart.clear();
else sessionStorage.removeItem('fp_cart');
</script>

<?php else: ?>
<div class="page-header">
    <h1 style="font-family:'Playfair Display',serif;">Checkout</h1>
    <a href="cart.php" style="color:var(--pink);font-size:13px;text-decoration:none;">← Back to Cart</a>
</div>

<div style="display:grid;grid-template-columns:1fr 300px;gap:1.5rem;">
    <!-- Checkout Form -->
    <div class="card">
        <div class="card-header"><h2>Delivery Details</h2></div>
        <form method="POST" id="checkout-form">
            <input type="hidden" name="items_json" id="items_json">
            <input type="hidden" name="total" id="total_hidden">

            <div class="form-group">
                <label>Full Name</label>
                <input type="text" value="<?= htmlspecialchars($user['name']) ?>" disabled style="background:var(--gray-50);">
            </div>
            <div class="form-group">
                <label>Delivery Address *</label>
                <textarea name="delivery_address" rows="3" required placeholder="House no., Street, Barangay, City"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Delivery Date *</label>
                    <input type="date" name="delivery_date" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" disabled style="background:var(--gray-50);">
                </div>
            </div>
            <div class="form-group">
                <label>Special Note / Message on Card</label>
                <textarea name="special_note" rows="2" placeholder="e.g. Please include a birthday card that says 'Happy Birthday Mama!'"></textarea>
            </div>

            <div style="background:var(--pink-light);border-radius:10px;padding:12px 16px;font-size:13px;margin-bottom:1rem;color:var(--gray-700);">
                💳 <strong>Payment:</strong> Cash on Delivery (COD). Please prepare the exact amount upon delivery.
            </div>

            <button type="submit" class="btn btn-primary" id="place-btn" style="width:100%;justify-content:center;" disabled>
                🌸 Place Order
            </button>
            <div id="empty-warning" style="color:var(--red);font-size:13px;margin-top:8px;text-align:center;display:none;">Your cart is empty. <a href="shop.php">Go shopping →</a></div>
        </form>
    </div>

    <!-- Order Summary -->
    <div>
        <div class="card" style="position:sticky;top:80px;">
            <div class="card-header"><h2>Your Items</h2></div>
            <div id="checkout-items" style="display:flex;flex-direction:column;gap:10px;margin-bottom:1rem;"></div>
            <div style="border-top:1px solid var(--gray-100);padding-top:10px;font-size:14px;display:flex;flex-direction:column;gap:6px;">
                <div class="flex justify-between"><span style="color:var(--gray-400);">Subtotal</span><span id="co-sub">—</span></div>
                <div class="flex justify-between"><span style="color:var(--gray-400);">Delivery</span><span>₱50.00</span></div>
                <div class="flex justify-between" style="font-weight:600;font-size:1rem;padding-top:6px;border-top:1px solid var(--gray-100);">
                    <span>Total</span><span id="co-total" style="color:var(--pink);">—</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const items = Cart.get();
    const itemsEl = document.getElementById('checkout-items');
    const btn = document.getElementById('place-btn');
    const warn = document.getElementById('empty-warning');

    if (items.length === 0) {
        itemsEl.innerHTML = '<div style="color:var(--gray-400);text-align:center;padding:1rem;">Cart is empty</div>';
        warn.style.display = 'block';
        return;
    }

    btn.disabled = false;

    items.forEach(item => {
        const el = document.createElement('div');
        el.style.cssText = 'display:flex;align-items:center;gap:10px;font-size:13px;';
        el.innerHTML = `
            <img src="../uploads/${item.image}" style="width:40px;height:40px;object-fit:cover;border-radius:6px;" onerror="this.src='../assets/img/placeholder.png'">
            <div style="flex:1;">
                <div style="font-weight:500;">${item.name}</div>
                ${item.customization ? `<div style="font-size:11px;color:var(--gray-400);">${item.customization}</div>` : ''}
            </div>
            <div style="font-weight:600;">x${item.qty}</div>
        `;
        itemsEl.appendChild(el);
    });

    const sub   = Cart.total();
    const total = sub + 50;
    document.getElementById('co-sub').textContent   = '₱' + sub.toLocaleString('en-PH',{minimumFractionDigits:2});
    document.getElementById('co-total').textContent = '₱' + total.toLocaleString('en-PH',{minimumFractionDigits:2});
    document.getElementById('items_json').value     = JSON.stringify(items);
    document.getElementById('total_hidden').value   = total;
});
</script>
<?php endif; ?>
</div>
</body>
</html>
