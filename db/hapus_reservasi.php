<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != "mahasiswa") {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != "POST") {
    header("Location: ../mahasiswa/mahasiswa-reservasi.php");
    exit;
}

$id_pengguna = $_SESSION['id_pengguna'];

$id = (int)$_POST['id_reservasi'];

// Hanya reservasi milik sendiri yang masih diajukan yang boleh dihapus
$cek = mysqli_query($koneksi, "SELECT * FROM reservasi WHERE id_reservasi=$id AND id_pengguna=$id_pengguna AND status='diajukan'");
if (mysqli_num_rows($cek) == 0) {
    header("Location: ../mahasiswa/mahasiswa-reservasi.php?gagal=status");
    exit;
}

mysqli_query($koneksi, "DELETE FROM reservasi WHERE id_reservasi=$id");
header("Location: ../mahasiswa/mahasiswa-reservasi.php?sukses=hapus");
exit;
