<?php

namespace App\Modules\Picking\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Order\Support\AlurRumah;
use App\Modules\Order\Support\SumberAlur;
use App\Modules\Picking\Http\Controllers\Concerns\MenungguPrintRA;
use App\Modules\Picking\Http\Controllers\Concerns\MenungguBarang;
use App\Modules\Picking\Services\KetersediaanBarangService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Persiapan untuk jalur yang datanya dibaca langsung dari Rekap Aktual (RA):
 * Logistik Aktif, Logistik Pasif, dan rumah DLC / EBT / INV / BSS.
 *
 * Data tampil begitu masuk Rekap Aktual, tetapi TERKUNCI sampai RA-nya di-print (printed_at terisi).
 * Alur tampilan & aksi sama dengan Persiapan Jakarta Aktif: Cek (waktu terima) -> Status -> PIC.
 * Saat status "Sudah", baris otomatis masuk QC Outgoing (qc_outgoing_rumah).
 */
class PickingLogistikController extends Controller
{
    use MenungguPrintRA, MenungguBarang;

    /** Kode `jenis` di alamat -> kode sumber alur (SumberAlur). */
    private const KE_SUMBER = [
        'aktif' => 'logistik-aktif',
        'pasif' => 'logistik-pasif',
        'dlc'   => 'dlc',
        'ebt'   => 'ebt',
        'inv'   => 'inv',
        'bss'   => 'bss',
    ];

    /** Tab rumah Jakarta Pasif (sama dengan halaman Persiapan JKTP). */
    public const TAB_RUMAH = [
        'JKTP' => ['label' => 'Jakarta Pasif', 'aktif' => 'bg-blue-600 text-white border-blue-600'],
        'DLC'  => ['label' => 'DLC',           'aktif' => 'bg-amber-500 text-white border-amber-500'],
        'EBT'  => ['label' => 'EBT',           'aktif' => 'bg-emerald-600 text-white border-emerald-600'],
        'INV'  => ['label' => 'INV',           'aktif' => 'bg-violet-600 text-white border-violet-600'],
        'BSS'  => ['label' => 'BSS',           'aktif' => 'bg-rose-600 text-white border-rose-600'],
    ];

    private function sumberDari(string $jenis): string
    {
        abort_unless(isset(self::KE_SUMBER[$jenis]), 404, 'Jalur Persiapan tidak dikenal.');

        return self::KE_SUMBER[$jenis];
    }

    private function cfg(string $jenis): array
    {
        $sumber = $this->sumberDari($jenis);
        $rumah  = in_array($sumber, SumberAlur::rumah(), true);
        $kode   = SumberAlur::singkat($sumber);

        if ($rumah) {
            return [
                'sumber' => $sumber,
                'model'  => SumberAlur::model($sumber),
                'rumah'  => true,
                'judul'  => 'Picking List - Jakarta Pasif - ' . $kode,
                'sub'    => "Daftar Persiapan {$kode} (terkunci sampai RA Pasif {$kode} di-print)",
                'rute'   => 'picking.rumah.' . $jenis,
                'kosong' => "Belum ada Persiapan {$kode}. Data masuk setelah order diproses ke Rekap Aktual Pasif {$kode}.",
            ];
        }

        $nama = SumberAlur::label($sumber);

        return [
            'sumber' => $sumber,
            'model'  => SumberAlur::model($sumber),
            'rumah'  => false,
            'judul'  => 'Picking List - ' . $nama,
            'sub'    => "Daftar Persiapan {$nama} (terkunci sampai RA {$nama} di-print)",
            'rute'   => 'picking.logistik.' . $jenis,
            'kosong' => 'Belum ada Persiapan Logistik. Data masuk setelah order diproses ke Rekap Aktual.',
        ];
    }

    public function aktif(Request $request)
    {
        return $this->daftar($request, 'aktif');
    }

    public function pasif(Request $request)
    {
        return $this->daftar($request, 'pasif');
    }

    /** Persiapan rumah DLC/EBT/INV/BSS (dipanggil dari halaman Persiapan Jakarta Pasif). */
    public function rumah(Request $request, string $jenis)
    {
        return $this->daftar($request, strtolower($jenis));
    }

    private function daftar(Request $request, string $jenis)
    {
        $cfg   = $this->cfg($jenis);
        $model = $cfg['model'];

        // Semua RA tampil; yang belum di-print terkunci (ra_terkunci)
        $query = $model::query();

        if ($cfg['rumah']) {
            // tabel ini milik satu rumah; baris tanpa jenis (data lama) tetap dianggap miliknya
            $kode = strtoupper($jenis);
            $query->where(fn ($q) => $q->where('jenis', $kode)->orWhereNull('jenis'));
        }

        if ($request->filled('kategori')) {
            $query->where('kategori_order', $request->kategori);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('no_pl', 'like', "%{$search}%")
                  ->orWhere('nama_unit', 'like', "%{$search}%")
                  ->orWhere('nama_barang', 'like', "%{$search}%");
            });
        }

        if ($request->filled('nama_unit')) {
            $query->where('nama_unit', 'like', '%' . $request->nama_unit . '%');
        }

        if ($request->filled('start_date')) {
            $query->whereDate('tgl_turun_pl', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('tgl_turun_pl', '<=', $request->end_date);
        }

        $data = $query->orderByDesc('printed_at')
                      ->orderByDesc('id')
                      ->paginate(20)
                      ->appends($request->query());

        // Samakan nama field dengan Persiapan Jakarta Aktif agar view bisa dipakai bersama
        $ketersediaan = app(KetersediaanBarangService::class);

        $data->setCollection($data->getCollection()->map(function ($r) use ($ketersediaan) {
            return (object) [
                'id'                       => $r->id,
                'no_pl'                    => $r->no_pl,
                'nama_unit'                => $r->nama_unit,
                'billing_last_name'        => $r->billing_last_name,
                'billing_company'          => $r->billing_company,
                'pesanan'                  => $r->nama_barang ?: $r->kategori_order,
                'payment_date'             => $r->tgl_bayar,
                'waktu_estimasi_persiapan' => $r->tgl_estimasi,
                'ekspedisi'                => $r->pengiriman,
                'service_pengiriman'       => $r->service_pengiriman,
                'tgl_terima'               => $r->tgl_terima,
                'status_persiapan'         => $r->status_persiapan,
                'tgl_picking'              => $r->tgl_picking,
                'pic'                      => $r->pic,
                'nama_stokis'              => $r->nama_stokis,
                'penyebut'                 => $r->penyebut,
                'pengambil'                => $r->pengambil,
                'ket'                      => $r->ket,
                'ra_terkunci'              => $this->raBelumPrint($r),
                'barang_belum_datang'      => $ketersediaan->belumDatang($r),
            ];
        }));

        $tampilan = [
            'data'            => $data,
            'judul'           => $cfg['judul'],
            'sub'             => $cfg['sub'],
            'routeIndex'      => $cfg['rumah'] ? 'picking.jakarta.pasif' : $cfg['rute'],
            'routeChecklist'  => $cfg['rute'] . '.checklist',
            'routePic'        => $cfg['rute'] . '.pic',
            'routeStatus'     => $cfg['rute'] . '.status',
            'relItems'        => null,
            'extraCols'       => true,
            'showEdit'        => false,
            'emptyText'       => $cfg['kosong'],
        ];

        if ($cfg['rumah']) {
            $tampilan['jenisAktif'] = strtoupper($jenis);
            $tampilan['jenisTabs']  = self::TAB_RUMAH;

            // Picking lama (sebelum rumah ini punya tabel sendiri) masih tersimpan di picking_pasif
            $kode = strtoupper($jenis);
            $tampilan['linkLama'] = \App\Modules\Picking\Models\PickingPasif::whereHas(
                'realisasiPasif', fn ($r) => $r->where('jenis', $kode)
            )->exists()
                ? route('picking.jakarta.pasif', ['jenis' => $kode, 'lama' => 1])
                : null;
        }

        return view('picking::picking.persiapan', $tampilan);
    }

    // ==================== UPDATE ====================

    private function cari(Request $request, string $jenis)
    {
        $model = $this->cfg($jenis)['model'];

        return $model::findOrFail($request->id);
    }

    public function updateChecklist(Request $request, string $jenis)
    {
        try {
            $row     = $this->cari($request, $jenis);

            if ($this->raBelumPrint($row)) {
                return $this->responTerkunci();
            }

            $checked = $request->boolean('checked');

            if ($checked && ($belum = $this->barangBelumDatang($row))) {
                return $this->responBarangBelumDatang($belum);
            }

            if ($checked) {
                $row->tgl_terima  = now();
                $row->tgl_picking = now()->toDateString();
            } else {
                $row->tgl_terima        = null;
                $row->tgl_picking       = null;
                $row->status_persiapan  = 'Belum';
            }

            $row->save();

            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            Log::error($e);

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updatePic(Request $request, string $jenis)
    {
        $request->validate([
            'id'  => 'required|integer',
            'pic' => 'nullable|in:Asep,Arif,Rama,Riky',
        ]);

        $row = $this->cari($request, $jenis);

        if ($this->raBelumPrint($row)) {
            return $this->responTerkunci();
        }

        if ($belum = $this->barangBelumDatang($row)) {
            return $this->responBarangBelumDatang($belum);
        }

        $row->pic = $request->pic;
        $row->save();

        return response()->json(['success' => true]);
    }

    public function updateStatus(Request $request, string $jenis)
    {
        $request->validate([
            'id'               => 'required|integer',
            'status_persiapan' => 'required|in:Belum,Sudah',
        ]);

        $row = $this->cari($request, $jenis);

        if ($this->raBelumPrint($row)) {
            return $this->responTerkunci();
        }

        if ($request->status_persiapan === 'Sudah' && ($belum = $this->barangBelumDatang($row))) {
            return $this->responBarangBelumDatang($belum);
        }

        $row->status_persiapan = $request->status_persiapan;

        if (! $row->tgl_picking) {
            $row->tgl_picking = now()->toDateString();
        }

        $row->save();

        // Persiapan selesai -> otomatis masuk QC Outgoing
        if ($request->status_persiapan === 'Sudah') {
            AlurRumah::buatQc($this->sumberDari($jenis), $row, Auth::id());
        }

        return response()->json(['success' => true]);
    }
}
