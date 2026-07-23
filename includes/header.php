<?php
// includes/header.php
require_once __DIR__ . '/../config/config.php';
require_login();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($page_title) ? $page_title . ' - TK Nurusshobah' : 'Sistem Absensi TK Nurusshobah' ?></title>
  
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  <!-- Main CSS -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app-wrapper">
  <?php include __DIR__ . '/sidebar.php'; ?>
  
  <div class="main-wrapper">
    <!-- Top Navbar -->
    <header class="top-navbar">
      <div style="display: flex; align-items: center; gap: 14px;">
        <button class="toggle-sidebar-btn" id="toggleSidebar" title="Toggle Menu">
          <i class="fa-solid fa-bars"></i>
        </button>
        <div class="navbar-title">
          <h1><?= isset($page_title) ? htmlspecialchars($page_title) : 'Dashboard' ?></h1>
        </div>
      </div>
      
      <div class="navbar-date">
        <i class="fa-regular fa-calendar-days" style="color: var(--primary);"></i>
        <span><?= get_nama_hari(date('Y-m-d')) ?>, <?= format_tanggal_indo(date('Y-m-d')) ?></span>
      </div>
    </header>

    <!-- Main Content Area -->
    <main class="content-body">
      <?php display_flash_message(); ?>
