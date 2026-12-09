<?php
session_start();
include "../db/koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != "mahasiswa") {
    header("Location: ../login.php");
    exit;
}

// Filter
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : "";
$id_ruang = isset($_GET['ruang']) ? (int)$_GET['ruang'] : 0;
$tanggal_sql = mysqli_real_escape_string($koneksi, $tanggal);

// Jadwal hanya menampilkan reservasi yang sudah disetujui
$where = "WHERE reservasi.status='disetujui'";
if ($tanggal != "") {
    $where .= " AND reservasi.tanggal='$tanggal_sql'";
}
if ($id_ruang > 0) {
    $where .= " AND reservasi.id_ruang=$id_ruang";
}

$data = mysqli_query($koneksi, "SELECT reservasi.*, ruang.nama_ruang, ruang.kapasitas, ruang.lokasi
    FROM reservasi
    JOIN ruang ON reservasi.id_ruang = ruang.id_ruang
    $where
    ORDER BY reservasi.tanggal DESC, reservasi.jam_mulai DESC");
$jumlah = mysqli_num_rows($data);

$daftar_ruang = mysqli_query($koneksi, "SELECT id_ruang, nama_ruang FROM ruang WHERE dihapus_pada IS NULL ORDER BY nama_ruang");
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
<body class="page-mhs-jadwal">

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
            <a class="nav-link active" href="mahasiswa-jadwal.php"><i class="fa-solid fa-calendar-days"></i>Jadwal</a>
            <a class="nav-link" href="mahasiswa-reservasi.php"><i class="fa-solid fa-calendar-check"></i>Reservasi</a>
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
                        <li class="breadcrumb-item active" aria-current="page">Jadwal</li>
                    </ol>
                </nav>
            </div>
            <span><?= $_SESSION['username'] ?></span>
        </header>

        <main class="content">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                <div>
                    <h1 class="page-title">Jadwal Reservasi</h1>
                    <div class="page-sub">Jadwal ini hanya menampilkan waktu yang telah disetujui. Pengajuan baru akan diperiksa admin.</div>
                </div>
                <a href="mahasiswa-reservasi.php?ajukan=1" class="btn btn-brown" style="padding:10px 18px">
                    <i class="fa-solid fa-plus me-2"></i>Ajukan Reservasi
                </a>
            </div>

            <!-- Filter -->
            <form class="card-brown filter-card mb-4" method="get" action="mahasiswa-jadwal.php">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6 col-xl">
                        <label for="filterTanggal" class="form-label">Tanggal</label>
                        <input type="date" class="form-control" id="filterTanggal" name="tanggal" value="<?= $tanggal ?>">
                    </div>
                    <div class="col-md-6 col-xl">
                        <label for="filterRuang" class="form-label">Nama Ruang</label>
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
                        <a href="mahasiswa-jadwal.php" class="btn btn-white">Reset</a>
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
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($jumlah == 0) { ?>
                                <tr><td colspan="6" class="empty-state">
                                    <i class="fa-solid fa-calendar-xmark"></i>
                                    Tidak ada reservasi disetujui yang cocok dengan filter.
                                </td></tr>
                            <?php } ?>
                            <?php while ($r = mysqli_fetch_assoc($data)) { ?>
                                <tr>
                                    <td class="text-nowrap"><?= date("d/m/Y", strtotime($r['tanggal'])) ?></td>
                                    <td><?= $r['nama_ruang'] ?></td>
                                    <td class="text-end"><?= $r['kapasitas'] ?></td>
                                    <td><?= $r['lokasi'] ?></td>
                                    <td class="text-nowrap"><?= substr($r['jam_mulai'], 0, 5) ?>–<?= substr($r['jam_selesai'], 0, 5) ?></td>
                                    <td><span class="badge rounded-pill text-bg-success">Disetujui</span></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <p class="showing mt-4">
                <?php if ($jumlah > 0) { echo "Menampilkan 1–$jumlah dari $jumlah jadwal"; } else { echo "Tidak ada jadwal untuk ditampilkan."; } ?>
            </p>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
