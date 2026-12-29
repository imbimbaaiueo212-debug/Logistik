<?php
// Uji minimum order per item: logika murni MinimumOrder (tanpa Laravel / database) + kelengkapan file.
$gagal = 0; $lolos = 0;
function cek(string $nama, bool $ok, string $info = ''): void {
    global $gagal, $lolos;
    if ($ok) { $lolos++; return; }
    $gagal++; echo "GAGAL: $nama $info\n";
}
$root = dirname(__DIR__);
function config_dummy() {}
require_once $root . '/app/Modules/Order/Support/MinimumOrder.php';
use App\Modules\Order\Support\MinimumOrder as M;

cek('akhiran rumah JKT dibuang', M::dasarSku('PCA7K1A-JKT') === 'PCA7K1A');
cek('akhiran LG dibuang', M::dasarSku(' pca7k1a-lg ') === 'PCA7K1A');
cek('akhiran JKTP dibuang', M::dasarSku('PCA7K2B-JKTP') === 'PCA7K2B');
cek('SKU tanpa akhiran tetap', M::dasarSku('PCA7K3A') === 'PCA7K3A');
cek('kosong aman', M::dasarSku(null) === '');

$batas = ['PCA7K1A' => 500, 'PCA7K1B' => 500];
$p = M::pelanggaran([['sku' => 'PCA7K1A-JKT', 'qty' => 200]], $batas);
cek('di bawah minimum ditolak', count($p) === 1 && $p[0]['qty'] === 200 && $p[0]['min'] === 500);
cek('tepat 500 lolos', M::pelanggaran([['sku' => 'PCA7K1A', 'qty' => 500]], $batas) === []);
cek('lebih dari 500 lolos (520)', M::pelanggaran([['sku' => 'PCA7K1A-LG', 'qty' => 520]], $batas) === []);
cek('499 ditolak', count(M::pelanggaran([['sku' => 'PCA7K1A', 'qty' => 499]], $batas)) === 1);
cek('SKU tanpa batas lolos', M::pelanggaran([['sku' => 'KLD27-JKT', 'qty' => 1]], $batas) === []);
cek('qty SKU sama dijumlahkan', M::pelanggaran([['sku' => 'PCA7K1A-JKT', 'qty' => 300], ['sku' => 'PCA7K1A-JKT', 'qty' => 250]], $batas) === []);
cek('per item, bukan total campur', count(M::pelanggaran([['sku' => 'PCA7K1A', 'qty' => 600], ['sku' => 'PCA7K1B', 'qty' => 100]], $batas)) === 1);
cek('teks alasan', str_contains(M::teks(M::pelanggaran([['sku' => 'PCA7K1B', 'qty' => 10]], $batas)), 'PCA7K1B: pesan 10, minimum 500'));

foreach (['Order/Http/Controllers/JakartaAktifController.php', 'Order/Http/Controllers/JakartaPasifController.php', 'Order/Http/Controllers/LogistikAktifController.php',
          'Order/Http/Controllers/LogistikPasifController.php', 'OrderManual/Http/Controllers/Modul/ManualModulOrderController.php',
          'OrderManual/Http/Controllers/Modul/ManualPasifImportController.php'] as $f) {
    cek("$f memakai MinimumOrder", str_contains(file_get_contents("$root/app/Modules/$f"), 'MinimumOrder'));
}
cek('sidebar punya menu Ditolak Minimum', str_contains(file_get_contents("$root/resources/views/partials/home-sidebar.blade.php"), 'penjualan.ditolak-minimum'));
cek('rute ditolak-minimum ada', str_contains(file_get_contents("$root/app/Modules/Order/Routes/web.php"), "name('ditolak-minimum')"));

echo "minimum_order: lolos $lolos, gagal $gagal\n";
$GLOBALS['GAGAL_MINIMUM'] = $gagal;
if ($gagal) exit(1);
