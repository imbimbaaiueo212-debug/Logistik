<?php

namespace App\Modules\Master\Imports;

use App\Modules\Master\Models\Item;
use App\Modules\Master\Models\ItemUpdateUsulan;
use App\Modules\Master\Models\Product;
use App\Modules\Master\Models\ProductMoq;
use App\Modules\Master\Models\Supplier;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Import MOQ dari supplier. Kolom dikenali dari judul baris 1 (urutan bebas):
 * supplier (kode atau nama; boleh dikosongkan bila supplier dipilih di form), label (atau sku), moq, catatan.
 * Produk + supplier sudah ada -> MOQ diperbarui; belum ada -> dibuat. Relasi Produk Supplier tidak diubah.
 */
class MoqImport
{
    public int $dibuat = 0;
    public int $diperbarui = 0;
    public int $dilewati = 0;
    public int $belumTerhubung = 0;
    public ?string $tanggalRilis = null; // diisi controller: berlaku untuk semua usulan dari import ini
    public ?string $buktiPath = null;
    public ?string $buktiNama = null;
    public int $tidakBerubah = 0; // isi file sama dengan data yang berlaku, jadi tidak dibuat usulan
    public array $catatan = [];

    private const JUDUL = [
        'supplier' => 'supplier', 'kodesupplier' => 'supplier', 'namasupplier' => 'supplier',
        'label' => 'label', 'sku' => 'label', 'kode' => 'label',
        'moq' => 'moq', 'minimumorderquantity' => 'moq', 'minimumorder' => 'moq', 'minorder' => 'moq',
        'catatan' => 'catatan', 'keterangan' => 'catatan',
        'ukuran' => 'ukuran', 'hal' => 'hal', 'halaman' => 'hal',
    ];

    public function jalankan($file, ?int $supplierDefault = null): void
    {
        $ext = strtolower((string) (method_exists($file, 'getClientOriginalExtension') ? $file->getClientOriginalExtension() : pathinfo((string) $file, PATHINFO_EXTENSION)));

        $supplier = [];
        foreach (Supplier::get(['id', 'kode_supplier', 'nama_supplier']) as $s) {
            foreach ([$s->kode_supplier, $s->nama_supplier] as $k) {
                $k = mb_strtoupper(trim((string) $k));
                if ($k !== '' && ! isset($supplier[$k])) { $supplier[$k] = $s->id; }
            }
        }
        $produk = [];
        foreach (Product::rekap()->get(['id', 'label', 'sku']) as $p) {
            foreach ([$p->label, $p->sku] as $k) {
                $k = mb_strtoupper(trim((string) $k));
                if ($k !== '' && ! isset($produk[$k])) { $produk[$k] = $p->id; }
            }
        }
        $terhubung = [];
        foreach (\Illuminate\Support\Facades\DB::table('product_supplier')->get(['product_id', 'supplier_id']) as $r) {
            $terhubung[$r->supplier_id . '-' . $r->product_id] = true;
        }

        if ($ext === 'pdf') {
            $path = method_exists($file, 'getRealPath') ? $file->getRealPath() : (string) $file;
            $this->jalankanPdf($path, $supplierDefault, $supplier, $produk, $terhubung);

            return;
        }

        $sheet = Excel::toArray(new class {}, $file)[0] ?? [];
        $peta = [];
        foreach (($sheet[0] ?? []) as $i => $judul) {
            $j = preg_replace('/[^a-z0-9]/', '', strtolower((string) $judul));
            if (isset(self::JUDUL[$j]) && ! in_array(self::JUDUL[$j], $peta, true)) {
                $peta[$i] = self::JUDUL[$j];
            }
        }
        if (! in_array('label', $peta, true) || ! in_array('moq', $peta, true)) {
            throw new \RuntimeException('Kolom "label" dan "moq" tidak ditemukan di baris pertama file.');
        }
        if (! in_array('supplier', $peta, true) && ! $supplierDefault) {
            throw new \RuntimeException('File tidak punya kolom "supplier". Pilih supplier di form import, atau tambahkan kolom supplier di file.');
        }

        foreach (array_slice($sheet, 1, null, true) as $n => $r) {
            $d = [];
            foreach ($peta as $i => $kol) {
                $v = $r[$i] ?? null;
                $d[$kol] = is_string($v) ? trim($v) : $v;
            }
            $label = trim((string) ($d['label'] ?? ''));
            $moqTeks = preg_replace('/[^0-9]/', '', (string) ($d['moq'] ?? ''));
            if ($label === '' && $moqTeks === '') {
                continue; // baris kosong
            }
            if ($label === '') { $this->lewati($n, 'label kosong'); continue; }
            $moq = (int) $moqTeks;
            if ($moq < 1) { $this->lewati($n, "MOQ {$label} kosong atau bukan angka"); continue; }

            $supId = $supplierDefault;
            if (! empty($d['supplier'])) {
                $supId = $supplier[mb_strtoupper(trim((string) $d['supplier']))] ?? null;
                if (! $supId) { $this->lewati($n, 'supplier "' . $d['supplier'] . '" tidak ditemukan'); continue; }
            }
            $prodId = $produk[mb_strtoupper($label)] ?? null;
            if (! $prodId) { $this->lewati($n, 'produk "' . $label . '" tidak ada di Master Produk'); continue; }

            $this->usulkan((int) $prodId, (int) $supId, $moq, $d['ukuran'] ?? null, $d['hal'] ?? null, $d['catatan'] ?? null);
            if (! isset($terhubung[$supId . '-' . $prodId])) { $this->belumTerhubung++; }
        }
    }

    /**
     * PDF berisi tabel teks (mis. hasil cetak Excel dari supplier). Label produk dicari dari teks tiap baris
     * (sama dengan Label/SKU di Master Produk); MOQ diambil dari kolom berjudul "Minimum Order" / "MOQ",
     * atau angka paling kanan bila judulnya tidak ketemu. Supplier: dari form, atau dikenali dari teks PDF.
     */
    private function jalankanPdf(string $path, ?int $supplierDefault, array $supplier, array $produk, array $terhubung): void
    {
        $baris = \App\Modules\Master\Support\PdfTabel::baris($path);

        $supId = $supplierDefault;
        if (! $supId) {
            $semua = mb_strtoupper(implode(' ', array_map(fn ($b) => implode(' ', array_column($b, 'teks')), $baris)));
            $ketemu = [];
            foreach ($supplier as $nama => $id) {
                if (mb_strlen($nama) >= 3 && preg_match('/(?<![A-Z0-9])' . preg_quote($nama, '/') . '(?![A-Z0-9])/u', $semua)) { $ketemu[$id] = true; }
            }
            if (count($ketemu) === 1) { $supId = (int) array_key_first($ketemu); }
        }
        if (! $supId) {
            throw new \RuntimeException('Supplier tidak tertulis di PDF. Pilih supplier di form import lalu coba lagi.');
        }

        // judul kolom MOQ (judul bisa terbagi dua baris: "Minimum" / "Order")
        $kolomMoq = null;
        foreach (array_slice($baris, 0, 25) as $b) {
            foreach ($b as $sel) {
                if (preg_match('/^(minimum|min\.?|moq)\b/i', $sel['teks'])) { $kolomMoq = $sel; break 2; }
            }
        }

        // judul kolom Ukuran dan Halaman (opsional)
        $kolomUkuran = $kolomHal = null;
        foreach (array_slice($baris, 0, 25) as $b) {
            foreach ($b as $sel) {
                if (! $kolomUkuran && preg_match('/^ukuran$/i', $sel['teks'])) { $kolomUkuran = $sel; }
                if (! $kolomHal && preg_match('/^(halaman|hal\.?)$/i', $sel['teks'])) { $kolomHal = $sel; }
            }
        }
        $dibawah = function (array $b, ?array $kol) {
            if (! $kol) { return null; }
            foreach ($b as $sel) {
                if ($sel['x2'] >= $kol['x'] - 20 && $sel['x'] <= $kol['x2'] + 20) { return $sel['teks']; }
            }

            return null;
        };

        $dikenali = 0;
        foreach ($baris as $n => $b) {
            $teksBaris = implode(' ', array_column($b, 'teks'));
            $label = null;
            foreach (preg_split('/[\s,;:()]+/u', $teksBaris, -1, PREG_SPLIT_NO_EMPTY) as $kata) {
                if (preg_match('/^[\d.,]+$/', $kata)) { continue; }
                if (isset($produk[mb_strtoupper($kata)])) { $label = $kata; break; }
            }
            if ($label === null) { continue; } // judul, total, atau baris lain
            $dikenali++;

            $moq = null;
            if ($kolomMoq) {
                foreach ($b as $sel) {
                    if (preg_match('/^[\d.,]+$/', $sel['teks']) && $sel['x2'] >= $kolomMoq['x'] - 20 && $sel['x'] <= $kolomMoq['x2'] + 20) {
                        $moq = (int) preg_replace('/[^0-9]/', '', $sel['teks']);
                        break;
                    }
                }
            }
            if ($moq === null) {
                $akhir = end($b);
                if (count($b) >= 3 && preg_match('/^[\d.,]+$/', $akhir['teks'])) { $moq = (int) preg_replace('/[^0-9]/', '', $akhir['teks']); }
            }
            if ($moq === null || $moq < 1) { $this->lewati($n, "MOQ {$label} tidak ketemu di baris PDF"); continue; }

            $prodId = $produk[mb_strtoupper($label)];
            $this->usulkan((int) $prodId, (int) $supId, $moq, $dibawah($b, $kolomUkuran), $dibawah($b, $kolomHal), null);
            if (! isset($terhubung[$supId . '-' . $prodId])) { $this->belumTerhubung++; }
        }
        if ($dikenali === 0) {
            throw new \RuntimeException('Tidak ada label produk yang dikenali di PDF. Pastikan label (mis. PCA7K1A) tertulis di tabel dan sama dengan Master Produk.');
        }
    }

    /**
     * Hasil import TIDAK langsung berlaku: disimpan sebagai usulan (status Menunggu) di menu Update Item,
     * baru dipakai (MOQ, Ukuran, Halaman) setelah admin menekan ACC. Usulan Menunggu untuk produk + supplier yang sama diganti.
     */
    private function usulkan(int $prodId, int $supId, int $moq, $ukuran, $hal, $catatan): void
    {
        $ukuran = trim((string) $ukuran);
        $ukuran = $ukuran === '' ? null : mb_substr($ukuran, 0, 50);
        $halNilai = (int) preg_replace('/[^0-9]/', '', (string) $hal);
        $halNilai = $halNilai >= 1 ? $halNilai : null;
        $catatan = trim((string) $catatan);

        // sama persis dengan data yang berlaku sekarang -> tidak perlu usulan
        $moqSekarang = ProductMoq::peta()[$prodId][$supId] ?? null;
        $item = Item::where('product_id', $prodId)->first();
        $sama = $moqSekarang === $moq
            && ($ukuran === null || ! Item::ukuranAktif() || (string) $item?->ukuran === $ukuran)
            && ($halNilai === null || (int) $item?->hal === $halNilai);
        if ($sama) {
            $this->tidakBerubah++;

            return;
        }

        $u = ItemUpdateUsulan::where(['product_id' => $prodId, 'supplier_id' => $supId, 'status' => 'menunggu'])->first();
        $baru = ! $u;
        $u ??= new ItemUpdateUsulan(['product_id' => $prodId, 'supplier_id' => $supId, 'status' => 'menunggu']);
        $u->moq = $moq;
        $u->ukuran = $ukuran;
        $u->hal = $halNilai;
        $u->catatan = $catatan !== '' ? mb_substr($catatan, 0, 190) : null;
        $u->diusulkan_oleh = \Illuminate\Support\Facades\Auth::id();
        if (ItemUpdateUsulan::buktiAktif()) {
            $u->tanggal_rilis = $this->tanggalRilis;
            $u->bukti_path = $this->buktiPath;
            $u->bukti_nama = $this->buktiNama;
        }
        $u->save();
        $baru ? $this->dibuat++ : $this->diperbarui++;
    }

    private function lewati(int $n, string $alasan): void
    {
        $this->dilewati++;
        if (count($this->catatan) < 15) { $this->catatan[] = 'baris ' . ($n + 1) . ': ' . $alasan; }
    }
}
