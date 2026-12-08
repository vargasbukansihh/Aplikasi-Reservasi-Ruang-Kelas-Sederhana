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

$error = array();
$f_id = (int)$_POST['id_pengguna'];
$f_nama = trim($_POST['nama']);
$f_nim = trim($_POST['nim']);
$f_username = trim($_POST['username']);
$f_email = trim($_POST['email']);
$f_kelas = trim($_POST['kelas']);
$f_password = $_POST['password'];

$nama = mysqli_real_escape_string($koneksi, $f_nama);
$nim = mysqli_real_escape_string($koneksi, $f_nim);
$username = mysqli_real_escape_string($koneksi, $f_username);
$email = mysqli_real_escape_string($koneksi, $f_email);
$kelas = mysqli_real_escape_string($koneksi, $f_kelas);

if ($f_nama == "") {
    $error['nama'] = "Nama lengkap wajib diisi.";
}
if ($f_nim == "") {
    $error['nim'] = "NIM wajib diisi.";
} else {
    $cek = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE nim='$nim' AND id_pengguna != $f_id");
    if (mysqli_num_rows($cek) > 0) {
        $error['nim'] = "NIM sudah terdaftar.";
    }
}
if ($f_username == "") {
    $error['username'] = "Username wajib diisi.";
} else {
    $cek = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE username='$username' AND id_pengguna != $f_id");
    if (mysqli_num_rows($cek) > 0) {
        $error['username'] = "Username sudah digunakan.";
    }
}
if ($f_email == "") {
    $error['email'] = "Email wajib diisi.";
} elseif (!filter_var($f_email, FILTER_VALIDATE_EMAIL)) {
    $error['email'] = "Format email tidak valid.";
} else {
    $cek = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE email='$email' AND id_pengguna != $f_id");
    if (mysqli_num_rows($cek) > 0) {
        $error['email'] = "Email sudah digunakan.";
    }
}

if ($f_password != "" && strlen($f_password) < 8) {
    $error['password'] = "Password minimal 8 karakter.";
}

if (count($error) > 0) {
    $_SESSION['form_mhs'] = array(
        'aksi' => 'ubah',
        'id' => $f_id,
        'nama' => $f_nama,
        'nim' => $f_nim,
        'username' => $f_username,
        'email' => $f_email,
        'kelas' => $f_kelas,
        'error' => $error
    );
    header("Location: ../admin/mahasiswa.php");
    exit;
}

$set_password = "";
if ($f_password != "") {
    $hash = password_hash($f_password, PASSWORD_DEFAULT);
    $set_password = ", password='$hash'";
}
mysqli_query($koneksi, "UPDATE pengguna SET nim='$nim', nama='$nama', username='$username', email='$email', kelas='$kelas'$set_password WHERE id_pengguna=$f_id AND role='mahasiswa'");
header("Location: ../admin/mahasiswa.php?sukses=ubah");
exit;
