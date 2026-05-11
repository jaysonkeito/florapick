<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireCustomer();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cart — FloraPick</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div style="max-width:900px;margin:2rem auto;padding:0 1.5rem;">

    <div class="page-header">
        <h1 style="font-family:'Playfair Display',serif;">🛒 Your Cart</h1>
    </div>

    <div style="display:grid;grid-template-columns:1fr 320px;gap:1.5rem;" id="cart-layout">
        <!-- Cart Items -->
        <div>
            <div class="card" id="cart-items-wrap">
                <div id="empty-msg" style="text-align:center;padding:3rem;color:var(--gray-400);display:none;">
                    <div style="font-size:3rem;margin-bottom:1rem;">🌸</div>
                    <div style="font-size:1rem;margin-bottom:.5rem;">Your cart is empty</div>
                    <a href="shop.php" class="btn btn-primary" style="margin-top:.5rem;">Browse Shop</a>
                </div>
                <table id="cart-table">
                    <thead>
                        <tr><th>Product</th><th>Customization</th><th>Price</th><th>Qty</th><th>Subtotal</th><th></th></tr>
                    </thead>
                    <tbody id="cart-tbody"></tbody>
                </table>
            </div>
        </div>

        <!-- Order Summary -->
        <div>
            <div class="card" style="position:sticky;top:80px;">
                <div class="card-header"><h2>Order Summary</h2></div>
                <div style="font-size:14px;display:flex;flex-direction:column;gap:8px;margin-bottom:1rem;">
                    <div class="flex justify-between"><span style="color:var(--gray-400);">Subtotal</span><span id="summary-sub">₱0.00</span></div>
                    <div class="flex justify-between"><span style="color:var(--gray-400);">Delivery Fee</span><span>₱50.00</span></div>
                    <div class="flex justify-between" style="font-size:1rem;font-weight:600;padding-top:8px;border-top:1px solid var(--gray-100);">
                        <span>Total</span><span id="summary-total" style="color:var(--pink);">₱50.00</span>
                    </div>
                </div>
                <a href="checkout.php" class="btn btn-primary" id="checkout-btn" style="width:100%;justify-content:center;text-align:center;">
                    Proceed to Checkout
                </a>
                <button onclick="Cart.clear();renderCart();" class="btn btn-secondary" style="width:100%;justify-content:center;margin-top:.5rem;">
                    Clear Cart
                </button>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
const DELIVERY_FEE = 50;

function renderCart() {
    const items = Cart.get();
    const tbody = document.getElementById('cart-tbody');
    const empty = document.getElementById('empty-msg');
    const table = document.getElementById('cart-table');
    const btn   = document.getElementById('checkout-btn');

    tbody.innerHTML = '';

    if (items.length === 0) {
        empty.style.display = 'block';
        table.style.display = 'none';
        btn.style.pointerEvents = 'none';
        btn.style.opacity = '.5';
        document.getElementById('summary-sub').textContent   = '₱0.00';
        document.getElementById('summary-total').textContent = '₱' + DELIVERY_FEE.toFixed(2);
        return;
    }

    empty.style.display = 'none';
    table.style.display = 'table';
    btn.style.pointerEvents = '';
    btn.style.opacity = '1';

    items.forEach((item, i) => {
        const sub = item.price * item.qty;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <div class="flex align-center gap-1">
                    <img src="../uploads/${item.image || ''}" style="width:44px;height:44px;object-fit:cover;border-radius:8px;" onerror="this.src='../assets/img/placeholder.png'">
                    <span style="font-weight:500;font-size:13px;">${item.name}</span>
                </div>
            </td>
            <td style="font-size:11px;color:var(--gray-400);max-width:140px;">${item.customization || '—'}</td>
            <td>₱${item.price.toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
            <td>
                <div class="flex align-center gap-1">
                    <button class="btn btn-secondary btn-sm" onclick="Cart.updateQty(${i},${item.qty-1});renderCart();">−</button>
                    <span style="min-width:24px;text-align:center;">${item.qty}</span>
                    <button class="btn btn-secondary btn-sm" onclick="Cart.updateQty(${i},${item.qty+1});renderCart();">+</button>
                </div>
            </td>
            <td style="font-weight:600;">₱${sub.toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
            <td><button class="btn btn-danger btn-sm" onclick="Cart.remove(${i});renderCart();">✕</button></td>
        `;
        tbody.appendChild(tr);
    });

    const subtotal = Cart.total();
    document.getElementById('summary-sub').textContent   = '₱' + subtotal.toLocaleString('en-PH',{minimumFractionDigits:2});
    document.getElementById('summary-total').textContent = '₱' + (subtotal + DELIVERY_FEE).toLocaleString('en-PH',{minimumFractionDigits:2});
}

document.addEventListener('DOMContentLoaded', renderCart);
</script>
</body>
</html>
