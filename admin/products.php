<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireAdmin();

$msg = '';

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM products WHERE id=$id");
    flashSet('products', 'Product deleted successfully.', 'success');
    header('Location: products.php'); exit;
}

// ADD / EDIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = (int)($_POST['id'] ?? 0);
    $name        = sanitize($conn, $_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $description = sanitize($conn, $_POST['description'] ?? '');
    $price       = (float)($_POST['price'] ?? 0);
    $stock       = (int)($_POST['stock'] ?? 0);
    $is_avail    = isset($_POST['is_available']) ? 1 : 0;

    $image = '';
    if (!empty($_FILES['image']['name'])) {
        $image = uploadImage($_FILES['image'], 'product');
        if (!$image) { $msg = 'Image upload failed. Use JPG/PNG/WEBP under 5MB.'; }
    }

    if (!$msg) {
        if ($id) {
            $img_clause = $image ? ", image='$image'" : '';
            $conn->query("UPDATE products SET name='$name', category_id=$category_id, description='$description', price=$price, stock=$stock, is_available=$is_avail$img_clause WHERE id=$id");
            flashSet('products', 'Product updated successfully.', 'success');
        } else {
            $conn->query("INSERT INTO products (name, category_id, description, price, stock, image, is_available) VALUES ('$name',$category_id,'$description',$price,$stock,'$image',$is_avail)");
            flashSet('products', 'Product added successfully.', 'success');
        }
        header('Location: products.php'); exit;
    }
}

// Edit mode
$editing = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $editing = $conn->query("SELECT * FROM products WHERE id=$eid")->fetch_assoc();
}

$categories = $conn->query("SELECT * FROM categories ORDER BY name");
$products   = $conn->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id ORDER BY p.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Products — FloraPick Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="layout-with-sidebar">
<?php include 'sidebar.php'; ?>
<div class="main-content">

    <div class="page-header">
        <h1>🌷 Products</h1>
        <button class="btn btn-primary" onclick="document.getElementById('product-form').scrollIntoView({behavior:'smooth'})">+ Add Product</button>
    </div>

    <?= flashHtml('products') ?>
    <?php if ($msg): ?><div style="background:#fcebeb;color:#a32d2d;border:1px solid #f7c1c1;border-radius:8px;padding:10px 16px;margin-bottom:16px;"><?= $msg ?></div><?php endif; ?>

    <!-- Product List -->
    <div class="card mb-3">
        <div class="card-header">
            <h2>All Products</h2>
            <input id="search-input" type="text" placeholder="Search products…" style="margin-left:auto;width:220px;padding:7px 12px;border:1px solid var(--gray-100);border-radius:8px;font-size:13px;">
        </div>
        <div class="table-wrap">
            <table id="data-table">
                <thead>
                    <tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php while($p = $products->fetch_assoc()): ?>
                <tr>
                    <td><img src="<?= getProductImage($p['image']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:6px;"></td>
                    <td style="font-weight:500;"><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= htmlspecialchars($p['cat_name'] ?? '—') ?></td>
                    <td><?= formatPrice($p['price']) ?></td>
                    <td>
                        <span style="color:<?= $p['stock'] < 5 ? 'var(--red)' : 'inherit' ?>;font-weight:<?= $p['stock'] < 5 ? '600' : '400' ?>;">
                            <?= $p['stock'] ?><?= $p['stock'] < 5 ? ' ⚠️' : '' ?>
                        </span>
                    </td>
                    <td><?= $p['is_available'] ? '<span class="badge badge-pink">Available</span>' : '<span class="badge" style="background:var(--gray-100);color:var(--gray-400);">Hidden</span>' ?></td>
                    <td>
                        <div class="flex gap-1">
                            <a href="products.php?edit=<?= $p['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                            <a href="products.php?delete=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete('Delete this product?')">Delete</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add / Edit Form -->
    <div class="card" id="product-form">
        <div class="card-header">
            <h2><?= $editing ? '✏️ Edit Product' : '+ Add New Product' ?></h2>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= $editing['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Product Name *</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($editing['name'] ?? '') ?>" required placeholder="e.g. Red Rose Dozen">
                </div>
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" required>
                        <option value="">Select category</option>
                        <?php
                        $categories->data_seek(0);
                        while($c = $categories->fetch_assoc()):
                        ?>
                        <option value="<?= $c['id'] ?>" <?= ($editing['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['name']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Price (₱) *</label>
                    <input type="number" name="price" step="0.01" value="<?= $editing['price'] ?? '' ?>" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label>Stock Quantity *</label>
                    <input type="number" name="stock" value="<?= $editing['stock'] ?? '' ?>" required placeholder="0">
                </div>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3" placeholder="Describe this product…"><?= htmlspecialchars($editing['description'] ?? '') ?></textarea>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label>Product Image <?= $editing ? '(leave blank to keep current)' : '' ?></label>
                    <input type="file" name="image" accept="image/*">
                    <?php if ($editing && $editing['image']): ?>
                    <img src="<?= getProductImage($editing['image']) ?>" style="height:60px;margin-top:6px;border-radius:6px;">
                    <?php endif; ?>
                </div>
                <div class="form-group" style="display:flex;align-items:center;gap:10px;padding-top:1.8rem;">
                    <input type="checkbox" name="is_available" id="is_available" <?= ($editing['is_available'] ?? 1) ? 'checked' : '' ?> style="width:auto;">
                    <label for="is_available" style="margin:0;">Show product on customer shop</label>
                </div>
            </div>

            <div class="flex gap-1">
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Product' : 'Add Product' ?></button>
                <?php if ($editing): ?>
                <a href="products.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

</div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
