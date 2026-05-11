<?php $current = basename($_SERVER['PHP_SELF']); ?>
<nav class="navbar">
    <a class="navbar-brand" href="home.php">
        <div class="brand-icon">🌸</div>
        FloraPick
    </a>
    <div class="navbar-nav">
        <a href="home.php"      class="<?= $current=='home.php'?'active':'' ?>">Home</a>
        <a href="shop.php"      class="<?= $current=='shop.php'?'active':'' ?>">Shop</a>
        <a href="customize.php" class="<?= $current=='customize.php'?'active':'' ?>">Customize</a>
        <a href="my-orders.php" class="<?= $current=='my-orders.php'?'active':'' ?>">My Orders</a>
        <a href="my-calendar.php" class="<?= $current=='my-calendar.php'?'active':'' ?>">📅 Reminders</a>
        <a href="cart.php" style="position:relative;">
            🛒 Cart
            <span id="cart-count" class="cart-count" style="display:none;">0</span>
        </a>
        <span style="font-size:14px;color:var(--gray-400);">👤 <?= htmlspecialchars($_SESSION['name'] ?? '') ?></span>
        <a href="../auth/logout.php" class="btn-logout">Sign Out</a>
    </div>
</nav>
