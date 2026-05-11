<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireCustomer();

$products = $conn->query("SELECT * FROM products WHERE is_available=1 AND stock>0 ORDER BY name");
$baseProduct = null;
if (isset($_GET['base'])) {
    $bid = (int)$_GET['base'];
    $baseProduct = $conn->query("SELECT * FROM products WHERE id=$bid AND is_available=1")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customize Bouquet — FloraPick</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div style="max-width:900px;margin:2rem auto;padding:0 1.5rem;">

    <div class="page-header">
        <h1 style="font-family:'Playfair Display',serif;">✂️ Customize Your Bouquet</h1>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;">
        <!-- Customizer Form -->
        <div class="card">
            <div class="card-header"><h2>Build Your Arrangement</h2></div>

            <div class="form-group">
                <label>Base Flower / Product *</label>
                <select id="custom-product" onchange="updatePreview()">
                    <option value="">— Select a product —</option>
                    <?php while($p = $products->fetch_assoc()): ?>
                    <option value="<?= $p['id'] ?>"
                        data-name="<?= htmlspecialchars($p['name']) ?>"
                        data-price="<?= $p['price'] ?>"
                        data-image="<?= $p['image'] ?>"
                        <?= ($baseProduct && $baseProduct['id']==$p['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['name']) ?> — <?= formatPrice($p['price']) ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Wrapper / Paper Color</label>
                <select id="custom-wrapper">
                    <option value="Pink Wrapper">🌸 Pink Wrapper</option>
                    <option value="White Wrapper">🤍 White Wrapper</option>
                    <option value="Red Ribbon Wrap">❤️ Red Ribbon Wrap</option>
                    <option value="Kraft Paper">📦 Kraft Paper</option>
                    <option value="Gold Foil Wrap">✨ Gold Foil Wrap</option>
                    <option value="No Wrapper">No Wrapper</option>
                </select>
            </div>

            <div class="form-group">
                <label>Ribbon Color</label>
                <select id="custom-ribbon">
                    <option value="Pink Ribbon">Pink</option>
                    <option value="Red Ribbon">Red</option>
                    <option value="White Ribbon">White</option>
                    <option value="Gold Ribbon">Gold</option>
                    <option value="No Ribbon">No Ribbon</option>
                </select>
            </div>

            <div class="form-group">
                <label>Add-ons</label>
                <div style="display:flex;flex-direction:column;gap:6px;font-size:14px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:400;">
                        <input type="checkbox" id="addon-card" style="width:auto;"> 💌 Greeting Card (+₱50)
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:400;">
                        <input type="checkbox" id="addon-choco" style="width:auto;"> 🍫 Chocolate Box (+₱150)
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:400;">
                        <input type="checkbox" id="addon-bear" style="width:auto;"> 🧸 Stuff Toy (+₱200)
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:400;">
                        <input type="checkbox" id="addon-balloon" style="width:auto;"> 🎈 Balloon (+₱80)
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label>Personal Message</label>
                <textarea id="custom-message" rows="3" placeholder="e.g. Happy Birthday, love you so much! 🌸" style="width:100%;"></textarea>
            </div>

            <button class="btn btn-primary" onclick="addCustomToCart()" style="width:100%;justify-content:center;">
                🛒 Add Custom Bouquet to Cart
            </button>
        </div>

        <!-- Preview -->
        <div>
            <div class="card" id="preview-card">
                <div class="card-header"><h2>Preview</h2></div>
                <div id="preview-image" style="background:var(--off-white);border-radius:10px;height:200px;display:flex;align-items:center;justify-content:center;font-size:3rem;margin-bottom:1rem;">🌸</div>
                <h3 id="preview-name" style="font-family:'Playfair Display',serif;margin-bottom:.25rem;">Select a product</h3>
                <div id="preview-wrapper" style="font-size:13px;color:var(--gray-400);margin-bottom:4px;">Wrapper: —</div>
                <div id="preview-ribbon" style="font-size:13px;color:var(--gray-400);margin-bottom:4px;">Ribbon: —</div>
                <div id="preview-addons" style="font-size:13px;color:var(--gray-400);margin-bottom:12px;">Add-ons: None</div>
                <div style="font-size:1.25rem;font-weight:600;color:var(--pink);" id="preview-price">₱0.00</div>
            </div>

            <div class="card mt-2" style="background:var(--pink-light);border-color:var(--pink-mid);">
                <h3 style="font-family:'Playfair Display',serif;color:var(--pink);margin-bottom:.5rem;">💡 Customization Tips</h3>
                <ul style="list-style:none;font-size:13px;color:var(--gray-700);display:flex;flex-direction:column;gap:6px;">
                    <li>🌹 Red roses = love & romance</li>
                    <li>🌸 Pink roses = gratitude & admiration</li>
                    <li>🌻 Sunflowers = happiness & positivity</li>
                    <li>💐 Mixed bouquets = celebration & joy</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
const ADDON_PRICES = { 'addon-card': 50, 'addon-choco': 150, 'addon-bear': 200, 'addon-balloon': 80 };
const ADDON_LABELS = { 'addon-card': '💌 Greeting Card', 'addon-choco': '🍫 Chocolate Box', 'addon-bear': '🧸 Stuff Toy', 'addon-balloon': '🎈 Balloon' };

function updatePreview() {
    const sel = document.getElementById('custom-product');
    const opt = sel.options[sel.selectedIndex];
    const price = parseFloat(opt.getAttribute('data-price') || 0);
    const name = opt.getAttribute('data-name') || 'Select a product';
    const image = opt.getAttribute('data-image') || '';

    document.getElementById('preview-name').textContent = name;

    const imgEl = document.getElementById('preview-image');
    if (image && opt.value) {
        imgEl.innerHTML = `<img src="../uploads/${image}" style="width:100%;height:100%;object-fit:cover;border-radius:10px;" onerror="this.parentElement.innerHTML='🌸'">`;
    } else {
        imgEl.innerHTML = '🌸';
        imgEl.style.fontSize = '3rem';
    }

    document.getElementById('preview-wrapper').textContent = 'Wrapper: ' + document.getElementById('custom-wrapper').value;
    document.getElementById('preview-ribbon').textContent  = 'Ribbon: '  + document.getElementById('custom-ribbon').value;

    let addons = []; let extra = 0;
    Object.keys(ADDON_PRICES).forEach(id => {
        if (document.getElementById(id).checked) {
            addons.push(ADDON_LABELS[id]);
            extra += ADDON_PRICES[id];
        }
    });
    document.getElementById('preview-addons').textContent = 'Add-ons: ' + (addons.length ? addons.join(', ') : 'None');
    document.getElementById('preview-price').textContent = '₱' + (price + extra).toLocaleString('en-PH', {minimumFractionDigits:2});
}

['custom-wrapper','custom-ribbon','addon-card','addon-choco','addon-bear','addon-balloon'].forEach(id => {
    document.getElementById(id).addEventListener('change', updatePreview);
});

function addCustomToCart() {
    const sel = document.getElementById('custom-product');
    if (!sel.value) { showToast('Please select a product first.', 'error'); return; }
    const opt = sel.options[sel.selectedIndex];
    const basePrice = parseFloat(opt.getAttribute('data-price'));
    const name = opt.getAttribute('data-name');
    const image = opt.getAttribute('data-image');

    let addons = []; let extra = 0;
    Object.keys(ADDON_PRICES).forEach(id => {
        if (document.getElementById(id).checked) { addons.push(ADDON_LABELS[id]); extra += ADDON_PRICES[id]; }
    });

    const customNote = [
        document.getElementById('custom-wrapper').value,
        document.getElementById('custom-ribbon').value,
        addons.length ? 'Add-ons: ' + addons.join(', ') : '',
        document.getElementById('custom-message').value ? 'Msg: ' + document.getElementById('custom-message').value : ''
    ].filter(Boolean).join(' | ');

    Cart.add(sel.value, name + ' (Custom)', basePrice + extra, image, 1, customNote);
}

updatePreview();
</script>
</body>
</html>
