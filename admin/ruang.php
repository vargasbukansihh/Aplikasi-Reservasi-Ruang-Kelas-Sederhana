<?php
session_start();
include "../db/koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != "admin") {
    header("Location: ../login.php");
    exit;
}

$error = array();
$buka_modal = false;
$f_id = "";
$f_nama = "";
$f_kapasitas = "";
$f_lokasi = "";
$f_aktif = 1;
$f_aksi = "tambah";

// Ambil data form + error dari tambah_ruang.php / edit_ruang.php (jika ada)
if (isset($_SESSION['form_ruang'])) {
    $form = $_SESSION['form_ruang'];
    $f_aksi = $form['aksi'];
    $f_id = $form['id'];
    $f_nama = $form['nama'];
    $f_kapasitas = $form['kapasitas'];
    $f_lokasi = $form['lokasi'];
    $f_aktif = $form['aktif'];
    $error = $form['error'];
    $buka_modal = true;
    unset($_SESSION['form_ruang']);
}

// Filter
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : "";
$status = isset($_GET['status']) ? $_GET['status'] : "";
$cari_sql = mysqli_real_escape_string($koneksi, $cari);

$where = "WHERE dihapus_pada IS NULL AND nama_ruang LIKE '%$cari_sql%'";
if ($status == "aktif") {
    $where .= " AND status_aktif=1";
} elseif ($status == "nonaktif") {
    $where .= " AND status_aktif=0";
}
$data = mysqli_query($koneksi, "SELECT * FROM ruang $where ORDER BY nama_ruang");
$jumlah = mysqli_num_rows($data);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Ruang - Reservasi Kelas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="page-admin-ruang">

    <!-- Sidebar -->
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
        <div class="brand d-flex align-items-center gap-2">
            <img src="../assets/img/logo%20pbl.png" alt="Logo">
            <span id="sidebarLabel">Reservasi Kelas</span>
            <button type="button" class="btn-close d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
        </div>

        <div class="menu-title">Menu Admin / Petugas</div>

        <nav class="nav flex-column">
            <a class="nav-link" href="dashboard.php"><i class="fa-solid fa-gauge-high"></i>Dashboard</a>
            <a class="nav-link active" href="ruang.php"><i class="fa-solid fa-building"></i>Ruang</a>
            <a class="nav-link" href="mahasiswa.php"><i class="fa-solid fa-users"></i>Mahasiswa</a>
            <a class="nav-link" href="jadwal.php"><i class="fa-solid fa-calendar-days"></i>Jadwal</a>
            <a class="nav-link" href="laporan.php"><i class="fa-solid fa-chart-column"></i>Laporan</a>
            <a class="nav-link" href="../db/logout.php"><i class="fa-solid fa-right-from-bracket"></i>Keluar</a>
        </nav>
    </aside>

    <!-- Main -->
    <div class="main">
        <header class="topbar d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <button class="btn-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Admin</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Ruang</li>
                    </ol>
                </nav>
            </div>
            <span><?= $_SESSION['username'] ?></span>
        </header>

        <main class="content">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                <div>
                    <h1 class="page-title">Data Ruang</h1>
                    <div class="page-sub">Kelola master data ruang kelas</div>
                </div>
                <button type="button" class="btn btn-brown" id="btnTambah">
                    <i class="fa-solid fa-plus me-2"></i>Tambah Ruang
                </button>
            </div>

            <?php if (isset($_GET['sukses'])) { ?>
                <div class="alert alert-success">
                    <?php
                    if ($_GET['sukses'] == "tambah") echo "Ruang berhasil ditambahkan.";
                    if ($_GET['sukses'] == "ubah") echo "Ruang berhasil diubah.";
                    if ($_GET['sukses'] == "hapus") echo "Ruang berhasil dihapus.";
                    ?>
                </div>
            <?php } ?>

            <!-- Filter -->
            <form class="card-brown filter-card mb-4" method="get" action="ruang.php">
                <div class="row g-3 align-items-end">
                    <div class="col-md">
                        <label for="cari" class="form-label">Cari Ruang</label>
                        <input type="text" class="form-control" id="cari" name="cari" placeholder="Nama ruang..." value="<?= $cari ?>">
                    </div>
                    <div class="col-md">
                        <label for="filterStatus" class="form-label">Status</label>
                        <select class="form-select" id="filterStatus" name="status">
                            <option value="">Semua status</option>
                            <option value="aktif" <?php if ($status == "aktif") echo "selected"; ?>>Aktif</option>
                            <option value="nonaktif" <?php if ($status == "nonaktif") echo "selected"; ?>>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-auto">
                        <button type="submit" class="btn btn-brown w-100" style="height:42px">
                            <i class="fa-solid fa-magnifying-glass me-2"></i>Cari
                        </button>
                    </div>
                </div>
            </form>

            <!-- Tabel -->
            <div class="card-brown table-card">
                <div class="table-responsive">
                    <table class="table table-brown">
                        <colgroup>
                            <col style="width:70px">  <!-- No -->
                            <col>                     <!-- Nama Ruang (sisa lebar) -->
                            <col style="width:110px"> <!-- Kapasitas -->
                            <col style="width:180px"> <!-- Lokasi -->
                            <col style="width:110px"> <!-- Status -->
                            <col style="width:120px"> <!-- Aksi -->
                        </colgroup>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Ruang</th>
                                <th>Kapasitas</th>
                                <th>Lokasi</th>
                                <th>Status</th>
                                <th class="col-fit text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($jumlah == 0) { ?>
                                <tr><td colspan="6" class="text-center">Tidak ada data ruang.</td></tr>
                            <?php } ?>
                            <?php $no = 1; while ($r = mysqli_fetch_assoc($data)) { ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= $r['nama_ruang'] ?></td>
                                    <td><?= $r['kapasitas'] ?></td>
                                    <td><?= $r['lokasi'] ?></td>
                                    <td>
                                        <?php if ($r['status_aktif'] == 1) { ?>
                                            <span class="badge rounded-pill text-bg-success">Aktif</span>
                                        <?php } else { ?>
                                            <span class="badge rounded-pill text-bg-secondary">Nonaktif</span>
                                        <?php } ?>
                                    </td>
                                    <td class="col-fit text-nowrap text-center">
                                        <button type="button" class="btn-icon edit" title="Edit" aria-label="Edit"
                                            data-id="<?= $r['id_ruang'] ?>"
                                            data-nama="<?= $r['nama_ruang'] ?>"
                                            data-kapasitas="<?= $r['kapasitas'] ?>"
                                            data-lokasi="<?= $r['lokasi'] ?>"
                                            data-aktif="<?= $r['status_aktif'] ?>">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <button type="button" class="btn-icon delete" title="Hapus" aria-label="Hapus"
                                            data-id="<?= $r['id_ruang'] ?>"
                                            data-nama="<?= $r['nama_ruang'] ?>"
                                            data-kapasitas="<?= $r['kapasitas'] ?>"
                                            data-lokasi="<?= $r['lokasi'] ?>">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <p class="showing mt-4">
                <?php if ($jumlah > 0) { echo "Menampilkan 1–$jumlah dari $jumlah ruang"; } else { echo "Menampilkan 0 ruang"; } ?>
            </p>
        </main>
    </div>

    <!-- Modal Tambah / Ubah -->
    <div class="modal fade" id="modalRuang" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content p-2" id="formRuang" method="post" action="../db/<?= $f_aksi == "ubah" ? "edit_ruang.php" : "tambah_ruang.php" ?>">
                <input type="hidden" name="id_ruang" id="fId" value="<?= $f_id ?>">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="modalRuangTitle"><?= $f_aksi == "ubah" ? "Ubah Ruang" : "Tambah Ruang" ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-0">
                    <div class="mb-3">
                        <label for="fNama" class="form-label">Nama Ruang <span class="req">*</span></label>
                        <input type="text" class="form-control <?php if (isset($error['nama_ruang'])) echo 'border-danger'; ?>" id="fNama" name="nama_ruang" placeholder="Contoh: Ruang A101" value="<?= $f_nama ?>">
                        <?php if (isset($error['nama_ruang'])) { ?><div class="text-danger small mt-1"><?= $error['nama_ruang'] ?></div><?php } ?>
                    </div>
                    <div class="mb-3">
                        <label for="fKapasitas" class="form-label">Kapasitas <span class="req">*</span></label>
                        <input type="number" min="1" class="form-control <?php if (isset($error['kapasitas'])) echo 'border-danger'; ?>" id="fKapasitas" name="kapasitas" placeholder="Jumlah kursi" value="<?= $f_kapasitas ?>">
                        <?php if (isset($error['kapasitas'])) { ?><div class="text-danger small mt-1"><?= $error['kapasitas'] ?></div><?php } ?>
                    </div>
                    <div class="mb-3">
                        <label for="fLokasi" class="form-label">Lokasi <span class="req">*</span></label>
                        <input type="text" class="form-control <?php if (isset($error['lokasi'])) echo 'border-danger'; ?>" id="fLokasi" name="lokasi" placeholder="Gedung / lantai" value="<?= $f_lokasi ?>">
                        <?php if (isset($error['lokasi'])) { ?><div class="text-danger small mt-1"><?= $error['lokasi'] ?></div><?php } ?>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="fAktif" name="status_aktif" <?php if ($f_aktif == 1) echo "checked"; ?>>
                        <label class="form-check-label" for="fAktif">Status aktif</label>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-brown" id="btnSimpan"><?= $f_aksi == "ubah" ? "Simpan Perubahan" : "Simpan" ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus -->
    <div class="modal fade" id="modalHapus" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content p-2" method="post" action="../db/hapus_ruang.php">
                <input type="hidden" name="id_ruang" id="hapusId">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Hapus Ruang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-0">
                    <p class="mb-2" style="font-size:.9rem">Anda yakin ingin menghapus ruang berikut?</p>
                    <div class="delete-info mb-3" id="hapusInfo"></div>
                    <div class="text-danger" style="font-size:.85rem">Tindakan ini tidak dapat dibatalkan.</div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const modalRuang = new bootstrap.Modal('#modalRuang');
        const modalHapus = new bootstrap.Modal('#modalHapus');

        // Tambah: kosongkan form
        document.getElementById('btnTambah').addEventListener('click', () => {
            document.getElementById('formRuang').reset();
            document.getElementById('formRuang').action = '../db/tambah_ruang.php';
            document.getElementById('fId').value = '';
            document.getElementById('fNama').value = '';
            document.getElementById('fKapasitas').value = '';
            document.getElementById('fLokasi').value = '';
            document.getElementById('fAktif').checked = true;
            document.querySelectorAll('#formRuang .text-danger').forEach(e => e.remove());
            document.querySelectorAll('#formRuang .border-danger').forEach(e => e.classList.remove('border-danger'));
            document.getElementById('modalRuangTitle').textContent = 'Tambah Ruang';
            document.getElementById('btnSimpan').textContent = 'Simpan';
            modalRuang.show();
        });

        // Edit / Hapus: isi modal dari atribut data-*
        document.querySelectorAll('.btn-icon').forEach(btn => {
            btn.addEventListener('click', () => {
                const d = btn.dataset;
                if (btn.classList.contains('edit')) {
                    document.querySelectorAll('#formRuang .text-danger').forEach(e => e.remove());
                    document.querySelectorAll('#formRuang .border-danger').forEach(e => e.classList.remove('border-danger'));
                    document.getElementById('formRuang').action = '../db/edit_ruang.php';
                    document.getElementById('fId').value = d.id;
                    document.getElementById('fNama').value = d.nama;
                    document.getElementById('fKapasitas').value = d.kapasitas;
                    document.getElementById('fLokasi').value = d.lokasi;
                    document.getElementById('fAktif').checked = d.aktif == '1';
                    document.getElementById('modalRuangTitle').textContent = 'Ubah Ruang';
                    document.getElementById('btnSimpan').textContent = 'Simpan Perubahan';
                    modalRuang.show();
                } else {
                    document.getElementById('hapusId').value = d.id;
                    document.getElementById('hapusInfo').textContent = d.nama + ' · Kapasitas ' + d.kapasitas + ' · ' + d.lokasi;
                    modalHapus.show();
                }
            });
        });

        <?php if ($buka_modal) { ?>
        modalRuang.show();
        <?php } ?>
    </script>
</body>
</html>
