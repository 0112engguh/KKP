<?php
// includes/footer.php
// Penutup halaman + dialog konfirmasi + pemuatan JavaScript.
// $js_tambahan -> array nama file JS di assets/js/ (opsional), mis. ['ujian.js']
$js_tambahan = $js_tambahan ?? [];
?>
    </main>
</div>

<dialog id="modalKonfirmasi" class="modal-konfirmasi" closedby="any" aria-labelledby="modalKonfirmasiJudul">
    <h1 class="modal-judul" id="modalKonfirmasiJudul">Konfirmasi Tindakan</h1>
    <p class="modal-pesan" id="modalKonfirmasiPesan"></p>
    <form method="dialog" class="modal-aksi">
        <button type="submit" value="batal" class="btn btn-light" autofocus>Batal</button>
        <button type="submit" value="lanjut" class="btn btn-danger" id="modalKonfirmasiLanjut">Ya, Lanjutkan</button>
    </form>
</dialog>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<script src="<?= e(url('assets/js/grafik.js')) ?>"></script>
<?php foreach ($js_tambahan as $berkas): ?>
<script src="<?= e(url('assets/js/' . $berkas)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
