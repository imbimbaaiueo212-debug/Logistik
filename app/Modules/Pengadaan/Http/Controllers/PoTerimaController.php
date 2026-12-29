<?php

namespace App\Modules\Pengadaan\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pengadaan\Models\PenerimaanBarang;
use App\Modules\Pengadaan\Models\PoPengajuanLebih;
use App\Modules\Pengadaan\Models\PurchaseOrder;
use App\Modules\Pengadaan\Services\PoSelisih;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Penerimaan dari PO: pilih No PO, semua barang PO muncul, centang yang sesuai, isi No Faktur / surat jalan supplier.
 *  - Kurang  : yang datang masuk, sisanya menunggu; kiriman susulan (faktur & surat jalan baru) dicatat dari PO yang sama.
 *  - Lebih   : bagian lebih TIDAK masuk PO; dicatat sebagai pengajuan ke supplier. Setelah disetujui, dibuat penerimaan tanpa PO.
 */
class PoTerimaController extends Controller
{
    private function izin(): void
    {
        abort_unless(Auth::check() && (Auth::user()->hasModule('suplier') || Auth::user()->hasModule('pembelian')), 403);
        abort_unless(PoSelisih::siapTerima(), 500, 'Tabel/kolom penerimaan dari PO belum ada. Jalankan: php artisan migrate');
    }

    private function namaSupplier(PurchaseOrder $po): ?string
    {
        $s = $po->supplier;

        return $s->nama_supplier ?? $s->name ?? null;
    }

    /** Tebak sumber (MBA / Majalah) dari supplier PO. */
    private function sumberDari(PurchaseOrder $po): string
    {
        $s = $po->supplier;
        $teks = mb_strtolower(trim(($s->kode_supplier ?? '') . ' ' . ($s->nama_supplier ?? $s->name ?? '')));

        return str_contains($teks, 'bej') ? 'majalah' : 'mba';
    }

    /** Halaman: pilih No PO lalu centang barang yang diterima. */
    public function form(Request $request)
    {
        $this->izin();

        $selisih = app(PoSelisih::class);
        $daftar = PurchaseOrder::with('supplier')->latest('id')->limit(300)->get()->map(function ($po) use ($selisih) {
            [$teks] = $selisih->statusPo($po);
            $po->status_teks = $teks;
            $po->selesai = $teks === 'Selesai';

            return $po;
        });

        $po = null;
        $rinci = null;
        if ($request->filled('po')) {
            $po = PurchaseOrder::with(['supplier', 'items.product'])->find((int) $request->get('po'));
            if ($po) {
                $rinci = $selisih->untuk($po);
            }
        }

        return view('pengadaan::penerimaan.dari_po', [
            'daftar'     => $daftar,
            'po'         => $po,
            'rinci'      => $rinci,
            'sumberAwal' => $po ? $this->sumberDari($po) : 'mba',
        ]);
    }

    /** Simpan penerimaan dari PO. */
    public function simpan(Request $request)
    {
        $this->izin();

        $data = $request->validate([
            'po_id'          => ['required', 'integer', 'exists:purchase_orders,id'],
            'tanggal'        => ['required', 'date'],
            'no_faktur'      => ['required', 'string', 'max:60'],
            'no_surat_jalan' => ['nullable', 'string', 'max:80'],
            'sumber'         => ['required', 'in:mba,majalah'],
            'keterangan'     => ['nullable', 'string', 'max:200'],
            'items'          => ['required', 'array'],
            'items.*.pilih'  => ['nullable'],
            'items.*.jumlah' => ['nullable', 'integer', 'min:0'],
        ], [
            'no_faktur.required' => 'Isi No. Faktur / nomor dari supplier.',
            'tanggal.required'   => 'Isi tanggal terima.',
            'items.required'     => 'Centang minimal satu barang.',
        ]);

        $po = PurchaseOrder::with(['supplier', 'items.product'])->findOrFail($data['po_id']);
        $rinci = app(PoSelisih::class)->untuk($po);
        $baris = collect($rinci['baris'])->keyBy(fn ($b) => $b['item']->id);

        $noFaktur = trim($data['no_faktur']);
        $noSj = trim((string) ($data['no_surat_jalan'] ?? '')) ?: null;
        $ket = trim((string) ($data['keterangan'] ?? ''));
        $pilihan = [];
        foreach ($data['items'] as $itemId => $x) {
            if (empty($x['pilih']) || ! isset($baris[(int) $itemId])) {
                continue;
            }
            $jml = (int) ($x['jumlah'] ?? 0);
            if ($jml > 0) {
                $pilihan[(int) $itemId] = $jml;
            }
        }
        if (! $pilihan) {
            return back()->withInput()->with('error', 'Centang minimal satu barang dan isi jumlah yang diterima.');
        }

        // Pemeriksaan sebelum menyimpan apa pun
        foreach ($pilihan as $itemId => $jml) {
            $b = $baris[$itemId];
            $nama = $b['item']->product->name ?? ('barang #' . $itemId);
            if ($b['label'] === '') {
                return back()->withInput()->with('error', $nama . ': produk belum punya Label di Master Produk, penerimaan tidak bisa dicatat.');
            }
            $dobel = PenerimaanBarang::where('purchase_order_item_id', $itemId)->where('no_faktur', $noFaktur)->exists();
            if ($dobel) {
                return back()->withInput()->with('error', $nama . ': No. Faktur ' . $noFaktur . ' sudah dicatat untuk barang ini. Untuk kiriman susulan, pakai nomor faktur yang baru.');
            }
        }

        $masuk = 0;
        $diajukan = 0;
        $namaSup = $this->namaSupplier($po);

        DB::transaction(function () use ($pilihan, $baris, $data, $noFaktur, $noSj, $ket, $namaSup, &$masuk, &$diajukan) {
            foreach ($pilihan as $itemId => $jml) {
                $b = $baris[$itemId];
                $item = $b['item'];
                $sisa = (int) $b['sisa'];
                $kePo = min($jml, $sisa);
                $lebih = $jml - $kePo;

                if ($kePo > 0) {
                    $pb = new PenerimaanBarang();
                    $pb->forceFill([
                        'sumber'                 => $data['sumber'],
                        'no_faktur'              => $noFaktur,
                        'no_surat_jalan'         => $noSj,
                        'tanggal'                => $data['tanggal'],
                        'supplier'               => $namaSup,
                        'label'                  => $b['label'],
                        'nama_barang'            => $item->product->name ?? null,
                        'jumlah'                 => $kePo,
                        'keterangan'             => $ket !== '' ? $ket : null,
                        'batal'                  => false,
                        'kunci'                  => md5('po#' . $item->id . '#' . microtime(true) . '#' . random_int(1000, 9999)),
                        'created_by'             => Auth::id(),
                        'purchase_order_item_id' => $item->id,
                    ])->save();
                    $masuk++;
                }

                if ($lebih > 0) {
                    PoPengajuanLebih::create([
                        'purchase_order_item_id' => $item->id,
                        'qty'            => $lebih,
                        'tanggal'        => $data['tanggal'],
                        'no_faktur'      => $noFaktur,
                        'no_surat_jalan' => $noSj,
                        'sumber'         => $data['sumber'],
                        'status'         => 'diajukan',
                        'catatan'        => $ket !== '' ? $ket : null,
                        'diajukan_oleh'  => Auth::id(),
                    ]);
                    $diajukan++;
                }
            }
        });

        $pesan = $masuk . ' barang tercatat di penerimaan (faktur ' . $noFaktur . ').';
        if ($diajukan > 0) {
            $pesan .= ' ' . $diajukan . ' barang melebihi pesanan: kelebihannya TIDAK masuk PO, dicatat sebagai pengajuan ke supplier (lihat di Detail PO).';
        }

        return redirect()->route('po.show', $po->id)->with('success', $pesan);
    }

    // ---------------- Pengajuan kelebihan ----------------

    private function pengajuan(int $id): PoPengajuanLebih
    {
        return PoPengajuanLebih::with('item.purchaseOrder.supplier', 'item.product')->findOrFail($id);
    }

    private function keBalik(PoPengajuanLebih $p)
    {
        return redirect()->route('po.show', $p->item->purchase_order_id);
    }

    /** Supplier menyetujui kelebihan (akan dibuat penerimaan tanpa PO). */
    public function setuju(Request $request, int $id)
    {
        $this->izin();
        $p = $this->pengajuan($id);
        if ($p->status !== 'diajukan') {
            return $this->keBalik($p)->with('error', 'Pengajuan ini sudah diproses.');
        }
        $p->update([
            'status'          => 'disetujui',
            'diputuskan_oleh' => Auth::id(),
            'catatan'         => trim((string) $request->get('catatan', '')) ?: $p->catatan,
        ]);

        return $this->keBalik($p)->with('success', 'Kelebihan disetujui supplier. Sekarang bisa dibuat penerimaan tanpa PO.');
    }

    /** Supplier menolak kelebihan (barang dikembalikan). */
    public function tolak(Request $request, int $id)
    {
        $this->izin();
        $p = $this->pengajuan($id);
        if ($p->status !== 'diajukan') {
            return $this->keBalik($p)->with('error', 'Pengajuan ini sudah diproses.');
        }
        $p->update([
            'status'          => 'ditolak',
            'diputuskan_oleh' => Auth::id(),
            'catatan'         => trim((string) $request->get('catatan', '')) ?: $p->catatan,
        ]);

        return $this->keBalik($p)->with('success', 'Kelebihan ditolak supplier; barang dikembalikan, tidak masuk penerimaan.');
    }

    /** Buat penerimaan baru TANPA PO dari kelebihan yang sudah disetujui. */
    public function buat(int $id)
    {
        $this->izin();
        $p = $this->pengajuan($id);
        if ($p->status !== 'disetujui') {
            return $this->keBalik($p)->with('error', 'Penerimaan tanpa PO hanya bisa dibuat setelah kelebihan disetujui supplier.');
        }

        $item = $p->item;
        $po = $item->purchaseOrder;
        $label = trim((string) ($item->product->label ?? ''));
        if ($label === '') {
            return $this->keBalik($p)->with('error', 'Produk belum punya Label di Master Produk.');
        }

        DB::transaction(function () use ($p, $item, $po, $label) {
            $pb = new PenerimaanBarang();
            $pb->forceFill([
                'sumber'         => $p->sumber ?: 'mba',
                'no_faktur'      => $p->no_faktur,
                'no_surat_jalan' => $p->no_surat_jalan,
                'tanggal'        => $p->tanggal->format('Y-m-d'),
                'supplier'       => $this->namaSupplier($po),
                'label'          => $label,
                'nama_barang'    => $item->product->name ?? null,
                'jumlah'         => $p->qty,
                'keterangan'     => 'Kelebihan kiriman PO #' . $po->id . ' (disetujui supplier)' . ($p->catatan ? ' - ' . $p->catatan : ''),
                'batal'          => false,
                'kunci'          => md5('lebih#' . $p->id . '#' . microtime(true) . '#' . random_int(1000, 9999)),
                'created_by'     => Auth::id(),
            ])->save();

            $p->update(['status' => 'selesai', 'penerimaan_barang_id' => $pb->id]);
        });

        return $this->keBalik($p)->with('success', 'Penerimaan tanpa PO dibuat dari kelebihan ' . number_format($p->qty, 0, ',', '.') . ' ' . $label . '.');
    }

    /** Hapus pengajuan yang belum jadi penerimaan (salah catat atau sudah ditolak). */
    public function hapus(int $id)
    {
        $this->izin();
        $p = $this->pengajuan($id);
        if ($p->status === 'selesai' || $p->status === 'disetujui') {
            return $this->keBalik($p)->with('error', 'Pengajuan yang sudah disetujui atau sudah jadi penerimaan tidak bisa dihapus.');
        }
        $kembali = $this->keBalik($p);
        $p->delete();

        return $kembali->with('success', 'Pengajuan dihapus.');
    }
}
