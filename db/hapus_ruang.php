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
$reservationCount = $conn->prepare(
    'SELECT COUNT(*) FROM reservasi WHERE id_ruang = :id'
);
$reservationCount->execute(['id' => $id]);

if ((int) $reservationCount->fetchColumn() > 0) {
    $_SESSION['ruang_notice'] = 'Ruang tidak dapat dihapus karena memiliki riwayat reservasi. Nonaktifkan ruang jika tidak lagi digunakan.';
    $_SESSION['ruang_notice_type'] = 'danger';
} else {
    $statement = $conn->prepare('DELETE FROM ruang WHERE id_ruang = :id');
    $result = $statement->execute(['id' => $id]);

    if ($result && $statement->rowCount() > 0) {
        $_SESSION['ruang_notice'] = 'Ruang berhasil dihapus.';
        $_SESSION['ruang_notice_type'] = 'success';
    } else {
        $_SESSION['ruang_notice'] = 'Ruang gagal dihapus.';
        $_SESSION['ruang_notice_type'] = 'danger';
    }
}

unset($_SESSION['ruang_form_values'], $_SESSION['ruang_reopen_modal']);
header('Location: ../admin/ruang.php');
exit;
