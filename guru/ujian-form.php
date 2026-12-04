<?php
// guru/ujian-form.php
// Form buat / ubah ujian TKA: nama, mapel, kelas, durasi, jadwal, status, dan pilihan soal dari bank soal.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/fungsi.php';
wajib_role(['admin', 'guru']);

$id = (int) ($_GET['id'] ?? 0);
$data = ['nama_ujian' => '', 'mapel_id' => 0, 'kelas_id' => 0, 'durasi_menit' => 30,
         'waktu_mulai' => date('Y-m-d H:i:s'), 'waktu_selesai' => date('Y-m-d H:i:s', strtotime('+7 days')), 'status' => 'draft'];
$soal_dipilih = [];
$sudah_ada_hasil = false;
$kelas_semua = kelas_guru();
if (!$kelas_semua) akhir_kelas();

if ($id > 0) {
    $st = db()->prepare('SELECT * FROM ujian WHERE id = :id');
    $st->execute(['id' => $id]);
    $data = $st->fetch();
    if (!$data) {
        flash('danger', 'Data tidak ditemukan.');
        redirect(url('guru/ujian.php'));
    }
    if (!punya_kelas($kelas_semua, (int) $data['kelas_id'])) {
        flash('danger', 'Ujian tidak termasuk kelas yang ditugaskan kepada Anda.');
        redirect(url('guru/ujian.php'));
    }
    $st = db()->prepare('SELECT soal_id FROM ujian_soal WHERE ujian_id = :u');
    $st->execute(['u' => $id]);
    $soal_dipilih = array_map('intval', array_column($st->fetchAll(), 'soal_id'));
    $sudah_ada_hasil = skalar('SELECT COUNT(*) FROM hasil_ujian WHERE ujian_id = :u', ['u' => $id]) > 0;
}

function ke_datetime(string $input): ?string
{
    $t = str_replace('T', ' ', trim($input));
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $t)) $t .= ':00';
    return preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $t) && strtotime($t) ? $t : null;
}

$galat = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $data['nama_ujian']   = trim($_POST['nama_ujian'] ?? '');
    $data['mapel_id']     = (int) ($_POST['mapel_id'] ?? 0);
    $data['kelas_id']     = (int) ($_POST['kelas_id'] ?? 0);
    $data['durasi_menit'] = (int) ($_POST['durasi_menit'] ?? 0);
    $data['status']       = ($_POST['status'] ?? 'draft') === 'aktif' ? 'aktif' : 'draft';
    $mulai   = ke_datetime($_POST['waktu_mulai'] ?? '');
    $selesai = ke_datetime($_POST['waktu_selesai'] ?? '');
    if ($mulai) $data['waktu_mulai'] = $mulai;
    if ($selesai) $data['waktu_selesai'] = $selesai;
    if (!$sudah_ada_hasil) $soal_dipilih = array_values(array_unique(array_map('intval', $_POST['soal'] ?? [])));

    if ($data['nama_ujian'] === '') $galat[] = 'Nama ujian wajib diisi.';
    if (!skalar('SELECT COUNT(*) FROM mata_pelajaran WHERE id = :m', ['m' => $data['mapel_id']])) $galat[] = 'Mata pelajaran wajib dipilih.';
    if (!skalar('SELECT COUNT(*) FROM kelas WHERE id = :k', ['k' => $data['kelas_id']])) $galat[] = 'Kelas wajib dipilih.';
    if ($data['kelas_id'] > 0 && !punya_kelas($kelas_semua, $data['kelas_id'])) $galat[] = 'Kelas tidak termasuk penugasan Anda.';
    if ($data['durasi_menit'] < 1 || $data['durasi_menit'] > 300) $galat[] = 'Durasi harus antara 1 sampai 300 menit.';
    if (!$mulai || !$selesai) $galat[] = 'Jadwal mulai dan selesai wajib diisi.';
    elseif ($selesai <= $mulai) $galat[] = 'Jadwal selesai harus setelah jadwal mulai.';
    if (!$soal_dipilih) $galat[] = 'Pilih minimal satu soal.';

    // Semua soal terpilih harus dari mata pelajaran yang sama
    if (!$galat && !$sudah_ada_hasil) {
        $in = implode(',', array_fill(0, count($soal_dipilih), '?'));
        $st = db()->prepare("SELECT COUNT(*) FROM bank_soal WHERE mapel_id = ? AND id IN ($in)");
        $st->execute(array_merge([$data['mapel_id']], $soal_dipilih));
        if ((int) $st->fetchColumn() !== count($soal_dipilih)) $galat[] = 'Soal yang dipilih harus berasal dari mata pelajaran ujian.';
    }

    if (!$galat) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $param = ['n' => $data['nama_ujian'], 'm' => $data['mapel_id'], 'k' => $data['kelas_id'], 'd' => $data['durasi_menit'],
                      'mu' => $data['waktu_mulai'], 'se' => $data['waktu_selesai'], 's' => $data['status']];
            if ($id === 0) {
                $pdo->prepare('INSERT INTO ujian (nama_ujian, mapel_id, kelas_id, durasi_menit, waktu_mulai, waktu_selesai, status)
                               VALUES (:n, :m, :k, :d, :mu, :se, :s)')->execute($param);
                $uid = (int) $pdo->lastInsertId();
            } else {
                $pdo->prepare('UPDATE ujian SET nama_ujian = :n, mapel_id = :m, kelas_id = :k, durasi_menit = :d, waktu_mulai = :mu,
                               waktu_selesai = :se, status = :s WHERE id = :id')->execute($param + ['id' => $id]);
                $uid = $id;
            }
            if (!$sudah_ada_hasil) {
                $pdo->prepare('DELETE FROM ujian_soal WHERE ujian_id = :u')->execute(['u' => $uid]);
                $tambah = $pdo->prepare('INSERT INTO ujian_soal (ujian_id, soal_id, urutan) VALUES (:u, :s, :o)');
                foreach ($soal_dipilih as $n => $sid) $tambah->execute(['u' => $uid, 's' => $sid, 'o' => $n + 1]);
            }
            $pdo->commit();
            flash('success', 'Data berhasil disimpan.');
            redirect(url('guru/ujian.php'));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $galat[] = 'Data gagal disimpan.';
        }
    }
}

$semua_soal = db()->query('SELECT id, mapel_id, pertanyaan, tingkat FROM bank_soal ORDER BY mapel_id, id')->fetchAll();
$soal_by_id = [];
foreach ($semua_soal as $s) {
    $soal_by_id[(int) $s['id']] = $s;
}

// Kelompokkan soal berdasarkan parent kelompok_ujian
$kelompok_list = db()->query(
    'SELECT ku.id, ku.nama_ujian, ku.tahun_ajaran, ku.semester, kl.nama_kelas
     FROM kelompok_ujian ku
     JOIN kelas kl ON kl.id = ku.kelas_id
     ORDER BY ku.tahun_ajaran DESC, ku.semester DESC, ku.nama_ujian'
)->fetchAll();

$relasi_ks = db()->query('SELECT kelompok_id, soal_id FROM kelompok_ujian_soal ORDER BY kelompok_id, urutan, id')->fetchAll();
$soal_per_kelompok = [];
$soal_terpakai = [];
foreach ($relasi_ks as $r) {
    $kid = (int) $r['kelompok_id'];
    $sid = (int) $r['soal_id'];
    if (isset($soal_by_id[$sid])) {
        $soal_per_kelompok[$kid][] = $soal_by_id[$sid];
        $soal_terpakai[$sid] = true;
    }
}

$grup_soal = [];
foreach ($kelompok_list as $kl) {
    $kid = (int) $kl['id'];
    if (!empty($soal_per_kelompok[$kid])) {
        $grup_soal[] = [
            'id'    => 'k-' . $kid,
            'judul' => $kl['nama_ujian'],
            'info'  => $kl['nama_kelas'] . ' · ' . $kl['tahun_ajaran'] . ' (' . ucfirst($kl['semester']) . ')',
            'soal'  => $soal_per_kelompok[$kid],
        ];
    }
}
$soal_luar = array_values(array_filter($semua_soal, fn($s) => !isset($soal_terpakai[(int) $s['id']])));
if ($soal_luar) {
    $grup_soal[] = [
        'id'    => 'lainnya',
        'judul' => 'Soal di Luar Kelompok',
        'info'  => 'Belum masuk kelompok ujian',
        'soal'  => $soal_luar,
    ];
}

$judul = $id ? 'Ubah Ujian' : 'Buat Ujian';
$aksi_header = '<a class="btn btn-light" href="' . e(url('guru/ujian.php')) . '">&larr; Kembali</a>';
require __DIR__ . '/../includes/header.php';
?>
<?php foreach ($galat as $g): ?><div class="flash flash-danger"><?= e($g) ?></div><?php endforeach; ?>

<form method="post" class="card">
    <?= csrf_field() ?>
    <div class="form-grup"><label for="nama_ujian">Nama Ujian *</label>
        <input type="text" id="nama_ujian" name="nama_ujian" value="<?= e($data['nama_ujian']) ?>" maxlength="150" required></div>
    <div class="form-baris">
        <div class="form-grup"><label for="mapel_id">Mata Pelajaran *</label>
            <select id="mapel_id" name="mapel_id" required>
                <option value="">-- Pilih --</option>
                <?php foreach (semua_mapel() as $m): ?>
                    <option value="<?= (int) $m['id'] ?>" <?= (int) $data['mapel_id'] === (int) $m['id'] ? 'selected' : '' ?>><?= e($m['nama_mapel']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="form-grup"><label for="kelas_id">Kelas *</label>
            <select id="kelas_id" name="kelas_id" required>
                <option value="">-- Pilih --</option>
                <?php foreach ($kelas_semua as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= (int) $data['kelas_id'] === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="form-grup"><label for="durasi_menit">Durasi (menit) *</label>
            <input type="number" id="durasi_menit" name="durasi_menit" min="1" max="300" value="<?= (int) $data['durasi_menit'] ?>" required></div>
        <div class="form-grup"><label for="status">Status</label>
            <select id="status" name="status">
                <option value="draft" <?= $data['status'] === 'draft' ? 'selected' : '' ?>>Draft (belum tampil di siswa)</option>
                <option value="aktif" <?= $data['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            </select></div>
        <div class="form-grup"><label for="waktu_mulai">Jadwal Mulai *</label>
            <input type="datetime-local" id="waktu_mulai" name="waktu_mulai" value="<?= e(date('Y-m-d\TH:i', strtotime($data['waktu_mulai']))) ?>" required></div>
        <div class="form-grup"><label for="waktu_selesai">Jadwal Selesai *</label>
            <input type="datetime-local" id="waktu_selesai" name="waktu_selesai" value="<?= e(date('Y-m-d\TH:i', strtotime($data['waktu_selesai']))) ?>" required></div>
    </div>

    <h2>Pilih Soal</h2>
    <?php if ($sudah_ada_hasil): ?>
        <div class="flash flash-warning">Ujian ini sudah dikerjakan siswa, sehingga daftar soalnya tidak dapat diubah. Terpilih <?= count($soal_dipilih) ?> soal.</div>
    <?php else: ?>
        <div class="pilih-soal-info">
            <small>Soal dikelompokkan per Kelompok Ujian sesuai mata pelajaran yang dipilih.</small>
            <span class="pill pill-biru" id="jumlahSoalTerpilih">0 soal dipilih</span>
        </div>
        <div class="pilih-soal" id="daftarSoal">
            <div class="kosong" id="pesanPilihMapel" style="padding:1.5rem 1rem">Pilih mata pelajaran di atas terlebih dahulu untuk menampilkan kelompok soal.</div>
            <div class="kosong" id="pesanSoalKosong" style="display:none;padding:1.5rem 1rem">Belum ada soal untuk mata pelajaran ini.</div>
            <?php foreach ($grup_soal as $g):
                $ada_terpilih = false;
                foreach ($g['soal'] as $gs) {
                    if (in_array((int) $gs['id'], $soal_dipilih, true)) { $ada_terpilih = true; break; }
                } ?>
                <details class="kelompok-soal-grup" data-grup="<?= e($g['id']) ?>"<?= $ada_terpilih ? ' open' : '' ?>>
                    <summary class="kelompok-soal-head">
                        <span class="kelompok-soal-judul">
                            <i class="bi bi-chevron-right kelompok-soal-chevron" aria-hidden="true"></i>
                            <span>
                                <strong><?= e($g['judul']) ?></strong><br>
                                <small><?= e($g['info']) ?></small>
                            </span>
                        </span>
                        <span class="kelompok-soal-meta">
                            <span class="pill pill-abu" data-hitung-grup>0 soal</span>
                            <label class="kelompok-soal-pilih-semua" title="Pilih semua soal di kelompok ini">
                                <input type="checkbox" data-pilih-grup>
                                <span>Semua</span>
                            </label>
                        </span>
                    </summary>
                    <div class="kelompok-soal-body">
                        <?php foreach ($g['soal'] as $s): ?>
                            <label class="cek-baris" data-mapel="<?= (int) $s['mapel_id'] ?>">
                                <input type="checkbox" name="soal[]" value="<?= (int) $s['id'] ?>" <?= in_array((int) $s['id'], $soal_dipilih, true) ? 'checked' : '' ?>>
                                <span>#<?= (int) $s['id'] ?> <?= e(mb_strimwidth($s['pertanyaan'], 0, 100, '...')) ?> <?= pill(ucfirst($s['tingkat']), ['mudah' => 'hijau', 'sedang' => 'kuning', 'sulit' => 'merah'][$s['tingkat']]) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
        <script>
            (function () {
                var pilih = document.getElementById('mapel_id');
                var wadah = document.getElementById('daftarSoal');
                var pesanMapel = document.getElementById('pesanPilihMapel');
                var pesanKosong = document.getElementById('pesanSoalKosong');
                var badgeTotal = document.getElementById('jumlahSoalTerpilih');

                function perbaruiHitungan() {
                    var terpilih = new Set();
                    wadah.querySelectorAll('input[name="soal[]"]:checked').forEach(function (cb) {
                        if (cb.closest('.cek-baris').style.display !== 'none') terpilih.add(cb.value);
                    });
                    badgeTotal.textContent = terpilih.size + ' soal dipilih';

                    wadah.querySelectorAll('.kelompok-soal-grup').forEach(function (grup) {
                        if (grup.style.display === 'none') return;
                        var tampil = Array.prototype.slice.call(grup.querySelectorAll('.cek-baris')).filter(function (b) { return b.style.display !== 'none'; });
                        var cekSemua = grup.querySelector('[data-pilih-grup]');
                        if (cekSemua) {
                            var jmlCek = tampil.filter(function (b) { return b.querySelector('input').checked; }).length;
                            cekSemua.checked = tampil.length > 0 && jmlCek === tampil.length;
                            cekSemua.indeterminate = jmlCek > 0 && jmlCek < tampil.length;
                        }
                    });
                }

                function saring() {
                    var mapel = pilih.value;
                    var adaGrup = false;
                    pesanMapel.style.display = mapel ? 'none' : '';

                    wadah.querySelectorAll('.kelompok-soal-grup').forEach(function (grup) {
                        var cocokCount = 0;
                        grup.querySelectorAll('.cek-baris[data-mapel]').forEach(function (baris) {
                            var cocok = mapel !== '' && baris.getAttribute('data-mapel') === mapel;
                            baris.style.display = cocok ? '' : 'none';
                            if (!cocok) baris.querySelector('input').checked = false;
                            else cocokCount++;
                        });
                        grup.style.display = cocokCount > 0 ? '' : 'none';
                        var hitungEl = grup.querySelector('[data-hitung-grup]');
                        if (hitungEl) hitungEl.textContent = cocokCount + ' soal';
                        if (cocokCount > 0) adaGrup = true;
                    });

                    pesanKosong.style.display = (mapel !== '' && !adaGrup) ? '' : 'none';
                    perbaruiHitungan();
                }

                // Sinkronkan checkbox soal jika soal yang sama ada di lebih dari satu kelompok
                wadah.addEventListener('change', function (ev) {
                    var target = ev.target;
                    if (target.matches('[data-pilih-grup]')) {
                        var grup = target.closest('.kelompok-soal-grup');
                        grup.querySelectorAll('.cek-baris').forEach(function (baris) {
                            if (baris.style.display !== 'none') {
                                var cb = baris.querySelector('input[name="soal[]"]');
                                cb.checked = target.checked;
                                wadah.querySelectorAll('input[name="soal[]"][value="' + cb.value + '"]').forEach(function (lain) {
                                    lain.checked = target.checked;
                                });
                            }
                        });
                        if (target.checked) grup.open = true;
                    } else if (target.matches('input[name="soal[]"]')) {
                        wadah.querySelectorAll('input[name="soal[]"][value="' + target.value + '"]').forEach(function (lain) {
                            lain.checked = target.checked;
                        });
                    }
                    perbaruiHitungan();
                });

                // Mencegah klik pada checkbox "Semua" memicu buka/tutup <details>
                wadah.querySelectorAll('.kelompok-soal-pilih-semua').forEach(function (lbl) {
                    lbl.addEventListener('click', function (ev) { ev.stopPropagation(); });
                });

                pilih.addEventListener('change', saring);
                saring();
            })();
        </script>
    <?php endif; ?>

    <p class="mt"><button type="submit" class="btn btn-primary">Simpan</button>
    <a class="btn btn-light" href="<?= e(url('guru/ujian.php')) ?>">Batal</a></p>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
