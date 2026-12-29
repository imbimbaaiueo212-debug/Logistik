<?php

namespace App\Modules\Distribusi\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Distribusi\Models\DistributionRumah;
use App\Modules\Order\Support\SumberAlur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Ekspedisi (Distribution Order) untuk DLC, EBT, INV, BSS, Logistik Aktif dan Logistik Pasif.
 * Baris dibuat otomatis saat Packing "Selesai".
 */
class DistributionRumahController extends Controller
{
    public function index(Request $request, string $sumber)
    {
        $sumber = SumberAlur::pastikan($sumber);

        $query = DistributionRumah::where('sumber', $sumber)->orderByDesc('created_at');

        if ($request->filled('status_pengiriman')) {
            $query->where('status_pengiriman', $request->status_pengiriman);
        }

        if ($request->filled('jenis_pengiriman')) {
            $query->where('jenis_pengiriman', $request->jenis_pengiriman);
        }

        if ($request->filled('ekspedisi')) {
            $query->where('ekspedisi', $request->ekspedisi);
        }

        if ($request->filled('search')) {
            $cari = $request->search;
            $query->where(function ($q) use ($cari) {
                $q->where('no_pl', 'like', "%{$cari}%")
                  ->orWhere('nama_unit', 'like', "%{$cari}%")
                  ->orWhere('nama_barang', 'like', "%{$cari}%");
            });
        }

        $distributionOrders = $query->paginate(25)->appends($request->query());

        return view('distribusi::distribution-order.rumah', [
            'distributionOrders' => $distributionOrders,
            'sumber'             => $sumber,
            'judul'              => 'Distribution Order ' . SumberAlur::label($sumber),
        ]);
    }

    public function update(Request $request, $id)
    {
        $item = DistributionRumah::findOrFail($id);

        $validated = $request->validate([
            'ekspedisi'         => 'nullable|string|max:100',
            'service'           => 'nullable|string|max:100',
            'tgl_pickup'        => 'nullable|date',
            'awb'               => 'nullable|string|max:100',
            'status_pengiriman' => 'nullable|in:belum_pickup,pickup,transit,hold,retur,delivered,missing',
            'tgl_diterima'      => 'nullable|date',
            'penerima'          => 'nullable|string|max:150',
            'keterangan'        => 'nullable|string|max:255',
        ]);

        $status = $validated['status_pengiriman'] ?? $item->status_pengiriman;

        $item->update([
            'ekspedisi'         => $validated['ekspedisi'] ?? null,
            'service'           => $validated['service'] ?? null,
            'tgl_pickup'        => $validated['tgl_pickup'] ?? null,
            'awb'               => $validated['awb'] ?? null,
            'no_resi'           => $validated['awb'] ?? $item->no_resi,
            'status_pengiriman' => $status,
            'status_distribusi' => $status === 'delivered' ? 'Selesai' : ($status === 'belum_pickup' ? 'Pending' : 'Proses'),
            'tgl_diterima'      => $validated['tgl_diterima'] ?? null,
            'penerima'          => $validated['penerima'] ?? null,
            'keterangan'        => $validated['keterangan'] ?? null,
            'updated_by'        => Auth::id(),
        ]);

        return back()->with('success', 'Data Ekspedisi ' . SumberAlur::label($item->sumber) . ' berhasil disimpan.');
    }
}
