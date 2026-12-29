<?php

namespace App\Modules\Pengadaan\Services;

use App\Modules\Pengadaan\Models\GoodsReceiptItem;
use App\Modules\Pengadaan\Models\PenerimaanBarang;
use App\Modules\Pengadaan\Models\PoKelebihan;
use App\Modules\Pengadaan\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hitung Pesan / Diterima / Sisa / Lebih per barang pada Purchase Order.
 *
 *  Diterima  = penerimaan Excel yang ditautkan ke baris PO + Goods Receipt (qty OK) untuk PO dan produk yang sama.
 *  Keputusan atas kelebihan (tabel po_kelebihan):
 *    - ditagih : tambahan yang ditagih supplier -> menambah jumlah pesanan (Pesan total = Pesan + Tambahan)
 *    - extra   : bonus gratis -> tidak dihitung sebagai pemenuhan pesanan
 *    - retur   : dikembalikan -> tidak dihitung sebagai pemenuhan pesanan
 *  Ditutup kurang (qty_tutup) = sisa yang dibatalkan karena supplier tidak akan mengirim lagi.
 *  Lebih = kelebihan yang BELUM diputuskan.
 */
class PoSelisih
{
    public static function siap(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasColumn('penerimaan_barang', 'purchase_order_item_id')
            && Schema::hasColumn('purchase_order_items', 'qty_tutup');
    }

    public static function siapKelebihan(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasTable('po_kelebihan');
    }

    /** Siapkah fitur pengajuan kelebihan & surat jalan (migrasi 2026_12_09_100000)? */
    public static function siapTerima(): bool
    {
        static $ok = null;

        return $ok ??= self::siap()
            && Schema::hasTable('po_pengajuan_lebih')
            && Schema::hasColumn('penerimaan_barang', 'no_surat_jalan');
    }

    /**
     * PO yang sudah punya penerimaan tertaut, keputusan kelebihan, pengajuan kelebihan, Goods Receipt, atau tutup kurang.
     * PO seperti ini tidak boleh diedit atau dihapus (id baris PO dipakai oleh data tersebut).
     *
     * @param  array<int>  $poIds
     * @return array<int>  id PO yang terkunci
     */
    public static function terkunciIds(array $poIds): array
    {
        $poIds = array_values(array_unique(array_map('intval', $poIds)));
        if (! $poIds) {
            return [];
        }

        $items = DB::table('purchase_order_items')->whereIn('purchase_order_id', $poIds)->get(['id', 'purchase_order_id']);
        $itemKePo = $items->pluck('purchase_order_id', 'id')->all();
        $itemIds = array_keys($itemKePo);
        $kunci = [];

        $tandai = function ($ids) use (&$kunci, $itemKePo) {
            foreach ($ids as $iid) {
                if (isset($itemKePo[$iid])) {
                    $kunci[$itemKePo[$iid]] = true;
                }
            }
        };

        if ($itemIds) {
            if (Schema::hasColumn('penerimaan_barang', 'purchase_order_item_id')) {
                $tandai(DB::table('penerimaan_barang')->whereIn('purchase_order_item_id', $itemIds)->distinct()->pluck('purchase_order_item_id'));
            }
            if (Schema::hasColumn('purchase_order_items', 'qty_tutup')) {
                $tandai(DB::table('purchase_order_items')->whereIn('id', $itemIds)->where('qty_tutup', '>', 0)->pluck('id'));
            }
            if (Schema::hasTable('po_kelebihan')) {
                $tandai(DB::table('po_kelebihan')->whereIn('purchase_order_item_id', $itemIds)->distinct()->pluck('purchase_order_item_id'));
            }
            if (Schema::hasTable('po_pengajuan_lebih')) {
                $tandai(DB::table('po_pengajuan_lebih')->whereIn('purchase_order_item_id', $itemIds)->distinct()->pluck('purchase_order_item_id'));
            }
        }
        if (Schema::hasTable('goods_receipts') && Schema::hasColumn('goods_receipts', 'purchase_order_id')) {
            foreach (DB::table('goods_receipts')->whereIn('purchase_order_id', $poIds)->distinct()->pluck('purchase_order_id') as $pid) {
                $kunci[(int) $pid] = true;
            }
        }

        return array_map('intval', array_keys($kunci));
    }

    public static function terkunci(int $poId): bool
    {
        return in_array($poId, self::terkunciIds([$poId]), true);
    }

    /** Status satu baris: [teks, kelas warna]. */
    public static function statusBaris(int $pesanTotal, int $terimaPesanan, int $tutup, int $terimaSemua): array
    {
        if ($terimaPesanan > $pesanTotal) {
            return ['Lebih - butuh keputusan', 'bg-red-500'];
        }
        $sisa = max($pesanTotal - $terimaPesanan - $tutup, 0);
        if ($sisa === 0 && $tutup > 0) {
            return ['Selesai (kurang ditutup)', 'bg-blue-500'];
        }
        if ($sisa === 0) {
            return ['Selesai', 'bg-green-500'];
        }
        if ($terimaSemua > 0) {
            return ['Sebagian', 'bg-yellow-500'];
        }

        return ['Belum diterima', 'bg-gray-400'];
    }

    /** Hitung semua baris PO. $denganRincian = ikut memuat daftar tautan, keputusan, dan kandidat penerimaan. */
    private function hitung(PurchaseOrder $po, bool $denganRincian): array
    {
        $po->loadMissing('items.product');
        $siap = self::siap();
        $adaKel = self::siapKelebihan();
        $baris = [];

        foreach ($po->items as $item) {
            $label = trim((string) ($item->product->label ?? ''));
            $pesan = (int) $item->qty;

            $tautan = collect();
            $terimaPb = 0;
            if ($siap) {
                $q = PenerimaanBarang::where('purchase_order_item_id', $item->id);
                $terimaPb = (int) (clone $q)->where('batal', false)->sum('jumlah');
                if ($denganRincian) {
                    $tautan = $q->orderBy('tanggal')->orderBy('id')->get();
                }
            }
            $terimaGr = (int) GoodsReceiptItem::whereHas('receipt', fn ($x) => $x->where('purchase_order_id', $po->id))
                ->where('product_id', $item->product_id)->sum('qty_ok');
            $terima = $terimaPb + $terimaGr;

            $keputusan = $adaKel ? PoKelebihan::where('purchase_order_item_id', $item->id)->orderBy('id')->get() : collect();
            $tambahan = (int) $keputusan->where('jenis', 'ditagih')->sum('qty');
            $extra = (int) $keputusan->where('jenis', 'extra')->sum('qty');
            $retur = (int) $keputusan->where('jenis', 'retur')->sum('qty');

            $tutup = $siap ? (int) $item->qty_tutup : 0;
            $pesanTotal = $pesan + $tambahan;
            $terimaPesanan = max($terima - $extra - $retur, 0);
            $sisa = max($pesanTotal - $terimaPesanan - $tutup, 0);
            $lebih = max($terimaPesanan - $pesanTotal, 0);
            [$teks, $kelas] = self::statusBaris($pesanTotal, $terimaPesanan, $tutup, $terima);

            $baris[] = [
                'item' => $item, 'label' => $label,
                'pesan' => $pesan, 'tambahan' => $tambahan, 'extra' => $extra, 'retur' => $retur, 'pesan_total' => $pesanTotal,
                'terima' => $terima, 'terima_gr' => $terimaGr, 'terima_pb' => $terimaPb,
                'tutup' => $tutup, 'sisa' => $sisa, 'lebih' => $lebih,
                'status' => $teks, 'kelas' => $kelas,
                'keputusan' => $keputusan,
                'nilai_tambahan' => (float) $keputusan->where('jenis', 'ditagih')->sum(fn ($k) => $k->qty * (float) $k->harga),
                'tautan' => $tautan,
                'kandidat' => ($denganRincian && $siap && $label !== '') ? $this->kandidat($label) : collect(),
            ];
        }

        return $baris;
    }

    /** Status PO dari kumpulan baris. */
    private function statusDari(array $baris): array
    {
        if (! $baris) {
            return ['Belum diterima', 'bg-gray-400'];
        }
        $b = collect($baris);
        if ($b->contains(fn ($x) => $x['lebih'] > 0)) {
            return ['Lebih - butuh keputusan', 'bg-red-500'];
        }
        $menungguTagihan = $b->contains(fn ($x) => $x['keputusan']->contains(fn ($k) => $k->menungguTagihan()));
        if ($b->every(fn ($x) => $x['sisa'] === 0)) {
            return $menungguTagihan ? ['Selesai - menunggu tagihan', 'bg-purple-500'] : ['Selesai', 'bg-green-500'];
        }

        return $b->sum('terima') > 0 ? ['Sebagian', 'bg-yellow-500'] : ['Belum diterima', 'bg-gray-400'];
    }

    /** Rincian lengkap satu PO. */
    public function untuk(PurchaseOrder $po): array
    {
        $baris = $this->hitung($po, true);

        return [
            'baris'          => $baris,
            'status'         => $this->statusDari($baris),
            'siap'           => self::siap(),
            'siapKelebihan'  => self::siapKelebihan(),
            'nilaiTambahan'  => (float) collect($baris)->sum('nilai_tambahan'),
            'menungguTagihan' => (int) collect($baris)->sum(fn ($x) => $x['keputusan']->filter(fn ($k) => $k->menungguTagihan())->count()),
        ];
    }

    /** Status ringkas PO untuk daftar PO. */
    public function statusPo(PurchaseOrder $po): array
    {
        return $this->statusDari($this->hitung($po, false));
    }

    /** Penerimaan yang belum ditautkan dan labelnya sama dengan produk pada PO. */
    private function kandidat(string $label)
    {
        return PenerimaanBarang::whereNull('purchase_order_item_id')
            ->whereRaw('UPPER(TRIM(label)) = ?', [mb_strtoupper($label)])
            ->where('batal', false)
            ->orderByDesc('tanggal')->orderByDesc('id')->limit(60)->get();
    }
}
