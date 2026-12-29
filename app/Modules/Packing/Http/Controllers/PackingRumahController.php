<?php

namespace App\Modules\Packing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Order\Support\AlurRumah;
use App\Modules\Order\Support\SumberAlur;
use App\Modules\Packing\Models\PackingRumah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Packing untuk DLC, EBT, INV, BSS, Logistik Aktif dan Logistik Pasif.
 * Baris Packing dibuat otomatis saat QC "Lolos"; Packing "Selesai" meneruskan ke Ekspedisi.
 */
class PackingRumahController extends Controller
{
    public function index(Request $request, string $sumber)
    {
        $sumber = SumberAlur::pastikan($sumber);

        $query = PackingRumah::where('sumber', $sumber)->orderByDesc('created_at');

        if ($request->filled('search')) {
            $cari = $request->search;
            $query->where(function ($q) use ($cari) {
                $q->where('no_pl', 'like', "%{$cari}%")
                  ->orWhere('nama_unit', 'like', "%{$cari}%");
            });
        }

        if ($request->filled('status_packing')) {
            $query->where('status_packing', $request->status_packing);
        }

        if ($request->filled('kategori')) {
            $query->where('kategori_order', $request->kategori);
        }

        $data = $query->paginate(20)->appends($request->query());

        return view('packing::packing.rumah', [
            'data'   => $data,
            'sumber' => $sumber,
            'judul'  => 'Packing - ' . SumberAlur::label($sumber),
        ]);
    }

    public function update(Request $request, $id)
    {
        $packing = PackingRumah::findOrFail($id);

        if (strtolower($packing->status_packing ?? '') === 'selesai') {
            return back()->with('error', 'Data packing sudah selesai dan tidak dapat diedit lagi.');
        }

        $validated = $request->validate([
            'tgl_packing'        => 'nullable|date',
            'status_packing'     => 'required|in:Pending,Proses,Selesai',
            'nama_packer'        => 'nullable|string|max:100',
            'berat_aktual'       => 'nullable|numeric|min:0',
            'koli'               => 'nullable|string|max:50',
            'keterangan_packing' => 'nullable|string|max:255',
        ]);

        // Selesai wajib lengkap, supaya Ekspedisi menerima berat dan koli yang benar
        if ($validated['status_packing'] === 'Selesai') {
            $request->validate([
                'tgl_packing'  => 'required|date',
                'nama_packer'  => 'required|string',
                'berat_aktual' => 'required|numeric|gt:0',
                'koli'         => 'required|string',
            ]);
        }

        $data = [
            'tgl_packing'        => $validated['tgl_packing'] ?? null,
            'status_packing'     => $validated['status_packing'],
            'nama_packer'        => $validated['nama_packer'] ?? null,
            'pic_packing'        => $validated['nama_packer'] ?? $packing->pic_packing,
            'berat_aktual'       => $validated['berat_aktual'] ?? null,
            'koli'               => $validated['koli'] ?? null,
            'keterangan_packing' => $validated['keterangan_packing'] ?? null,
            'keterangan'         => $validated['keterangan_packing'] ?? $packing->keterangan,
            'packing_by'         => Auth::id(),
            'packing_at'         => now(),
        ];

        // Kode packing dibuat sekali, saat Selesai
        if ($validated['status_packing'] === 'Selesai' && empty($packing->kode_packing)) {
            $data['kode_packing'] = 'PK-R-' . now()->format('YmdHis') . '-' . $packing->id;
        }

        // Berat dari Rekap Aktual / biMBA Shop bila belum tersimpan
        if (empty($packing->berat) && ($berat = $packing->berat_bimbashop)) {
            $data['berat'] = $berat;
        }

        $packing->update($data);
        $packing->refresh();

        if ($validated['status_packing'] === 'Selesai') {
            AlurRumah::buatDistribusi($packing, Auth::id());
        }

        return back()->with('success', 'Data Packing ' . SumberAlur::label($packing->sumber) . ' berhasil disimpan.');
    }
}
