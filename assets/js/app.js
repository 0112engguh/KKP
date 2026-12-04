// assets/js/app.js
// JavaScript umum: drawer mobile, dialog konfirmasi, flash, filter periode, cetak, dan loading state.

document.addEventListener('DOMContentLoaded', function () {
    // ---------- Drawer Sidebar (Mobile) ----------
    var tombolMenu = document.getElementById('tombolMenu');
    var tombolTutup = document.getElementById('tombolTutupSidebar');
    var sidebar = document.getElementById('sidebar');
    var latar = document.getElementById('sidebarLatar');

    function setMenu(buka) {
        if (!sidebar) return;
        sidebar.classList.toggle('buka', buka);
        if (latar) latar.classList.toggle('buka', buka);
        if (tombolMenu) tombolMenu.setAttribute('aria-expanded', buka ? 'true' : 'false');
        if (buka && tombolTutup) {
            tombolTutup.focus();
        } else if (!buka && tombolMenu && document.activeElement && sidebar.contains(document.activeElement)) {
            tombolMenu.focus();
        }
    }

    if (tombolMenu) tombolMenu.addEventListener('click', function () { setMenu(!sidebar.classList.contains('buka')); });
    if (tombolTutup) tombolTutup.addEventListener('click', function () { setMenu(false); });
    if (latar) latar.addEventListener('click', function () { setMenu(false); });
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && sidebar && sidebar.classList.contains('buka')) {
            setMenu(false);
        }
    });

    // ---------- Modal Konfirmasi (<dialog>) ----------
    var modal = document.getElementById('modalKonfirmasi');
    var modalPesan = document.getElementById('modalKonfirmasiPesan');
    var modalLanjut = document.getElementById('modalKonfirmasiLanjut');
    var formTertunda = null;
    var tombolTertunda = null;

    // Fallback light-dismiss bila browser belum mendukung closedby="any"
    if (modal && !('closedBy' in HTMLDialogElement.prototype)) {
        var luarModal = function (e) {
            var r = modal.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        var tekanDiLuar = false;
        modal.addEventListener('pointerdown', function (e) { tekanDiLuar = luarModal(e); });
        modal.addEventListener('pointerup', function (e) { if (tekanDiLuar && luarModal(e)) modal.close(); });
    }

    if (modal) {
        modal.addEventListener('close', function () {
            var hasil = modal.returnValue;
            modal.returnValue = '';
            if (hasil === 'lanjut' && formTertunda) {
                var f = formTertunda;
                var btn = tombolTertunda;
                formTertunda = null;
                tombolTertunda = null;
                f.dataset.terkonfirmasi = '1';
                if (typeof f.requestSubmit === 'function') {
                    f.requestSubmit(btn || undefined);
                } else {
                    f.submit();
                }
            } else {
                formTertunda = null;
                tombolTertunda = null;
            }
        });
    }

    window.konfirmasiModal = function (pesan, opsi, callback) {
        if (!modal || typeof modal.showModal !== 'function') {
            if (window.confirm(pesan)) callback();
            return;
        }
        modalPesan.textContent = pesan;
        modalLanjut.textContent = (opsi && opsi.label) || 'Ya, Lanjutkan';
        modalLanjut.className = 'btn ' + ((opsi && opsi.kelas) || 'btn-danger');
        modal.returnValue = '';
        if (callback) {
            var onClose = function () {
                modal.removeEventListener('close', onClose);
                var ok = modal.returnValue === 'lanjut';
                modal.returnValue = '';
                if (ok) callback();
            };
            modal.addEventListener('close', onClose);
        }
        modal.showModal();
    };

    document.querySelectorAll('[data-konfirmasi]').forEach(function (el) {
        el.addEventListener('submit', function (ev) {
            if (el.dataset.terkonfirmasi === '1') {
                delete el.dataset.terkonfirmasi;
                return;
            }
            ev.preventDefault();
            var pesan = el.getAttribute('data-konfirmasi');
            if (!modal || typeof modal.showModal !== 'function') {
                if (window.confirm(pesan)) {
                    el.dataset.terkonfirmasi = '1';
                    el.submit();
                }
                return;
            }
            formTertunda = el;
            tombolTertunda = ev.submitter || null;
            modalPesan.textContent = pesan;
            modalLanjut.textContent = 'Ya, Lanjutkan';
            modalLanjut.className = 'btn btn-danger';
            modal.returnValue = '';
            modal.showModal();
        });
    });

    // ---------- Loading state lembut saat form POST dikirim ----------
    document.querySelectorAll('form[method="post"], form[method="POST"]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (ev.defaultPrevented) return;
            var btn = ev.submitter || form.querySelector('button[type="submit"]');
            if (btn) btn.classList.add('sedang-proses');
        });
    });

    // ---------- Tombol cetak ----------
    document.querySelectorAll('[data-cetak]').forEach(function (el) {
        el.addEventListener('click', function () { window.print(); });
    });

    // ---------- Filter periode ----------
    var jenis = document.querySelector('[data-periode-jenis]');
    if (jenis) {
        var atur = function () {
            document.querySelectorAll('[data-periode]').forEach(function (el) {
                el.style.display = el.getAttribute('data-periode') === jenis.value ? '' : 'none';
            });
        };
        jenis.addEventListener('change', atur);
        atur();
    }

    // ---------- Tandai semua Hadir ----------
    document.querySelectorAll('[data-set-semua]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var nilai = tombol.getAttribute('data-set-semua');
            tombol.closest('form').querySelectorAll('input[type=radio][value="' + nilai + '"]').forEach(function (r) { r.checked = true; });
        });
    });

    // ---------- Toggle lihat/sembunyi password ----------
    document.querySelectorAll('[data-toggle-sandi]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.getAttribute('data-toggle-sandi'));
            if (!target) return;
            var tampil = target.type === 'password';
            target.type = tampil ? 'text' : 'password';
            btn.setAttribute('aria-pressed', tampil ? 'true' : 'false');
            var ikon = btn.querySelector('i');
            if (ikon) ikon.className = tampil ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });

    // ---------- Flash messages ----------
    document.querySelectorAll('[data-tutup-flash]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var box = btn.closest('.flash');
            if (box) box.remove();
        });
    });
    document.querySelectorAll('.flash-success, .flash-info').forEach(function (el) {
        setTimeout(function () { if (el.parentNode) el.style.display = 'none'; }, 6000);
    });
});
