<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
requireCustomer();

$uid = (int)$_SESSION['user_id'];

// Delete reminder
if (isset($_GET['delete'])) {
    $rid = (int)$_GET['delete'];
    $conn->query("DELETE FROM reminders WHERE id=$rid AND user_id=$uid");
    flashSet('cal', 'Reminder deleted.', 'success');
    header('Location: my-calendar.php'); exit;
}

// Add/Edit reminder
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = (int)($_POST['id'] ?? 0);
    $title       = sanitize($conn, $_POST['title'] ?? '');
    $occasion    = sanitize($conn, $_POST['occasion'] ?? 'other');
    $remind_date = sanitize($conn, $_POST['remind_date'] ?? '');
    $notes       = sanitize($conn, $_POST['notes'] ?? '');

    if ($title && $remind_date) {
        if ($id) {
            $conn->query("UPDATE reminders SET title='$title', occasion='$occasion', remind_date='$remind_date', notes='$notes' WHERE id=$id AND user_id=$uid");
            flashSet('cal', 'Reminder updated!', 'success');
        } else {
            $conn->query("INSERT INTO reminders (user_id,title,occasion,remind_date,notes) VALUES ($uid,'$title','$occasion','$remind_date','$notes')");
            flashSet('cal', 'Reminder added! We\'ll remind you before the occasion. 🌸', 'success');
        }
        header('Location: my-calendar.php'); exit;
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $editing = $conn->query("SELECT * FROM reminders WHERE id=$eid AND user_id=$uid")->fetch_assoc();
}

$reminders = $conn->query("SELECT * FROM reminders WHERE user_id=$uid ORDER BY remind_date ASC");

// Build calendar events JSON
$events = [];
while ($r = $reminders->fetch_assoc()) {
    $days = getDaysUntil($r['remind_date']);
    $color = $days <= 7 ? '#c0392b' : '#e8527a';
    $events[] = [
        'id'    => $r['id'],
        'title' => occasionLabel($r['occasion']) . ' — ' . $r['title'],
        'start' => $r['remind_date'],
        'backgroundColor' => $color,
        'borderColor'     => $color,
        'textColor'       => '#fff',
    ];
}

// Pre-load fixed occasions current year
$year = date('Y');
$fixed = [
    ['title' => "❤️ Valentine's Day",   'start' => "$year-02-14", 'backgroundColor' => '#f4c0d1', 'borderColor' => '#e8527a', 'textColor' => '#993556'],
    ['title' => '🎄 Christmas Eve',      'start' => "$year-12-24", 'backgroundColor' => '#eaf3de', 'borderColor' => '#3b6d11', 'textColor' => '#3b6d11'],
    ['title' => '🎁 Christmas Day',      'start' => "$year-12-25", 'backgroundColor' => '#eaf3de', 'borderColor' => '#3b6d11', 'textColor' => '#3b6d11'],
    ['title' => "🎆 New Year's Eve",     'start' => "$year-12-31", 'backgroundColor' => '#fbeaf0', 'borderColor' => '#e8527a', 'textColor' => '#993556'],
];

// Mother's Day = 2nd Sunday of May
$mayFirst = mktime(0,0,0,5,1,$year);
$dayOfWeek = date('w', $mayFirst);
$sundayOffset = (7 - $dayOfWeek) % 7;
$mothersDay = date('Y-m-d', mktime(0,0,0,5,1+$sundayOffset+7,$year));
$fixed[] = ['title'=>"🌸 Mother's Day",'start'=>$mothersDay,'backgroundColor'=>'#fbeaf0','borderColor'=>'#e8527a','textColor'=>'#993556'];

$allEvents = array_merge($events, $fixed);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Reminder Calendar — FloraPick</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link href="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/6.1.10/index.global.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/6.1.10/index.global.min.js"></script>
</head>
<body>
<?php include 'navbar.php'; ?>
<div style="max-width:1100px;margin:2rem auto;padding:0 1.5rem;">

    <div class="page-header">
        <h1 style="font-family:'Playfair Display',serif;">📅 My Reminder Calendar</h1>
        <button class="btn btn-primary" onclick="document.getElementById('reminder-form').scrollIntoView({behavior:'smooth'})">+ Add Reminder</button>
    </div>

    <?= flashHtml('cal') ?>

    <!-- Upcoming alerts -->
    <?php
    $conn->query("SET @dummy=0"); // reset
    $alertRes = $conn->query("SELECT * FROM reminders WHERE user_id=$uid AND remind_date >= CURDATE() AND remind_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY) ORDER BY remind_date ASC");
    if ($alertRes->num_rows > 0):
    ?>
    <div style="margin-bottom:1.5rem;">
        <div style="font-size:12px;font-weight:600;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">🔔 Coming Up (Next 14 Days)</div>
        <?php while($r = $alertRes->fetch_assoc()):
            $days = getDaysUntil($r['remind_date']);
        ?>
        <div class="reminder-alert">
            <div style="font-size:1.5rem;"><?= $days <= 3 ? '🚨' : '🌸' ?></div>
            <div style="flex:1;">
                <strong><?= htmlspecialchars($r['title']) ?></strong>
                <span style="color:var(--gray-400);font-size:12px;"> — <?= occasionLabel($r['occasion']) ?></span>
                <div style="font-size:12px;color:var(--gray-400);">
                    <?= date('F d, Y', strtotime($r['remind_date'])) ?>
                    <?php if ($days==0): ?>
                        <span style="color:var(--red);font-weight:600;"> — Today! 🎉</span>
                    <?php elseif ($days==1): ?>
                        <span style="color:var(--pink);font-weight:600;"> — Tomorrow!</span>
                    <?php else: ?>
                        <span> — In <?= $days ?> days</span>
                    <?php endif; ?>
                </div>
            </div>
            <a href="shop.php" class="btn btn-primary btn-sm">🌸 Order Flowers</a>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;">

        <!-- Calendar -->
        <div>
            <div class="card mb-3">
                <div id="my-calendar"></div>
            </div>

            <!-- Legend -->
            <div class="flex gap-2" style="flex-wrap:wrap;font-size:12px;">
                <span style="display:flex;align-items:center;gap:5px;">
                    <span style="width:12px;height:12px;background:#c0392b;border-radius:3px;"></span> Upcoming (≤7 days)
                </span>
                <span style="display:flex;align-items:center;gap:5px;">
                    <span style="width:12px;height:12px;background:#e8527a;border-radius:3px;"></span> My Reminders
                </span>
                <span style="display:flex;align-items:center;gap:5px;">
                    <span style="width:12px;height:12px;background:#f4c0d1;border-radius:3px;border:1px solid #e8527a;"></span> Fixed Holidays
                </span>
            </div>
        </div>

        <!-- Right Panel -->
        <div>
            <!-- All Reminders List -->
            <div class="card mb-3">
                <div class="card-header"><h2>My Reminders</h2></div>
                <?php
                $reminders->data_seek(0);
                if ($reminders->num_rows === 0):
                ?>
                <p style="color:var(--gray-400);font-size:13px;text-align:center;padding:1rem;">No reminders yet. Add one below! 🌸</p>
                <?php else: while($r = $reminders->fetch_assoc()):
                    $days = getDaysUntil($r['remind_date']);
                ?>
                <div style="padding:10px 0;border-bottom:1px solid var(--gray-100);font-size:13px;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
                        <div style="flex:1;">
                            <div style="font-weight:500;"><?= htmlspecialchars($r['title']) ?></div>
                            <div style="color:var(--gray-400);font-size:11px;"><?= occasionLabel($r['occasion']) ?> — <?= date('M d, Y', strtotime($r['remind_date'])) ?></div>
                            <?php if ($r['notes']): ?>
                            <div style="color:var(--gray-400);font-size:11px;font-style:italic;"><?= htmlspecialchars($r['notes']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="flex gap-1">
                            <a href="my-calendar.php?edit=<?= $r['id'] ?>" style="color:var(--pink);font-size:11px;text-decoration:none;font-weight:500;">Edit</a>
                            <a href="my-calendar.php?delete=<?= $r['id'] ?>" style="color:var(--red);font-size:11px;text-decoration:none;font-weight:500;" onclick="return confirm('Delete this reminder?')">Del</a>
                        </div>
                    </div>
                </div>
                <?php endwhile; endif; ?>
            </div>

            <!-- Add/Edit Form -->
            <div class="card" id="reminder-form">
                <div class="card-header"><h2><?= $editing ? '✏️ Edit Reminder' : '+ New Reminder' ?></h2></div>
                <form method="POST">
                    <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>"><?php endif; ?>
                    <div class="form-group">
                        <label>Title / Name *</label>
                        <input type="text" name="title" value="<?= htmlspecialchars($editing['title'] ?? '') ?>" placeholder="e.g. Mom's Birthday" required>
                    </div>
                    <div class="form-group">
                        <label>Occasion *</label>
                        <select name="occasion">
                            <?php foreach(['birthday','anniversary','valentines','mothers_day','christmas','other'] as $occ): ?>
                            <option value="<?= $occ ?>" <?= ($editing['occasion'] ?? '') == $occ ? 'selected' : '' ?>>
                                <?= occasionLabel($occ) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date *</label>
                        <input type="date" name="remind_date" value="<?= $editing['remind_date'] ?? '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <input type="text" name="notes" value="<?= htmlspecialchars($editing['notes'] ?? '') ?>" placeholder="e.g. Get red roses">
                    </div>
                    <div class="flex gap-1">
                        <button type="submit" class="btn btn-primary btn-sm"><?= $editing ? 'Update' : 'Add Reminder' ?></button>
                        <?php if ($editing): ?><a href="my-calendar.php" class="btn btn-secondary btn-sm">Cancel</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const cal = new FullCalendar.Calendar(document.getElementById('my-calendar'), {
        initialView: 'dayGridMonth',
        height: 480,
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listMonth' },
        events: <?= json_encode(array_values($allEvents)) ?>,
        eventClick: function(info) {
            const e = info.event;
            alert('📅 ' + e.title + '\n🗓 Date: ' + e.startStr);
        },
        dateClick: function(info) {
            document.querySelector('input[name="remind_date"]').value = info.dateStr;
            document.getElementById('reminder-form').scrollIntoView({behavior:'smooth'});
        }
    });
    cal.render();
});
</script>
</body>
</html>
