<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != "admin") {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != "POST") {
    header("Location: ../admin/mahasiswa.php");
    exit;
}

$id = (int)$_POST['id_pengguna'];

// Mahasiswa yang sudah punya reservasi tidak boleh dihapus
$cek = mysqli_query($koneksi, "SELECT * FROM reservasi WHERE id_pengguna=$id");
if (mysqli_num_rows($cek) > 0) {
    header("Location: ../admin/mahasiswa.php?gagal=dipakai");
    exit;
}

mysqli_query($koneksi, "DELETE FROM password_reset_tokens WHERE id_pengguna=$id");
mysqli_query($koneksi, "DELETE FROM pengguna WHERE id_pengguna=$id AND role='mahasiswa'");
header("Location: ../admin/mahasiswa.php?sukses=hapus");
exit;
