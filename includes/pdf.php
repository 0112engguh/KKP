<?php
// includes/pdf.php
// Generator PDF 1.4 murni (tanpa library eksternal) untuk mengunduh laporan tabel dalam format .pdf.

/**
 * Mengukur lebar teks (dalam point) untuk font Helvetica / Helvetica-Bold pada ukuran $pt.
 */
function pdf_lebar_teks(string $teks, float $pt, bool $bold = false): float
{
    // Lebar rata-rata karakter Helvetica dalam satuan 1/1000 em
    static $lebar_khusus = [
        ' ' => 278, '!' => 278, '"' => 355, '#' => 556, '$' => 556, '%' => 889, '&' => 667, '\'' => 191,
        '(' => 333, ')' => 333, '*' => 389, '+' => 584, ',' => 278, '-' => 333, '.' => 278, '/' => 278,
        '0' => 556, '1' => 556, '2' => 556, '3' => 556, '4' => 556, '5' => 556, '6' => 556, '7' => 556,
        '8' => 556, '9' => 556, ':' => 278, ';' => 278, '<' => 584, '=' => 584, '>' => 584, '?' => 556,
        '@' => 1015, 'A' => 667, 'B' => 667, 'C' => 722, 'D' => 722, 'E' => 667, 'F' => 611, 'G' => 778,
        'H' => 722, 'I' => 278, 'J' => 500, 'K' => 667, 'L' => 556, 'M' => 833, 'N' => 722, 'O' => 778,
        'P' => 667, 'Q' => 778, 'R' => 722, 'S' => 667, 'T' => 611, 'U' => 722, 'V' => 667, 'W' => 944,
        'X' => 667, 'Y' => 667, 'Z' => 611, '[' => 278, '\\' => 278, ']' => 278, '^' => 469, '_' => 556,
        'a' => 556, 'b' => 556, 'c' => 500, 'd' => 556, 'e' => 556, 'f' => 278, 'g' => 556, 'h' => 556,
        'i' => 222, 'j' => 222, 'k' => 500, 'l' => 222, 'm' => 833, 'n' => 556, 'o' => 556, 'p' => 556,
        'q' => 556, 'r' => 333, 's' => 500, 't' => 278, 'u' => 556, 'v' => 500, 'w' => 722, 'x' => 500,
        'y' => 500, 'z' => 500,
    ];
    $total = 0;
    $len = strlen($teks);
    for ($i = 0; $i < $len; $i++) {
        $ch = $teks[$i];
        $w = $lebar_khusus[$ch] ?? 556;
        if ($bold) $w = (int) round($w * 1.05);
        $total += $w;
    }
    return $total * $pt / 1000.0;
}

function pdf_ansi(string $teks): string
{
    $teks = str_replace(["\r\n", "\r", "\n"], ' ', $teks);
    if (function_exists('iconv')) {
        $konv = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $teks);
        if ($konv !== false) $teks = $konv;
    }
    return $teks;
}

function pdf_escape(string $teks): string
{
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $teks);
}

/**
 * Memecah teks menjadi beberapa baris agar muat dalam lebar kolom $maks_lebar (pt).
 */
function pdf_bungkus_teks(string $teks, float $maks_lebar, float $pt, bool $bold = false): array
{
    $teks = trim(pdf_ansi($teks));
    if ($teks === '') return [''];
    if (pdf_lebar_teks($teks, $pt, $bold) <= $maks_lebar) return [$teks];

    $kata = preg_split('/\s+/', $teks) ?: [$teks];
    $baris = [];
    $aktif = '';

    foreach ($kata as $k) {
        $uji = $aktif === '' ? $k : ($aktif . ' ' . $k);
        if (pdf_lebar_teks($uji, $pt, $bold) <= $maks_lebar) {
            $aktif = $uji;
            continue;
        }
        if ($aktif !== '') {
            $baris[] = $aktif;
            $aktif = '';
        }
        // Jika satu kata lebih panjang dari kolom, potong per karakter
        if (pdf_lebar_teks($k, $pt, $bold) > $maks_lebar) {
            $potong = '';
            $panjang = strlen($k);
            for ($i = 0; $i < $panjang; $i++) {
                $ch = $k[$i];
                if (pdf_lebar_teks($potong . $ch, $pt, $bold) > $maks_lebar && $potong !== '') {
                    $baris[] = $potong;
                    $potong = $ch;
                } else {
                    $potong .= $ch;
                }
            }
            $aktif = $potong;
        } else {
            $aktif = $k;
        }
    }
    if ($aktif !== '') $baris[] = $aktif;
    return $baris ?: [''];
}

/**
 * Mengirimkan file PDF laporan tabel untuk langsung diunduh browser.
 *
 * @param string   $nama_file Nama file .pdf (mis. 'laporan-absensi-4A.pdf')
 * @param string   $judul     Judul laporan di kop halaman
 * @param string   $subjudul  Keterangan kelas & periode
 * @param array    $kolom     Daftar header kolom: ['No', 'NISN', ...]
 * @param array    $baris     Daftar baris data (tiap baris array dengan jumlah elemen sama dengan $kolom)
 * @param array    $opsi      Opsi opsional: 'rata' => ['L'|'C'|'R', ...], 'bobot' => [float, ...], 'catatan' => string
 */
function unduh_pdf(string $nama_file, string $judul, string $subjudul, array $kolom, array $baris, array $opsi = []): void
{
    $jml_kolom = count($kolom);
    $rata = $opsi['rata'] ?? array_fill(0, $jml_kolom, 'L');
    $catatan = $opsi['catatan'] ?? '';

    // Gunakan A4 Landscape untuk tabel lebar (>= 7 kolom) agar seluruh kolom terbaca lega
    $landscape = ($opsi['orientasi'] ?? ($jml_kolom >= 7 ? 'L' : 'P')) === 'L';
    $lebar_hal = $landscape ? 841.89 : 595.28;
    $tinggi_hal = $landscape ? 595.28 : 841.89;

    $margin_x = 34.0;
    $margin_atas = 34.0;
    $margin_bawah = 36.0;
    $lebar_konten = $lebar_hal - 2 * $margin_x;

    $font_size = 8.5;
    $header_size = 8.5;
    $line_h = 11.5;
    $pad_x = 5.0;
    $pad_y = 4.5;

    // Hitung lebar tiap kolom berdasarkan bobot atau panjang isi aktual
    $bobot = $opsi['bobot'] ?? [];
    if (count($bobot) !== $jml_kolom) {
        $bobot = [];
        for ($c = 0; $c < $jml_kolom; $c++) {
            $maks = max(4.0, pdf_lebar_teks(pdf_ansi((string) $kolom[$c]), $header_size, true));
            foreach ($baris as $r) {
                $w = pdf_lebar_teks(pdf_ansi((string) ($r[$c] ?? '')), $font_size, false);
                if ($w > $maks) $maks = $w;
            }
            $bobot[] = min(max($maks + 2 * $pad_x + 4, 28.0), 190.0);
        }
    }
    $total_bobot = array_sum($bobot) ?: 1.0;
    $lebar_kolom = array_map(fn($b) => ($b / $total_bobot) * $lebar_konten, $bobot);

    $halaman_stream = [];
    $stream = '';
    $y = $tinggi_hal - $margin_atas;

    $mulai_halaman = function (bool $dengan_kop) use (&$stream, &$y, $tinggi_hal, $margin_atas, $margin_x, $lebar_konten, $judul, $subjudul): void {
        $stream = '';
        $y = $tinggi_hal - $margin_atas;
        if ($dengan_kop) {
            $sekolah = pdf_ansi(defined('APP_SEKOLAH') ? APP_SEKOLAH : 'Sekolah');
            $jdl = pdf_ansi($judul);
            $sub = pdf_ansi($subjudul);

            $stream .= "0.06 0.09 0.16 rg\n";
            $stream .= "BT /F2 13 Tf " . sprintf('%.2F %.2F', $margin_x, $y - 12) . " Td (" . pdf_escape($sekolah) . ") Tj ET\n";
            $y -= 17;
            $stream .= "BT /F2 10.5 Tf " . sprintf('%.2F %.2F', $margin_x, $y - 10) . " Td (" . pdf_escape($jdl) . ") Tj ET\n";
            $y -= 15;
            if ($sub !== '') {
                $stream .= "0.28 0.33 0.41 rg\n";
                $stream .= "BT /F1 9 Tf " . sprintf('%.2F %.2F', $margin_x, $y - 9) . " Td (" . pdf_escape($sub) . ") Tj ET\n";
                $y -= 14;
            }
            $stream .= "0.06 0.09 0.16 RG 1.2 w " . sprintf('%.2F %.2F m %.2F %.2F l S', $margin_x, $y, $margin_x + $lebar_konten, $y) . "\n";
            $y -= 12;
        }
    };

    $gambar_baris = function (array $sel, bool $is_header, bool $zebra = false) use (
        &$stream, &$y, $margin_x, $lebar_kolom, $rata, $font_size, $header_size, $line_h, $pad_x, $pad_y
    ): void {
        $pt = $is_header ? $header_size : $font_size;
        $terbungkus = [];
        $maks_baris = 1;
        foreach ($sel as $c => $isi) {
            $lines = pdf_bungkus_teks((string) $isi, max(10.0, $lebar_kolom[$c] - 2 * $pad_x), $pt, $is_header);
            $terbungkus[$c] = $lines;
            if (count($lines) > $maks_baris) $maks_baris = count($lines);
        }
        $tinggi_baris = $maks_baris * $line_h + 2 * $pad_y;

        // Latar belakang sel
        if ($is_header) {
            $stream .= "0.945 0.961 0.976 rg\n";
            $stream .= sprintf('%.2F %.2F %.2F %.2F re f', $margin_x, $y - $tinggi_baris, array_sum($lebar_kolom), $tinggi_baris) . "\n";
        } elseif ($zebra) {
            $stream .= "0.976 0.984 0.992 rg\n";
            $stream .= sprintf('%.2F %.2F %.2F %.2F re f', $margin_x, $y - $tinggi_baris, array_sum($lebar_kolom), $tinggi_baris) . "\n";
        }

        // Garis batas sel
        $stream .= "0.80 0.84 0.88 RG 0.5 w\n";
        $x = $margin_x;
        foreach ($lebar_kolom as $w) {
            $stream .= sprintf('%.2F %.2F %.2F %.2F re S', $x, $y - $tinggi_baris, $w, $tinggi_baris) . "\n";
            $x += $w;
        }

        // Teks di dalam sel
        $stream .= ($is_header ? "0.06 0.09 0.16 rg\n" : "0.06 0.09 0.16 rg\n");
        $font = $is_header ? '/F2' : '/F1';
        $x = $margin_x;
        foreach ($terbungkus as $c => $lines) {
            $w_kol = $lebar_kolom[$c];
            $al = $rata[$c] ?? 'L';
            foreach ($lines as $idx => $teks_baris) {
                $tw = pdf_lebar_teks($teks_baris, $pt, $is_header);
                if ($al === 'C') {
                    $tx = $x + max($pad_x, ($w_kol - $tw) / 2);
                } elseif ($al === 'R') {
                    $tx = $x + max($pad_x, $w_kol - $pad_x - $tw);
                } else {
                    $tx = $x + $pad_x;
                }
                $ty = $y - $pad_y - ($idx + 1) * $line_h + 3.0;
                $stream .= "BT $font $pt Tf " . sprintf('%.2F %.2F', $tx, $ty) . " Td (" . pdf_escape($teks_baris) . ") Tj ET\n";
            }
            $x += $w_kol;
        }

        $y -= $tinggi_baris;
    };

    $hitung_tinggi_baris = function (array $sel, bool $is_header) use ($lebar_kolom, $font_size, $header_size, $line_h, $pad_x, $pad_y): float {
        $pt = $is_header ? $header_size : $font_size;
        $maks_baris = 1;
        foreach ($sel as $c => $isi) {
            $lines = pdf_bungkus_teks((string) $isi, max(10.0, $lebar_kolom[$c] - 2 * $pad_x), $pt, $is_header);
            if (count($lines) > $maks_baris) $maks_baris = count($lines);
        }
        return $maks_baris * $line_h + 2 * $pad_y;
    };

    // Halaman 1
    $mulai_halaman(true);
    $gambar_baris($kolom, true);

    if (!$baris) {
        $pesan_kosong = array_fill(0, $jml_kolom, '');
        $pesan_kosong[0] = 'Tidak ada data.';
        $gambar_baris($pesan_kosong, false);
    } else {
        foreach ($baris as $i => $r) {
            $h_baris = $hitung_tinggi_baris($r, false);
            if ($y - $h_baris < $margin_bawah) {
                $halaman_stream[] = $stream;
                $mulai_halaman(false);
                $gambar_baris($kolom, true);
            }
            $gambar_baris($r, false, $i % 2 === 1);
        }
    }

    if ($catatan !== '') {
        if ($y - 20 < $margin_bawah) {
            $halaman_stream[] = $stream;
            $mulai_halaman(false);
        }
        $y -= 10;
        foreach (pdf_bungkus_teks($catatan, $lebar_konten, 8.5, false) as $cb) {
            $stream .= "0.28 0.33 0.41 rg BT /F1 8.5 Tf " . sprintf('%.2F %.2F', $margin_x, $y - 8) . " Td (" . pdf_escape($cb) . ") Tj ET\n";
            $y -= 11;
        }
    }
    $halaman_stream[] = $stream;

    // Tambahkan footer nomor halaman & waktu cetak pada setiap halaman
    $total_hal = count($halaman_stream);
    $waktu_cetak = pdf_ansi('Dicetak pada ' . date('d/m/Y H:i'));
    foreach ($halaman_stream as $idx => &$st) {
        $hal_teks = 'Halaman ' . ($idx + 1) . ' / ' . $total_hal;
        $st .= "0.40 0.45 0.52 rg\n";
        $st .= "BT /F1 8 Tf " . sprintf('%.2F %.2F', $margin_x, 18.0) . " Td (" . pdf_escape($waktu_cetak) . ") Tj ET\n";
        $w_hal = pdf_lebar_teks($hal_teks, 8.0, false);
        $st .= "BT /F1 8 Tf " . sprintf('%.2F %.2F', $lebar_hal - $margin_x - $w_hal, 18.0) . " Td (" . pdf_escape($hal_teks) . ") Tj ET\n";
    }
    unset($st);

    // Susun struktur objek PDF 1.4
    $objek = [];
    $objek[1] = "<< /Type /Catalog /Pages 2 0 R >>";
    $kids = [];
    $objek[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
    $objek[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

    $id_berikut = 5;
    foreach ($halaman_stream as $st) {
        $id_konten = $id_berikut++;
        $id_hal = $id_berikut++;
        $objek[$id_konten] = "<< /Length " . strlen($st) . " >>\nstream\n" . $st . "endstream";
        $objek[$id_hal] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 " . sprintf('%.2F %.2F', $lebar_hal, $tinggi_hal) . "] "
            . "/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $id_konten 0 R >>";
        $kids[] = "$id_hal 0 R";
    }
    $objek[2] = "<< /Type /Pages /Kids [" . implode(' ', $kids) . "] /Count " . count($kids) . " >>";
    ksort($objek);

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offset = [0];
    foreach ($objek as $id => $isi) {
        $offset[$id] = strlen($pdf);
        $pdf .= "$id 0 obj\n$isi\nendobj\n";
    }
    $xref_pos = strlen($pdf);
    $jumlah_obj = count($objek) + 1;
    $pdf .= "xref\n0 $jumlah_obj\n0000000000 65535 f \n";
    for ($i = 1; $i < $jumlah_obj; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offset[$i]);
    }
    $pdf .= "trailer\n<< /Size $jumlah_obj /Root 1 0 R >>\nstartxref\n$xref_pos\n%%EOF";

    $nama_aman = preg_replace('/[^a-zA-Z0-9._-]/', '-', $nama_file) ?: 'laporan.pdf';
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $nama_aman . '"');
    header('Content-Length: ' . strlen($pdf));
    header('Cache-Control: private, max-age=0, must-revalidate');
    echo $pdf;
    exit;
}
