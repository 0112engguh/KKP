<?php
// includes/header.php
// Pembuka halaman: <head>, navbar, sidebar, dan judul halaman.
// Variabel yang bisa diisi sebelum require:
//   $judul             -> judul halaman
//   $aksi_header       -> HTML tombol di sebelah kanan judul (opsional)
//   $tanpa_sidebar     -> true untuk menyembunyikan sidebar (dipakai saat ujian)
//   $sembunyikan_judul -> true untuk tidak menampilkan judul halaman (dipakai saat ujian)
//   $css_tambahan      -> array nama file CSS tambahan (opsional)

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/fungsi.php';

$pengguna = wajib_login();
$judul = $judul ?? 'Dashboard';
$aksi_header = $aksi_header ?? '';
$tanpa_sidebar = $tanpa_sidebar ?? false;
$sembunyikan_judul = $sembunyikan_judul ?? false;
$css_tambahan = $css_tambahan ?? [];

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
    <title><?= e($judul) ?> - <?= e(APP_SEKOLAH) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/icons/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <?php foreach ($css_tambahan as $berkas_css): ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/' . $berkas_css)) ?>">
    <?php endforeach; ?>
</head>
<body class="<?= $tanpa_sidebar ? 'tanpa-sidebar' : '' ?>">
<a class="skip-link" href="#konten">Lewati ke konten utama</a>
<?php require __DIR__ . '/navbar.php'; ?>
<div class="layout">
    <?php if (!$tanpa_sidebar) require __DIR__ . '/sidebar.php'; ?>
    <main class="konten" id="konten" tabindex="-1">
        <?php foreach (ambil_flash() as $f):
            $ikon = $ikon_flash[$f['tipe']] ?? 'bi-info-circle-fill'; ?>
            <div class="flash flash-<?= e($f['tipe']) ?>" role="alert">
                <i class="bi <?= e($ikon) ?> flash-ikon" aria-hidden="true"></i>
                <span class="flash-teks"><?= e($f['pesan']) ?></span>
                <button type="button" class="flash-tutup" aria-label="Tutup pemberitahuan" data-tutup-flash>
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
        <?php endforeach; ?>
        <?php if (!$sembunyikan_judul): ?>
        <div class="page-head">
            <h1><?= e($judul) ?></h1>
            <?php if ($aksi_header): ?><div class="page-aksi"><?= $aksi_header ?></div><?php endif; ?>
        </div>
        <?php endif; ?>
