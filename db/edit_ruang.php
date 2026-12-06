<?php
require_once __DIR__ . '/auth.php';
requireAdminAccess();
require_once __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/ruang.php');
    exit;
}

$csrfToken = $_SESSION['csrf_ruang'] ?? '';
$submittedToken = $_POST['csrf_token'] ?? '';
if (
    !is_string($csrfToken)
    || !is_string($submittedToken)
    || !hash_equals($csrfToken, $submittedToken)
) {
    header('Location: ../admin/ruang.php');
    exit;
}

$id = $_POST['id'] ?? '';
$nama = $_POST['nama'] ?? '';
$lokasi = $_POST['lokasi'] ?? '';
$kapasitas = $_POST['kapasitas'] ?? '';
$statusAktif = isset($_POST['aktif']) ? 1 : 0;

$statement = $conn->prepare(
    'UPDATE ruang
     SET nama_ruang = :nama,
         lokasi = :lokasi,
         kapasitas = :kapasitas,
         status_aktif = :status_aktif
     WHERE id_ruang = :id'
);
$result = $statement->execute([
    'nama' => $nama,
    'lokasi' => $lokasi,
    'kapasitas' => $kapasitas,
    'status_aktif' => $statusAktif,
    'id' => $id,
]);

if ($result) {
    $_SESSION['ruang_notice'] = 'Perubahan ruang berhasil disimpan.';
    $_SESSION['ruang_notice_type'] = 'success';
} else {
    $_SESSION['ruang_notice'] = 'Ruang gagal diubah.';
    $_SESSION['ruang_notice_type'] = 'danger';
}

unset($_SESSION['ruang_form_values'], $_SESSION['ruang_reopen_modal']);
header('Location: ../admin/ruang.php');
exit;
