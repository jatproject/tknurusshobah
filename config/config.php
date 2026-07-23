<?php
// config/config.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set Timezone to Asia/Jakarta
date_default_timezone_set('Asia/Jakarta');

// Define Base URL dynamically
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script_name = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$base_dir = rtrim($script_name, '/');

define('BASE_URL', $protocol . $host . $base_dir);

require_once __DIR__ . '/database.php';

/**
 * Format date to Indonesian Format
 * Example: 2026-07-21 -> 21 Juli 2026
 */
function format_tanggal_indo($date_str) {
    if (!$date_str) return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $time = strtotime($date_str);
    $d = date('j', $time);
    $m = (int)date('n', $time);
    $y = date('Y', $time);
    return "{$d} " . $bulan[$m] . " {$y}";
}

/**
 * Format day name to Indonesian
 */
function get_nama_hari($date_str) {
    $hari = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];
    $day_en = date('l', strtotime($date_str));
    return $hari[$day_en] ?? $day_en;
}

/**
 * Sanitize input
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Flash message helper
 */
function set_flash_message($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

function display_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        $type = $flash['type'];
        $msg = $flash['message'];
        unset($_SESSION['flash_message']);
        
        $icon = 'info-circle';
        if ($type === 'success') $icon = 'check-circle';
        if ($type === 'danger') $icon = 'exclamation-circle';
        if ($type === 'warning') $icon = 'exclamation-triangle';

        echo "<div class='alert alert-{$type} fade-in' role='alert'>
                <i class='fa-solid fa-{$icon}'></i>
                <span>{$msg}</span>
                <button type='button' class='alert-close' onclick='this.parentElement.remove()'>&times;</button>
              </div>";
    }
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Require Login
 */
function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/**
 * Require Admin Role
 */
function require_admin() {
    require_login();
    if ($_SESSION['user_role'] !== 'admin') {
        set_flash_message('danger', 'Akses ditolak! Halaman ini hanya untuk Administrator.');
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}
