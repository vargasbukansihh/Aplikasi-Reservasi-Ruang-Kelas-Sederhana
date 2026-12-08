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

// Cek bentrok dengan reservasi lain yang sudah disetujui (ruang dan tanggal sama, jam beririsan)
$id_ruang = $r['id_ruang'];
$tanggal = $r['tanggal'];
$jam_mulai = $r['jam_mulai'];
$jam_selesai = $r['jam_selesai'];
$cek = mysqli_query($koneksi, "SELECT * FROM reservasi WHERE id_ruang=$id_ruang AND tanggal='$tanggal' AND status='disetujui' AND id_reservasi != $id AND jam_mulai < '$jam_selesai' AND jam_selesai > '$jam_mulai'");
if (mysqli_num_rows($cek) > 0) {
    header("Location: ../admin/jadwal.php?gagal=bentrok");
    exit;
}

mysqli_query($koneksi, "UPDATE reservasi SET status='disetujui' WHERE id_reservasi=$id");
header("Location: ../admin/jadwal.php?sukses=setujui");
exit;
