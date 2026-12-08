<?php
session_start();
include "db/koneksi.php";
include "db/smtp.php";
require "lib/PHPMailer/src/Exception.php";
require "lib/PHPMailer/src/PHPMailer.php";
require "lib/PHPMailer/src/SMTP.php";

use PHPMailer\PHPMailer\PHPMailer;

$error_email = "";
$sukses = false;
$gagal = false;
$email = "";

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $email = trim($_POST['email']);
    $email_sql = mysqli_real_escape_string($koneksi, $email);

    if ($email == "") {
        $error_email = "Email wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_email = "Format email tidak valid.";
    } else {
        $query = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE email='$email_sql'");
        if (mysqli_num_rows($query) == 0) {
            // Pesan sama seperti jika email terdaftar, agar email tidak bisa ditebak
            $sukses = true;
        } else {
            $user = mysqli_fetch_assoc($query);
            $id = $user['id_pengguna'];

            // Token acak; yang disimpan di database hanya hash-nya, berlaku 1 jam
            $token = bin2hex(random_bytes(32));
            $token_hash = hash("sha256", $token);
            mysqli_query($koneksi, "REPLACE INTO password_reset_tokens (id_pengguna, token_hash, expires_at) VALUES ($id, '$token_hash', DATE_ADD(NOW(), INTERVAL 1 HOUR))");

            $link = $base_url . "/reset-password.php?token=" . $token;

            $mail = new PHPMailer();
            $mail->isSMTP();
            $mail->Host = $smtp_host;
            $mail->Port = $smtp_port;
            $mail->SMTPAuth = true;
            $mail->Username = $smtp_username;
            $mail->Password = $smtp_password;
            $mail->SMTPSecure = $smtp_secure;
            $mail->CharSet = "UTF-8";
            $mail->setFrom($smtp_from, $smtp_from_name);
            $mail->addAddress($user['email'], $user['nama']);
            $mail->isHTML(true);
            $mail->Subject = "Reset Password - Reservasi Kelas";
            $mail->Body = "<p>Halo " . $user['nama'] . ",</p>"
                . "<p>Kami menerima permintaan untuk membuat password baru. Klik tautan berikut (berlaku 1 jam):</p>"
                . "<p><a href=\"$link\">$link</a></p>"
                . "<p>Jika Anda tidak meminta ini, abaikan email ini.</p>";
            $mail->AltBody = "Buat password baru (berlaku 1 jam): $link";

            if ($mail->send()) {
                $sukses = true;
            } else {
                $gagal = true;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Password - Reservasi Kelas</title>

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
        <h1>Lupa Password?</h1>
        <p class="auth-desc">Masukkan email yang terdaftar. Kami akan mengirim tautan untuk membuat password baru.</p>

        <?php if ($sukses) { ?>
            <div class="alert alert-success py-2 small" role="alert">
                Jika email terdaftar, tautan reset telah dikirim.
            </div>
        <?php } ?>
        <?php if ($gagal) { ?>
            <div class="alert alert-danger py-2 small" role="alert">
                Email gagal dikirim. Silakan coba lagi nanti.
            </div>
        <?php } ?>

        <form method="post" action="lupa-password.php">
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="text" class="form-control <?php if ($error_email != "") echo 'border-danger'; ?>" id="email" name="email"
                       placeholder="nama@contoh.com" value="<?= $email ?>">
                <?php if ($error_email != "") { ?><div class="text-danger small mt-1"><?= $error_email ?></div><?php } ?>
            </div>

            <button type="submit" class="btn btn-submit w-100 mt-3">Kirim tautan reset</button>

            <p class="back-text text-center mt-3 mb-0">
                <a href="login.php" class="link-dark-underline">Kembali ke login</a>
            </p>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
