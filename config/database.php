<?php
// config/database.php
// Configuration & Database connection for TK Nurusshobah Attendance System

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'tk_nurusshobah';

try {
    $pdo = new PDO("mysql:host={$db_host};dbname={$db_name};charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // If database connection fails, provide helpful message
    die("<div style='font-family: sans-serif; padding: 20px; background: #fff3f3; color: #d32f2f; border: 1px solid #ffcdd2; border-radius: 8px; max-width: 600px; margin: 50px auto;'>
        <h3 style='margin-top:0;'>Gagal Terhubung ke Database MySQL</h3>
        <p><b>Pesan Error:</b> " . htmlspecialchars($e->getMessage()) . "</p>
        <p>Pastikan MySQL server di XAMPP sudah berjalan dan database <code>tk_nurusshobah</code> sudah di-import melalui phpMyAdmin.</p>
    </div>");
}
