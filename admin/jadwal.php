<?php
session_start();
include "../db/koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != "admin") {
    header("Location: ../login.php");
    exit;
}

$warna_status = array('diajukan'=>'warning','disetujui'=>'success','ditolak'=>'danger','selesai'=>'primary','batal'=>'secondary');

$perbarui_status = mysqli_query($koneksi, "UPDATE reservasi
    SET status='selesai'
    WHERE status='disetujui'
      AND TIMESTAMP(tanggal, jam_selesai) <= NOW()");

// Filter
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : "";
$status = isset($_GET['status']) ? $_GET['status'] : "";
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : "";
$id_ruang = isset($_GET['ruang']) ? (int)$_GET['ruang'] : 0;
$cari_sql = mysqli_real_escape_string($koneksi, $cari);
$status_sql = mysqli_real_escape_string($koneksi, $status);
$tanggal_sql = mysqli_real_escape_string($koneksi, $tanggal);

$where = "WHERE (ruang.nama_ruang LIKE '%$cari_sql%' OR pengguna.nama LIKE '%$cari_sql%' OR pengguna.nim LIKE '%$cari_sql%' OR reservasi.keperluan LIKE '%$cari_sql%')";
if ($status != "") {
    $where .= " AND reservasi.status='$status_sql'";
}
if ($tanggal != "") {
    $where .= " AND reservasi.tanggal='$tanggal_sql'";
}
if ($id_ruang > 0) {
    $where .= " AND reservasi.id_ruang=$id_ruang";
}

$data = mysqli_query($koneksi, "SELECT reservasi.*, ruang.nama_ruang, ruang.kapasitas, ruang.lokasi, pengguna.nama, pengguna.nim
    FROM reservasi
    JOIN ruang ON reservasi.id_ruang = ruang.id_ruang
    JOIN pengguna ON reservasi.id_pengguna = pengguna.id_pengguna
    $where
    ORDER BY reservasi.tanggal DESC, reservasi.jam_mulai DESC");
$jumlah = mysqli_num_rows($data);

$daftar_ruang = mysqli_query($koneksi, "SELECT id_ruang, nama_ruang FROM ruang ORDER BY nama_ruang");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jadwal Reservasi - Reservasi Kelas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="page-admin-jadwal">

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
            <a class="nav-link" href="mahasiswa.php"><i class="fa-solid fa-users"></i>Mahasiswa</a>
            <a class="nav-link active" href="jadwal.php"><i class="fa-solid fa-calendar-days"></i>Jadwal</a>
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
                        <li class="breadcrumb-item active" aria-current="page">Jadwal Reservasi</li>
                    </ol>
                </nav>
            </div>
            <span><?= $_SESSION['username'] ?></span>
        </header>

        <main class="content">
            <div class="mb-4">
                <h1 class="page-title">Jadwal Reservasi</h1>
                <div class="page-sub">Lihat seluruh data reservasi dan tinjau pengajuan yang menunggu persetujuan.</div>
            </div>

            <?php if (isset($_GET['sukses'])) { ?>
                <div class="alert alert-success">
                    <?php
                    if ($_GET['sukses'] == "setujui") echo "Reservasi berhasil disetujui.";
                    if ($_GET['sukses'] == "tolak") echo "Reservasi berhasil ditolak.";
                    ?>
                </div>
            <?php } ?>
            <?php if (isset($_GET['gagal'])) { ?>
                <div class="alert alert-danger">
                    <?php
                    if ($_GET['gagal'] == "bentrok") echo "Reservasi tidak dapat disetujui karena jadwalnya bentrok dengan reservasi lain yang sudah disetujui.";
                    if ($_GET['gagal'] == "status") echo "Hanya reservasi berstatus diajukan yang dapat diproses.";
                    ?>
                </div>
            <?php } ?>

            <!-- Filter -->
            <form class="card-brown filter-card mb-4" method="get" action="jadwal.php">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6 col-xl">
                        <label for="cari" class="form-label">Cari</label>
                        <input type="text" class="form-control" id="cari" name="cari" placeholder="Ruang, mahasiswa, NIM, atau keperluan" value="<?= $cari ?>">
                    </div>
                    <div class="col-md-6 col-xl">
                        <label for="filterStatus" class="form-label">Status</label>
                        <select class="form-select" id="filterStatus" name="status">
                            <option value="">Semua status</option>
                            <option value="diajukan" <?php if ($status == "diajukan") echo "selected"; ?>>Diajukan</option>
                            <option value="disetujui" <?php if ($status == "disetujui") echo "selected"; ?>>Disetujui</option>
                            <option value="ditolak" <?php if ($status == "ditolak") echo "selected"; ?>>Ditolak</option>
                            <option value="selesai" <?php if ($status == "selesai") echo "selected"; ?>>Selesai</option>
                        </select>
                    </div>
                    <div class="col-md-6 col-xl">
                        <label for="filterTanggal" class="form-label">Tanggal</label>
                        <input type="date" class="form-control" id="filterTanggal" name="tanggal" value="<?= $tanggal ?>">
                    </div>
                    <div class="col-md-6 col-xl">
                        <label for="filterRuang" class="form-label">Ruang</label>
                        <select class="form-select" id="filterRuang" name="ruang">
                            <option value="">Semua ruang</option>
                            <?php while ($rg = mysqli_fetch_assoc($daftar_ruang)) { ?>
                                <option value="<?= $rg['id_ruang'] ?>" <?php if ($id_ruang == $rg['id_ruang']) echo "selected"; ?>><?= $rg['nama_ruang'] ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-brown">
                            <i class="fa-solid fa-magnifying-glass me-2"></i>Cari
                        </button>
                    </div>
                    <div class="col-auto">
                        <a href="jadwal.php" class="btn btn-white">Reset</a>
                    </div>
                </div>
            </form>

            <!-- Tabel -->
            <div class="card-brown table-card">
                <div class="table-responsive">
                    <table class="table table-brown">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Ruang</th>
                                <th class="text-end">Kapasitas</th>
                                <th>Lokasi</th>
                                <th>Jam</th>
                                <th>Peminjam</th>
                                <th>Keperluan</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($jumlah == 0) { ?>
                                <tr><td colspan="9" class="text-center">Tidak ada data reservasi.</td></tr>
                            <?php } ?>
                            <?php while ($r = mysqli_fetch_assoc($data)) { ?>
                                <tr>
                                    <td class="text-nowrap"><?= date("d/m/Y", strtotime($r['tanggal'])) ?></td>
                                    <td><?= $r['nama_ruang'] ?></td>
                                    <td class="text-end"><?= $r['kapasitas'] ?></td>
                                    <td><?= $r['lokasi'] ?></td>
                                    <td class="text-nowrap"><?= substr($r['jam_mulai'], 0, 5) ?>–<?= substr($r['jam_selesai'], 0, 5) ?></td>
                                    <td class="peminjam"><div><?= $r['nama'] ?></div><div class="nim"><?= $r['nim'] ?></div></td>
                                    <td><?= $r['keperluan'] ?></td>
                                    <td><span class="badge rounded-pill text-bg-<?= $warna_status[$r['status']] ?>"><?= $r['status'] == "batal" ? "Dibatalkan" : ucfirst($r['status']) ?></span></td>
                                    <td class="text-nowrap text-center">
                                        <?php if ($r['status'] == "diajukan") { ?>
                                            <form method="post" action="../db/setujui_reservasi.php" class="d-inline">
                                                <input type="hidden" name="id_reservasi" value="<?= $r['id_reservasi'] ?>">
                                                <button type="submit" class="btn-icon approve" title="Setujui" aria-label="Setujui">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                            </form>
                                            <form method="post" action="../db/tolak_reservasi.php" class="d-inline">
                                                <input type="hidden" name="id_reservasi" value="<?= $r['id_reservasi'] ?>">
                                                <button type="submit" class="btn-icon reject" title="Tolak" aria-label="Tolak">
                                                    <i class="fa-solid fa-xmark"></i>
                                                </button>
                                            </form>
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

            <p class="showing mt-4">
                <?php if ($jumlah > 0) { echo "Menampilkan 1–$jumlah dari $jumlah reservasi"; } else { echo "Menampilkan 0 reservasi"; } ?>
            </p>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
