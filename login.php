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

$pesan = "";
$error_username = "";
$error_password = "";

if (isset($_POST['username'])) {
    $username = mysqli_real_escape_string($koneksi, trim($_POST['username']));
    $password = $_POST['password'];

    if ($username == "") {
        $error_username = "Username atau NIM wajib diisi.";
    }
    if ($password == "") {
        $error_password = "Password wajib diisi.";
    }

    if ($error_username == "" && $error_password == "") {
        $query = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE username='$username' OR nim='$username'");
        $cek = mysqli_num_rows($query);

        if ($cek > 0) {
            $data = mysqli_fetch_assoc($query);

            if (password_verify($password, $data['password'])) {
                $_SESSION['id_pengguna'] = $data['id_pengguna'];
                $_SESSION['nama'] = $data['nama'];
                $_SESSION['username'] = $data['username'];
                $_SESSION['role'] = $data['role'];

                if ($data['role'] == "admin") {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: mahasiswa/mahasiswa-dashboard.php");
                }
                exit;
            }
        }

        $pesan = "Username/NIM atau password salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Reservasi Kelas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-page d-flex flex-column align-items-center justify-content-center px-3">

    <div class="brand d-flex align-items-center gap-2 mb-3">
        <img src="assets/img/logo%20pbl.png" alt="Logo">
        <span>Reservasi Kelas</span>
    </div>

    <div class="login-card shadow-sm">
        <h1>Login</h1>

        <?php if (isset($_GET['daftar']) && $_GET['daftar'] == "berhasil") { ?>
            <div class="alert alert-success py-2 small" role="alert">Pendaftaran berhasil. Silakan login.</div>
        <?php } ?>
        <?php if (isset($_GET['reset']) && $_GET['reset'] == "berhasil") { ?>
            <div class="alert alert-success py-2 small" role="alert">Password berhasil diubah. Silakan login.</div>
        <?php } ?>

        <?php if ($pesan != "") { ?>
            <div class="alert alert-danger py-2 small" role="alert"><?php echo $pesan; ?></div>
        <?php } ?>

        <form action="login.php" method="post">
            <div class="mb-3">
                <label for="username" class="form-label">Username / NIM</label>
                <input type="text" class="form-control <?php if ($error_username != "") { echo 'border-danger'; } ?>" id="username" name="username"
                       placeholder="Username atau NIM"
                       value="<?php if (isset($_POST['username'])) { echo $_POST['username']; } ?>">
                <?php if ($error_username != "") { ?>
                    <div class="text-danger small mt-1"><?php echo $error_username; ?></div>
                <?php } ?>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="position-relative">
                    <input type="password" class="form-control pe-5 <?php if ($error_password != "") { echo 'border-danger'; } ?>" id="password" name="password"
                           placeholder="Masukkan password">
                    <button type="button" class="toggle-password" id="togglePassword" aria-label="Tampilkan password">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
                <?php if ($error_password != "") { ?>
                    <div class="text-danger small mt-1"><?php echo $error_password; ?></div>
                <?php } ?>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                    <label class="form-check-label" for="remember">Ingat saya</label>
                </div>
                <a href="lupa-password.php" class="link-dark-underline link-small">Lupa password?</a>
            </div>

            <button type="submit" class="btn btn-masuk w-100">
                <i class="fa-solid fa-right-to-bracket me-2"></i>Masuk
            </button>

            <p class="register-text text-center mt-3 mb-0">
                Belum punya akun?
                <a href="register.php" class="link-dark-underline ms-1">Daftar</a>
            </p>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const pwd = document.getElementById('password');
        const icon = document.querySelector('#togglePassword i');
        document.getElementById('togglePassword').addEventListener('click', () => {
            const show = pwd.type === 'password';
            pwd.type = show ? 'text' : 'password';
            icon.classList.toggle('fa-eye', !show);
            icon.classList.toggle('fa-eye-slash', show);
        });
    </script>
</body>
</html>
