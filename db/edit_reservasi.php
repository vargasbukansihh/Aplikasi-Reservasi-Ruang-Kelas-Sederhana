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

// Hanya reservasi milik sendiri yang masih diajukan yang boleh diubah
$cek = mysqli_query($koneksi, "SELECT * FROM reservasi WHERE id_reservasi=$id AND id_pengguna=$id_pengguna AND status='diajukan'");
if (mysqli_num_rows($cek) == 0) {
    header("Location: ../mahasiswa/mahasiswa-reservasi.php?gagal=status");
    exit;
}

$error = array();
$f_id_ruang = (int)$_POST['id_ruang'];
$f_tanggal = trim($_POST['tanggal']);
$f_mulai = trim($_POST['jam_mulai']);
$f_selesai = trim($_POST['jam_selesai']);
$f_keperluan = trim($_POST['keperluan']);

$tanggal = mysqli_real_escape_string($koneksi, $f_tanggal);
$mulai = mysqli_real_escape_string($koneksi, $f_mulai);
$selesai = mysqli_real_escape_string($koneksi, $f_selesai);
$keperluan = mysqli_real_escape_string($koneksi, $f_keperluan);

if ($f_id_ruang == 0) {
    $error['id_ruang'] = "Ruang wajib dipilih.";
} else {
    $cek = mysqli_query($koneksi, "SELECT * FROM ruang WHERE id_ruang=$f_id_ruang AND status_aktif=1 AND dihapus_pada IS NULL");
    if (mysqli_num_rows($cek) == 0) {
        $error['id_ruang'] = "Ruang tidak tersedia.";
    }
}
if ($f_tanggal == "") {
    $error['tanggal'] = "Tanggal wajib diisi.";
} elseif ($f_tanggal < date("Y-m-d")) {
    $error['tanggal'] = "Tanggal tidak boleh sebelum hari ini.";
}
if ($f_mulai == "") {
    $error['jam_mulai'] = "Jam mulai wajib diisi.";
}
if ($f_selesai == "") {
    $error['jam_selesai'] = "Jam selesai wajib diisi.";
} elseif ($f_mulai != "" && $f_selesai <= $f_mulai) {
    $error['jam_selesai'] = "Harus lebih besar dari jam mulai.";
}
if ($f_keperluan == "") {
    $error['keperluan'] = "Keperluan wajib diisi.";
} elseif (strlen($f_keperluan) > 200) {
    $error['keperluan'] = "Keperluan maksimal 200 karakter.";
}

// Cek bentrok dengan reservasi yang sudah disetujui
if (count($error) == 0) {
    $cek = mysqli_query($koneksi, "SELECT * FROM reservasi WHERE id_ruang=$f_id_ruang AND tanggal='$tanggal' AND status='disetujui' AND jam_mulai < '$selesai' AND jam_selesai > '$mulai'");
    if (mysqli_num_rows($cek) > 0) {
        $error['jam_mulai'] = "Jadwal bentrok dengan reservasi lain yang sudah disetujui.";
    }
}

if (count($error) > 0) {
    $_SESSION['form_res'] = array(
        'aksi' => 'ubah',
        'id' => $id,
        'id_ruang' => $f_id_ruang,
        'tanggal' => $f_tanggal,
        'jam_mulai' => $f_mulai,
        'jam_selesai' => $f_selesai,
        'keperluan' => $f_keperluan,
        'error' => $error
    );
    header("Location: ../mahasiswa/mahasiswa-reservasi.php");
    exit;
}

mysqli_query($koneksi, "UPDATE reservasi SET id_ruang=$f_id_ruang, tanggal='$tanggal', jam_mulai='$mulai', jam_selesai='$selesai', keperluan='$keperluan' WHERE id_reservasi=$id AND id_pengguna=$id_pengguna AND status='diajukan'");
header("Location: ../mahasiswa/mahasiswa-reservasi.php?sukses=ubah");
exit;
