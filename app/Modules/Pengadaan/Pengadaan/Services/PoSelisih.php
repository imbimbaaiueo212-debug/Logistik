<?php

namespace App\Modules\Pengadaan\Services;

use App\Modules\Pengadaan\Models\GoodsReceiptItem;
use App\Modules\Pengadaan\Models\PenerimaanBarang;
use App\Modules\Pengadaan\Models\PurchaseOrder;
use Illuminate\Support\Facades\Schema;

/**
 * Hitung Pesan / Diterima / Sisa / Lebih per barang pada Purchase Order.
 * Diterima = penerimaan Excel yang ditautkan ke baris PO + Goods Receipt (qty OK) untuk PO dan produk yang sama.
 * Ditutup kurang (qty_tutup) = sisa yang dibatalkan karena supplier tidak akan mengirim lagi.
 */
class PoSelisih
{
    public static function siap(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasColumn('penerimaan_barang', 'purchase_order_item_id')
            && Schema::hasColumn('purchase_order_items', 'qty_tutup');
    }

    /** Status satu baris: [teks, kelas warna]. */
    public static function statusBaris(int $pesan, int $terima, int $tutup): array
    {
        if ($terima > $pesan) {
            return ['Lebih - butuh keputusan', 'bg-red-500'];
        }
        $sisa = max($pesan - $terima - $tutup, 0);
        if ($sisa === 0 && $tutup > 0) {
            return ['Selesai (kurang ditutup)', 'bg-blue-500'];
        }
        if ($sisa === 0) {
            return ['Selesai', 'bg-green-500'];
        }
        if ($terima > 0) {
            return ['Sebagian', 'bg-yellow-500'];
        }

        return ['Belum diterima', 'bg-gray-400'];
    }

    /** Rincian lengkap satu PO. */
    public function untuk(PurchaseOrder $po): array
    {
        $po->loadMissing('items.product');
        $siap = self::siap();
        $baris = [];
        $punyaLebih = $punyaSisa = $semuaSelesai = false;
        $semuaSelesai = true;

        foreach ($po->items as $item) {
            $label = trim((string) ($item->product->label ?? ''));
            $pesan = (int) $item->qty;
            $tautan = collect();
            $terimaPb = 0;
            if ($siap) {
                $tautan = PenerimaanBarang::where('purchase_order_item_id', $item->id)->orderBy('tanggal')->orderBy('id')->get();
                $terimaPb = (int) $tautan->where('batal', false)->sum('jumlah');
            }
            $terimaGr = (int) GoodsReceiptItem::whereHas('receipt', fn ($q) => $q->where('purchase_order_id', $po->id))
                ->where('product_id', $item->product_id)->sum('qty_ok');
            $terima = $terimaPb + $terimaGr;
            $tutup = $siap ? (int) $item->qty_tutup : 0;
            $sisa = max($pesan - $terima - $tutup, 0);
            $lebih = max($terima - $pesan, 0);
            [$teks, $kelas] = self::statusBaris($pesan, $terima, $tutup);

            $punyaLebih = $punyaLebih || $lebih > 0;
            $punyaSisa = $punyaSisa || ($sisa > 0 && $terima > 0);
            $semuaSelesai = $semuaSelesai && $sisa === 0 && $lebih === 0;

            $baris[] = [
                'item' => $item, 'label' => $label, 'pesan' => $pesan, 'terima' => $terima, 'terima_gr' => $terimaGr, 'terima_pb' => $terimaPb,
                'tutup' => $tutup, 'sisa' => $sisa, 'lebih' => $lebih, 'status' => $teks, 'kelas' => $kelas, 'tautan' => $tautan,
                'kandidat' => ($siap && $label !== '') ? $this->kandidat($label, $po) : collect(),
            ];
        }

        $status = $punyaLebih ? ['Lebih - butuh keputusan', 'bg-red-500']
            : ($po->items->isEmpty() ? ['Belum diterima', 'bg-gray-400']
            : ($semuaSelesai ? ['Selesai', 'bg-green-500']
            : (collect($baris)->sum('terima') > 0 || $punyaSisa ? ['Sebagian', 'bg-yellow-500'] : ['Belum diterima', 'bg-gray-400'])));

        return ['baris' => $baris, 'status' => $status, 'siap' => $siap];
    }

    /** Status ringkas PO untuk daftar PO (tanpa kandidat). */
    public function statusPo(PurchaseOrder $po): array
    {
        $po->loadMissing('items.product');
        $siap = self::siap();
        if ($po->items->isEmpty()) {
            return ['Belum diterima', 'bg-gray-400'];
        }
        $lebih = false;
        $semuaSelesai = true;
        $adaTerima = false;
        foreach ($po->items as $item) {
            $pesan = (int) $item->qty;
            $terimaPb = $siap ? (int) PenerimaanBarang::where('purchase_order_item_id', $item->id)->where('batal', false)->sum('jumlah') : 0;
            $terimaGr = (int) GoodsReceiptItem::whereHas('receipt', fn ($q) => $q->where('purchase_order_id', $po->id))
                ->where('product_id', $item->product_id)->sum('qty_ok');
            $terima = $terimaPb + $terimaGr;
            $tutup = $siap ? (int) $item->qty_tutup : 0;
            $adaTerima = $adaTerima || $terima > 0;
            $lebih = $lebih || $terima > $pesan;
            $semuaSelesai = $semuaSelesai && max($pesan - $terima - $tutup, 0) === 0 && $terima <= $pesan;
        }

        return $lebih ? ['Lebih - butuh keputusan', 'bg-red-500']
            : ($semuaSelesai ? ['Selesai', 'bg-green-500']
            : ($adaTerima ? ['Sebagian', 'bg-yellow-500'] : ['Belum diterima', 'bg-gray-400']));
    }

    /** Penerimaan yang belum ditautkan dan labelnya sama dengan produk pada PO. */
    private function kandidat(string $label, PurchaseOrder $po)
    {
        return PenerimaanBarang::whereNull('purchase_order_item_id')
            ->whereRaw('UPPER(TRIM(label)) = ?', [mb_strtoupper($label)])
            ->where('batal', false)
            ->orderByDesc('tanggal')->orderByDesc('id')->limit(60)->get();
    }
}
