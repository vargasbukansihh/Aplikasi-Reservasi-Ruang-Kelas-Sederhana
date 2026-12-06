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
$reservationCount = $conn->prepare(
    'SELECT COUNT(*) FROM reservasi WHERE id_pengguna = :id'
);
$reservationCount->execute(['id' => $id]);

if ((int) $reservationCount->fetchColumn() > 0) {
    $_SESSION['pengguna_notice'] = 'Mahasiswa tidak dapat dihapus karena memiliki riwayat reservasi.';
    $_SESSION['pengguna_notice_type'] = 'danger';
} else {
    $statement = $conn->prepare(
        "DELETE FROM pengguna WHERE id_pengguna = :id AND role = 'mahasiswa'"
    );
    $result = $statement->execute(['id' => $id]);

    if ($result && $statement->rowCount() > 0) {
        $_SESSION['pengguna_notice'] = 'Mahasiswa berhasil dihapus.';
        $_SESSION['pengguna_notice_type'] = 'success';
    } else {
        $_SESSION['pengguna_notice'] = 'Mahasiswa gagal dihapus.';
        $_SESSION['pengguna_notice_type'] = 'danger';
    }
}

unset($_SESSION['pengguna_form_values'], $_SESSION['pengguna_reopen_modal']);
header('Location: ../admin/data_pengguna.php');
exit;
