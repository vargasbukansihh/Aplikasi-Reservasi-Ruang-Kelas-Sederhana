<?php
session_start();
include "koneksi.php";

if ($_SERVER['REQUEST_METHOD'] != "POST") {
    header("Location: ../admin/ruang.php");
    exit;
}

$id = (int)$_POST['id_ruang'];

mysqli_query($koneksi, "UPDATE ruang SET dihapus_pada=NOW() WHERE id_ruang=$id");
header("Location: ../admin/ruang.php?sukses=hapus");
exit;
