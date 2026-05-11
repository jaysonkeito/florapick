<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'KEITOMySQL@07');
define('DB_NAME', 'florapick');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:2rem;color:#a32d2d;background:#fcebeb;border:1px solid #f7c1c1;border-radius:8px;margin:2rem;">
        <strong>Database Connection Failed:</strong> ' . $conn->connect_error . '
        <br><small>Check your MySQL server and credentials in includes/db.php</small>
    </div>');
}

$conn->set_charset('utf8mb4');
