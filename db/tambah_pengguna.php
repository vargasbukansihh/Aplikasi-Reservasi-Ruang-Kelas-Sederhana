<?php
require_once __DIR__ . '/auth.php';
requireAdminAccess();
require_once __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/data_pengguna.php');
    exit;
}

$csrfToken = $_SESSION['csrf_pengguna'] ?? '';
$submittedToken = $_POST['csrf_token'] ?? '';
if (
    !is_string($csrfToken)
    || !is_string($submittedToken)
    || !hash_equals($csrfToken, $submittedToken)
) {
    header('Location: ../admin/data_pengguna.php');
    exit;
}

$nim = $_POST['nim'] ?? '';
$nama = $_POST['nama'] ?? '';
$username = $_POST['username'] ?? '';
$email = $_POST['email'] ?? '';
$kelas = $_POST['kelas'] ?? '';
$password = $_POST['password'] ?? '';
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$statement = $conn->prepare(
    'INSERT INTO pengguna (nim, nama, username, email, password, kelas, role)
     VALUES (:nim, :nama, :username, :email, :password, :kelas, :role)'
);
$result = $statement->execute([
    'nim' => $nim,
    'nama' => $nama,
    'username' => $username,
    'email' => $email,
    'password' => $passwordHash,
    'kelas' => $kelas,
    'role' => 'mahasiswa',
]);

if ($result) {
    $_SESSION['pengguna_notice'] = 'Mahasiswa berhasil ditambahkan.';
    $_SESSION['pengguna_notice_type'] = 'success';
} else {
    $_SESSION['pengguna_notice'] = 'Mahasiswa gagal ditambahkan.';
    $_SESSION['pengguna_notice_type'] = 'danger';
}

unset($_SESSION['pengguna_form_values'], $_SESSION['pengguna_reopen_modal']);
header('Location: ../admin/data_pengguna.php');
exit;
