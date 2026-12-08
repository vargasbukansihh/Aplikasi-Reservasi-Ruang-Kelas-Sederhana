<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != "admin") {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != "POST") {
    header("Location: ../admin/jadwal.php");
    exit;
}

$id = (int)$_POST['id_reservasi'];

$query = mysqli_query($koneksi, "SELECT * FROM reservasi WHERE id_reservasi=$id");
$r = mysqli_fetch_assoc($query);

// Hanya reservasi berstatus diajukan yang bisa diproses
if (!$r || $r['status'] != "diajukan") {
    header("Location: ../admin/jadwal.php?gagal=status");
    exit;
}

mysqli_query($koneksi, "UPDATE reservasi SET status='ditolak' WHERE id_reservasi=$id");
header("Location: ../admin/jadwal.php?sukses=tolak");
exit;
