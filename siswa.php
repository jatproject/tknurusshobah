<?php
// siswa.php
$page_title = "Manajemen Data Siswa";
require_once __DIR__ . '/includes/header.php';

// Form Actions (Create, Update, Delete)
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$edit_siswa = null;

// Fetch Classes for dropdown
$stmt_k = $pdo->query("SELECT * FROM kelas ORDER BY kelompok ASC, nama_kelas ASC");
$kelas_list = $stmt_k->fetchAll();

// Handle Delete Action
if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM siswa WHERE id = ?");
        $stmt->execute([$id]);
        set_flash_message('success', 'Data siswa berhasil dihapus.');
    } catch (PDOException $e) {
        set_flash_message('danger', 'Gagal menghapus data siswa: ' . $e->getMessage());
    }
    header('Location: ' . BASE_URL . '/siswa.php');
    exit;
}

// Handle Save / Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_siswa'])) {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $nis = sanitize($_POST['nis'] ?? '');
    $nama_siswa = sanitize($_POST['nama_siswa'] ?? '');
    $jenis_kelamin = sanitize($_POST['jenis_kelamin'] ?? 'L');
    $id_kelas = (int)($_POST['id_kelas'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'aktif');

    if (empty($nis) || empty($nama_siswa) || $id_kelas === 0) {
        set_flash_message('danger', 'NIS, Nama Siswa, dan Kelas wajib diisi!');
    } else {
        try {
            if ($id > 0) {
                // Update
                $stmt = $pdo->prepare("UPDATE siswa SET nis = ?, nama_siswa = ?, jenis_kelamin = ?, id_kelas = ?, status = ? WHERE id = ?");
                $stmt->execute([$nis, $nama_siswa, $jenis_kelamin, $id_kelas, $status, $id]);
                set_flash_message('success', 'Data siswa berhasil diperbarui.');
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO siswa (nis, nama_siswa, jenis_kelamin, id_kelas, status) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$nis, $nama_siswa, $jenis_kelamin, $id_kelas, $status]);
                set_flash_message('success', 'Siswa baru berhasil ditambahkan.');
            }
            header('Location: ' . BASE_URL . '/siswa.php');
            exit;
        } catch (PDOException $e) {
            set_flash_message('danger', 'Gagal menyimpan data (Cek apakah NIS sudah terdaftar): ' . $e->getMessage());
        }
    }
}

// If Edit Action, fetch existing student
if ($action === 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM siswa WHERE id = ?");
    $stmt->execute([$id]);
    $edit_siswa = $stmt->fetch();
}

// Filter and List Query
$filter_kelas = isset($_GET['filter_kelas']) ? (int)$_GET['filter_kelas'] : 0;
$query_where = "";
$params = [];

if ($filter_kelas > 0) {
    $query_where = "WHERE s.id_kelas = ?";
    $params[] = $filter_kelas;
}

$stmt_list = $pdo->prepare("
    SELECT s.*, k.nama_kelas, k.kelompok 
    FROM siswa s 
    LEFT JOIN kelas k ON k.id = s.id_kelas 
    {$query_where}
    ORDER BY k.nama_kelas ASC, s.nama_siswa ASC
");
$stmt_list->execute($params);
$siswa_all = $stmt_list->fetchAll();
?>

<!-- Action Form Card (Show if Action is 'add' or 'edit') -->
<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card-panel fade-in">
  <div class="card-header">
    <div class="card-title">
      <i class="fa-solid <?= $action === 'edit' ? 'fa-user-pen' : 'fa-user-plus' ?>" style="color: var(--primary);"></i>
      <span><?= $action === 'edit' ? 'Edit Data Siswa' : 'Tambah Siswa Baru' ?></span>
    </div>
    <a href="<?= BASE_URL ?>/siswa.php" class="btn btn-secondary btn-sm">
      <i class="fa-solid fa-arrow-left"></i> Batal / Kembali
    </a>
  </div>

  <form method="POST" action="">
    <input type="hidden" name="id" value="<?= $edit_siswa['id'] ?? 0 ?>">
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
      <div class="form-group">
        <label class="form-label" for="nis">NIS (Nomor Induk Siswa)</label>
        <input type="text" name="nis" id="nis" class="form-control" required placeholder="Contoh: 2025011" value="<?= htmlspecialchars($edit_siswa['nis'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label class="form-label" for="nama_siswa">Nama Lengkap Siswa</label>
        <input type="text" name="nama_siswa" id="nama_siswa" class="form-control" required placeholder="Masukkan nama siswa" value="<?= htmlspecialchars($edit_siswa['nama_siswa'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label class="form-label" for="jenis_kelamin">Jenis Kelamin</label>
        <select name="jenis_kelamin" id="jenis_kelamin" class="form-control">
          <option value="L" <?= ($edit_siswa['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
          <option value="P" <?= ($edit_siswa['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="id_kelas">Kelas</label>
        <select name="id_kelas" id="id_kelas" class="form-control" required>
          <option value="">-- Pilih Kelas --</option>
          <?php foreach ($kelas_list as $k): ?>
            <option value="<?= $k['id'] ?>" <?= ($edit_siswa['id_kelas'] ?? 0) == $k['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($k['nama_kelas']) ?> (Kelompok <?= htmlspecialchars($k['kelompok']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="status">Status Siswa</label>
        <select name="status" id="status" class="form-control">
          <option value="aktif" <?= ($edit_siswa['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
          <option value="alumni" <?= ($edit_siswa['status'] ?? '') === 'alumni' ? 'selected' : '' ?>>Alumni / Lulus</option>
        </select>
      </div>
    </div>

    <div style="margin-top: 16px; display: flex; justify-content: flex-end; gap: 10px;">
      <a href="<?= BASE_URL ?>/siswa.php" class="btn btn-secondary">Batal</a>
      <button type="submit" name="simpan_siswa" class="btn btn-primary">
        <i class="fa-solid fa-floppy-disk"></i> Simpan Data Siswa
      </button>
    </div>
  </form>
</div>
<?php endif; ?>

<!-- Main List Card -->
<div class="card-panel">
  <div class="card-header">
    <div class="card-title">
      <i class="fa-solid fa-children" style="color: var(--primary);"></i>
      <span>Daftar Siswa TK Nurusshobah</span>
    </div>
    <div>
      <a href="<?= BASE_URL ?>/siswa.php?action=add" class="btn btn-primary">
        <i class="fa-solid fa-user-plus"></i> Tambah Siswa Baru
      </a>
    </div>
  </div>

  <!-- Filter & Search Bar -->
  <form method="GET" action="" class="filter-bar">
    <div class="form-group" style="margin-bottom: 0; min-width: 200px;">
      <label class="form-label" for="filter_kelas">Filter Kelas</label>
      <select name="filter_kelas" id="filter_kelas" class="form-control" onchange="this.form.submit()">
        <option value="0">Semua Kelas</option>
        <?php foreach ($kelas_list as $k): ?>
          <option value="<?= $k['id'] ?>" <?= $filter_kelas == $k['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($k['nama_kelas']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 220px;">
      <label class="form-label" for="tableSearchInput">Cari Siswa</label>
      <input type="text" id="tableSearchInput" class="form-control" placeholder="Ketik nama atau NIS siswa...">
    </div>
  </form>

  <div class="table-responsive">
    <table class="custom-table searchable-table">
      <thead>
        <tr>
          <th style="width: 50px;">No</th>
          <th>NIS</th>
          <th>Nama Siswa</th>
          <th>L/P</th>
          <th>Kelas</th>
          <th>Status</th>
          <th style="width: 130px; text-align: center;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($siswa_all)): ?>
          <tr>
            <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 30px;">
              Tidak ada data siswa ditemukan.
            </td>
          </tr>
        <?php else: ?>
          <?php $no = 1; foreach ($siswa_all as $s): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><code><?= htmlspecialchars($s['nis']) ?></code></td>
              <td><strong><?= htmlspecialchars($s['nama_siswa']) ?></strong></td>
              <td>
                <span class="badge" style="background: <?= $s['jenis_kelamin'] === 'L' ? '#dbeafe' : '#fce7f3' ?>; color: <?= $s['jenis_kelamin'] === 'L' ? '#1e40af' : '#9d174d' ?>;">
                  <?= $s['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?>
                </span>
              </td>
              <td><?= htmlspecialchars($s['nama_kelas'] ?? 'Belum Diatur') ?></td>
              <td>
                <span class="badge <?= $s['status'] === 'aktif' ? 'badge-hadir' : 'badge-alpa' ?>">
                  <?= ucfirst($s['status']) ?>
                </span>
              </td>
              <td style="text-align: center;">
                <a href="<?= BASE_URL ?>/siswa.php?action=edit&id=<?= $s['id'] ?>" class="btn btn-secondary btn-sm" title="Edit Data">
                  <i class="fa-solid fa-pen-to-square"></i>
                </a>
                <a href="<?= BASE_URL ?>/siswa.php?action=delete&id=<?= $s['id'] ?>" class="btn btn-danger btn-sm" title="Hapus Data" onclick="return confirmDelete('Hapus siswa <?= htmlspecialchars($s['nama_siswa']) ?>?')">
                  <i class="fa-solid fa-trash"></i>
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
