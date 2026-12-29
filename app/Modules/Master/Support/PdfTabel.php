<?php

namespace App\Modules\Master\Support;

/**
 * Pembaca tabel dari PDF yang berisi teks (hasil cetak Excel / Word / LibreOffice). Murni PHP, tanpa paket tambahan.
 * Hasil: daftar baris dari atas ke bawah; tiap baris = daftar sel dari kiri ke kanan: ['x' => awal, 'x2' => akhir (perkiraan), 'teks' => isi].
 * PDF hasil scan (gambar) tidak berisi teks, jadi tidak bisa dibaca.
 */
class PdfTabel
{
    private string $d = '';
    /** @var array<int, mixed> nomor objek => nilai */
    private array $obj = [];
    /** @var array<int, string> nomor objek => data stream mentah */
    private array $strm = [];
    private array $fontCache = [];

    public static function baris(string $path): array
    {
        $p = new self();
        $p->d = (string) file_get_contents($path);
        if (strncmp($p->d, '%PDF', 4) !== 0 && strpos(substr($p->d, 0, 1024), '%PDF') === false) {
            throw new \RuntimeException('File ini bukan PDF yang valid.');
        }
        if (strpos($p->d, '/Encrypt') !== false && preg_match('#/Encrypt\s+\d+\s+\d+\s+R#', $p->d)) {
            throw new \RuntimeException('PDF ini dikunci dengan password, jadi tidak bisa dibaca.');
        }
        $p->bacaObjek();
        $runs = [];
        foreach ($p->daftarHalaman() as $i => $halaman) {
            foreach ($p->teksHalaman($halaman) as $r) {
                $r['hal'] = $i;
                $runs[] = $r;
            }
        }

        return $p->susunBaris($runs);
    }

    // ------------------------------------------------------------------ objek

    private function bacaObjek(): void
    {
        if (! preg_match_all('/(?<![0-9])(\d{1,7})\s+(\d{1,5})\s+obj\b/', $this->d, $m, PREG_OFFSET_CAPTURE)) {
            throw new \RuntimeException('Isi PDF tidak bisa dibaca.');
        }
        foreach ($m[0] as $i => [$teks, $off]) {
            $no = (int) $m[1][$i][0];
            $pos = $off + strlen($teks);
            try {
                $nilai = $this->nilai($this->d, $pos);
            } catch (\Throwable $e) {
                continue;
            }
            $this->obj[$no] = $nilai;
            $this->lewatiSpasi($this->d, $pos);
            if (substr($this->d, $pos, 6) === 'stream' && is_array($nilai) && isset($nilai['d'])) {
                $pos += 6;
                if (($this->d[$pos] ?? '') === "\r") { $pos++; }
                if (($this->d[$pos] ?? '') === "\n") { $pos++; }
                $akhir = strpos($this->d, 'endstream', $pos);
                if ($akhir === false) { continue; }
                $data = substr($this->d, $pos, $akhir - $pos);
                $len = $nilai['d']['Length'] ?? null;
                if (is_int($len) && $len > 0 && $len <= strlen($data)) {
                    $data = substr($data, 0, $len);
                } else {
                    $data = rtrim($data, "\r\n");
                }
                $this->strm[$no] = $data;
            }
        }
        // objek di dalam ObjStm (PDF 1.5+)
        foreach (array_keys($this->strm) as $no) {
            $o = $this->obj[$no] ?? null;
            if (! is_array($o) || ($this->nama($o['d']['Type'] ?? null)) !== 'ObjStm') { continue; }
            $isi = $this->dekode($no);
            $n = (int) $this->urai($o['d']['N'] ?? 0);
            $first = (int) $this->urai($o['d']['First'] ?? 0);
            if ($isi === '' || $n < 1) { continue; }
            $kepala = [];
            preg_match_all('/\d+/', substr($isi, 0, $first), $mm);
            for ($k = 0; $k + 1 < count($mm[0]) && count($kepala) < $n; $k += 2) {
                $kepala[] = [(int) $mm[0][$k], (int) $mm[0][$k + 1]];
            }
            foreach ($kepala as [$nomor, $ofs]) {
                if (isset($this->obj[$nomor])) { continue; }
                $pos = $first + $ofs;
                try { $this->obj[$nomor] = $this->nilai($isi, $pos); } catch (\Throwable $e) { }
            }
        }
    }

    private function urai($v)
    {
        $guard = 0;
        while (is_array($v) && isset($v['r']) && $guard++ < 10) {
            $v = $this->obj[$v['r']] ?? null;
        }

        return $v;
    }

    private function nama($v): ?string
    {
        $v = $this->urai($v);

        return is_array($v) && isset($v['n']) ? $v['n'] : null;
    }

    private function dict($v): array
    {
        $v = $this->urai($v);

        return is_array($v) && isset($v['d']) ? $v['d'] : [];
    }

    private function daftar($v): array
    {
        $v = $this->urai($v);

        return is_array($v) && isset($v['a']) ? $v['a'] : [];
    }

    private function dekode(int $no): string
    {
        $o = $this->obj[$no] ?? null;
        $data = $this->strm[$no] ?? null;
        if ($data === null || ! is_array($o) || ! isset($o['d'])) { return ''; }
        $f = $this->urai($o['d']['Filter'] ?? null);
        $filter = [];
        if (is_array($f) && isset($f['n'])) { $filter = [$f['n']]; }
        elseif (is_array($f) && isset($f['a'])) { foreach ($f['a'] as $x) { $filter[] = $this->nama($x); } }
        $parms = $this->urai($o['d']['DecodeParms'] ?? null);
        $parmList = is_array($parms) && isset($parms['a']) ? $parms['a'] : [$parms];
        foreach ($filter as $i => $nm) {
            if ($nm === 'FlateDecode' || $nm === 'Fl') {
                $out = @gzuncompress($data);
                if ($out === false) { $out = @gzinflate(substr($data, 2)); }
                if ($out === false) { $out = @gzinflate($data); }
                if ($out === false) { return ''; }
                $data = $out;
                $pr = $this->dict($parmList[$i] ?? null);
                $pred = (int) $this->urai($pr['Predictor'] ?? 1);
                if ($pred >= 10) {
                    $data = $this->predictorPng($data, (int) $this->urai($pr['Columns'] ?? 1), (int) $this->urai($pr['Colors'] ?? 1) * (int) $this->urai($pr['BitsPerComponent'] ?? 8));
                }
            } elseif ($nm === 'ASCII85Decode' || $nm === 'A85') {
                $data = $this->ascii85($data);
            } elseif ($nm === 'ASCIIHexDecode') {
                $data = (string) hex2bin(preg_replace('/[^0-9A-Fa-f]/', '', rtrim($data, '>')) . (strlen(preg_replace('/[^0-9A-Fa-f]/', '', rtrim($data, '>'))) % 2 ? '0' : ''));
            } else {
                return ''; // filter lain (gambar, enkripsi) tidak didukung
            }
        }

        return $data;
    }

    private function ascii85(string $in): string
    {
        $in = preg_replace('/\s+/', '', $in);
        $in = preg_replace('/^<~/', '', $in);
        $pos = strpos($in, '~>');
        if ($pos !== false) { $in = substr($in, 0, $pos); }
        $out = '';
        $grup = [];
        for ($i = 0, $n = strlen($in); $i < $n; $i++) {
            $c = $in[$i];
            if ($c === 'z' && ! $grup) { $out .= "\0\0\0\0"; continue; }
            $grup[] = ord($c) - 33;
            if (count($grup) === 5) {
                $v = 0;
                foreach ($grup as $g) { $v = $v * 85 + $g; }
                $out .= pack('N', $v & 0xFFFFFFFF);
                $grup = [];
            }
        }
        if ($grup) {
            $k = count($grup);
            while (count($grup) < 5) { $grup[] = 84; }
            $v = 0;
            foreach ($grup as $g) { $v = $v * 85 + $g; }
            $out .= substr(pack('N', $v & 0xFFFFFFFF), 0, $k - 1);
        }

        return $out;
    }

    private function predictorPng(string $data, int $kolom, int $bit): string
    {
        $bpp = max(1, intdiv($bit, 8));
        $lebar = $kolom * $bpp;
        $out = '';
        $prev = str_repeat("\0", $lebar);
        $n = strlen($data);
        for ($i = 0; $i + $lebar < $n + 1; $i += $lebar + 1) {
            $tipe = ord($data[$i]);
            $baris = substr($data, $i + 1, $lebar);
            if (strlen($baris) < $lebar) { break; }
            $cur = '';
            for ($j = 0; $j < $lebar; $j++) {
                $x = ord($baris[$j]);
                $a = $j >= $bpp ? ord($cur[$j - $bpp]) : 0;
                $b = ord($prev[$j]);
                $c = $j >= $bpp ? ord($prev[$j - $bpp]) : 0;
                switch ($tipe) {
                    case 1: $x += $a; break;
                    case 2: $x += $b; break;
                    case 3: $x += intdiv($a + $b, 2); break;
                    case 4:
                        $p = $a + $b - $c; $pa = abs($p - $a); $pb = abs($p - $b); $pc = abs($p - $c);
                        $x += ($pa <= $pb && $pa <= $pc) ? $a : ($pb <= $pc ? $b : $c);
                        break;
                }
                $cur .= chr($x & 0xFF);
            }
            $out .= $cur;
            $prev = $cur;
        }

        return $out;
    }

    // ------------------------------------------------------------------ pembaca nilai PDF

    private function lewatiSpasi(string $s, int &$pos): void
    {
        $n = strlen($s);
        while ($pos < $n) {
            $c = $s[$pos];
            if ($c === '%') {
                while ($pos < $n && $s[$pos] !== "\n" && $s[$pos] !== "\r") { $pos++; }
            } elseif (strpos(" \t\r\n\f\0", $c) !== false) {
                $pos++;
            } else {
                break;
            }
        }
    }

    /** @return mixed int|float|bool|null|array: ['n'=>nama] ['s'=>teks] ['r'=>no] ['a'=>list] ['d'=>dict] ['op'=>kata] */
    private function nilai(string $s, int &$pos)
    {
        $this->lewatiSpasi($s, $pos);
        $n = strlen($s);
        if ($pos >= $n) { throw new \RuntimeException('selesai'); }
        $c = $s[$pos];

        if ($c === '<' && ($s[$pos + 1] ?? '') === '<') {
            $pos += 2;
            $d = [];
            while (true) {
                $this->lewatiSpasi($s, $pos);
                if (substr($s, $pos, 2) === '>>') { $pos += 2; break; }
                if ($pos >= $n) { throw new \RuntimeException('dict tidak selesai'); }
                $k = $this->nilai($s, $pos);
                if (! is_array($k) || ! isset($k['n'])) { throw new \RuntimeException('kunci dict'); }
                $d[$k['n']] = $this->nilai($s, $pos);
            }

            return ['d' => $d];
        }
        if ($c === '[') {
            $pos++;
            $a = [];
            while (true) {
                $this->lewatiSpasi($s, $pos);
                if (($s[$pos] ?? '') === ']') { $pos++; break; }
                if ($pos >= $n) { throw new \RuntimeException('array tidak selesai'); }
                $a[] = $this->nilai($s, $pos);
            }

            return ['a' => $a];
        }
        if ($c === '/') {
            $pos++;
            $mulai = $pos;
            while ($pos < $n && strpos(" \t\r\n\f\0()<>[]{}/%", $s[$pos]) === false) { $pos++; }
            $nm = substr($s, $mulai, $pos - $mulai);
            $nm = preg_replace_callback('/#([0-9A-Fa-f]{2})/', fn ($m) => chr(hexdec($m[1])), $nm);

            return ['n' => $nm];
        }
        if ($c === '(') {
            $pos++;
            $dalam = 1;
            $out = '';
            while ($pos < $n && $dalam > 0) {
                $ch = $s[$pos++];
                if ($ch === '\\') {
                    $x = $s[$pos++] ?? '';
                    switch ($x) {
                        case 'n': $out .= "\n"; break;
                        case 'r': $out .= "\r"; break;
                        case 't': $out .= "\t"; break;
                        case 'b': $out .= "\x08"; break;
                        case 'f': $out .= "\f"; break;
                        case "\r": if (($s[$pos] ?? '') === "\n") { $pos++; } break;
                        case "\n": break;
                        default:
                            if ($x >= '0' && $x <= '7') {
                                $o = $x;
                                for ($k = 0; $k < 2 && ($s[$pos] ?? '') >= '0' && ($s[$pos] ?? '') <= '7'; $k++) { $o .= $s[$pos++]; }
                                $out .= chr(octdec($o) & 0xFF);
                            } else {
                                $out .= $x;
                            }
                    }
                } elseif ($ch === '(') { $dalam++; $out .= $ch; }
                elseif ($ch === ')') { $dalam--; if ($dalam > 0) { $out .= $ch; } }
                else { $out .= $ch; }
            }

            return ['s' => $out];
        }
        if ($c === '<') {
            $akhir = strpos($s, '>', $pos);
            if ($akhir === false) { throw new \RuntimeException('hex tidak selesai'); }
            $hex = preg_replace('/[^0-9A-Fa-f]/', '', substr($s, $pos + 1, $akhir - $pos - 1));
            $pos = $akhir + 1;
            if (strlen($hex) % 2) { $hex .= '0'; }

            return ['s' => (string) hex2bin($hex)];
        }
        // angka, referensi, atau kata kunci
        $mulai = $pos;
        while ($pos < $n && strpos(" \t\r\n\f\0()<>[]{}/%", $s[$pos]) === false) { $pos++; }
        $tok = substr($s, $mulai, $pos - $mulai);
        if ($tok === '') { $pos++; throw new \RuntimeException('token kosong'); }
        if (preg_match('/^[+-]?\d+$/', $tok)) {
            $awal = $pos;
            if ($tok[0] !== '-' && $tok[0] !== '+') {
                // kemungkinan referensi "N G R"
                $p2 = $pos;
                $this->lewatiSpasi($s, $p2);
                if (preg_match('/\G(\d+)\s+R(?![A-Za-z])/', $s, $mr, 0, $p2)) {
                    $pos = $p2 + strlen($mr[0]);

                    return ['r' => (int) $tok];
                }
            }
            $pos = $awal;

            return (int) $tok;
        }
        if (is_numeric($tok)) { return (float) $tok; }
        if ($tok === 'true') { return true; }
        if ($tok === 'false') { return false; }
        if ($tok === 'null') { return null; }

        return ['op' => $tok];
    }

    // ------------------------------------------------------------------ halaman, font

    private function daftarHalaman(): array
    {
        $hasil = [];
        $akar = null;
        foreach ($this->obj as $o) {
            if (is_array($o) && isset($o['d']) && $this->nama($o['d']['Type'] ?? null) === 'Catalog') {
                $akar = $o['d']['Pages'] ?? null;
            }
        }
        $kunjung = [];
        $jalan = function ($ref) use (&$jalan, &$hasil, &$kunjung) {
            $no = is_array($ref) && isset($ref['r']) ? $ref['r'] : null;
            if ($no !== null) {
                if (isset($kunjung[$no])) { return; }
                $kunjung[$no] = true;
            }
            $d = $this->dict($ref);
            if (! $d) { return; }
            $tipe = $this->nama($d['Type'] ?? null);
            if ($tipe === 'Pages' || isset($d['Kids'])) {
                foreach ($this->daftar($d['Kids'] ?? null) as $k) { $jalan($k); }
            } elseif ($no !== null) {
                $hasil[] = $no;
            }
        };
        if ($akar) { $jalan($akar); }
        if (! $hasil) {
            foreach ($this->obj as $no => $o) {
                if (is_array($o) && isset($o['d']) && $this->nama($o['d']['Type'] ?? null) === 'Page') { $hasil[] = $no; }
            }
            sort($hasil);
        }

        return $hasil;
    }

    private function sumberDaya(int $halaman): array
    {
        $no = $halaman;
        for ($i = 0; $i < 12 && $no; $i++) {
            $d = $this->dict(['r' => $no]);
            if (isset($d['Resources'])) { return $this->dict($d['Resources']); }
            $no = is_array($d['Parent'] ?? null) && isset($d['Parent']['r']) ? $d['Parent']['r'] : 0;
        }

        return [];
    }

    private function font(array $ref): array
    {
        $kunci = $ref['r'] ?? md5(json_encode($ref));
        if (isset($this->fontCache[$kunci])) { return $this->fontCache[$kunci]; }
        $d = $this->dict($ref);
        $tipe = $this->nama($d['Subtype'] ?? null);
        $info = ['panjang' => $tipe === 'Type0' ? 2 : 1, 'peta' => [], 'adaPeta' => false];
        $tu = $d['ToUnicode'] ?? null;
        if (is_array($tu) && isset($tu['r']) && isset($this->strm[$tu['r']])) {
            $cmap = $this->dekode($tu['r']);
            $this->bacaCmap($cmap, $info);
        }
        if ($tipe === 'Type0' && ! $info['adaPeta']) {
            // CID tanpa ToUnicode: tidak bisa diterjemahkan
            $info['panjang'] = 2;
        }

        return $this->fontCache[$kunci] = $info;
    }

    private function bacaCmap(string $cmap, array &$info): void
    {
        // panjang kode hanya mengikuti codespace untuk font Type0; font sederhana selalu 1 byte (ToUnicode-nya sering <0000><FFFF>)
        if ($info['panjang'] === 2 && preg_match('/begincodespacerange\s*<([0-9A-Fa-f]+)>/', $cmap, $m)) {
            $info['panjang'] = max(1, intdiv(strlen($m[1]), 2));
        }
        $utf = fn (string $hex) => mb_convert_encoding((string) hex2bin(strlen($hex) % 2 ? $hex . '0' : $hex), 'UTF-8', 'UTF-16BE');
        if (preg_match_all('/beginbfchar(.*?)endbfchar/s', $cmap, $blok)) {
            foreach ($blok[1] as $b) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $b, $mm, PREG_SET_ORDER)) {
                    foreach ($mm as $x) { $info['peta'][hexdec($x[1])] = $utf($x[2]); $info['adaPeta'] = true; }
                }
            }
        }
        if (preg_match_all('/beginbfrange(.*?)endbfrange/s', $cmap, $blok)) {
            foreach ($blok[1] as $b) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*(\[[^\]]*\]|<[0-9A-Fa-f]+>)/', $b, $mm, PREG_SET_ORDER)) {
                    foreach ($mm as $x) {
                        $lo = hexdec($x[1]); $hi = min(hexdec($x[2]), $lo + 65535);
                        if ($x[3][0] === '[') {
                            preg_match_all('/<([0-9A-Fa-f]+)>/', $x[3], $arr);
                            foreach ($arr[1] as $k => $h) { $info['peta'][$lo + $k] = $utf($h); }
                        } else {
                            $dasar = $utf(trim($x[3], '<>'));
                            $kodeAkhir = mb_substr($dasar, -1);
                            $awal = mb_substr($dasar, 0, -1);
                            $ord = mb_ord($kodeAkhir, 'UTF-8');
                            for ($c = $lo; $c <= $hi; $c++) { $info['peta'][$c] = $awal . mb_chr($ord + ($c - $lo), 'UTF-8'); }
                        }
                        $info['adaPeta'] = true;
                    }
                }
            }
        }
    }

    private function terjemah(string $bytes, array $font): string
    {
        $out = '';
        $pj = $font['panjang'];
        if ($font['adaPeta']) {
            for ($i = 0; $i + $pj <= strlen($bytes); $i += $pj) {
                $kode = 0;
                for ($k = 0; $k < $pj; $k++) { $kode = ($kode << 8) | ord($bytes[$i + $k]); }
                $out .= $font['peta'][$kode] ?? '';
            }

            return $out;
        }
        if ($pj === 2) { return ''; } // CID tanpa pemetaan
        // font sederhana tanpa ToUnicode: anggap WinAnsi (cp1252)
        return mb_convert_encoding($bytes, 'UTF-8', 'Windows-1252');
    }

    // ------------------------------------------------------------------ isi halaman

    private function teksHalaman(int $halaman): array
    {
        $d = $this->dict(['r' => $halaman]);
        $isi = '';
        $konten = $this->urai($d['Contents'] ?? null);
        $refs = is_array($konten) && isset($konten['a']) ? $konten['a'] : (isset($d['Contents']) ? [$d['Contents']] : []);
        foreach ($refs as $r) {
            if (is_array($r) && isset($r['r'])) { $isi .= $this->dekode($r['r']) . "\n"; }
        }
        if ($isi === '') { return []; }
        $fontRes = $this->dict($this->sumberDaya($halaman)['Font'] ?? null);

        return $this->tafsirkan($isi, $fontRes);
    }

    private function kali(array $a, array $b): array
    {
        return [
            $a[0] * $b[0] + $a[1] * $b[2], $a[0] * $b[1] + $a[1] * $b[3],
            $a[2] * $b[0] + $a[3] * $b[2], $a[2] * $b[1] + $a[3] * $b[3],
            $a[4] * $b[0] + $a[5] * $b[2] + $b[4], $a[4] * $b[1] + $a[5] * $b[3] + $b[5],
        ];
    }

    private function tafsirkan(string $s, array $fontRes): array
    {
        $hasil = [];
        $pos = 0;
        $n = strlen($s);
        $ctm = [1, 0, 0, 1, 0, 0];
        $tumpuk = [];
        $tm = $tlm = [1, 0, 0, 1, 0, 0];
        $font = ['panjang' => 1, 'peta' => [], 'adaPeta' => false];
        $ukuran = 10.0;
        $lead = 0.0;
        $ops = [];

        $tampil = function (string $teks) use (&$hasil, &$tm, &$ctm, &$ukuran) {
            if ($teks === '') { return 0.0; }
            $m = $this->kali($tm, $ctm);
            $skala = sqrt(abs($m[0] * $m[3] - $m[1] * $m[2])) ?: 1.0;
            $ef = $ukuran * $skala;
            $lebar = mb_strlen($teks) * $ef * 0.5;
            $hasil[] = ['x' => $m[4], 'y' => $m[5], 'x2' => $m[4] + $lebar, 'ukuran' => $ef, 'teks' => $teks];

            return mb_strlen($teks) * $ukuran * 0.5; // maju dalam ruang teks
        };

        while ($pos < $n) {
            try {
                $v = $this->nilai($s, $pos);
            } catch (\Throwable $e) {
                $pos++;
                continue;
            }
            if (! (is_array($v) && isset($v['op']))) {
                $ops[] = $v;
                if (count($ops) > 64) { array_shift($ops); }
                continue;
            }
            $op = $v['op'];
            $num = fn ($i) => (float) ($ops[$i] ?? 0);
            switch ($op) {
                case 'q': $tumpuk[] = $ctm; break;
                case 'Q': if ($tumpuk) { $ctm = array_pop($tumpuk); } break;
                case 'cm':
                    if (count($ops) >= 6) {
                        $k = array_slice($ops, -6);
                        $ctm = $this->kali(array_map('floatval', $k), $ctm);
                    }
                    break;
                case 'BT': $tm = $tlm = [1, 0, 0, 1, 0, 0]; break;
                case 'Tf':
                    if (count($ops) >= 2) {
                        $nm = $ops[count($ops) - 2];
                        $ukuran = abs((float) $ops[count($ops) - 1]) ?: 10.0;
                        $ref = is_array($nm) && isset($nm['n']) ? ($fontRes[$nm['n']] ?? null) : null;
                        $font = $ref ? $this->font(is_array($ref) ? $ref : []) : ['panjang' => 1, 'peta' => [], 'adaPeta' => false];
                    }
                    break;
                case 'TL': $lead = (float) end($ops); break;
                case 'Tm':
                    if (count($ops) >= 6) { $tm = $tlm = array_map('floatval', array_slice($ops, -6)); }
                    break;
                case 'Td': case 'TD':
                    if (count($ops) >= 2) {
                        $tx = (float) $ops[count($ops) - 2]; $ty = (float) $ops[count($ops) - 1];
                        if ($op === 'TD') { $lead = -$ty; }
                        $tlm = $this->kali([1, 0, 0, 1, $tx, $ty], $tlm);
                        $tm = $tlm;
                    }
                    break;
                case 'T*':
                    $tlm = $this->kali([1, 0, 0, 1, 0, -$lead], $tlm);
                    $tm = $tlm;
                    break;
                case "'": case '"':
                    $tlm = $this->kali([1, 0, 0, 1, 0, -$lead], $tlm);
                    $tm = $tlm;
                    // lanjut ke Tj
                case 'Tj':
                    $str = end($ops);
                    if (is_array($str) && isset($str['s'])) {
                        $maju = $tampil($this->terjemah($str['s'], $font));
                        $tm = $this->kali([1, 0, 0, 1, $maju, 0], $tm);
                    }
                    break;
                case 'TJ':
                    $arr = end($ops);
                    if (is_array($arr) && isset($arr['a'])) {
                        $teks = '';
                        foreach ($arr['a'] as $e) {
                            if (is_array($e) && isset($e['s'])) { $teks .= $this->terjemah($e['s'], $font); }
                            elseif ((is_int($e) || is_float($e)) && $e < -200) { $teks .= ' '; }
                        }
                        $maju = $tampil($teks);
                        $tm = $this->kali([1, 0, 0, 1, $maju, 0], $tm);
                    }
                    break;
                case 'BI':
                    $akhir = preg_match('/[\s]EI[\s]/', $s, $mm, PREG_OFFSET_CAPTURE, $pos) ? $mm[0][1] + strlen($mm[0][0]) : $n;
                    $pos = $akhir;
                    break;
            }
            $ops = [];
        }

        return $hasil;
    }

    // ------------------------------------------------------------------ susun baris dan sel

    private function susunBaris(array $runs): array
    {
        if (! $runs) {
            throw new \RuntimeException('PDF ini tidak berisi teks yang bisa dibaca (mungkin hasil scan/foto). Gunakan file Excel atau CSV.');
        }
        // halaman dari atas ke bawah; dalam halaman, y besar = atas
        usort($runs, fn ($a, $b) => [$a['hal'], -$a['y'], $a['x']] <=> [$b['hal'], -$b['y'], $b['x']]);
        $baris = [];
        $kini = null;
        foreach ($runs as $r) {
            if ($kini !== null && $kini['hal'] === $r['hal'] && abs($kini['y'] - $r['y']) <= max(2.0, 0.45 * $r['ukuran'])) {
                $kini['runs'][] = $r;
            } else {
                if ($kini !== null) { $baris[] = $kini; }
                $kini = ['hal' => $r['hal'], 'y' => $r['y'], 'runs' => [$r]];
            }
        }
        if ($kini !== null) { $baris[] = $kini; }

        $hasil = [];
        foreach ($baris as $b) {
            $rs = $b['runs'];
            usort($rs, fn ($a, $c) => $a['x'] <=> $c['x']);
            $sel = [];
            foreach ($rs as $r) {
                $teks = trim(preg_replace('/\s+/u', ' ', $r['teks']));
                if ($teks === '') { continue; }
                $akhir = count($sel) - 1;
                if ($akhir >= 0 && ($r['x'] - $sel[$akhir]['x2']) < 0.6 * $r['ukuran']) {
                    // potongan dari sel yang sama
                    $sel[$akhir]['teks'] .= ' ' . $teks;
                    $sel[$akhir]['x2'] = max($sel[$akhir]['x2'], $r['x2']);
                } else {
                    $sel[] = ['x' => $r['x'], 'x2' => $r['x2'], 'teks' => $teks];
                }
            }
            if ($sel) { $hasil[] = $sel; }
        }

        return $hasil;
    }
}
