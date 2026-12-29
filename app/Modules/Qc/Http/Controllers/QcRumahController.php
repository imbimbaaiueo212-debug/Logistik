<?php

namespace App\Modules\Qc\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Order\Support\AlurRumah;
use App\Modules\Order\Support\SumberAlur;
use App\Modules\Qc\Models\QcOutgoingRumah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * QC Outgoing untuk DLC, EBT, INV, BSS, Logistik Aktif dan Logistik Pasif.
 * Baris QC dibuat otomatis saat Persiapan "Sudah"; QC "Lolos" meneruskan ke Packing.
 */
class QcRumahController extends Controller
{
    public function index(Request $request, string $sumber)
    {
        $sumber = SumberAlur::pastikan($sumber);

        $query = QcOutgoingRumah::where('sumber', $sumber)->orderByDesc('created_at');

        if ($request->filled('search')) {
            $cari = $request->search;
            $query->where(function ($q) use ($cari) {
                $q->where('no_pl', 'like', "%{$cari}%")
                  ->orWhere('nama_unit', 'like', "%{$cari}%");
            });
        }

        if ($request->filled('status_qc')) {
            $query->where('status_qc', $request->status_qc);
        }

        if ($request->filled('kategori')) {
            $query->where('kategori_order', $request->kategori);
        }

        $data = $query->paginate(20)->appends($request->query());

        return view('qc::qc-outgoing.rumah', [
            'data'   => $data,
            'sumber' => $sumber,
            'judul'  => 'QC Outgoing - ' . SumberAlur::label($sumber),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id'         => 'required|exists:qc_outgoing_rumah,id',
            'status_qc'  => 'required|in:Pending,Lolos,Reject,Revisi',
            'pic_qc'     => 'nullable|string|max:100',
            'keterangan' => 'nullable|string|max:500',
        ]);

        $qc = QcOutgoingRumah::findOrFail($validated['id']);

        if ($qc->status_qc === 'Lolos') {
            return back()->with('warning', 'Data QC yang sudah Lolos tidak dapat diubah.');
        }

        $update = [
            'status_qc'  => $validated['status_qc'],
            'keterangan' => $validated['keterangan'] ?? null,
            'tgl_qc'     => now(),
        ];

        // PIC QC + Kode QC hanya diisi sekali
        if (empty($qc->pic_qc) && ! empty($validated['pic_qc'])) {
            $update['pic_qc']  = $validated['pic_qc'];
            $update['kode_qc'] = explode(' - ', $validated['pic_qc'])[0] ?? '';
        }

        $qc->update($update);

        if ($validated['status_qc'] === 'Lolos') {
            AlurRumah::buatPacking($qc->refresh(), Auth::id());
        }

        return back()->with('success', 'QC ' . SumberAlur::label($qc->sumber) . ' berhasil disimpan.');
    }
}
