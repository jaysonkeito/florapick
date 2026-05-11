<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isCustomer() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'customer';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'auth/login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . 'customer/home.php');
        exit;
    }
}

function requireCustomer() {
    requireLogin();
    if (!isCustomer()) {
        header('Location: ' . BASE_URL . 'admin/dashboard.php');
        exit;
    }
}

function getCurrentUser($conn) {
    if (!isLoggedIn()) return null;
    $id = (int)$_SESSION['user_id'];
    $result = $conn->query("SELECT * FROM users WHERE id = $id LIMIT 1");
    return $result->fetch_assoc();
}

function sanitize($conn, $val) {
    return $conn->real_escape_string(htmlspecialchars(trim($val)));
}

function flashSet($key, $message, $type = 'success') {
    $_SESSION['flash'][$key] = ['msg' => $message, 'type' => $type];
}

function flashGet($key) {
    if (isset($_SESSION['flash'][$key])) {
        $flash = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $flash;
    }
    return null;
}

function flashHtml($key) {
    $f = flashGet($key);
    if (!$f) return '';
    $color = $f['type'] === 'success' ? '#3b6d11' : ($f['type'] === 'error' ? '#a32d2d' : '#185fa5');
    $bg    = $f['type'] === 'success' ? '#eaf3de' : ($f['type'] === 'error' ? '#fcebeb' : '#e6f1fb');
    $border= $f['type'] === 'success' ? '#c0dd97' : ($f['type'] === 'error' ? '#f7c1c1' : '#b5d4f4');
    return "<div style='background:{$bg};color:{$color};border:1px solid {$border};border-radius:8px;padding:10px 16px;margin-bottom:16px;font-size:14px;'>{$f['msg']}</div>";
}
