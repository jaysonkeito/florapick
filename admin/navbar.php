<?php
$current = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <a class="navbar-brand" href="dashboard.php">
        <div class="brand-icon">🌸</div>
        FloraPick
    </a>
    <span style="font-size:12px;background:var(--pink-light);color:var(--pink);padding:3px 10px;border-radius:20px;font-weight:500;">Admin Panel</span>
    <div class="navbar-nav">
        <span style="font-size:14px;color:var(--gray-400);">👋 <?= htmlspecialchars($_SESSION['name'] ?? 'Admin') ?></span>
        <a href="../auth/logout.php" class="btn-logout">Sign Out</a>
    </div>
</nav>
