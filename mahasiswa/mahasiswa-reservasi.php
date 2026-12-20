<?php
session_start();
include "../db/koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != "mahasiswa") {
    header("Location: ../login.php");
    exit;
}

$warna_status = array('diajukan'=>'warning','disetujui'=>'success','ditolak'=>'danger','selesai'=>'primary','batal'=>'secondary');
$id_pengguna = $_SESSION['id_pengguna'];

$error = array();
$buka_modal = false;
$f_aksi = "tambah";
$f_id = "";
$f_id_ruang = "";
$f_tanggal = "";
$f_mulai = "";
$f_selesai = "";
$f_keperluan = "";

// Ambil data form + error dari ajukan_reservasi.php / edit_reservasi.php (jika ada)
if (isset($_SESSION['form_res'])) {
    $form = $_SESSION['form_res'];
    $f_aksi = $form['aksi'];
    $f_id = $form['id'];
    $f_id_ruang = $form['id_ruang'];
    $f_tanggal = $form['tanggal'];
    $f_mulai = $form['jam_mulai'];
    $f_selesai = $form['jam_selesai'];
    $f_keperluan = $form['keperluan'];
    $error = $form['error'];
    $buka_modal = true;
    unset($_SESSION['form_res']);
}

$data = mysqli_query($koneksi, "SELECT reservasi.*, ruang.nama_ruang
    FROM reservasi
    -- Join gunanya menghubungkan 2+ tabel
    JOIN ruang ON reservasi.id_ruang = ruang.id_ruang
    WHERE reservasi.id_pengguna=$id_pengguna
    ORDER BY reservasi.tanggal DESC, reservasi.jam_mulai DESC");
$jumlah = mysqli_num_rows($data);

$daftar_ruang = mysqli_query($koneksi, "SELECT id_ruang, nama_ruang FROM ruang WHERE status_aktif=1 AND dihapus_pada IS NULL ORDER BY nama_ruang");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reservasi Saya - Reservasi Kelas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="page-mhs-reservasi">

    <!-- Sidebar -->
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
        <div class="brand d-flex align-items-center gap-2">
            <img src="../assets/img/logo%20pbl.png" alt="Logo">
            <span id="sidebarLabel">Reservasi Kelas</span>
            <button type="button" class="btn-close d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
        </div>

        <div class="menu-title">Menu Mahasiswa</div>

        <nav class="nav flex-column">
            <a class="nav-link" href="mahasiswa-dashboard.php"><i class="fa-solid fa-gauge-high"></i>Dashboard</a>
            <a class="nav-link" href="mahasiswa-jadwal.php"><i class="fa-solid fa-calendar-days"></i>Jadwal</a>
            <a class="nav-link active" href="mahasiswa-reservasi.php"><i class="fa-solid fa-calendar-check"></i>Reservasi</a>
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
                        <li class="breadcrumb-item"><a href="mahasiswa-dashboard.php">Mahasiswa</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Reservasi</li>
                    </ol>
                </nav>
            </div>
            <span><?= $_SESSION['username'] ?></span>
        </header>

        <main class="content">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                <div>
                    <h1 class="page-title">Reservasi Saya</h1>
                    <div class="page-sub">Riwayat dan status pengajuan reservasi Anda</div>
                </div>
                <button type="button" class="btn btn-brown" id="btnTambah">
                    <i class="fa-solid fa-plus me-2"></i>Ajukan Reservasi
                </button>
            </div>

            <?php if (isset($_GET['sukses'])) { ?>
                <div class="alert alert-success">
                    <?php
                    if ($_GET['sukses'] == "tambah") echo "Reservasi berhasil diajukan.";
                    if ($_GET['sukses'] == "ubah") echo "Reservasi berhasil diubah.";
                    if ($_GET['sukses'] == "hapus") echo "Reservasi berhasil dihapus.";
                    if ($_GET['sukses'] == "batalkan") echo "Reservasi berhasil dibatalkan.";
                    ?>
                </div>
            <?php } ?>
            <?php if (isset($_GET['gagal'])) { ?>
                <div class="alert alert-danger">
                    <?php
                    if ($_GET['gagal'] == "batalkan") {
                        echo "Reservasi tidak dapat dibatalkan. Pastikan reservasi masih berstatus Disetujui.";
                    } else {
                        echo "Hanya reservasi berstatus diajukan yang dapat diubah atau dihapus.";
                    }
                    ?>
                </div>
            <?php } ?>

            <div class="card-brown table-card">
                <div class="table-responsive">
                    <table class="table table-brown">
                        <colgroup>
                            <col style="width:230px"> <!-- Ruang -->
                            <col style="width:130px"> <!-- Tanggal -->
                            <col style="width:130px"> <!-- Jam -->
                            <col>                     <!-- Keperluan (sisa lebar) -->
                            <col style="width:120px"> <!-- Status -->
                            <col style="width:120px"> <!-- Aksi -->
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Ruang</th>
                                <th>Tanggal</th>
                                <th>Jam</th>
                                <th>Keperluan</th>
                                <th>Status</th>
                                <th class="col-fit">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($jumlah == 0) { ?>
                                <tr><td colspan="6" class="text-center">Belum ada reservasi.</td></tr>
                            <?php } ?>
                            <?php while ($r = mysqli_fetch_assoc($data)) { ?>
                                <tr>
                                    <td><?= $r['nama_ruang'] ?></td>
                                    <td class="text-nowrap"><?= date("d/m/Y", strtotime($r['tanggal'])) ?></td>
                                    <td class="text-nowrap"><?= substr($r['jam_mulai'], 0, 5) ?>–<?= substr($r['jam_selesai'], 0, 5) ?></td>
                                    <td><?= $r['keperluan'] ?></td>
                                    <td><span class="badge rounded-pill text-bg-<?= $warna_status[$r['status']] ?>"><?= $r['status'] == "batal" ? "Dibatalkan" : ucfirst($r['status']) ?></span></td>
                                    <td class="col-fit">
                                        <?php if ($r['status'] == "diajukan") { ?>
                                            <button type="button" class="btn-icon edit" title="Edit" aria-label="Edit"
                                                data-id="<?= $r['id_reservasi'] ?>"
                                                data-ruang="<?= $r['id_ruang'] ?>"
                                                data-tanggal="<?= $r['tanggal'] ?>"
                                                data-mulai="<?= substr($r['jam_mulai'], 0, 5) ?>"
                                                data-selesai="<?= substr($r['jam_selesai'], 0, 5) ?>"
                                                data-keperluan="<?= $r['keperluan'] ?>">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                            <button type="button" class="btn-icon delete" title="Hapus" aria-label="Hapus"
                                                data-action="hapus"
                                                data-id="<?= $r['id_reservasi'] ?>"
                                                data-info="<?= $r['nama_ruang'] ?> · <?= date("d/m/Y", strtotime($r['tanggal'])) ?>">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        <?php } elseif ($r['status'] == "disetujui") { ?>
                                            <button type="button" class="btn-icon delete" title="Batalkan" aria-label="Batalkan"
                                                data-action="batalkan"
                                                data-id="<?= $r['id_reservasi'] ?>"
                                                data-info="<?= $r['nama_ruang'] ?> · <?= date("d/m/Y", strtotime($r['tanggal'])) ?>">
                                                <i class="fa-solid fa-ban"></i>
                                            </button>
                                        <?php } else { ?>
                                            <span class="text-muted">—</span>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Ajukan / Ubah -->
    <div class="modal fade" id="modalRes" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content p-2" id="formRes" method="post" action="../db/<?= $f_aksi == "ubah" ? "edit_reservasi.php" : "ajukan_reservasi.php" ?>">
                <input type="hidden" name="id_reservasi" id="fId" value="<?= $f_id ?>">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="modalResTitle"><?= $f_aksi == "ubah" ? "Ubah Reservasi" : "Ajukan Reservasi" ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-0">
                    <div class="mb-3">
                        <label for="fRuang" class="form-label">Ruang <span class="req">*</span></label>
                        <select class="form-select <?php if (isset($error['id_ruang'])) echo 'border-danger'; ?>" id="fRuang" name="id_ruang">
                            <option value="">Pilih ruang</option>
                            <?php while ($rg = mysqli_fetch_assoc($daftar_ruang)) { ?>
                                <option value="<?= $rg['id_ruang'] ?>" <?php if ($f_id_ruang == $rg['id_ruang']) echo "selected"; ?>><?= $rg['nama_ruang'] ?></option>
                            <?php } ?>
                        </select>
                        <?php if (isset($error['id_ruang'])) { ?><div class="text-danger small mt-1"><?= $error['id_ruang'] ?></div><?php } ?>
                    </div>
                    <div class="mb-3">
                        <label for="fTanggal" class="form-label">Tanggal <span class="req">*</span></label>
                        <input type="date" class="form-control <?php if (isset($error['tanggal'])) echo 'border-danger'; ?>" id="fTanggal" name="tanggal" value="<?= $f_tanggal ?>">
                        <?php if (isset($error['tanggal'])) { ?><div class="text-danger small mt-1"><?= $error['tanggal'] ?></div><?php } ?>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="fMulai" class="form-label">Jam Mulai <span class="req">*</span></label>
                            <input type="time" class="form-control <?php if (isset($error['jam_mulai'])) echo 'border-danger'; ?>" id="fMulai" name="jam_mulai" value="<?= $f_mulai ?>">
                            <?php if (isset($error['jam_mulai'])) { ?><div class="text-danger small mt-1"><?= $error['jam_mulai'] ?></div><?php } ?>
                        </div>
                        <div class="col-6">
                            <label for="fSelesai" class="form-label">Jam Selesai <span class="req">*</span></label>
                            <input type="time" class="form-control <?php if (isset($error['jam_selesai'])) echo 'border-danger'; ?>" id="fSelesai" name="jam_selesai" value="<?= $f_selesai ?>">
                            <?php if (isset($error['jam_selesai'])) { ?><div class="text-danger small mt-1"><?= $error['jam_selesai'] ?></div><?php } ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="fKeperluan" class="form-label">Keperluan <span class="req">*</span></label>
                        <textarea class="form-control <?php if (isset($error['keperluan'])) echo 'border-danger'; ?>" id="fKeperluan" name="keperluan" rows="3" placeholder="Tulis keperluan..."><?= $f_keperluan ?></textarea>
                        <?php if (isset($error['keperluan'])) { ?><div class="text-danger small mt-1"><?= $error['keperluan'] ?></div><?php } ?>
                    </div>
                    <div class="d-flex align-items-center gap-2 small text-muted">
                        Status awal:
                        <span class="badge rounded-pill text-bg-warning">Diajukan</span>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-brown" id="btnSimpan"><?= $f_aksi == "ubah" ? "Simpan Perubahan" : "Ajukan Reservasi" ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus -->
    <div class="modal fade" id="modalKonfirmasiReservasi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content p-2" id="formKonfirmasiReservasi" method="post" action="../db/hapus_reservasi.php">
                <input type="hidden" name="id_reservasi" id="konfirmasiId">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="judulKonfirmasiReservasi">Hapus Reservasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-0">
                    <p class="mb-2" style="font-size:.9rem" id="pesanKonfirmasiReservasi">Anda yakin ingin menghapus pengajuan reservasi berikut?</p>
                    <div class="delete-info mb-3" id="infoKonfirmasiReservasi"></div>
                    <div class="text-danger" style="font-size:.85rem" id="peringatanKonfirmasiReservasi">Tindakan ini tidak dapat dibatalkan.</div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger" id="btnKonfirmasiReservasi">Hapus Reservasi</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const modalRes = new bootstrap.Modal('#modalRes');
        const modalKonfirmasiReservasi = new bootstrap.Modal('#modalKonfirmasiReservasi');
        const formRes = document.getElementById('formRes');

        function bersihkanError() {
            formRes.querySelectorAll('.text-danger').forEach(e => e.remove());
            formRes.querySelectorAll('.border-danger').forEach(e => e.classList.remove('border-danger'));
        }

        // Ajukan: kosongkan form
        document.getElementById('btnTambah').addEventListener('click', () => {
            bersihkanError();
            formRes.action = '../db/ajukan_reservasi.php';
            document.getElementById('fId').value = '';
            document.getElementById('fRuang').value = '';
            document.getElementById('fTanggal').value = '';
            document.getElementById('fMulai').value = '';
            document.getElementById('fSelesai').value = '';
            document.getElementById('fKeperluan').value = '';
            document.getElementById('modalResTitle').textContent = 'Ajukan Reservasi';
            document.getElementById('btnSimpan').textContent = 'Ajukan Reservasi';
            modalRes.show();
        });

        // Edit / Hapus / Batalkan: isi modal dari atribut data-*
        document.querySelectorAll('.btn-icon.edit, .btn-icon.delete[data-action]').forEach(btn => {
            btn.addEventListener('click', () => {
                const d = btn.dataset;
                if (btn.classList.contains('edit')) {
                    bersihkanError();
                    formRes.action = '../db/edit_reservasi.php';
                    document.getElementById('fId').value = d.id;
                    document.getElementById('fRuang').value = d.ruang;
                    document.getElementById('fTanggal').value = d.tanggal;
                    document.getElementById('fMulai').value = d.mulai;
                    document.getElementById('fSelesai').value = d.selesai;
                    document.getElementById('fKeperluan').value = d.keperluan;
                    document.getElementById('modalResTitle').textContent = 'Ubah Reservasi';
                    document.getElementById('btnSimpan').textContent = 'Simpan Perubahan';
                    modalRes.show();
                } else {
                    const pembatalan = d.action === 'batalkan';
                    document.getElementById('formKonfirmasiReservasi').action = pembatalan
                        ? '../db/batalkan_reservasi.php'
                        : '../db/hapus_reservasi.php';
                    document.getElementById('konfirmasiId').value = d.id;
                    document.getElementById('infoKonfirmasiReservasi').textContent = d.info;
                    document.getElementById('judulKonfirmasiReservasi').textContent = pembatalan
                        ? 'Batalkan Reservasi'
                        : 'Hapus Reservasi';
                    document.getElementById('pesanKonfirmasiReservasi').textContent = pembatalan
                        ? 'Anda yakin ingin membatalkan reservasi berikut?'
                        : 'Anda yakin ingin menghapus pengajuan reservasi berikut?';
                    document.getElementById('peringatanKonfirmasiReservasi').textContent = pembatalan
                        ? 'Status reservasi akan berubah menjadi Dibatalkan.'
                        : 'Tindakan ini tidak dapat dibatalkan.';
                    document.getElementById('btnKonfirmasiReservasi').textContent = pembatalan
                        ? 'Batalkan Reservasi'
                        : 'Hapus Reservasi';
                    modalKonfirmasiReservasi.show();
                }
            });
        });

        <?php if ($buka_modal) { ?>
        modalRes.show();
        <?php } ?>
        // Dari halaman Jadwal: ?ajukan=1 langsung membuka form ajukan
        <?php if (isset($_GET['ajukan']) && !$buka_modal) { ?>
        document.getElementById('btnTambah').click();
        <?php } ?>
    </script>
</body>
</html>
