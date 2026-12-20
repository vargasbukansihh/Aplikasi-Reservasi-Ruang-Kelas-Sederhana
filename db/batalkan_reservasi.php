<?php
session_start();
include "koneksi.php";

if ($_SERVER['REQUEST_METHOD'] != "POST") {
    header("Location: ../mahasiswa/mahasiswa-reservasi.php");
    exit;
}

$id_pengguna = (int)$_SESSION['id_pengguna'];
$id = isset($_POST['id_reservasi']) ? (int)$_POST['id_reservasi'] : 0;

$query = mysqli_query($koneksi, "UPDATE reservasi
    SET status='batal'
    WHERE id_reservasi=$id AND id_pengguna=$id_pengguna AND status='disetujui'");

header("Location: ../mahasiswa/mahasiswa-reservasi.php?sukses=batalkan");
exit;
