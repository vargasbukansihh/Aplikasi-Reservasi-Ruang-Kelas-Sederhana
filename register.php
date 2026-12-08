<?php
session_start();
include "db/koneksi.php";

if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == "admin") {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: mahasiswa/mahasiswa-dashboard.php");
    }
    exit;
}

$error = array();

if (isset($_POST['nama'])) {
    $nama = mysqli_real_escape_string($koneksi, trim($_POST['nama']));
    $nim = mysqli_real_escape_string($koneksi, trim($_POST['nim']));
    $username = mysqli_real_escape_string($koneksi, trim($_POST['username']));
    $email = mysqli_real_escape_string($koneksi, trim($_POST['email']));
    $kelas = mysqli_real_escape_string($koneksi, trim($_POST['kelas']));
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    // Cek input kosong
    if ($nama == "") {
        $error['nama'] = "Nama lengkap wajib diisi.";
    }
    if ($nim == "") {
        $error['nim'] = "NIM wajib diisi.";
    }
    if ($username == "") {
        $error['username'] = "Username wajib diisi.";
    }
    if ($email == "") {
        $error['email'] = "Email wajib diisi.";
    }
    if ($password == "") {
        $error['password'] = "Password wajib diisi.";
    }
    if ($password_confirm == "") {
        $error['password_confirm'] = "Konfirmasi password wajib diisi.";
    }
    if (!isset($_POST['terms'])) {
        $error['terms'] = "Anda harus menyetujui ketentuan penggunaan.";
    }

    // Cek format
    if (!isset($error['email']) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error['email'] = "Format email tidak valid.";
    }
    if (!isset($error['password']) && strlen($password) < 8) {
        $error['password'] = "Password minimal 8 karakter.";
    }
    if (!isset($error['password']) && !isset($error['password_confirm']) && $password != $password_confirm) {
        $error['password_confirm'] = "Konfirmasi password tidak sama.";
    }

    // Cek data yang sudah terdaftar
    if (!isset($error['nim'])) {
        $query = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE nim='$nim'");
        if (mysqli_num_rows($query) > 0) {
            $error['nim'] = "NIM sudah terdaftar.";
        }
    }
    if (!isset($error['username'])) {
        $query = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE username='$username'");
        if (mysqli_num_rows($query) > 0) {
            $error['username'] = "Username sudah dipakai.";
        }
    }
    if (!isset($error['email'])) {
        $query = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE email='$email'");
        if (mysqli_num_rows($query) > 0) {
            $error['email'] = "Email sudah terdaftar.";
        }
    }

    if (count($error) == 0) {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        mysqli_query($koneksi, "INSERT INTO pengguna (nim, nama, username, email, password, kelas, role)
                                VALUES ('$nim', '$nama', '$username', '$email', '$hash', '$kelas', 'mahasiswa')");

        header("Location: login.php?daftar=berhasil");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun - Reservasi Kelas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-page d-flex flex-column align-items-center justify-content-center px-3 py-4">

    <div class="brand d-flex align-items-center gap-2 mb-3">
        <img src="assets/img/logo%20pbl.png" alt="Logo">
        <span>Reservasi Kelas</span>
    </div>

    <div class="register-card shadow-sm">
        <h1>Daftar Akun</h1>

        <form action="register.php" method="post">
            <div class="mb-3">
                <label for="nama" class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control <?php if (isset($error['nama'])) { echo 'border-danger'; } ?>" id="nama" name="nama"
                       placeholder="Nama sesuai KTM"
                       value="<?php if (isset($_POST['nama'])) { echo $_POST['nama']; } ?>">
                <?php if (isset($error['nama'])) { ?>
                    <div class="text-danger small mt-1"><?php echo $error['nama']; ?></div>
                <?php } ?>
            </div>

            <div class="mb-3">
                <label for="nim" class="form-label">NIM</label>
                <input type="text" class="form-control <?php if (isset($error['nim'])) { echo 'border-danger'; } ?>" id="nim" name="nim"
                       placeholder="Nomor induk mahasiswa"
                       value="<?php if (isset($_POST['nim'])) { echo $_POST['nim']; } ?>">
                <?php if (isset($error['nim'])) { ?>
                    <div class="text-danger small mt-1"><?php echo $error['nim']; ?></div>
                <?php } ?>
            </div>

            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control <?php if (isset($error['username'])) { echo 'border-danger'; } ?>" id="username" name="username"
                       placeholder="Username untuk login"
                       value="<?php if (isset($_POST['username'])) { echo $_POST['username']; } ?>">
                <?php if (isset($error['username'])) { ?>
                    <div class="text-danger small mt-1"><?php echo $error['username']; ?></div>
                <?php } ?>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="text" class="form-control <?php if (isset($error['email'])) { echo 'border-danger'; } ?>" id="email" name="email"
                       placeholder="nama@contoh.com"
                       value="<?php if (isset($_POST['email'])) { echo $_POST['email']; } ?>">
                <?php if (isset($error['email'])) { ?>
                    <div class="text-danger small mt-1"><?php echo $error['email']; ?></div>
                <?php } ?>
            </div>

            <div class="mb-3">
                <label for="kelas" class="form-label">Kelas (opsional)</label>
                <input type="text" class="form-control" id="kelas" name="kelas"
                       placeholder="Contoh: TI-2A"
                       value="<?php if (isset($_POST['kelas'])) { echo $_POST['kelas']; } ?>">
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control <?php if (isset($error['password'])) { echo 'border-danger'; } ?>" id="password" name="password"
                       placeholder="Minimal 8 karakter">
                <?php if (isset($error['password'])) { ?>
                    <div class="text-danger small mt-1"><?php echo $error['password']; ?></div>
                <?php } ?>
            </div>

            <div class="mb-3">
                <label for="password_confirm" class="form-label">Konfirmasi Password</label>
                <input type="password" class="form-control <?php if (isset($error['password_confirm'])) { echo 'border-danger'; } ?>" id="password_confirm" name="password_confirm"
                       placeholder="Ulangi password">
                <?php if (isset($error['password_confirm'])) { ?>
                    <div class="text-danger small mt-1"><?php echo $error['password_confirm']; ?></div>
                <?php } ?>
            </div>

            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input <?php if (isset($error['terms'])) { echo 'border-danger'; } ?>" type="checkbox" id="terms" name="terms"
                           <?php if (isset($_POST['terms'])) { echo 'checked'; } ?>>
                    <label class="form-check-label" for="terms">Saya menyetujui ketentuan penggunaan</label>
                </div>
                <?php if (isset($error['terms'])) { ?>
                    <div class="text-danger small mt-1"><?php echo $error['terms']; ?></div>
                <?php } ?>
            </div>

            <button type="submit" class="btn btn-daftar w-100">
                <i class="fa-solid fa-user-plus me-2"></i>Daftar
            </button>

            <p class="login-text text-center mt-3 mb-0">
                Sudah punya akun?
                <a href="login.php" class="link-dark-underline ms-1">Masuk</a>
            </p>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
