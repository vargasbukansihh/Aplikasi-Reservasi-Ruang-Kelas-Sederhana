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
$f_nim = "";
$f_username = "";
$f_email = "";
$f_kelas = "";
$f_aksi = "tambah";

// Ambil data form + error dari tambah_mahasiswa.php / edit_mahasiswa.php (jika ada)
if (isset($_SESSION['form_mhs'])) {
    $form = $_SESSION['form_mhs'];
    $f_aksi = $form['aksi'];
    $f_id = $form['id'];
    $f_nama = $form['nama'];
    $f_nim = $form['nim'];
    $f_username = $form['username'];
    $f_email = $form['email'];
    $f_kelas = $form['kelas'];
    $error = $form['error'];
    $buka_modal = true;
    unset($_SESSION['form_mhs']);
}

// Filter
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : "";
$cari_sql = mysqli_real_escape_string($koneksi, $cari);
$data = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE role='mahasiswa' AND (nama LIKE '%$cari_sql%' OR nim LIKE '%$cari_sql%' OR username LIKE '%$cari_sql%' OR email LIKE '%$cari_sql%') ORDER BY nama");
$jumlah = mysqli_num_rows($data);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Mahasiswa - Reservasi Kelas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="page-admin-mahasiswa">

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
            <a class="nav-link" href="ruang.php"><i class="fa-solid fa-building"></i>Ruang</a>
            <a class="nav-link active" href="mahasiswa.php"><i class="fa-solid fa-users"></i>Mahasiswa</a>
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
                        <li class="breadcrumb-item active" aria-current="page">Mahasiswa</li>
                    </ol>
                </nav>
            </div>
            <span><?= $_SESSION['username'] ?></span>
        </header>

        <main class="content">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                <div>
                    <h1 class="page-title">Data Mahasiswa</h1>
                    <div class="page-sub">Kelola Mahasiswa / peminjam</div>
                </div>
                <button type="button" class="btn btn-brown" id="btnTambah">
                    <i class="fa-solid fa-plus me-2"></i>Tambah Mahasiswa
                </button>
            </div>

            <?php if (isset($_GET['sukses'])) { ?>
                <div class="alert alert-success">
                    <?php
                    if ($_GET['sukses'] == "tambah") echo "Mahasiswa berhasil ditambahkan.";
                    if ($_GET['sukses'] == "ubah") echo "Mahasiswa berhasil diubah.";
                    if ($_GET['sukses'] == "hapus") echo "Mahasiswa berhasil dihapus.";
                    ?>
                </div>
            <?php } ?>
            <?php if (isset($_GET['gagal'])) { ?>
                <div class="alert alert-danger">Mahasiswa tidak dapat dihapus karena sudah memiliki data reservasi.</div>
            <?php } ?>

            <!-- Filter -->
            <form class="card-brown filter-card mb-4" method="get" action="mahasiswa.php">
                <div class="row g-3 align-items-end">
                    <div class="col-md">
                        <label for="cari" class="form-label">Cari Mahasiswa</label>
                        <input type="text" class="form-control" id="cari" name="cari" placeholder="Nama / NIM / username / email..." value="<?= $cari ?>">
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
                            <col>                     <!-- Nama -->
                            <col style="width:120px"> <!-- NIM -->
                            <col>                     <!-- Username -->
                            <col>                     <!-- Email -->
                            <col style="width:100px"> <!-- Kelas -->
                            <col style="width:120px"> <!-- Aksi -->
                        </colgroup>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>NIM</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Kelas</th>
                                <th class="col-fit text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($jumlah == 0) { ?>
                                <tr><td colspan="7" class="text-center">Tidak ada data mahasiswa.</td></tr>
                            <?php } ?>
                            <?php $no = 1; while ($m = mysqli_fetch_assoc($data)) { ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= $m['nama'] ?></td>
                                    <td><?= $m['nim'] != "" ? $m['nim'] : "—" ?></td>
                                    <td><?= $m['username'] ?></td>
                                    <td><?= $m['email'] != "" ? $m['email'] : "—" ?></td>
                                    <td><?= $m['kelas'] != "" ? $m['kelas'] : "—" ?></td>
                                    <td class="col-fit text-nowrap text-center">
                                        <button type="button" class="btn-icon edit" title="Edit" aria-label="Edit"
                                            data-id="<?= $m['id_pengguna'] ?>"
                                            data-nama="<?= $m['nama'] ?>"
                                            data-nim="<?= $m['nim'] ?>"
                                            data-username="<?= $m['username'] ?>"
                                            data-email="<?= $m['email'] ?>"
                                            data-kelas="<?= $m['kelas'] ?>">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <button type="button" class="btn-icon delete" title="Hapus" aria-label="Hapus"
                                            data-id="<?= $m['id_pengguna'] ?>"
                                            data-nama="<?= $m['nama'] ?>"
                                            data-nim="<?= $m['nim'] ?>"
                                            data-username="<?= $m['username'] ?>">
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
                <?php if ($jumlah > 0) { echo "Menampilkan 1–$jumlah dari $jumlah mahasiswa"; } else { echo "Menampilkan 0 mahasiswa"; } ?>
            </p>
        </main>
    </div>

    <!-- Modal Tambah / Ubah -->
    <div class="modal fade" id="modalMhs" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content p-2" id="formMhs" method="post" action="../db/<?= $f_aksi == "ubah" ? "edit_mahasiswa.php" : "tambah_mahasiswa.php" ?>">
                <input type="hidden" name="id_pengguna" id="fId" value="<?= $f_id ?>">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="modalMhsTitle"><?= $f_aksi == "ubah" ? "Ubah Mahasiswa" : "Tambah Mahasiswa" ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-0">
                    <div class="mb-3">
                        <label for="fNama" class="form-label">Nama Lengkap <span class="req">*</span></label>
                        <input type="text" class="form-control <?php if (isset($error['nama'])) echo 'border-danger'; ?>" id="fNama" name="nama" placeholder="Nama pengguna" value="<?= $f_nama ?>">
                        <?php if (isset($error['nama'])) { ?><div class="text-danger small mt-1"><?= $error['nama'] ?></div><?php } ?>
                    </div>
                    <div class="mb-3">
                        <label for="fNim" class="form-label">NIM <span class="req">*</span></label>
                        <input type="text" class="form-control <?php if (isset($error['nim'])) echo 'border-danger'; ?>" id="fNim" name="nim" placeholder="Wajib untuk mahasiswa" value="<?= $f_nim ?>">
                        <?php if (isset($error['nim'])) { ?><div class="text-danger small mt-1"><?= $error['nim'] ?></div><?php } ?>
                    </div>
                    <div class="mb-3">
                        <label for="fUsername" class="form-label">Username <span class="req">*</span></label>
                        <input type="text" class="form-control <?php if (isset($error['username'])) echo 'border-danger'; ?>" id="fUsername" name="username" placeholder="Username untuk login" value="<?= $f_username ?>">
                        <?php if (isset($error['username'])) { ?><div class="text-danger small mt-1"><?= $error['username'] ?></div><?php } ?>
                    </div>
                    <div class="mb-3">
                        <label for="fEmail" class="form-label">Email <span class="req">*</span></label>
                        <input type="text" class="form-control <?php if (isset($error['email'])) echo 'border-danger'; ?>" id="fEmail" name="email" placeholder="nama@contoh.com" value="<?= $f_email ?>">
                        <?php if (isset($error['email'])) { ?><div class="text-danger small mt-1"><?= $error['email'] ?></div><?php } ?>
                    </div>
                    <div class="mb-3">
                        <label for="fKelas" class="form-label">Kelas</label>
                        <input type="text" class="form-control <?php if (isset($error['kelas'])) echo 'border-danger'; ?>" id="fKelas" name="kelas" placeholder="Contoh: TI-2A" value="<?= $f_kelas ?>">
                        <?php if (isset($error['kelas'])) { ?><div class="text-danger small mt-1"><?= $error['kelas'] ?></div><?php } ?>
                    </div>
                    <div class="mb-3">
                        <label for="fPassword" class="form-label">Password <span class="req" id="reqPassword">*</span></label>
                        <input type="password" class="form-control <?php if (isset($error['password'])) echo 'border-danger'; ?>" id="fPassword" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password">
                        <?php if (isset($error['password'])) { ?><div class="text-danger small mt-1"><?= $error['password'] ?></div><?php } ?>
                        <div class="form-text">Minimal 8 karakter. Saat mengubah akun, kosongkan agar password tetap.</div>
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
            <form class="modal-content p-2" method="post" action="../db/hapus_mahasiswa.php">
                <input type="hidden" name="id_pengguna" id="hapusId">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Hapus Mahasiswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-0">
                    <p class="mb-2" style="font-size:.9rem">Anda yakin ingin menghapus mahasiswa berikut?</p>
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
        const modalMhs = new bootstrap.Modal('#modalMhs');
        const modalHapus = new bootstrap.Modal('#modalHapus');
        const formMhs = document.getElementById('formMhs');

        function bersihkanError() {
            formMhs.querySelectorAll('.text-danger').forEach(e => e.remove());
            formMhs.querySelectorAll('.border-danger').forEach(e => e.classList.remove('border-danger'));
        }

        // Tambah: kosongkan form
        document.getElementById('btnTambah').addEventListener('click', () => {
            bersihkanError();
            formMhs.reset();
            formMhs.action = '../db/tambah_mahasiswa.php';
            document.getElementById('fId').value = '';
            ['fNama', 'fNim', 'fUsername', 'fEmail', 'fKelas', 'fPassword'].forEach(id => document.getElementById(id).value = '');
            document.getElementById('reqPassword').classList.remove('d-none');
            document.getElementById('modalMhsTitle').textContent = 'Tambah Mahasiswa';
            document.getElementById('btnSimpan').textContent = 'Simpan';
            modalMhs.show();
        });

        // Edit / Hapus: isi modal dari atribut data-*
        document.querySelectorAll('.btn-icon').forEach(btn => {
            btn.addEventListener('click', () => {
                const d = btn.dataset;
                if (btn.classList.contains('edit')) {
                    bersihkanError();
                    formMhs.action = '../db/edit_mahasiswa.php';
                    document.getElementById('fId').value = d.id;
                    document.getElementById('fNama').value = d.nama;
                    document.getElementById('fNim').value = d.nim;
                    document.getElementById('fUsername').value = d.username;
                    document.getElementById('fEmail').value = d.email;
                    document.getElementById('fKelas').value = d.kelas;
                    document.getElementById('fPassword').value = '';
                    document.getElementById('reqPassword').classList.add('d-none');
                    document.getElementById('modalMhsTitle').textContent = 'Ubah Mahasiswa';
                    document.getElementById('btnSimpan').textContent = 'Simpan Perubahan';
                    modalMhs.show();
                } else {
                    document.getElementById('hapusId').value = d.id;
                    document.getElementById('hapusInfo').textContent = d.nama + ' · ' + (d.nim || '—') + ' · ' + d.username;
                    modalHapus.show();
                }
            });
        });

        <?php if ($buka_modal) { ?>
        <?php if ($f_aksi == "ubah") { ?>
        document.getElementById('reqPassword').classList.add('d-none');
        <?php } ?>
        modalMhs.show();
        <?php } ?>
    </script>
</body>
</html>
