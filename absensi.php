<?php
// absensi.php
$page_title = "Input Absensi Siswa";
require_once __DIR__ . '/includes/header.php';

// Filter Parameter
$id_kelas = isset($_GET['id_kelas']) ? (int)$_GET['id_kelas'] : 0;
$tanggal = isset($_GET['tanggal']) ? sanitize($_GET['tanggal']) : date('Y-m-d');

// Fetch list of active classes
$stmt_kelas_list = $pdo->query("SELECT * FROM kelas ORDER BY kelompok ASC, nama_kelas ASC");
$kelas_list = $stmt_kelas_list->fetchAll();

// If no class selected, default to the first class if available
if ($id_kelas === 0 && !empty($kelas_list)) {
    $id_kelas = $kelas_list[0]['id'];
}

// Handle Form Submission (Saving Attendance)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_absensi'])) {
    $post_id_kelas = (int)$_POST['id_kelas'];
    $post_tanggal = sanitize($_POST['tanggal']);
    $absensi_data = $_POST['absensi'] ?? []; // array [id_siswa => ['status' => 'hadir', 'keterangan' => '...']]

    if (empty($post_tanggal)) {
        set_flash_message('danger', 'Tanggal absensi wajib diisi!');
    } else {
        try {
            $pdo->beginTransaction();

            $stmt_upsert = $pdo->prepare("
                INSERT INTO absensi (id_siswa, tanggal, status, keterangan) 
                VALUES (:id_siswa, :tanggal, :status, :keterangan)
                ON DUPLICATE KEY UPDATE 
                    status = VALUES(status), 
                    keterangan = VALUES(keterangan)
            ");

            foreach ($absensi_data as $id_siswa => $data) {
                $status = sanitize($data['status'] ?? 'hadir');
                $keterangan = sanitize($data['keterangan'] ?? '');

                $stmt_upsert->execute([
                    ':id_siswa' => (int)$id_siswa,
                    ':tanggal' => $post_tanggal,
                    ':status' => $status,
                    ':keterangan' => $keterangan
                ]);
            }

            $pdo->commit();
            set_flash_message('success', 'Berhasil menyimpan data absensi tanggal ' . format_tanggal_indo($post_tanggal) . '!');
            header("Location: " . BASE_URL . "/absensi.php?id_kelas={$post_id_kelas}&tanggal={$post_tanggal}");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash_message('danger', 'Gagal menyimpan absensi: ' . $e->getMessage());
        }
    }
}

// Fetch Students & Existing Attendance for Selected Class & Date
$siswa_list = [];
$selected_kelas_info = null;

if ($id_kelas > 0) {
    // Info Kelas
    $stmt_kinfo = $pdo->prepare("SELECT * FROM kelas WHERE id = ?");
    $stmt_kinfo->execute([$id_kelas]);
    $selected_kelas_info = $stmt_kinfo->fetch();

    // Data Siswa + Absensi
    $stmt_siswa = $pdo->prepare("
        SELECT 
            s.id, s.nis, s.nama_siswa, s.jenis_kelamin,
            a.status as status_absen,
            a.keterangan
        FROM siswa s
        LEFT JOIN absensi a ON a.id_siswa = s.id AND a.tanggal = ?
        WHERE s.id_kelas = ? AND s.status = 'aktif'
        ORDER BY s.nama_siswa ASC
    ");
    $stmt_siswa->execute([$tanggal, $id_kelas]);
    $siswa_list = $stmt_siswa->fetchAll();
}
?>

<!-- Filter Card -->
<div class="card-panel">
  <form method="GET" action="" class="filter-bar" style="margin-bottom: 0;">
    <div class="form-group" style="margin-bottom: 0; min-width: 200px;">
      <label class="form-label" for="id_kelas"><i class="fa-solid fa-door-open"></i> Pilih Kelas</label>
      <select name="id_kelas" id="id_kelas" class="form-control" onchange="this.form.submit()">
        <?php foreach ($kelas_list as $k): ?>
          <option value="<?= $k['id'] ?>" <?= $k['id'] == $id_kelas ? 'selected' : '' ?>>
            <?= htmlspecialchars($k['nama_kelas']) ?> (Kelompok <?= htmlspecialchars($k['kelompok']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group" style="margin-bottom: 0; min-width: 180px;">
      <label class="form-label" for="tanggal"><i class="fa-solid fa-calendar"></i> Tanggal Absensi</label>
      <input type="date" name="tanggal" id="tanggal" class="form-control" value="<?= htmlspecialchars($tanggal) ?>" onchange="this.form.submit()">
    </div>

    <div>
      <button type="submit" class="btn btn-secondary">
        <i class="fa-solid fa-filter"></i> Tampilkan
      </button>
    </div>
  </form>
</div>

<!-- Input Form Card -->
<?php if ($selected_kelas_info): ?>
<div class="card-panel">
  <form method="POST" action="">
    <input type="hidden" name="id_kelas" value="<?= $id_kelas ?>">
    <input type="hidden" name="tanggal" value="<?= htmlspecialchars($tanggal) ?>">

    <div class="card-header">
      <div>
        <div class="card-title">
          <i class="fa-solid fa-clipboard-check" style="color: var(--primary);"></i>
          <span>Absensi: <?= htmlspecialchars($selected_kelas_info['nama_kelas']) ?></span>
        </div>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 4px;">
          Hari <strong><?= get_nama_hari($tanggal) ?></strong>, <?= format_tanggal_indo($tanggal) ?> | Total: <?= count($siswa_list) ?> Siswa
        </p>
      </div>

      <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <button type="button" id="setAllHadirBtn" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-check-double" style="color: var(--status-hadir);"></i> Set Semua Hadir
        </button>
        <button type="submit" name="simpan_absensi" class="btn btn-primary">
          <i class="fa-solid fa-floppy-disk"></i> Simpan Absensi
        </button>
      </div>
    </div>

    <?php if (empty($siswa_list)): ?>
      <div style="padding: 40px; text-align: center; color: var(--text-muted);">
        <i class="fa-solid fa-folder-open" style="font-size: 2.5rem; margin-bottom: 12px; opacity: 0.5;"></i>
        <p>Belum ada siswa aktif terdaftar pada kelas ini.</p>
        <a href="<?= BASE_URL ?>/siswa.php" class="btn btn-secondary btn-sm" style="margin-top: 10px;">
          <i class="fa-solid fa-user-plus"></i> Tambah Data Siswa
        </a>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="custom-table">
          <thead>
            <tr>
              <th style="width: 50px;">No</th>
              <th>NIS</th>
              <th>Nama Siswa</th>
              <th>L/P</th>
              <th style="width: 380px;">Status Kehadiran</th>
              <th>Keterangan (Opsional)</th>
            </tr>
          </thead>
          <tbody>
            <?php $no = 1; foreach ($siswa_list as $s): ?>
              <?php 
                $current_status = $s['status_absen'] ?? 'hadir'; // default 'hadir'
              ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><code><?= htmlspecialchars($s['nis']) ?></code></td>
                <td><strong><?= htmlspecialchars($s['nama_siswa']) ?></strong></td>
                <td>
                  <span class="badge" style="background: <?= $s['jenis_kelamin'] === 'L' ? '#dbeafe' : '#fce7f3' ?>; color: <?= $s['jenis_kelamin'] === 'L' ? '#1e40af' : '#9d174d' ?>;">
                    <?= $s['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?>
                  </span>
                </td>
                <td>
                  <div class="status-radio-group">
                    <label class="status-radio-label">
                      <input type="radio" name="absensi[<?= $s['id'] ?>][status]" value="hadir" <?= $current_status === 'hadir' ? 'checked' : '' ?>>
                      <i class="fa-solid fa-check" style="color: var(--status-hadir);"></i> Hadir
                    </label>
                    <label class="status-radio-label">
                      <input type="radio" name="absensi[<?= $s['id'] ?>][status]" value="sakit" <?= $current_status === 'sakit' ? 'checked' : '' ?>>
                      <i class="fa-solid fa-bed" style="color: var(--status-sakit);"></i> Sakit
                    </label>
                    <label class="status-radio-label">
                      <input type="radio" name="absensi[<?= $s['id'] ?>][status]" value="izin" <?= $current_status === 'izin' ? 'checked' : '' ?>>
                      <i class="fa-solid fa-envelope" style="color: var(--status-izin);"></i> Izin
                    </label>
                    <label class="status-radio-label">
                      <input type="radio" name="absensi[<?= $s['id'] ?>][status]" value="alpa" <?= $current_status === 'alpa' ? 'checked' : '' ?>>
                      <i class="fa-solid fa-xmark" style="color: var(--status-alpa);"></i> Alpa
                    </label>
                  </div>
                </td>
                <td>
                  <input type="text" name="absensi[<?= $s['id'] ?>][keterangan]" class="form-control" style="padding: 6px 10px; font-size: 0.85rem;" placeholder="Catatan (mis: Flu/Izin ke desa)" value="<?= htmlspecialchars($s['keterangan'] ?? '') ?>">
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div style="margin-top: 20px; display: flex; justify-content: flex-end;">
        <button type="submit" name="simpan_absensi" class="btn btn-primary">
          <i class="fa-solid fa-floppy-disk"></i> Simpan Absensi
        </button>
      </div>
    <?php endif; ?>
  </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
