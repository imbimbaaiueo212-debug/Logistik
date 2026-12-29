<?php
/*
| Tes ringan tanpa Laravel / database / composer:  php tests/jalankan.php
| Memeriksa logika murni (akses modul, batas submenu) dan konsistensi file rute & konfigurasi.
| Keluar dengan kode 1 bila ada yang gagal.
*/

function env($k, $d = null) { return $d; }

$root = dirname(__DIR__);
require $root . '/app/Http/Middleware/AksesModul.php';
$cfg = require $root . '/config/akses_modul.php';

use App\Http\Middleware\AksesModul as A;

$gagal = 0; $lolos = 0;
function cek(string $nama, bool $ok, string $info = ''): void {
    global $gagal, $lolos;
    if ($ok) { $lolos++; return; }
    $gagal++; echo "GAGAL: $nama $info\n";
}

// --- peta alamat -> modul
$peta = $cfg['peta'];
$m = fn ($p) => A::modulDiperlukan($p, $peta);
cek('home terbuka', $m('home') === null);
cek('dashboard terbuka', $m('dashboard') === null);
cek('qc hanya modul qc', $m('qc-outgoing/jakarta-aktif') === ['qc']);
cek('rekap aktual dipakai banyak modul', in_array('persiapan', $m('order/jakarta-printed') ?? []));
cek('pengeluaran khusus admin', $m('pengeluaran') === ['__admin__']);
cek('kasdana', in_array('kasdana', $m('import/casdana') ?? []));
cek('awalan mirip tidak ikut terkunci', $m('importir') === null);
cek('garis miring di ujung diabaikan', $m('/qc-outgoing/') === ['qc']);

// --- semua kunci modul di peta harus dikenal
$dikenal = ['master_gudang','pembelian','stok_gudang','user','produk','suplier','stokis','pemesanan','kasdana','penjualan','persiapan','qc','distribusi','__admin__'];
foreach ($peta as $i => $aturan) {
    foreach ($aturan['modul'] as $k) cek("modul '$k' (aturan #$i) dikenal", in_array($k, $dikenal, true));
    cek("aturan #$i punya pola", ! empty($aturan['pola']));
}

// --- batas submenu
$boleh = ['/order/jakarta-aktif?x=1', '/picking/barang'];
cek('submenu sama persis', A::submenuDiizinkan('order/jakarta-aktif', $boleh));
cek('submenu turunan', A::submenuDiizinkan('order/jakarta-aktif/realisasi/modul', $boleh));
cek('submenu lain ditolak', ! A::submenuDiizinkan('order/jakarta-pasif', $boleh));
cek('awalan mirip ditolak', ! A::submenuDiizinkan('order/jakarta-aktifx', $boleh));
cek('daftar kosong ditolak', ! A::submenuDiizinkan('order/jakarta-aktif', []));

// --- rute: tidak ada dua baris rute identik yang berurutan (salah salin)
foreach (glob($root . '/app/Modules/*/Routes/web.php') as $f) {
    $b = array_map('trim', file($f));
    for ($i = 1; $i < count($b); $i++) {
        if ($b[$i] !== '' && $b[$i] === $b[$i - 1] && preg_match('/^Route::.*;$/', $b[$i])) {
            cek('rute ganda berurutan di ' . basename(dirname(dirname($f))), false, 'baris ' . ($i + 1) . ': ' . $b[$i]);
        }
    }
}

// --- pesan flash: tidak ada session() yang dicetak mentah, dan penyaring HTML bekerja
require $root . '/app/Support/HtmlAman.php';
cek('skrip dibuang', \App\Support\HtmlAman::bersih('<script>x()</script>a') === 'x()a');
cek('atribut berbahaya dibuang', \App\Support\HtmlAman::bersih('<span onclick="x()" class="a">t</span>') === '<span class="a">t</span>');
cek('format tebal dipertahankan', \App\Support\HtmlAman::bersih('<strong>5</strong><br>') === '<strong>5</strong><br>');
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $f) {
    if (! str_ends_with($f->getFilename(), '.blade.php')) continue;
    cek('flash mentah di ' . $f->getPathname(), ! preg_match("/\{!!\s*session\(/", file_get_contents($f->getPathname())));
}

// --- pagar antar rumah (JKTP/DLC/EBT/INV/BSS): id satu rumah tidak boleh terbaca di rumah lain
$rp = file_get_contents($root . '/app/Modules/Order/Http/Controllers/RealisasiPasifController.php');
cek('RealisasiPasifController tidak memakai model JKTP langsung', ! preg_match('/RealisasiPasif::(whereIn|with|findOrFail|find|query|where)\(/', $rp));
cek('RealisasiPasifController memakai queryRumah', substr_count($rp, 'queryRumah($request)') >= 10);
cek('jenis asing ditolak', str_contains($rp, "abort_unless(in_array(\$jenis, ['JKTP', 'DLC', 'EBT', 'INV', 'BSS'], true), 404"));
$pv = file_get_contents($root . '/app/Modules/Order/Resources/views/order/jakarta-pasif-printed.blade.php');
foreach (['tanda-terima', 'print-pdf', 'print-pemesanan', 'print-qc', 'print-packing', 'print-ekspedisi', 'picking-list/${id}', 'mark-picking-printed'] as $kunci) {
    cek("tautan cetak membawa jenis: $kunci", preg_match('/' . preg_quote($kunci, '/') . '[^\n]*jenis/', $pv) === 1);
}

$pv2 = file_get_contents($root . '/app/Modules/Order/Resources/views/order/jakarta-pasif-printed.blade.php');
cek('tab kategori memakai kategori tersimpan (data-kategori)', str_contains($pv2, 'data-kategori=') && str_contains($pv2, "tr.dataset.kategori"));

// --- aturan kategori order (majalah baru terpisah, majalah lama boleh ikut Modul)
exec('php ' . escapeshellarg($root . '/tests/kategori_order.php') . ' 2>&1', $outKat, $kodeKat);
cek('aturan kategori order (tests/kategori_order.php)', $kodeKat === 0, implode(' | ', $outKat));

exec('php ' . escapeshellarg($root . '/tests/alur_rumah.php') . ' 2>&1', $outAlur, $kodeAlur);
cek('alur Persiapan -> QC -> Packing -> Ekspedisi (tests/alur_rumah.php)', $kodeAlur === 0, implode(' | ', $outAlur));
exec('php ' . escapeshellarg($root . '/tests/sync_alur.php') . ' 2>&1', $outSync, $kodeSync);
cek('Sync Data latar belakang (tests/sync_alur.php)', $kodeSync === 0, implode(' | ', $outSync));
exec('php ' . escapeshellarg($root . '/tests/minimum_order.php') . ' 2>&1', $outMin, $kodeMin);
cek('Minimum order (tests/minimum_order.php)', $kodeMin === 0, implode(' | ', $outMin));
exec('php ' . escapeshellarg($root . '/tests/responsif.php') . ' 2>&1', $outRsp, $kodeRsp);
cek('Pengaman responsif HP (tests/responsif.php)', $kodeRsp === 0, implode(' | ', $outRsp));

// --- semua file PHP aplikasi lolos sintaks
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app'));
foreach ($it as $file) {
    if ($file->getExtension() !== 'php') continue;
    exec('php -l ' . escapeshellarg($file->getPathname()) . ' 2>&1', $out, $kode);
    cek('sintaks ' . $file->getPathname(), $kode === 0);
}

echo "Lolos: $lolos, Gagal: $gagal\n";
exit($gagal ? 1 : 0);
