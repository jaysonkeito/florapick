<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireCustomer();

// Upcoming reminders (within 14 days)
$uid = (int)$_SESSION['user_id'];
$upcoming = $conn->query("SELECT * FROM reminders WHERE user_id=$uid AND remind_date >= CURDATE() AND remind_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY) ORDER BY remind_date ASC");

// Featured products
$featured = $conn->query("SELECT * FROM products WHERE is_available=1 ORDER BY RAND() LIMIT 6");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Home — FloraPick</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<!-- Hero -->
<div style="background:linear-gradient(135deg,var(--pink-light) 0%,#fff5f8 60%,var(--white) 100%);padding:3.5rem 2rem;text-align:center;border-bottom:1px solid var(--pink-mid);">
    <div style="font-size:3rem;margin-bottom:.5rem;">🌸</div>
    <h1 style="font-family:'Playfair Display',serif;font-size:2.2rem;color:var(--gray-900);margin-bottom:.75rem;">
        Fresh Flowers, Delivered with Love
    </h1>
    <p style="color:var(--gray-400);font-size:1rem;max-width:500px;margin:0 auto 1.5rem;">
        Browse our curated collection of roses, bouquets, and custom arrangements — perfect for every occasion.
    </p>
    <div class="flex gap-1" style="justify-content:center;flex-wrap:wrap;">
        <a href="shop.php" class="btn btn-primary" style="padding:10px 28px;">Browse Shop</a>
        <a href="customize.php" class="btn btn-secondary" style="padding:10px 28px;">Customize Bouquet</a>
    </div>
</div>

<div style="max-width:1100px;margin:0 auto;padding:2rem;">

    <!-- Upcoming Reminders -->
    <?php if ($upcoming->num_rows > 0): ?>
    <div style="margin-bottom:2rem;">
        <h2 style="font-family:'Playfair Display',serif;font-size:1.2rem;margin-bottom:1rem;">⏰ Upcoming Occasions</h2>
        <?php while($r = $upcoming->fetch_assoc()):
            $days = getDaysUntil($r['remind_date']);
        ?>
        <div class="reminder-alert">
            <div style="font-size:1.5rem;"><?= $days <= 3 ? '🔔' : '📅' ?></div>
            <div style="flex:1;">
                <strong><?= htmlspecialchars($r['title']) ?></strong> — <?= occasionLabel($r['occasion']) ?>
                <div style="font-size:12px;color:var(--gray-400);">
                    <?= date('F d, Y', strtotime($r['remind_date'])) ?>
                    <?php if ($days == 0): ?>
                    <span style="color:var(--red);font-weight:600;"> — Today!</span>
                    <?php elseif ($days == 1): ?>
                    <span style="color:var(--pink);font-weight:600;"> — Tomorrow!</span>
                    <?php else: ?>
                    <span> — In <?= $days ?> days</span>
                    <?php endif; ?>
                </div>
            </div>
            <a href="shop.php" class="btn btn-primary btn-sm">Order Now</a>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>

    <!-- Featured Products -->
    <div class="flex justify-between align-center mb-2">
        <h2 style="font-family:'Playfair Display',serif;font-size:1.2rem;">🌷 Featured Flowers</h2>
        <a href="shop.php" style="color:var(--pink);font-size:13px;font-weight:500;text-decoration:none;">View All →</a>
    </div>
    <div class="product-grid">
        <?php while($p = $featured->fetch_assoc()): ?>
        <div class="product-card" onclick="location.href='shop.php?product=<?= $p['id'] ?>'">
            <img src="<?= getProductImage($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
            <div class="product-info">
                <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                <div class="product-desc"><?= htmlspecialchars(substr($p['description'], 0, 70)) ?>...</div>
                <div class="flex justify-between align-center">
                    <div class="product-price"><?= formatPrice($p['price']) ?></div>
                    <button class="btn btn-primary btn-sm" onclick="event.stopPropagation();Cart.add(<?= $p['id'] ?>,'<?= addslashes($p['name']) ?>',<?= $p['price'] ?>,'<?= $p['image'] ?>')">Add to Cart</button>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <!-- Feature highlights -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1.25rem;margin-top:3rem;padding-top:2rem;border-top:1px solid var(--gray-100);">
        <div style="text-align:center;padding:1.5rem;">
            <div style="font-size:2rem;margin-bottom:.5rem;">🚀</div>
            <div style="font-weight:600;margin-bottom:.25rem;">Same-Day Delivery</div>
            <div style="font-size:13px;color:var(--gray-400);">Order before 2PM for same-day delivery within Cebu City</div>
        </div>
        <div style="text-align:center;padding:1.5rem;">
            <div style="font-size:2rem;margin-bottom:.5rem;">✂️</div>
            <div style="font-weight:600;margin-bottom:.25rem;">Custom Bouquets</div>
            <div style="font-size:13px;color:var(--gray-400);">Choose your flowers, colors, and style — we'll make it perfect</div>
        </div>
        <div style="text-align:center;padding:1.5rem;">
            <div style="font-size:2rem;margin-bottom:.5rem;">📅</div>
            <div style="font-weight:600;margin-bottom:.25rem;">Reminder Calendar</div>
            <div style="font-size:13px;color:var(--gray-400);">Never forget a birthday, anniversary, or Valentine's Day again</div>
        </div>
        <div style="text-align:center;padding:1.5rem;">
            <div style="font-size:2rem;margin-bottom:.5rem;">🌸</div>
            <div style="font-weight:600;margin-bottom:.25rem;">Fresh Daily</div>
            <div style="font-size:13px;color:var(--gray-400);">Every arrangement is prepared fresh on the day of delivery</div>
        </div>
    </div>
</div>

<script src="../assets/js/main.js"></script>
</body>
</html>
