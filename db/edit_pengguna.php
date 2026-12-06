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

$id = $_POST['id'] ?? '';
$nim = $_POST['nim'] ?? '';
$nama = $_POST['nama'] ?? '';
$username = $_POST['username'] ?? '';
$email = $_POST['email'] ?? '';
$kelas = $_POST['kelas'] ?? '';
$password = $_POST['password'] ?? '';

$parameters = [
    'nim' => $nim,
    'nama' => $nama,
    'username' => $username,
    'email' => $email,
    'kelas' => $kelas,
    'id' => $id,
];

if ($password !== '') {
    $statement = $conn->prepare(
        "UPDATE pengguna
         SET nim = :nim, nama = :nama, username = :username, email = :email,
             password = :password, kelas = :kelas
         WHERE id_pengguna = :id AND role = 'mahasiswa'"
    );
    $parameters['password'] = password_hash($password, PASSWORD_DEFAULT);
} else {
    $statement = $conn->prepare(
        "UPDATE pengguna
         SET nim = :nim, nama = :nama, username = :username, email = :email,
             kelas = :kelas
         WHERE id_pengguna = :id AND role = 'mahasiswa'"
    );
}

$result = $statement->execute($parameters);

if ($result) {
    $_SESSION['pengguna_notice'] = 'Perubahan data mahasiswa berhasil disimpan.';
    $_SESSION['pengguna_notice_type'] = 'success';
} else {
    $_SESSION['pengguna_notice'] = 'Data mahasiswa gagal diubah.';
    $_SESSION['pengguna_notice_type'] = 'danger';
}

unset($_SESSION['pengguna_form_values'], $_SESSION['pengguna_reopen_modal']);
header('Location: ../admin/data_pengguna.php');
exit;
