<?php
// laporan.php
$page_title = "Laporan Rekapitulasi Absensi";
require_once __DIR__ . '/includes/header.php';

// Filter Parameter
$id_kelas = isset($_GET['id_kelas']) ? (int)$_GET['id_kelas'] : 0;
$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('n');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');

// List Classes
$stmt_kelas_list = $pdo->query("SELECT * FROM kelas ORDER BY kelompok ASC, nama_kelas ASC");
$kelas_list = $stmt_kelas_list->fetchAll();

if ($id_kelas === 0 && !empty($kelas_list)) {
    $id_kelas = $kelas_list[0]['id'];
}

// Info selected class
$selected_kelas = null;
if ($id_kelas > 0) {
    $stmt_kinfo = $pdo->prepare("SELECT * FROM kelas WHERE id = ?");
    $stmt_kinfo->execute([$id_kelas]);
    $selected_kelas = $stmt_kinfo->fetch();
}

$nama_bulan_indo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Query Recap per Student for selected class, month, and year
$rekap_siswa = [];
if ($id_kelas > 0) {
    $stmt_rekap = $pdo->prepare("
        SELECT 
            s.id, s.nis, s.nama_siswa, s.jenis_kelamin,
            SUM(CASE WHEN a.status = 'hadir' THEN 1 ELSE 0 END) as hadir,
            SUM(CASE WHEN a.status = 'sakit' THEN 1 ELSE 0 END) as sakit,
            SUM(CASE WHEN a.status = 'izin' THEN 1 ELSE 0 END) as izin,
            SUM(CASE WHEN a.status = 'alpa' THEN 1 ELSE 0 END) as alpa,
            COUNT(a.id) as total_pertemuan
        FROM siswa s
        LEFT JOIN absensi a ON a.id_siswa = s.id 
            AND MONTH(a.tanggal) = ? 
            AND YEAR(a.tanggal) = ?
        WHERE s.id_kelas = ? AND s.status = 'aktif'
        GROUP BY s.id
        ORDER BY s.nama_siswa ASC
    ");
    $stmt_rekap->execute([$bulan, $tahun, $id_kelas]);
    $rekap_siswa = $stmt_rekap->fetchAll();
}

// Calculate total statistics
$tot_hadir = 0;
$tot_sakit = 0;
$tot_izin = 0;
$tot_alpa = 0;
foreach ($rekap_siswa as $r) {
    $tot_hadir += $r['hadir'];
    $tot_sakit += $r['sakit'];
    $tot_izin += $r['izin'];
    $tot_alpa += $r['alpa'];
}
?>

<!-- Filter Panel -->
<div class="card-panel">
  <form method="GET" action="" class="filter-bar" style="margin-bottom: 0;">
    <div class="form-group" style="margin-bottom: 0; min-width: 200px;">
      <label class="form-label" for="id_kelas"><i class="fa-solid fa-door-open"></i> Pilih Kelas</label>
      <select name="id_kelas" id="id_kelas" class="form-control">
        <?php foreach ($kelas_list as $k): ?>
          <option value="<?= $k['id'] ?>" <?= $k['id'] == $id_kelas ? 'selected' : '' ?>>
            <?= htmlspecialchars($k['nama_kelas']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group" style="margin-bottom: 0; min-width: 150px;">
      <label class="form-label" for="bulan"><i class="fa-solid fa-calendar-month"></i> Bulan</label>
      <select name="bulan" id="bulan" class="form-control">
        <?php foreach ($nama_bulan_indo as $b_num => $b_name): ?>
          <option value="<?= $b_num ?>" <?= $b_num == $bulan ? 'selected' : '' ?>>
            <?= $b_name ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group" style="margin-bottom: 0; min-width: 120px;">
      <label class="form-label" for="tahun"><i class="fa-solid fa-calendar"></i> Tahun</label>
      <select name="tahun" id="tahun" class="form-control">
        <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
          <option value="<?= $y ?>" <?= $y == $tahun ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
    </div>

    <div style="display: flex; gap: 10px;">
      <button type="submit" class="btn btn-secondary">
        <i class="fa-solid fa-filter"></i> Tampilkan
      </button>
      <button type="button" onclick="window.print()" class="btn btn-primary btn-print">
        <i class="fa-solid fa-print"></i> Cetak Laporan
      </button>
    </div>
  </form>
</div>

<!-- Report Card Area -->
<?php if ($selected_kelas): ?>
<div class="card-panel">
  <!-- Print Header Only Visible on Print -->
  <div style="display: none;" class="print-header">
    <div style="text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px;">
      <h2 style="font-size: 1.6rem; font-weight: 700; margin: 0;">TK NURUSSHOBAH</h2>
      <p style="font-size: 0.9rem; margin: 4px 0 0;">LAPORAN REKAPITULASI KEHADIRAN SISWA</p>
      <p style="font-size: 0.85rem; color: #555; margin: 2px 0 0;">
        Kelas: <strong><?= htmlspecialchars($selected_kelas['nama_kelas']) ?></strong> | Periode: <strong><?= $nama_bulan_indo[$bulan] ?> <?= $tahun ?></strong>
      </p>
    </div>
  </div>

  <style>
    @media print {
      .print-header { display: block !important; }
    }
  </style>

  <div class="card-header">
    <div class="card-title">
      <i class="fa-solid fa-chart-pie" style="color: var(--primary);"></i>
      <span>Rekapitulasi: <?= htmlspecialchars($selected_kelas['nama_kelas']) ?></span>
    </div>
    <div style="font-size: 0.9rem; color: var(--text-muted);">
      Periode: <strong><?= $nama_bulan_indo[$bulan] ?> <?= $tahun ?></strong>
    </div>
  </div>

  <!-- Summary Cards -->
  <div class="grid-stats" style="margin-bottom: 20px;">
    <div class="stat-card" style="padding: 16px;">
      <div class="stat-icon success" style="width: 42px; height: 42px; font-size: 1.1rem;">
        <i class="fa-solid fa-check"></i>
      </div>
      <div class="stat-details">
        <h3 style="font-size: 1.3rem;"><?= number_format($tot_hadir) ?></h3>
        <p>Total Hadir</p>
      </div>
    </div>

    <div class="stat-card" style="padding: 16px;">
      <div class="stat-icon warning" style="width: 42px; height: 42px; font-size: 1.1rem;">
        <i class="fa-solid fa-bed"></i>
      </div>
      <div class="stat-details">
        <h3 style="font-size: 1.3rem;"><?= number_format($tot_sakit) ?></h3>
        <p>Total Sakit</p>
      </div>
    </div>

    <div class="stat-card" style="padding: 16px;">
      <div class="stat-icon info" style="width: 42px; height: 42px; font-size: 1.1rem;">
        <i class="fa-solid fa-envelope"></i>
      </div>
      <div class="stat-details">
        <h3 style="font-size: 1.3rem;"><?= number_format($tot_izin) ?></h3>
        <p>Total Izin</p>
      </div>
    </div>

    <div class="stat-card" style="padding: 16px;">
      <div class="stat-icon danger" style="width: 42px; height: 42px; font-size: 1.1rem;">
        <i class="fa-solid fa-xmark"></i>
      </div>
      <div class="stat-details">
        <h3 style="font-size: 1.3rem;"><?= number_format($tot_alpa) ?></h3>
        <p>Total Alpa</p>
      </div>
    </div>
  </div>

  <div class="table-responsive">
    <table class="custom-table">
      <thead>
        <tr>
          <th style="width: 50px;">No</th>
          <th>NIS</th>
          <th>Nama Siswa</th>
          <th>L/P</th>
          <th style="text-align: center;">Hadir (H)</th>
          <th style="text-align: center;">Sakit (S)</th>
          <th style="text-align: center;">Izin (I)</th>
          <th style="text-align: center;">Alpa (A)</th>
          <th style="text-align: center;">% Kehadiran</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rekap_siswa)): ?>
          <tr>
            <td colspan="9" style="text-align: center; color: var(--text-muted); padding: 30px;">
              Belum ada data siswa terdaftar untuk kelas ini.
            </td>
          </tr>
        <?php else: ?>
          <?php $no = 1; foreach ($rekap_siswa as $r): ?>
            <?php 
              $total_hari = $r['hadir'] + $r['sakit'] + $r['izin'] + $r['alpa'];
              $persentase = $total_hari > 0 ? round(($r['hadir'] / $total_hari) * 100, 1) : 0;
            ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><code><?= htmlspecialchars($r['nis']) ?></code></td>
              <td><strong><?= htmlspecialchars($r['nama_siswa']) ?></strong></td>
              <td><?= $r['jenis_kelamin'] ?></td>
              <td style="text-align: center;"><span class="badge badge-hadir"><?= $r['hadir'] ?></span></td>
              <td style="text-align: center;"><span class="badge badge-sakit"><?= $r['sakit'] ?></span></td>
              <td style="text-align: center;"><span class="badge badge-izin"><?= $r['izin'] ?></span></td>
              <td style="text-align: center;"><span class="badge badge-alpa"><?= $r['alpa'] ?></span></td>
              <td style="text-align: center;">
                <strong style="color: <?= $persentase >= 85 ? 'var(--status-hadir)' : ($persentase >= 70 ? 'var(--status-sakit)' : 'var(--status-alpa)') ?>;">
                  <?= $persentase ?>%
                </strong>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Signature Area for Print -->
  <div style="display: none; margin-top: 40px; justify-content: space-between;" class="print-footer">
    <div>
      <p style="margin-bottom: 60px;">Mengetahui,<br>Kepala Sekolah TK Nurusshobah</p>
      <p><strong>( _______________________ )</strong></p>
    </div>
    <div>
      <p style="margin-bottom: 60px;">Guru Kelas,<br>&nbsp;</p>
      <p><strong>( _______________________ )</strong></p>
    </div>
  </div>

  <style>
    @media print {
      .print-footer { display: flex !important; }
    }
  </style>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
