<?php
// includes/navbar.php
// Bar atas: tombol menu (mobile), nama aplikasi, profil pengguna, dan tombol keluar.
$inisial = strtoupper(mb_substr(trim($pengguna['nama'] ?? 'U'), 0, 1));
?>
<header class="navbar">
    <?php if (!$tanpa_sidebar): ?>
        <button type="button" class="navbar-menu" id="tombolMenu" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="sidebar">
            <i class="bi bi-list" aria-hidden="true"></i>
            <span>Menu</span>
        </button>
    <?php endif; ?>
    <a class="navbar-brand" href="<?= e(halaman_beranda($pengguna['role'])) ?>">
        <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="34" height="34">
        <span class="navbar-brand-teks">
            <span><?= e(APP_SEKOLAH) ?></span>
            <span class="navbar-brand-sub">SIAKAD &amp; 7 Kebiasaan</span>
        </span>
    </a>
    <div class="navbar-user">
        <div class="user-chip" title="<?= e($pengguna['nama']) ?> (<?= e(nama_role($pengguna['role'])) ?>)">
            <span class="user-avatar" aria-hidden="true"><?= e($inisial) ?></span>
            <span class="navbar-nama"><?= e($pengguna['nama']) ?></span>
            <span class="pill pill-biru"><?= e(nama_role($pengguna['role'])) ?></span>
        </div>
        <a class="btn btn-light btn-sm" href="<?= e(url('auth/logout.php')) ?>">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
            <span>Keluar</span>
        </a>
    </div>
</header>
