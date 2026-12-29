<?php

namespace App\Modules\Master\Services;

use App\Modules\Master\Models\Item;
use App\Modules\Master\Models\Product;
use Illuminate\Support\Facades\DB;

/** Mencerminkan Item ke baris Rekap (products). Harga TIDAK disentuh: harga hanya lewat Penyesuaian Harga. */
class ItemSync
{
    private const KOLOM = ['jenis', 'kategori', 'kategori_id', 'sub_kategori', 'label', 'sku', 'name', 'satuan',
        'berat_satuan', 'berat_paket', 'isi', 'status', 'tanggal_rilis', 'hal', 'lembar', 'kertas'];

    public static function keRekap(Item $item): void
    {
        $produk = $item->product_id ? Product::find($item->product_id) : null;
        if (! $produk && filled($item->label)) {
            // pakai baris Rekap lama dengan label sama (mis. item dibuat ulang setelah dihapus)
            $produk = Product::where('label', $item->label)->first();
        }
        $produk ??= new Product();

        foreach (self::KOLOM as $k) {
            $produk->{$k} = $item->{$k};
        }
        if (Item::ukuranAktif()) {
            $produk->ukuran = $item->ukuran;
        }
        // data biMBA: Isi pada produk/Rekap (dasar harga paket & publish) = Isi Jual; Satuan Jual ikut
        $produk->isi = $item->isi_jual ?: $item->isi;
        $produk->satuan_jual = $item->satuan_jual;
        $produk->isi_supplier = $item->isi;
        $produk->item_dihapus_pada = null;
        $produk->save();

        if ((int) $item->product_id !== (int) $produk->id) {
            DB::table('items')->where('id', $item->id)->update(['product_id' => $produk->id]);
            $item->product_id = $produk->id;
        }
    }

    /** Item dihapus: produk hilang dari Rekap, tetapi baris & riwayatnya (order, penyesuaian harga) tetap aman. */
    public static function sembunyikanDariRekap(Item $item): void
    {
        if ($item->product_id) {
            DB::table('products')->where('id', $item->product_id)->update(['item_dihapus_pada' => now()]);
        }
    }
}
