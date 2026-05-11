<?php
define('BASE_URL', '/florapick/');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . 'uploads/');

function formatPrice($amount) {
    return '₱' . number_format($amount, 2);
}

function statusBadge($status) {
    $map = [
        'pending'          => ['#faeeda','#854f0b','Pending'],
        'confirmed'        => ['#e6f1fb','#185fa5','Confirmed'],
        'preparing'        => ['#fbeaf0','#993556','Preparing'],
        'out_for_delivery' => ['#eaf3de','#3b6d11','Out for Delivery'],
        'delivered'        => ['#eaf3de','#27500a','Delivered'],
        'cancelled'        => ['#fcebeb','#791f1f','Cancelled'],
    ];
    $s = $map[$status] ?? ['#f1efe8','#5f5e5a', ucfirst($status)];
    return "<span style='background:{$s[0]};color:{$s[1]};padding:3px 10px;border-radius:20px;font-size:12px;font-weight:500;'>{$s[2]}</span>";
}

function uploadImage($file, $prefix = 'product') {
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    if (!in_array($file['type'], $allowed)) return false;
    if ($file['size'] > 5 * 1024 * 1024) return false;
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $prefix . '_' . uniqid() . '.' . $ext;
    $dest = UPLOAD_DIR . $filename;
    if (move_uploaded_file($file['tmp_name'], $dest)) return $filename;
    return false;
}

function getProductImage($image) {
    if ($image && file_exists(UPLOAD_DIR . $image)) {
        return UPLOAD_URL . $image;
    }
    return BASE_URL . 'assets/img/placeholder.png';
}

function getPaginationLinks($page, $totalPages, $baseUrl) {
    if ($totalPages <= 1) return '';
    $html = '<div style="display:flex;gap:6px;margin-top:16px;">';
    for ($i = 1; $i <= $totalPages; $i++) {
        $active = $i == $page ? 'background:#e8527a;color:#fff;' : 'background:var(--bg2,#f5f5f3);color:inherit;';
        $html .= "<a href='{$baseUrl}?page={$i}' style='{$active}padding:6px 12px;border-radius:6px;text-decoration:none;font-size:13px;'>{$i}</a>";
    }
    $html .= '</div>';
    return $html;
}

function occasionLabel($o) {
    $map = [
        'birthday'    => '🎂 Birthday',
        'anniversary' => '💍 Anniversary',
        'valentines'  => '❤️ Valentine\'s Day',
        'mothers_day' => '🌸 Mother\'s Day',
        'christmas'   => '🎄 Christmas',
        'other'       => '📅 Other',
    ];
    return $map[$o] ?? ucfirst($o);
}

function getDaysUntil($dateStr) {
    $today = new DateTime('today');
    $target = new DateTime($dateStr);
    $diff = $today->diff($target);
    if ($target < $today) return -1;
    return (int)$diff->days;
}
