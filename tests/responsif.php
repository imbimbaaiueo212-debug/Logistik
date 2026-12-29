<?php
// Uji pengaman responsif (HP): aturan umum di layout panel + strip tombol yang boleh turun baris.
$gagal = 0; $lolos = 0;
function cek(string $n, bool $ok, string $i = ''): void { global $gagal, $lolos; if ($ok) { $lolos++; return; } $gagal++; echo "GAGAL: $n $i\n"; }
$root = dirname(__DIR__);
$panel = file_get_contents($root . '/resources/views/layouts/panel.blade.php');
cek('panel: CSS .tabel-geser', str_contains($panel, '.tabel-geser'));
cek('panel: skrip penyelamat responsif', str_contains($panel, 'Penyelamat responsif') && str_contains($panel, 'bungkusTabel') && str_contains($panel, 'turunBaris') && str_contains($panel, 'batasiLebar'));
cek('panel: skrip hanya di layar sempit', str_contains($panel, 'window.innerWidth <= SEMPIT'));
cek('panel: halaman tidak boleh melebar', str_contains($panel, 'overflow-x: clip'));
cek('panel: banner sync tetap ada', str_contains($panel, 'partials.sync-banner'));
$n = 0;
foreach ([$root . '/app', $root . '/resources'] as $dir) foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
    if (! str_ends_with($f, '.blade.php')) continue;
    $s = file_get_contents((string) $f);
    if (! str_contains($s, 'rounded-3xl p-1 shadow border')) continue;
    preg_match_all('~class="([^"]*rounded-3xl p-1 shadow border[^"]*)"~', $s, $mm);
    foreach ($mm[1] as $kelas) { $n++; cek(str_replace($root . '/', '', (string) $f) . ': strip tombol flex-wrap', str_contains($kelas, 'flex-wrap'), $kelas); }
}
cek('9 strip tombol diperiksa', $n === 9, "ditemukan $n");
exit($gagal ? 1 : 0);
