<?php
require_once __DIR__ . '/auth.php';
requireAdminAccess();
require_once __DIR__ . '/koneksi.php';

$redirect = static function (
    string $message,
    string $type = 'success',
    ?array $formValues = null,
    bool $reopenModal = false
): void {
    $_SESSION['pengguna_notice'] = $message;
    $_SESSION['pengguna_notice_type'] = $type;

    if ($reopenModal && $formValues !== null) {
        $_SESSION['pengguna_form_values'] = $formValues;
        $_SESSION['pengguna_reopen_modal'] = true;
    } else {
        unset($_SESSION['pengguna_form_values'], $_SESSION['pengguna_reopen_modal']);
    }

    header('Location: ../admin/data_pengguna.php');
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $redirect('Permintaan tidak valid.', 'danger');
}

$csrfToken = $_SESSION['csrf_pengguna'] ?? null;
$submittedToken = $_POST['csrf_token'] ?? null;
if (
    !is_string($csrfToken)
    || !is_string($submittedToken)
    || !hash_equals($csrfToken, $submittedToken)
) {
    $redirect('Permintaan tidak valid. Muat ulang halaman lalu coba kembali.', 'danger');
}

$formValues = [
    'id' => '',
    'nim' => '',
    'nama' => '',
    'username' => '',
    'email' => '',
    'kelas' => '',
];
$rawId = $_POST['id'] ?? '';
$rawNim = $_POST['nim'] ?? '';
$rawName = $_POST['nama'] ?? '';
$rawUsername = $_POST['username'] ?? '';
$rawEmail = $_POST['email'] ?? '';
$rawClass = $_POST['kelas'] ?? '';
$rawPassword = $_POST['password'] ?? '';

if (
    !is_string($rawId)
    || !is_string($rawNim)
    || !is_string($rawName)
    || !is_string($rawUsername)
    || !is_string($rawEmail)
    || !is_string($rawClass)
    || !is_string($rawPassword)
) {
    $redirect('Data mahasiswa tidak valid.', 'danger');
}

$formValues = [
    'id' => trim($rawId),
    'nim' => trim($rawNim),
    'nama' => trim($rawName),
    'username' => trim($rawUsername),
    'email' => trim($rawEmail),
    'kelas' => trim($rawClass),
];
$userId = filter_var(
    $formValues['id'],
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
);
if ($userId === false) {
    $redirect('ID mahasiswa tidak valid.', 'danger');
}

try {
    $existingStatement = $conn->prepare(
        "SELECT id_pengguna FROM pengguna
         WHERE id_pengguna = :id AND role = 'mahasiswa'"
    );
    $existingStatement->execute(['id' => $userId]);
    $existingUser = $existingStatement->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('User lookup failed: ' . $exception->getMessage());
    $redirect('Data mahasiswa tidak dapat diproses karena terjadi kesalahan database.', 'danger');
}
if (!$existingUser) {
    $redirect('Mahasiswa yang akan diubah tidak ditemukan.', 'danger');
}

$hasValidTextLength = static function (string $value, int $max, bool $allowEmpty = false): bool {
    if ($value === '') {
        return $allowEmpty;
    }

    return preg_match('/\A.{1,' . $max . '}\z/us', $value) === 1;
};
$nimIsValid = $hasValidTextLength($formValues['nim'], 20);
$passwordIsValid = $rawPassword === ''
    || (
        strlen($rawPassword) <= 72
        && preg_match('/\A.{8,}\z/us', $rawPassword) === 1
    );

if (
    !$hasValidTextLength($formValues['nama'], 100)
    || !$hasValidTextLength($formValues['username'], 100)
    || !$hasValidTextLength($formValues['email'], 254)
    || filter_var($formValues['email'], FILTER_VALIDATE_EMAIL) === false
    || !$hasValidTextLength($formValues['kelas'], 20, true)
    || !$nimIsValid
    || !$passwordIsValid
) {
    $redirect(
        'Periksa nama, username, email, NIM, kelas, dan password. NIM wajib untuk mahasiswa; password baru minimal 8 karakter dan maksimal 72 byte.',
        'danger',
        $formValues,
        true
    );
}

try {
    $duplicateUsername = $conn->prepare(
        'SELECT 1 FROM pengguna
         WHERE username = :username AND id_pengguna <> :id
         LIMIT 1'
    );
    $duplicateUsername->execute([
        'username' => $formValues['username'],
        'id' => $userId,
    ]);
    if ($duplicateUsername->fetchColumn()) {
        $redirect('Username tersebut sudah digunakan.', 'danger', $formValues, true);
    }

    $duplicateEmail = $conn->prepare(
        'SELECT 1 FROM pengguna
         WHERE email = :email AND id_pengguna <> :id
         LIMIT 1'
    );
    $duplicateEmail->execute([
        'email' => $formValues['email'],
        'id' => $userId,
    ]);
    if ($duplicateEmail->fetchColumn()) {
        $redirect('Email tersebut sudah digunakan.', 'danger', $formValues, true);
    }

    if ($formValues['nim'] !== '') {
        $duplicateNim = $conn->prepare(
            "SELECT 1 FROM pengguna
             WHERE nim = :nim AND nim <> '' AND id_pengguna <> :id
             LIMIT 1"
        );
        $duplicateNim->execute([
            'nim' => $formValues['nim'],
            'id' => $userId,
        ]);
        if ($duplicateNim->fetchColumn()) {
            $redirect('NIM tersebut sudah digunakan.', 'danger', $formValues, true);
        }
    }

    if ($rawPassword !== '') {
        $passwordHash = password_hash($rawPassword, PASSWORD_DEFAULT);
        if (!is_string($passwordHash)) {
            $redirect('Password tidak dapat diproses.', 'danger', $formValues, true);
        }

        $statement = $conn->prepare(
            'UPDATE pengguna
             SET nim = :nim, nama = :nama, username = :username, email = :email,
                 password = :password, kelas = :kelas
             WHERE id_pengguna = :id'
        );
        $statement->execute([
            'nim' => $formValues['nim'],
            'nama' => $formValues['nama'],
            'username' => $formValues['username'],
            'email' => $formValues['email'],
            'password' => $passwordHash,
            'kelas' => $formValues['kelas'],
            'id' => $userId,
        ]);
    } else {
        $statement = $conn->prepare(
            'UPDATE pengguna
             SET nim = :nim, nama = :nama, username = :username, email = :email,
                 kelas = :kelas
             WHERE id_pengguna = :id'
        );
        $statement->execute([
            'nim' => $formValues['nim'],
            'nama' => $formValues['nama'],
            'username' => $formValues['username'],
            'email' => $formValues['email'],
            'kelas' => $formValues['kelas'],
            'id' => $userId,
        ]);
    }
} catch (PDOException $exception) {
    error_log('User update failed: ' . $exception->getMessage());
    $message = $exception->getCode() === '23000'
        ? 'Username, email, atau NIM tersebut sudah digunakan.'
        : 'Mahasiswa tidak dapat diubah karena terjadi kesalahan database.';
    $redirect($message, 'danger', $formValues, true);
}

$redirect('Perubahan data mahasiswa berhasil disimpan.');
