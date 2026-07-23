<?php
// includes/sidebar.php
if (!defined('BASE_URL')) exit;

$current_page = basename($_SERVER['PHP_SELF']);
$user_name = $_SESSION['user_nama'] ?? 'User';
$user_role = $_SESSION['user_role'] ?? 'guru';
$initials = strtoupper(substr($user_name, 0, 2));
?>
<aside class="sidebar">
  <div class="sidebar-header">
    <div class="sidebar-logo">
      <i class="fa-solid fa-graduation-cap"></i>
    </div>
    <div class="sidebar-brand">
      <h2>TK Nurusshobah</h2>
      <p>Sistem Absensi Kelas</p>
    </div>
  </div>

  <div class="sidebar-menu">
    <div class="menu-label">Menu Utama</div>
    
    <a href="<?= BASE_URL ?>/index.php" class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>">
      <i class="fa-solid fa-house"></i>
      <span>Dashboard</span>
    </a>

    <a href="<?= BASE_URL ?>/absensi.php" class="nav-link <?= $current_page === 'absensi.php' ? 'active' : '' ?>">
      <i class="fa-solid fa-clipboard-user"></i>
      <span>Input Absensi</span>
    </a>

    <a href="<?= BASE_URL ?>/laporan.php" class="nav-link <?= $current_page === 'laporan.php' ? 'active' : '' ?>">
      <i class="fa-solid fa-chart-column"></i>
      <span>Laporan Rekap</span>
    </a>

    <div class="menu-label">Master Data</div>

    <a href="<?= BASE_URL ?>/siswa.php" class="nav-link <?= $current_page === 'siswa.php' ? 'active' : '' ?>">
      <i class="fa-solid fa-children"></i>
      <span>Data Siswa</span>
    </a>

    <a href="<?= BASE_URL ?>/kelas.php" class="nav-link <?= $current_page === 'kelas.php' ? 'active' : '' ?>">
      <i class="fa-solid fa-door-open"></i>
      <span>Data Kelas</span>
    </a>
  </div>

  <div class="sidebar-footer">
    <div class="user-profile">
      <div class="user-avatar">
        <?= $initials ?>
      </div>
      <div class="user-info">
        <div class="user-name" title="<?= htmlspecialchars($user_name) ?>"><?= htmlspecialchars($user_name) ?></div>
        <div class="user-role"><?= ucfirst($user_role) ?></div>
      </div>
      <a href="<?= BASE_URL ?>/logout.php" class="btn-logout" title="Keluar / Logout" onclick="return confirm('Apakah Anda yakin ingin keluar?')">
        <i class="fa-solid fa-right-from-bracket"></i>
      </a>
    </div>
  </div>
</aside>
