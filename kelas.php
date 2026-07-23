<?php
// kelas.php
$page_title = "Manajemen Data Kelas";
require_once __DIR__ . '/includes/header.php';

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$edit_kelas = null;

// Handle Delete
if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM kelas WHERE id = ?");
        $stmt->execute([$id]);
        set_flash_message('success', 'Data kelas berhasil dihapus.');
    } catch (PDOException $e) {
        set_flash_message('danger', 'Gagal menghapus kelas (Cek apakah ada siswa di kelas ini): ' . $e->getMessage());
    }
    header('Location: ' . BASE_URL . '/kelas.php');
    exit;
}

// Handle POST Save/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_kelas'])) {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $nama_kelas = sanitize($_POST['nama_kelas'] ?? '');
    $kelompok = sanitize($_POST['kelompok'] ?? 'A');
    $tahun_ajaran = sanitize($_POST['tahun_ajaran'] ?? '2025/2026');

    if (empty($nama_kelas)) {
        set_flash_message('danger', 'Nama Kelas wajib diisi!');
    } else {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE kelas SET nama_kelas = ?, kelompok = ?, tahun_ajaran = ? WHERE id = ?");
                $stmt->execute([$nama_kelas, $kelompok, $tahun_ajaran, $id]);
                set_flash_message('success', 'Data kelas berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO kelas (nama_kelas, kelompok, tahun_ajaran) VALUES (?, ?, ?)");
                $stmt->execute([$nama_kelas, $kelompok, $tahun_ajaran]);
                set_flash_message('success', 'Kelas baru berhasil ditambahkan.');
            }
            header('Location: ' . BASE_URL . '/kelas.php');
            exit;
        } catch (PDOException $e) {
            set_flash_message('danger', 'Gagal menyimpan kelas: ' . $e->getMessage());
        }
    }
}

// Edit Fetch
if ($action === 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM kelas WHERE id = ?");
    $stmt->execute([$id]);
    $edit_kelas = $stmt->fetch();
}

// Fetch All Classes with Student Count
$stmt_all = $pdo->query("
    SELECT k.*, COUNT(s.id) as total_siswa 
    FROM kelas k 
    LEFT JOIN siswa s ON s.id_kelas = k.id AND s.status = 'aktif'
    GROUP BY k.id 
    ORDER BY k.kelompok ASC, k.nama_kelas ASC
");
$kelas_all = $stmt_all->fetchAll();
?>

<!-- Form Add/Edit Card -->
<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card-panel fade-in">
  <div class="card-header">
    <div class="card-title">
      <i class="fa-solid <?= $action === 'edit' ? 'fa-pen-to-square' : 'fa-plus' ?>" style="color: var(--primary);"></i>
      <span><?= $action === 'edit' ? 'Edit Data Kelas' : 'Tambah Kelas Baru' ?></span>
    </div>
    <a href="<?= BASE_URL ?>/kelas.php" class="btn btn-secondary btn-sm">
      <i class="fa-solid fa-arrow-left"></i> Batal / Kembali
    </a>
  </div>

  <form method="POST" action="">
    <input type="hidden" name="id" value="<?= $edit_kelas['id'] ?? 0 ?>">
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
      <div class="form-group">
        <label class="form-label" for="nama_kelas">Nama Kelas</label>
        <input type="text" name="nama_kelas" id="nama_kelas" class="form-control" required placeholder="Contoh: Kelompok A - Bintang" value="<?= htmlspecialchars($edit_kelas['nama_kelas'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label class="form-label" for="kelompok">Kelompok TK</label>
        <select name="kelompok" id="kelompok" class="form-control">
          <option value="A" <?= ($edit_kelas['kelompok'] ?? 'A') === 'A' ? 'selected' : '' ?>>Kelompok A</option>
          <option value="B" <?= ($edit_kelas['kelompok'] ?? '') === 'B' ? 'selected' : '' ?>>Kelompok B</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="tahun_ajaran">Tahun Ajaran</label>
        <input type="text" name="tahun_ajaran" id="tahun_ajaran" class="form-control" required placeholder="Contoh: 2025/2026" value="<?= htmlspecialchars($edit_kelas['tahun_ajaran'] ?? '2025/2026') ?>">
      </div>
    </div>

    <div style="margin-top: 16px; display: flex; justify-content: flex-end; gap: 10px;">
      <a href="<?= BASE_URL ?>/kelas.php" class="btn btn-secondary">Batal</a>
      <button type="submit" name="simpan_kelas" class="btn btn-primary">
        <i class="fa-solid fa-floppy-disk"></i> Simpan Data Kelas
      </button>
    </div>
  </form>
</div>
<?php endif; ?>

<!-- Main List Card -->
<div class="card-panel">
  <div class="card-header">
    <div class="card-title">
      <i class="fa-solid fa-door-open" style="color: var(--primary);"></i>
      <span>Daftar Kelas TK Nurusshobah</span>
    </div>
    <div>
      <a href="<?= BASE_URL ?>/kelas.php?action=add" class="btn btn-primary">
        <i class="fa-solid fa-plus"></i> Tambah Kelas Baru
      </a>
    </div>
  </div>

  <div class="table-responsive">
    <table class="custom-table">
      <thead>
        <tr>
          <th style="width: 50px;">No</th>
          <th>Nama Kelas</th>
          <th>Kelompok</th>
          <th>Tahun Ajaran</th>
          <th>Jumlah Siswa Aktif</th>
          <th style="width: 150px; text-align: center;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($kelas_all)): ?>
          <tr>
            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 30px;">
              Belum ada kelas terdaftar.
            </td>
          </tr>
        <?php else: ?>
          <?php $no = 1; foreach ($kelas_all as $k): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><strong><?= htmlspecialchars($k['nama_kelas']) ?></strong></td>
              <td><span class="badge" style="background: #e2e8f0; color: #334155;">Kelompok <?= htmlspecialchars($k['kelompok']) ?></span></td>
              <td><?= htmlspecialchars($k['tahun_ajaran']) ?></td>
              <td><strong><?= number_format($k['total_siswa']) ?></strong> Siswa</td>
              <td style="text-align: center;">
                <a href="<?= BASE_URL ?>/absensi.php?id_kelas=<?= $k['id'] ?>" class="btn btn-secondary btn-sm" title="Absen Kelas Ini">
                  <i class="fa-solid fa-clipboard-user"></i>
                </a>
                <a href="<?= BASE_URL ?>/kelas.php?action=edit&id=<?= $k['id'] ?>" class="btn btn-secondary btn-sm" title="Edit Kelas">
                  <i class="fa-solid fa-pen-to-square"></i>
                </a>
                <a href="<?= BASE_URL ?>/kelas.php?action=delete&id=<?= $k['id'] ?>" class="btn btn-danger btn-sm" title="Hapus Kelas" onclick="return confirmDelete('Hapus kelas <?= htmlspecialchars($k['nama_kelas']) ?>? Semua data absensi di kelas ini juga akan terhapus.')">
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
