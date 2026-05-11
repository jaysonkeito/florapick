<?php $current = basename($_SERVER['PHP_SELF']); ?>
<div class="sidebar">
    <div class="sidebar-label">Main</div>
    <a href="dashboard.php" class="<?= $current=='dashboard.php'?'active':'' ?>">📊 Dashboard</a>

    <div class="sidebar-label">Catalog</div>
    <a href="products.php" class="<?= $current=='products.php'?'active':'' ?>">🌷 Products</a>
    <a href="categories.php" class="<?= $current=='categories.php'?'active':'' ?>">🏷️ Categories</a>
    <a href="inventory.php" class="<?= $current=='inventory.php'?'active':'' ?>">📦 Inventory</a>

    <div class="sidebar-label">Orders</div>
    <a href="orders.php" class="<?= $current=='orders.php'?'active':'' ?>">🧾 All Orders</a>

    <div class="sidebar-label">Reports</div>
    <a href="reports.php" class="<?= $current=='reports.php'?'active':'' ?>">📈 Sales Reports</a>
    <a href="calendar.php" class="<?= $current=='calendar.php'?'active':'' ?>">📅 Calendar</a>
</div>
