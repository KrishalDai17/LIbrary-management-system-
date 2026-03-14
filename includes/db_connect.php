<?php
// ============================================================
//  includes/db_connect.php
//  Database connection — update credentials if needed
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Default XAMPP user
define('DB_PASS', '');           // Default XAMPP password (empty)
define('DB_NAME', 'library_db');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("<div style='font-family:sans-serif;background:#fff0f0;color:#a00;padding:20px;border:1px solid #f00;margin:20px;border-radius:8px;'>
        <strong>Database Connection Failed!</strong><br>
        Error: " . mysqli_connect_error() . "<br><br>
        <strong>Fix:</strong> Open XAMPP, start Apache &amp; MySQL, then import <code>database.sql</code> in phpMyAdmin.
    </div>");
}

mysqli_set_charset($conn, 'utf8mb4');
?>
