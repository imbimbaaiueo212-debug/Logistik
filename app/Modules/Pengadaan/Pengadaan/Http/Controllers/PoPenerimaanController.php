<?php

namespace App\Modules\Pengadaan\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pengadaan\Models\PenerimaanBarang;
use App\Modules\Pengadaan\Models\PurchaseOrder;
use App\Modules\Pengadaan\Models\PurchaseOrderItem;
use App\Modules\Pengadaan\Services\PoSelisih;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Menautkan penerimaan barang ke baris Purchase Order, serta menutup kurang kiriman. */
class PoPenerimaanController extends Controller
{
    private function izin(): void
    {
        abort_unless(Auth::check() && Auth::user()->hasModule('suplier'), 403);
        abort_unless(PoSelisih::siap(), 500, 'Kolom tautan PO belum ada. Jalankan: php artisan migrate');
    }

    private function labelItem(PurchaseOrderItem $item): string
    {
        $item->loadMissing('product');

        return mb_strtoupper(trim((string) ($item->product->label ?? '')));
    }

    /** Simpan nomor Quot. (angka dari keterangan penerimaan, mis. 879) pada PO. */
    public function simpanNoQuot(Request $request, int $id)
    {
        $this->izin();
        $data = $request->validate(['no_quot' => ['nullable', 'string', 'max:30']]);
        $po = PurchaseOrder::findOrFail($id);
        $po->no_quot = trim((string) ($data['no_quot'] ?? '')) ?: null;
        $po->save();

        return back()->with('success', 'Nomor Quot. disimpan.');
    }

    /** Tautkan penerimaan yang dicentang ke satu baris PO (label harus sama dengan produk). */
    public function tautkan(Request $request, int $id)
    {
        $this->izin();
        $data = $request->validate([
            'item_id' => ['required', 'integer'],
            'ids'     => ['required', 'array', 'min:1'],
            'ids.*'   => ['integer'],
        ], ['ids.required' => 'Centang penerimaan yang mau ditautkan.']);

        $item = PurchaseOrderItem::where('purchase_order_id', $id)->findOrFail($data['item_id']);
        $label = $this->labelItem($item);

        $n = PenerimaanBarang::whereIn('id', $data['ids'])
            ->whereNull('purchase_order_item_id')
            ->whereRaw('UPPER(TRIM(label)) = ?', [$label])
            ->update(['purchase_order_item_id' => $item->id]);

        return back()->with('success', $n . ' penerimaan ditautkan.');
    }

    /** Tautkan otomatis: penerimaan yang keterangannya memuat "Quot. {No Quot PO}" dan labelnya cocok dengan barang di PO. */
    public function tautkanOtomatis(int $id)
    {
        $this->izin();
        $po = PurchaseOrder::with('items.product')->findOrFail($id);
        $angka = ltrim(preg_replace('/\D/', '', (string) $po->no_quot), '0');
        if ($angka === '') {
            return back()->with('error', 'Isi Nomor Quot. PO dulu (angkanya, mis. 879).');
        }

        $n = 0;
        DB::transaction(function () use ($po, $angka, &$n) {
            foreach ($po->items as $item) {
                $label = $this->labelItem($item);
                if ($label === '') {
                    continue;
                }
                $rows = PenerimaanBarang::whereNull('purchase_order_item_id')
                    ->whereRaw('UPPER(TRIM(label)) = ?', [$label])
                    ->where('keterangan', 'like', '%Quot%')
                    ->get(['id', 'keterangan']);
                $cocok = $rows->filter(function ($r) use ($angka) {
                    return preg_match('/Quot\.?\s*0*(\d+)/i', (string) $r->keterangan, $m) && ltrim($m[1], '0') === $angka;
                })->pluck('id')->all();
                if ($cocok) {
                    $n += PenerimaanBarang::whereIn('id', $cocok)->update(['purchase_order_item_id' => $item->id]);
                }
            }
        });

        return back()->with($n > 0 ? 'success' : 'error', $n > 0 ? $n . ' penerimaan ditautkan otomatis dari nomor Quot. ' . $po->no_quot . '.' : 'Tidak ada penerimaan yang cocok dengan Quot. ' . $po->no_quot . ' dan barang di PO ini.');
    }

    /** Lepas tautan satu penerimaan dari PO. */
    public function lepas(int $id, int $penerimaan)
    {
        $this->izin();
        $itemIds = PurchaseOrderItem::where('purchase_order_id', $id)->pluck('id');
        $n = PenerimaanBarang::where('id', $penerimaan)->whereIn('purchase_order_item_id', $itemIds)->update(['purchase_order_item_id' => null]);

        return back()->with('success', $n ? 'Tautan dilepas.' : 'Penerimaan tidak ditemukan pada PO ini.');
    }

    /** Tutup kurang: sisa yang belum datang dibatalkan (supplier tidak akan mengirim lagi). */
    public function tutup(Request $request, int $item)
    {
        $this->izin();
        $data = $request->validate(['alasan' => ['required', 'string', 'max:250']], ['alasan.required' => 'Alasan menutup wajib diisi.']);
        $baris = PurchaseOrderItem::with('purchaseOrder')->findOrFail($item);
        $r = app(PoSelisih::class)->untuk($baris->purchaseOrder);
        $x = collect($r['baris'])->first(fn ($b) => $b['item']->id === $baris->id);
        if (! $x || $x['sisa'] <= 0) {
            return back()->with('error', 'Tidak ada sisa yang bisa ditutup.');
        }

        $baris->qty_tutup = (int) $baris->qty_tutup + $x['sisa'];
        $baris->alasan_tutup = $data['alasan'];
        $baris->ditutup_oleh = Auth::id();
        $baris->ditutup_at = now();
        $baris->save();

        return back()->with('success', 'Sisa ' . number_format($x['sisa'], 0, ',', '.') . ' ditutup. Alasan tersimpan.');
    }

    /** Buka kembali baris yang ditutup kurang. */
    public function buka(int $item)
    {
        $this->izin();
        $baris = PurchaseOrderItem::findOrFail($item);
        $baris->qty_tutup = 0;
        $baris->alasan_tutup = null;
        $baris->ditutup_oleh = null;
        $baris->ditutup_at = null;
        $baris->save();

        return back()->with('success', 'Baris dibuka kembali.');
    }
}
