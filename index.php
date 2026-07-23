<?php
// index.php
$page_title = "Dashboard Absensi";
require_once __DIR__ . '/includes/header.php';

$today = date('Y-m-d');

// 1. Total Siswa Aktif
$stmt_siswa = $pdo->query("SELECT COUNT(*) FROM siswa WHERE status = 'aktif'");
$total_siswa = $stmt_siswa->fetchColumn();

// 2. Total Kelas
$stmt_kelas = $pdo->query("SELECT COUNT(*) FROM kelas");
$total_kelas = $stmt_kelas->fetchColumn();

// 3. Rekap Absensi Hari Ini
$stmt_today = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
        SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit,
        SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin,
        SUM(CASE WHEN status = 'alpa' THEN 1 ELSE 0 END) as alpa,
        COUNT(*) as total_diabsen
    FROM absensi 
    WHERE tanggal = ?
");
$stmt_today->execute([$today]);
$rekap_today = $stmt_today->fetch();

$hadir_today = $rekap_today['hadir'] ?? 0;
$sakit_today = $rekap_today['sakit'] ?? 0;
$izin_today = $rekap_today['izin'] ?? 0;
$alpa_today = $rekap_today['alpa'] ?? 0;
$total_diabsen = $rekap_today['total_diabsen'] ?? 0;

// 4. Rekap Per Kelas Hari Ini
$stmt_rekap_kelas = $pdo->prepare("
    SELECT 
        k.id, k.nama_kelas, k.kelompok,
        COUNT(s.id) as total_siswa_kelas,
        SUM(CASE WHEN a.status = 'hadir' THEN 1 ELSE 0 END) as count_hadir,
        SUM(CASE WHEN a.status = 'sakit' THEN 1 ELSE 0 END) as count_sakit,
        SUM(CASE WHEN a.status = 'izin' THEN 1 ELSE 0 END) as count_izin,
        SUM(CASE WHEN a.status = 'alpa' THEN 1 ELSE 0 END) as count_alpa
    FROM kelas k
    LEFT JOIN siswa s ON s.id_kelas = k.id AND s.status = 'aktif'
    LEFT JOIN absensi a ON a.id_siswa = s.id AND a.tanggal = ?
    GROUP BY k.id
    ORDER BY k.kelompok ASC, k.nama_kelas ASC
");
$stmt_rekap_kelas->execute([$today]);
$rekap_kelas = $stmt_rekap_kelas->fetchAll();
?>

<!-- Metric Stats Cards -->
<div class="grid-stats">
  <div class="stat-card">
    <div class="stat-icon primary">
      <i class="fa-solid fa-children"></i>
    </div>
    <div class="stat-details">
      <h3><?= number_format($total_siswa) ?></h3>
      <p>Total Siswa Aktif</p>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon success">
      <i class="fa-solid fa-circle-check"></i>
    </div>
    <div class="stat-details">
      <h3><?= number_format($hadir_today) ?></h3>
      <p>Siswa Hadir Hari Ini</p>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon warning">
      <i class="fa-solid fa-notes-medical"></i>
    </div>
    <div class="stat-details">
      <h3><?= number_format($sakit_today + $izin_today) ?></h3>
      <p>Sakit & Izin Hari Ini</p>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon danger">
      <i class="fa-solid fa-user-xmark"></i>
    </div>
    <div class="stat-details">
      <h3><?= number_format($alpa_today) ?></h3>
      <p>Tanpa Keterangan (Alpa)</p>
    </div>
  </div>
</div>

<!-- Quick Action & Class Attendance Overview -->
<div class="card-panel">
  <div class="card-header">
    <div class="card-title">
      <i class="fa-solid fa-layer-group" style="color: var(--primary);"></i>
      <span>Ringkasan Kehadiran Per Kelas Hari Ini (<?= format_tanggal_indo($today) ?>)</span>
    </div>
    <div>
      <a href="<?= BASE_URL ?>/absensi.php" class="btn btn-primary">
        <i class="fa-solid fa-pen-to-square"></i> Input Absensi Hari Ini
      </a>
    </div>
  </div>

  <div class="table-responsive">
    <table class="custom-table">
      <thead>
        <tr>
          <th>No</th>
          <th>Nama Kelas</th>
          <th>Kelompok</th>
          <th>Total Siswa</th>
          <th>Hadir</th>
          <th>Sakit</th>
          <th>Izin</th>
          <th>Alpa</th>
          <th>Status Input</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rekap_kelas)): ?>
          <tr>
            <td colspan="10" style="text-align: center; color: var(--text-muted); padding: 20px;">
              Belum ada data kelas yang terdaftar.
            </td>
          </tr>
        <?php else: ?>
          <?php $no = 1; foreach ($rekap_kelas as $row): ?>
            <?php 
              $sudah_absen_semua = ($row['total_siswa_kelas'] > 0 && ($row['count_hadir'] + $row['count_sakit'] + $row['count_izin'] + $row['count_alpa']) >= $row['total_siswa_kelas']);
            ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><strong><?= htmlspecialchars($row['nama_kelas']) ?></strong></td>
              <td><span class="badge" style="background: #e2e8f0; color: #334155;">Kelompok <?= htmlspecialchars($row['kelompok']) ?></span></td>
              <td><?= number_format($row['total_siswa_kelas']) ?> Siswa</td>
              <td><span class="badge badge-hadir"><i class="fa-solid fa-check"></i> <?= $row['count_hadir'] ?></span></td>
              <td><span class="badge badge-sakit"><i class="fa-solid fa-bed"></i> <?= $row['count_sakit'] ?></span></td>
              <td><span class="badge badge-izin"><i class="fa-solid fa-envelope"></i> <?= $row['count_izin'] ?></span></td>
              <td><span class="badge badge-alpa"><i class="fa-solid fa-xmark"></i> <?= $row['count_alpa'] ?></span></td>
              <td>
                <?php if ($sudah_absen_semua): ?>
                  <span class="badge badge-hadir"><i class="fa-solid fa-circle-check"></i> Selesai</span>
                <?php else: ?>
                  <span class="badge badge-sakit"><i class="fa-solid fa-clock"></i> Belum Lengkap</span>
                <?php endif; ?>
              </td>
              <td>
                <a href="<?= BASE_URL ?>/absensi.php?id_kelas=<?= $row['id'] ?>&tanggal=<?= $today ?>" class="btn btn-secondary btn-sm">
                  <i class="fa-solid fa-pen"></i> Absen
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
