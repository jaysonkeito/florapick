<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireAdmin();

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM categories WHERE id=$id");
    flashSet('cat', 'Category deleted.', 'success');
    header('Location: categories.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int)($_POST['id'] ?? 0);
    $name = sanitize($conn, $_POST['name'] ?? '');
    if ($name) {
        if ($id) {
            $conn->query("UPDATE categories SET name='$name' WHERE id=$id");
            flashSet('cat', 'Category updated.', 'success');
        } else {
            $conn->query("INSERT INTO categories (name) VALUES ('$name')");
            flashSet('cat', 'Category added.', 'success');
        }
        header('Location: categories.php'); exit;
    }
}

$editing    = isset($_GET['edit']) ? $conn->query("SELECT * FROM categories WHERE id=".(int)$_GET['edit'])->fetch_assoc() : null;
$categories = $conn->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id GROUP BY c.id ORDER BY c.name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Categories — FloraPick Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="layout-with-sidebar">
<?php include 'sidebar.php'; ?>
<div class="main-content">
    <div class="page-header"><h1>🏷️ Categories</h1></div>
    <?= flashHtml('cat') ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="card">
            <div class="card-header"><h2>All Categories</h2></div>
            <table><thead><tr><th>Name</th><th>Products</th><th>Actions</th></tr></thead>
            <tbody>
            <?php while($c = $categories->fetch_assoc()): ?>
            <tr>
                <td style="font-weight:500;"><?= htmlspecialchars($c['name']) ?></td>
                <td><?= $c['product_count'] ?></td>
                <td><div class="flex gap-1">
                    <a href="categories.php?edit=<?= $c['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                    <a href="categories.php?delete=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete('Delete this category?')">Delete</a>
                </div></td>
            </tr>
            <?php endwhile; ?>
            </tbody></table>
        </div>
        <div class="card">
            <div class="card-header"><h2><?= $editing ? 'Edit Category' : 'Add Category' ?></h2></div>
            <form method="POST">
                <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>"><?php endif; ?>
                <div class="form-group">
                    <label>Category Name *</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($editing['name'] ?? '') ?>" required placeholder="e.g. Roses">
                </div>
                <div class="flex gap-1">
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Update' : 'Add Category' ?></button>
                    <?php if ($editing): ?><a href="categories.php" class="btn btn-secondary">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
