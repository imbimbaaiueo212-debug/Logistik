<?php
// Uji alur Sync Data latar belakang: logika murni SyncAlur + kelengkapan file (tanpa Laravel / database).
// Dijalankan otomatis oleh tests/jalankan.php.
$gagal = 0; $lolos = 0;
function cek(string $nama, bool $ok, string $info = ''): void {
    global $gagal, $lolos;
    if ($ok) { $lolos++; return; }
    $gagal++; echo "GAGAL: $nama $info\n";
}
$root = dirname(__DIR__);
require_once $root . '/app/Modules/Order/Support/SyncAlur.php';
use App\Modules\Order\Support\SyncAlur as S;

// --- Jakarta: mulai -> jkt -> pasif -> puw -> selesai, dengan beberapa batch tiap langkah
$k = S::keadaanBaru('jakarta');
cek('jakarta mulai di langkah mulai', $k['langkah'] === 'mulai');
$k = S::terapkan('jakarta', $k, ['ok' => true, 'selesai' => true]);
cek('setelah mulai -> jkt', $k['langkah'] === 'jkt' && $k['setelah'] === null);

$k = S::terapkan('jakarta', $k, ['total' => 50, 'masuk' => 10, 'sudah_ada' => 40, 'selesai' => false, 'terakhir' => 'A50', 'contoh' => ['x']]);
cek('batch 1 jkt: tetap jkt, kursor maju', $k['langkah'] === 'jkt' && $k['setelah'] === 'A50' && $k['batch'] === 1);
$k = S::terapkan('jakarta', $k, ['total' => 20, 'masuk' => 5, 'sudah_ada' => 15, 'selesai' => true, 'terakhir' => 'A70']);
cek('jkt dijumlahkan dari semua batch', $k['jkt']['total'] === 70 && $k['jkt']['masuk'] === 15 && $k['jkt']['sudah_ada'] === 55);
cek('jkt selesai -> pasif, kursor & batch direset', $k['langkah'] === 'pasif' && $k['setelah'] === null && $k['batch'] === 0);

$k = S::terapkan('jakarta', $k, ['total' => 30, 'masuk' => 3, 'error' => 1, 'per_rumah' => ['DLC' => 2, 'EBT' => 1], 'contoh_error' => ['e1'], 'selesai' => false, 'terakhir' => 'P30']);
$k = S::terapkan('jakarta', $k, ['total' => 10, 'masuk' => 2, 'per_rumah' => ['DLC' => 1], 'selesai' => true]);
cek('pasif: per_rumah dijumlahkan', $k['pasif']['per_rumah'] === ['DLC' => 3, 'EBT' => 1], json_encode($k['pasif']['per_rumah']));
cek('pasif: error & masuk dijumlahkan', $k['pasif']['error'] === 1 && $k['pasif']['masuk'] === 5);
cek('pasif selesai -> puw', $k['langkah'] === 'puw');
$k = S::terapkan('jakarta', $k, ['selesai' => true, 'pesan' => '<b>3 data</b>  masuk']);
cek('puw: tag HTML dibuang, langsung selesai', $k['puw'] === '3 data masuk' && $k['langkah'] === 'selesai', $k['puw']);
cek('persen 100 saat selesai', S::persen('jakarta', $k) === 100);

// --- Logistik: aktif -> pasif -> selesai
$k = S::keadaanBaru('logistik');
cek('logistik mulai di aktif', $k['langkah'] === 'aktif');
$k = S::terapkan('logistik', $k, ['total' => 5, 'masuk' => 5, 'selesai' => true]);
cek('aktif selesai -> pasif', $k['langkah'] === 'pasif' && $k['aktif']['masuk'] === 5);
$k = S::terapkan('logistik', $k, ['total' => 2, 'masuk' => 1, 'selesai' => true]);
cek('pasif selesai -> selesai', $k['langkah'] === 'selesai');

// --- kemajuan tidak pernah mundur dalam satu langkah & tidak penuh sebelum selesai
$prev = -1; $k = S::keadaanBaru('jakarta'); $k['langkah'] = 'jkt';
for ($b = 0; $b < 300; $b++) { $k['batch'] = $b; $p = S::persen('jakarta', $k); cek("persen naik (batch $b)", $p >= $prev); cek('persen < 100 sebelum selesai', $p < 100); $prev = $p; }

// --- jenis & label
cek('jenis valid', S::valid('jakarta') && S::valid('logistik') && ! S::valid('lain'));
cek('berikut langkah tak dikenal -> selesai', S::berikut('jakarta', 'xyz') === 'selesai');

// --- keadaan dapat bolak-balik JSON (disimpan di kolom longtext)
$k = S::terapkan('jakarta', S::keadaanBaru('jakarta'), ['selesai' => true]);
cek('keadaan lolos JSON', json_decode(json_encode($k), true) === $k);

// --- kelengkapan file & rute
$web = file_get_contents($root . '/app/Modules/Order/Routes/web.php');
foreach (['sync.status', 'sync.mulai', 'sync.tick', 'sync.lanjutkan', 'sync.batal'] as $r) cek("rute $r ada", str_contains($web, "->name('$r')"));
$banner = file_get_contents($root . '/resources/views/partials/sync-banner.blade.php');
foreach (['penjualan.sync.status', "'penjualan/sync/mulai'", 'penjualan/sync'] as $x) cek("banner memakai $x", str_contains($banner, str_replace("'", '', $x)) || str_contains($banner, $x));
cek('layout memuat banner', str_contains(file_get_contents($root . '/resources/views/layouts/panel.blade.php'), "partials.sync-banner"));
foreach (['jakarta' => 'syncMulai(\'jakarta\')', 'logistik' => 'syncMulai(\'logistik\')'] as $h => $x) cek("halaman $h memanggil $x", str_contains(file_get_contents($root . "/app/Modules/Order/Resources/views/penjualan/$h.blade.php"), $x));
$con = file_get_contents($root . '/routes/console.php');
cek('perintah sync:jalankan terdaftar & dijadwalkan tiap menit', str_contains($con, "sync:jalankan") && str_contains($con, '->everyMinute()'));

// --- SQL 41 cocok dengan fillable model
$mod = file_get_contents($root . '/app/Modules/Order/Models/SyncProses.php');
preg_match("/fillable = \[(.*?)\];/s", $mod, $m); preg_match_all("/'(\w+)'/", $m[1], $f);
$sql = '/mnt/user-data/outputs/41-sync-latar-belakang.sql';
if (is_file($sql)) { $s = file_get_contents($sql); foreach ($f[1] as $kol) cek("SQL 41 punya kolom $kol", str_contains($s, "`$kol`")); }
$mig = file_get_contents($root . '/app/Modules/Order/Database/Migrations/2026_12_28_110000_create_sync_proses_table.php');
foreach ($f[1] as $kol) cek("migrasi punya kolom $kol", str_contains($mig, "'$kol'"));

exit($gagal ? 1 : 0);
