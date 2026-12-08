<?php
session_start();
include "db/koneksi.php";

$token = isset($_GET['token']) ? $_GET['token'] : (isset($_POST['token']) ? $_POST['token'] : "");
$token_hash = hash("sha256", $token);

// Token harus ada di database dan belum kedaluwarsa
$query = mysqli_query($koneksi, "SELECT * FROM password_reset_tokens WHERE token_hash='$token_hash' AND expires_at > NOW()");
$valid = mysqli_num_rows($query) > 0;
$data = mysqli_fetch_assoc($query);

$error_password = "";
$error_confirm = "";

if ($valid && $_SERVER['REQUEST_METHOD'] == "POST") {
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    if ($password == "") {
        $error_password = "Password baru wajib diisi.";
    } elseif (strlen($password) < 8) {
        $error_password = "Password minimal 8 karakter.";
    }
    if ($password_confirm == "") {
        $error_confirm = "Konfirmasi password wajib diisi.";
    } elseif ($password != $password_confirm) {
        $error_confirm = "Konfirmasi password tidak sama.";
    }

    if ($error_password == "" && $error_confirm == "") {
        $id = $data['id_pengguna'];
        $hash = password_hash($password, PASSWORD_DEFAULT);
        mysqli_query($koneksi, "UPDATE pengguna SET password='$hash' WHERE id_pengguna=$id");
        mysqli_query($koneksi, "DELETE FROM password_reset_tokens WHERE id_pengguna=$id");
        header("Location: login.php?reset=berhasil");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Password Baru - Reservasi Kelas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-page d-flex flex-column align-items-center justify-content-center px-3 py-4">

    <div class="brand d-flex align-items-center gap-2 mb-3">
        <img src="assets/img/logo%20pbl.png" alt="Logo">
        <span>Reservasi Kelas</span>
    </div>

    <div class="auth-card shadow-sm">
        <?php if (!$valid) { ?>
            <h1>Tautan Tidak Valid</h1>
            <p class="auth-desc">Tautan reset password tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.</p>
            <a href="lupa-password.php" class="btn btn-submit w-100 mt-3">Minta tautan baru</a>
        <?php } else { ?>
        <h1>Buat Password Baru</h1>
        <p class="auth-desc">Gunakan password minimal 8 karakter.</p>

        <form method="post" action="reset-password.php">
            <input type="hidden" name="token" value="<?= $token ?>">
            <div class="mb-3">
                <label for="password" class="form-label">Password baru</label>
                <input type="password" class="form-control <?php if ($error_password != "") echo 'border-danger'; ?>" id="password" name="password"
                       placeholder="Minimal 8 karakter" autocomplete="new-password">
                <?php if ($error_password != "") { ?><div class="text-danger small mt-1"><?= $error_password ?></div><?php } ?>
            </div>

            <div class="mb-3">
                <label for="password_confirm" class="form-label">Konfirmasi password</label>
                <input type="password" class="form-control <?php if ($error_confirm != "") echo 'border-danger'; ?>" id="password_confirm" name="password_confirm"
                       placeholder="Ulangi password baru" autocomplete="new-password">
                <?php if ($error_confirm != "") { ?><div class="text-danger small mt-1"><?= $error_confirm ?></div><?php } ?>
            </div>

            <button type="submit" class="btn btn-submit w-100 mt-3">Simpan password baru</button>
        </form>
        <?php } ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
