<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != "admin") {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != "POST") {
    header("Location: ../admin/ruang.php");
    exit;
}

$error = array();
$f_nama = trim($_POST['nama_ruang']);
$f_kapasitas = trim($_POST['kapasitas']);
$f_lokasi = trim($_POST['lokasi']);
$f_aktif = isset($_POST['status_aktif']) ? 1 : 0;

$nama = mysqli_real_escape_string($koneksi, $f_nama);
$lokasi = mysqli_real_escape_string($koneksi, $f_lokasi);

if ($f_nama == "") {
    $error['nama_ruang'] = "Nama ruang wajib diisi.";
} else {
    $cek = mysqli_query($koneksi, "SELECT * FROM ruang WHERE nama_ruang='$nama' AND dihapus_pada IS NULL");
    if (mysqli_num_rows($cek) > 0) {
        $error['nama_ruang'] = "Nama ruang sudah digunakan.";
    }
}
if ($f_kapasitas == "") {
    $error['kapasitas'] = "Kapasitas wajib diisi.";
} elseif (!is_numeric($f_kapasitas) || $f_kapasitas < 1) {
    $error['kapasitas'] = "Kapasitas harus berupa angka lebih dari 0.";
}
if ($f_lokasi == "") {
    $error['lokasi'] = "Lokasi wajib diisi.";
}

if (count($error) > 0) {
    $_SESSION['form_ruang'] = array(
        'aksi' => 'tambah',
        'id' => '',
        'nama' => $f_nama,
        'kapasitas' => $f_kapasitas,
        'lokasi' => $f_lokasi,
        'aktif' => $f_aktif,
        'error' => $error
    );
    header("Location: ../admin/ruang.php");
    exit;
}

$kapasitas = (int)$f_kapasitas;
mysqli_query($koneksi, "INSERT INTO ruang (nama_ruang, kapasitas, lokasi, status_aktif) VALUES ('$nama', $kapasitas, '$lokasi', $f_aktif)");
header("Location: ../admin/ruang.php?sukses=tambah");
exit;
