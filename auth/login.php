<?php
// auth/login.php
// Satu halaman login untuk tiga peran: Guru/Admin (NIP), Siswa (NISN), Orang Tua (NISN anak).

require_once __DIR__ . '/../includes/auth.php';

if (user()) {
    redirect(halaman_beranda(user()['role']));
}

$user_lama  = $_SESSION['login_username'] ?? '';
unset($_SESSION['login_peran'], $_SESSION['login_username']);

// Mode: ?peran=... (default siswa). Form guru ada di login-guru.php.
$peran_tetap = $_GET['peran'] ?? 'siswa';
if (!in_array($peran_tetap, ['guru', 'siswa', 'orangtua'], true)) $peran_tetap = 'siswa';
$info_username = ['guru'     => ['NIP', 'Guru/Admin masuk dengan NIP.'],
                  'siswa'    => ['NISN', 'Siswa masuk dengan NISN.'],
                  'orangtua' => ['NISN Anak', 'Orang tua masuk dengan NISN anak dan password orang tua.']];
$judul_halaman = ['guru' => 'Login Guru / Admin', 'siswa' => 'Login Siswa', 'orangtua' => 'Login Orang Tua'];
$labelUser = $info_username[$peran_tetap][0];
$petunjuk  = $info_username[$peran_tetap][1];

$ikon_flash = [
    'success' => 'bi-check-circle-fill',
    'danger'  => 'bi-x-circle-fill',
    'warning' => 'bi-exclamation-triangle-fill',
    'info'    => 'bi-info-circle-fill',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul_halaman[$peran_tetap]) ?> - <?= e(APP_SEKOLAH) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/icons/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="halaman-login halaman-login-<?= e($peran_tetap) ?>">
<main class="login-wrap">
    <section class="login-card">
        <img class="login-logo" src="<?= e(url('assets/images/logo.svg')) ?>" alt="Logo <?= e(APP_SEKOLAH) ?>" width="64" height="64">
        <h1><?= e(APP_SEKOLAH) ?></h1>
        <p class="login-role"><?= e($judul_halaman[$peran_tetap]) ?></p>
        <p class="login-sub">Sistem Informasi Akademik &amp; Monitoring 7 Kebiasaan Anak Indonesia Hebat</p>

        <nav class="login-tabs" aria-label="Pilih peran login">
            <a class="login-tab<?= $peran_tetap === 'siswa' ? ' aktif' : '' ?>" href="<?= e(url('auth/login.php?peran=siswa')) ?>"<?= $peran_tetap === 'siswa' ? ' aria-current="page"' : '' ?>>Siswa</a>
            <a class="login-tab<?= $peran_tetap === 'guru' ? ' aktif' : '' ?>" href="<?= e(url('auth/login.php?peran=guru')) ?>"<?= $peran_tetap === 'guru' ? ' aria-current="page"' : '' ?>>Guru / Admin</a>
            <a class="login-tab<?= $peran_tetap === 'orangtua' ? ' aktif' : '' ?>" href="<?= e(url('auth/login.php?peran=orangtua')) ?>"<?= $peran_tetap === 'orangtua' ? ' aria-current="page"' : '' ?>>Orang Tua</a>
        </nav>

        <?php foreach (ambil_flash() as $f):
            $ikon = $ikon_flash[$f['tipe']] ?? 'bi-info-circle-fill'; ?>
            <div class="flash flash-<?= e($f['tipe']) ?>" role="alert" style="text-align:left">
                <i class="bi <?= e($ikon) ?> flash-ikon" aria-hidden="true"></i>
                <span class="flash-teks"><?= e($f['pesan']) ?></span>
            </div>
        <?php endforeach; ?>

        <form method="post" action="<?= e(url('auth/proses-login.php')) ?>" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="peran" value="<?= e($peran_tetap) ?>">

            <div class="form-grup">
                <label for="username" id="labelUsername"><?= e($labelUser) ?></label>
                <input type="text" id="username" name="username" value="<?= e($user_lama) ?>" inputmode="numeric" required autofocus>
                <small id="petunjukUsername" class="petunjuk"><?= e($petunjuk) ?></small>
            </div>
            <div class="form-grup">
                <label for="password">Password</label>
                <div class="input-sandi-wrap">
                    <input type="password" id="password" name="password" required>
                    <button type="button" class="tombol-sandi" data-toggle-sandi="password" aria-label="Tampilkan atau sembunyikan password" aria-pressed="false">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-blok">Masuk</button>
        </form>
    </section>
</main>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
