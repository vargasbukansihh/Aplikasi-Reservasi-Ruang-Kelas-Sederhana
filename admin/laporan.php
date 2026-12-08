<?php
session_start();
include "../db/koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != "admin") {
    header("Location: ../login.php");
    exit;
}

// Filter
$dari = isset($_GET['dari']) ? $_GET['dari'] : date("Y-m-01", strtotime("-1 month"));
$sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date("Y-m-t");
$id_ruang = isset($_GET['ruang']) ? (int)$_GET['ruang'] : 0;
$dari_sql = mysqli_real_escape_string($koneksi, $dari);
$sampai_sql = mysqli_real_escape_string($koneksi, $sampai);

$on = "";
if ($dari != "") {
    $on .= " AND reservasi.tanggal >= '$dari_sql'";
}
if ($sampai != "") {
    $on .= " AND reservasi.tanggal <= '$sampai_sql'";
}
$where = "WHERE (ruang.dihapus_pada IS NULL OR reservasi.id_reservasi IS NOT NULL)";
if ($id_ruang > 0) {
    $where .= " AND ruang.id_ruang=$id_ruang";
}

// Rekap per ruang
$rekap = mysqli_query($koneksi, "SELECT ruang.nama_ruang,
        COUNT(reservasi.id_reservasi) AS total,
        SUM(IF(reservasi.status='diajukan', 1, 0)) AS diajukan,
        SUM(IF(reservasi.status='disetujui', 1, 0)) AS disetujui,
        SUM(IF(reservasi.status='ditolak', 1, 0)) AS ditolak,
        SUM(IF(reservasi.status='selesai', 1, 0)) AS selesai,
        SUM(IF(reservasi.status='batal', 1, 0)) AS batal,
        SUM(IF(reservasi.status='selesai', TIME_TO_SEC(TIMEDIFF(reservasi.jam_selesai, reservasi.jam_mulai)), 0)) / 3600 AS jam
    FROM ruang
    LEFT JOIN reservasi ON reservasi.id_ruang = ruang.id_ruang $on
    $where
    GROUP BY ruang.id_ruang, ruang.nama_ruang
    ORDER BY ruang.nama_ruang");

$daftar_ruang = mysqli_query($koneksi, "SELECT id_ruang, nama_ruang FROM ruang ORDER BY nama_ruang");

// Statistik dan data grafik
$baris = array();
$label = array();
$nilai = array();
$total_reservasi = 0;
$total_jam = 0;
$ruang_top = "—";
$top_jam = -1;
$top_total = 0;
while ($r = mysqli_fetch_assoc($rekap)) {
    $baris[] = $r;
    $label[] = $r['nama_ruang'];
    $nilai[] = (int)$r['total'];
    $total_reservasi += $r['total'];
    $total_jam += $r['jam'];
    if ($r['total'] > 0 && ($r['jam'] > $top_jam || ($r['jam'] == $top_jam && $r['total'] > $top_total))) {
        $ruang_top = $r['nama_ruang'];
        $top_jam = $r['jam'];
        $top_total = $r['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Penggunaan Ruang - Reservasi Kelas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="page-admin-laporan">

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
            <a class="nav-link" href="jadwal.php"><i class="fa-solid fa-calendar-days"></i>Jadwal</a>
            <a class="nav-link active" href="laporan.php"><i class="fa-solid fa-chart-column"></i>Laporan</a>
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
                        <li class="breadcrumb-item active" aria-current="page">Laporan</li>
                    </ol>
                </nav>
            </div>
            <span><?= $_SESSION['username'] ?></span>
        </header>

        <main class="content">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
                <div>
                    <h1 class="page-title">Laporan Penggunaan Ruang</h1>
                    <div class="page-sub">Jumlah mencakup semua status; jam pemakaian dihitung dari reservasi selesai.</div>
                </div>
                <button type="button" class="btn btn-brown no-print" id="btnPdf" style="padding:10px 18px">
                    <i class="fa-solid fa-file-pdf me-2"></i>Ekspor PDF
                </button>
            </div>

            <!-- Filter -->
            <form class="card-brown filter-card mb-3 no-print" method="get" action="laporan.php">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6 col-xl">
                        <label for="dari" class="form-label">Periode Dari</label>
                        <input type="date" class="form-control" id="dari" name="dari" value="<?= $dari ?>">
                    </div>
                    <div class="col-md-6 col-xl">
                        <label for="sampai" class="form-label">Sampai</label>
                        <input type="date" class="form-control" id="sampai" name="sampai" value="<?= $sampai ?>">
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
                    <div class="col-md-6 col-xl-auto">
                        <button type="submit" class="btn btn-brown w-100">
                            <i class="fa-solid fa-filter me-2"></i>Tampilkan
                        </button>
                    </div>
                </div>
            </form>

            <!-- Statistik -->
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <div class="card-brown stat-card">
                        <div class="label">Total Reservasi</div>
                        <div class="value"><?= $total_reservasi ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card-brown stat-card">
                        <div class="label">Total Jam Pemakaian</div>
                        <div class="value"><?= number_format($total_jam, 2, ",", ".") ?> jam</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card-brown stat-card">
                        <div class="label">Ruang Paling Sering Dipakai</div>
                        <div class="value"><?= $ruang_top ?></div>
                    </div>
                </div>
            </div>

            <!-- Grafik + rekap -->
            <div class="row g-3">
                <div class="col-xl-5">
                    <div class="card-brown panel">
                        <h2>Reservasi per Ruang</h2>
                        <div class="chart-box">
                            <canvas id="chartRuang" aria-label="Grafik reservasi per ruang" role="img"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-xl-7">
                    <div class="card-brown panel">
                        <h2>Rekap per Ruang</h2>
                        <div class="table-wrap">
                            <div class="table-responsive">
                                <table class="table table-brown">
                                    <thead>
                                        <tr>
                                            <th>Ruang</th>
                                            <th class="text-end">Total</th>
                                            <th class="text-end">Diajukan</th>
                                            <th class="text-end">Disetujui</th>
                                            <th class="text-end">Ditolak</th>
                                            <th class="text-end">Selesai</th>
                                            <th class="text-end">Batal</th>
                                            <th class="text-end">Jam Pemakaian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($baris) == 0) { ?>
                                            <tr><td colspan="8" class="text-center">Tidak ada data ruang.</td></tr>
                                        <?php } ?>
                                        <?php foreach ($baris as $r) { ?>
                                            <tr>
                                                <td><?= $r['nama_ruang'] ?></td>
                                                <td class="text-end"><?= $r['total'] ?></td>
                                                <td class="text-end"><?= $r['diajukan'] ?></td>
                                                <td class="text-end"><?= $r['disetujui'] ?></td>
                                                <td class="text-end"><?= $r['ditolak'] ?></td>
                                                <td class="text-end"><?= $r['selesai'] ?></td>
                                                <td class="text-end"><?= $r['batal'] ?></td>
                                                <td class="text-end"><?= number_format($r['jam'], 2, ",", ".") ?></td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        // ---- Grafik ----
        new Chart(document.getElementById('chartRuang'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($label) ?>,
                datasets: [{
                    label: 'Jumlah reservasi',
                    data: <?= json_encode($nilai) ?>,
                    backgroundColor: '#75502d',
                    hoverBackgroundColor: '#5a4029',
                    maxBarThickness: 28
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#666', font: { size: 10 } } },
                    y: { beginAtZero: true, ticks: { precision: 0, color: '#666', font: { size: 10 } } }
                }
            }
        });

        // Ekspor PDF
        document.getElementById('btnPdf').addEventListener('click', () => window.print());
    </script>
</body>
</html>
