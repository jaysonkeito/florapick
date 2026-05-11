<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireCustomer();

$catFilter = (int)($_GET['cat'] ?? 0);
$search    = sanitize($conn, $_GET['q'] ?? '');
$where = "WHERE p.is_available=1";
if ($catFilter) $where .= " AND p.category_id=$catFilter";
if ($search)    $where .= " AND p.name LIKE '%$search%'";

$categories = $conn->query("SELECT * FROM categories ORDER BY name");
$products   = $conn->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id $where ORDER BY p.name ASC");

// Single product view
$viewProduct = null;
if (isset($_GET['product'])) {
    $pid = (int)$_GET['product'];
    $viewProduct = $conn->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.id=$pid AND p.is_available=1")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shop — FloraPick</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<?php if ($viewProduct): ?>
<!-- Product Detail -->
<div style="max-width:900px;margin:2rem auto;padding:0 1.5rem;">
    <a href="shop.php" style="color:var(--pink);font-size:13px;font-weight:500;text-decoration:none;">← Back to Shop</a>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;margin-top:1.5rem;">
        <img src="<?= getProductImage($viewProduct['image']) ?>" style="width:100%;border-radius:16px;object-fit:cover;height:380px;">
        <div>
            <div style="color:var(--gray-400);font-size:13px;margin-bottom:.5rem;"><?= htmlspecialchars($viewProduct['cat_name'] ?? '') ?></div>
            <h1 style="font-family:'Playfair Display',serif;font-size:1.75rem;margin-bottom:.5rem;"><?= htmlspecialchars($viewProduct['name']) ?></h1>
            <div style="font-size:1.5rem;font-weight:600;color:var(--pink);margin-bottom:1rem;"><?= formatPrice($viewProduct['price']) ?></div>
            <p style="color:var(--gray-700);line-height:1.7;margin-bottom:1.5rem;"><?= htmlspecialchars($viewProduct['description']) ?></p>
            <div style="color:var(--gray-400);font-size:13px;margin-bottom:1rem;">
                Stock: <strong style="color:<?= $viewProduct['stock'] < 5 ? 'var(--red)' : 'var(--gray-900)' ?>;"><?= $viewProduct['stock'] ?> available</strong>
            </div>
            <?php if ($viewProduct['stock'] > 0): ?>
            <div class="flex gap-1" style="flex-wrap:wrap;">
                <button class="btn btn-primary" onclick="Cart.add(<?= $viewProduct['id'] ?>,'<?= addslashes($viewProduct['name']) ?>',<?= $viewProduct['price'] ?>,'<?= $viewProduct['image'] ?>');showToast('Added to cart!')">
                    🛒 Add to Cart
                </button>
                <a href="customize.php?base=<?= $viewProduct['id'] ?>" class="btn btn-secondary">✂️ Customize</a>
            </div>
            <?php else: ?>
            <span style="background:var(--red-light);color:var(--red);padding:8px 16px;border-radius:8px;font-weight:500;">Out of Stock</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Shop Listing -->
<div style="max-width:1100px;margin:0 auto;padding:2rem 1.5rem;">
    <div class="page-header">
        <h1 style="font-family:'Playfair Display',serif;">🌷 Our Flower Shop</h1>
    </div>

    <!-- Filter row -->
    <div class="flex gap-1 mb-3 align-center" style="flex-wrap:wrap;">
        <form method="GET" class="flex gap-1 align-center" style="flex:1;">
            <input type="text" name="q" placeholder="Search flowers…" value="<?= htmlspecialchars($search) ?>" style="flex:1;max-width:280px;padding:7px 12px;border:1px solid var(--gray-100);border-radius:8px;font-size:13px;">
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            <?php if ($search || $catFilter): ?><a href="shop.php" class="btn btn-secondary btn-sm">Clear</a><?php endif; ?>
        </form>
    </div>

    <div class="flex gap-1 mb-3" style="flex-wrap:wrap;">
        <a href="shop.php" class="btn <?= !$catFilter?'btn-primary':'btn-secondary' ?> btn-sm">All</a>
        <?php $categories->data_seek(0); while($c = $categories->fetch_assoc()): ?>
        <a href="shop.php?cat=<?= $c['id'] ?>" class="btn <?= $catFilter==$c['id']?'btn-primary':'btn-secondary' ?> btn-sm">
            <?= htmlspecialchars($c['name']) ?>
        </a>
        <?php endwhile; ?>
    </div>

    <?php if ($products->num_rows === 0): ?>
    <div style="text-align:center;padding:4rem;color:var(--gray-400);">
        <div style="font-size:3rem;margin-bottom:1rem;">🌸</div>
        <div>No flowers found. <a href="shop.php" style="color:var(--pink);">Clear filters</a></div>
    </div>
    <?php else: ?>
    <div class="product-grid">
        <?php while($p = $products->fetch_assoc()): ?>
        <div class="product-card" onclick="location.href='shop.php?product=<?= $p['id'] ?>'">
            <img src="<?= getProductImage($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
            <div class="product-info">
                <div style="font-size:11px;color:var(--gray-400);margin-bottom:3px;"><?= htmlspecialchars($p['cat_name'] ?? '') ?></div>
                <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                <div class="product-desc"><?= htmlspecialchars(substr($p['description'], 0, 65)) ?>…</div>
                <div class="flex justify-between align-center">
                    <div class="product-price"><?= formatPrice($p['price']) ?></div>
                    <?php if ($p['stock'] > 0): ?>
                    <button class="btn btn-primary btn-sm" onclick="event.stopPropagation();Cart.add(<?= $p['id'] ?>,'<?= addslashes($p['name']) ?>',<?= $p['price'] ?>,'<?= $p['image'] ?>')">
                        Add to Cart
                    </button>
                    <?php else: ?>
                    <span style="font-size:11px;color:var(--red);">Out of stock</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<script src="../assets/js/main.js"></script>
</body>
</html>
