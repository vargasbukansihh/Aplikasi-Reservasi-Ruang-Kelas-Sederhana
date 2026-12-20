<?php
session_start();
include "../db/koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != "admin") {
    header("Location: ../login.php");
    exit;
}

// Warna per status
$warna_status = array(
    'diajukan'  => 'warning',
    'disetujui' => 'success',
    'ditolak'   => 'danger',
    'selesai'   => 'primary',
    'batal'     => 'secondary'
);

// Statistik
$q = mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM ruang WHERE status_aktif=1 AND dihapus_pada IS NULL");
$ruang_aktif = mysqli_fetch_assoc($q)['jumlah'];

$q = mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM ruang WHERE dihapus_pada IS NULL");
$total_ruang = mysqli_fetch_assoc($q)['jumlah'];

$q = mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM reservasi WHERE tanggal=CURDATE()");
$reservasi_hari_ini = mysqli_fetch_assoc($q)['jumlah'];

$q = mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah FROM reservasi WHERE status='diajukan'");
$menunggu = mysqli_fetch_assoc($q)['jumlah'];

// Reservasi hari ini
$q_hari_ini = mysqli_query($koneksi, "SELECT reservasi.*, ruang.nama_ruang, pengguna.nama
    FROM reservasi
    -- Gunanya join untuk menghubungkan 2+ tabel
    JOIN ruang ON reservasi.id_ruang = ruang.id_ruang 
    JOIN pengguna ON reservasi.id_pengguna = pengguna.id_pengguna
    WHERE reservasi.tanggal = CURDATE()
    ORDER BY reservasi.jam_mulai");

// Ruang aktif yang tidak sedang dipakai
$q_tersedia = mysqli_query($koneksi, "SELECT * FROM ruang
    WHERE status_aktif = 1 AND dihapus_pada IS NULL
    AND id_ruang NOT IN (
        SELECT id_ruang FROM reservasi
        WHERE status = 'disetujui' AND tanggal = CURDATE() AND CURTIME() BETWEEN jam_mulai AND jam_selesai
    )
    ORDER BY nama_ruang");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Reservasi Kelas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="page-admin-dashboard">

    <!-- Sidebar -->
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
        <div class="brand d-flex align-items-center gap-2">
            <img src="../assets/img/logo%20pbl.png" alt="Logo">
            <span id="sidebarLabel">Reservasi Kelas</span>
            <button type="button" class="btn-close d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
        </div>

        <div class="menu-title">Menu Admin / Petugas</div>

        <nav class="nav flex-column">
            <a class="nav-link active" href="dashboard.php"><i class="fa-solid fa-gauge-high"></i>Dashboard</a>
            <a class="nav-link" href="ruang.php"><i class="fa-solid fa-building"></i>Ruang</a>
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
                        <li class="breadcrumb-item"><a href="#">Admin</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
                    </ol>
                </nav>
            </div>
            <span><?php echo $_SESSION['nama']; ?></span>
        </header>

        <main class="content">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                <div>
                    <h1 class="page-title">Dashboard</h1>
                    <div class="page-sub">Ringkasan ruang dan reservasi hari ini</div>
                </div>
                <a href="jadwal.php" class="btn btn-brown">
                    <i class="fa-solid fa-calendar-days me-2"></i>Jadwal Reservasi
                </a>
            </div>

            <!-- Statistik -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-xl-3">
                    <div class="card-brown stat-card">
                        <div class="label">Ruang Aktif</div>
                        <div class="value"><?php echo $ruang_aktif; ?></div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card-brown stat-card">
                        <div class="label">Total Ruang</div>
                        <div class="value"><?php echo $total_ruang; ?></div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card-brown stat-card">
                        <div class="label">Reservasi Hari Ini</div>
                        <div class="value"><?php echo $reservasi_hari_ini; ?></div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card-brown stat-card">
                        <div class="label">Menunggu Persetujuan</div>
                        <div class="value"><?php echo $menunggu; ?></div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <!-- Reservasi hari ini -->
                <div class="col-xl-8">
                    <div class="card-brown panel">
                        <h2>Reservasi Hari Ini</h2>
                        <div class="table-wrap">
                            <div class="table-responsive">
                                <table class="table table-brown">
                                    <thead>
                                        <tr>
                                            <th>Ruang</th>
                                            <th>Jam</th>
                                            <th>Peminjam</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (mysqli_num_rows($q_hari_ini) == 0) { ?>
                                            <tr>
                                                <td colspan="4" class="text-center">Belum ada reservasi hari ini.</td>
                                            </tr>
                                        <?php } ?>
                                        <?php while ($r = mysqli_fetch_assoc($q_hari_ini)) { ?>
                                            <tr>
                                                <td><?php echo $r['nama_ruang']; ?></td>
                                                <td class="text-nowrap"><?php echo substr($r['jam_mulai'], 0, 5); ?>–<?php echo substr($r['jam_selesai'], 0, 5); ?></td>
                                                <td><?php echo $r['nama']; ?></td>
                                                <td><span class="badge rounded-pill text-bg-<?php echo $warna_status[$r['status']]; ?>"><?php echo $r['status'] == "batal" ? "Dibatalkan" : ucfirst($r['status']); ?></span></td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ruang tersedia -->
                <div class="col-xl-4">
                    <div class="card-brown panel">
                        <h2>Ruang Tersedia Saat Ini</h2>

                        <?php if (mysqli_num_rows($q_tersedia) == 0) { ?>
                            <div class="text-center small">Tidak ada ruang yang tersedia saat ini.</div>
                        <?php } ?>
                        <?php while ($r = mysqli_fetch_assoc($q_tersedia)) { ?>
                            <div class="room-item d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <div class="name"><?php echo $r['nama_ruang']; ?></div>
                                    <div class="meta"><?php echo $r['lokasi']; ?> | Kap. <?php echo $r['kapasitas']; ?></div>
                                </div>
                                <span class="badge rounded-pill text-bg-success">Tersedia</span>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
