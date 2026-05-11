<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireAdmin();

$reminders = $conn->query("SELECT r.*, u.name as customer_name FROM reminders r JOIN users u ON r.user_id=u.id ORDER BY r.remind_date ASC");
$events = [];
while($r = $reminders->fetch_assoc()) {
    $events[] = [
        'title' => $r['customer_name'] . ': ' . $r['title'],
        'start' => $r['remind_date'],
        'color' => '#e8527a',
        'textColor' => '#fff',
    ];
}
// Also add all delivery dates
$deliveries = $conn->query("SELECT o.id, o.delivery_date, u.name FROM orders o JOIN users u ON o.user_id=u.id WHERE o.delivery_date IS NOT NULL AND o.status != 'cancelled'");
while($d = $deliveries->fetch_assoc()) {
    $events[] = [
        'title' => '📦 Deliver to ' . $d['name'],
        'start' => $d['delivery_date'],
        'color' => '#3b6d11',
        'textColor' => '#fff',
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Calendar — FloraPick Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link href="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/6.1.10/index.global.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/6.1.10/index.global.min.js"></script>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="layout-with-sidebar">
<?php include 'sidebar.php'; ?>
<div class="main-content">
    <div class="page-header"><h1>📅 Calendar</h1></div>

    <div class="flex gap-1 mb-2">
        <span style="background:var(--pink-light);color:var(--pink);padding:4px 12px;border-radius:20px;font-size:12px;font-weight:500;">🌸 Customer Reminders</span>
        <span style="background:#eaf3de;color:#3b6d11;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:500;">📦 Deliveries</span>
    </div>

    <div class="card">
        <div id="admin-calendar"></div>
    </div>
</div>
</div>
<script src="../assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const cal = new FullCalendar.Calendar(document.getElementById('admin-calendar'), {
        initialView: 'dayGridMonth',
        height: 620,
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listMonth' },
        events: <?= json_encode(array_values($events)) ?>,
        eventClick: function(info) {
            alert(info.event.title + '\n' + info.event.startStr);
        }
    });
    cal.render();
});
</script>
</body>
</html>
