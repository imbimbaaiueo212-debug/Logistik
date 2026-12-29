<?php

namespace App\Modules\Stok\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Stok\Enums\StockMovementType;
use App\Modules\Stok\Models\RejectItem;
use App\Modules\Stok\Services\StockService;
use Illuminate\Support\Facades\DB;

class RejectController extends Controller
{
    // =========================
    // LIST REJECT
    // =========================
    public function index()
    {
        $rejects = RejectItem::with(['product', 'warehouse'])
            ->latest()
            ->get();

        return view('stok::reject.index', compact('rejects'));
    }

    /**
     * Proses satu item reject (hanya yang masih pending, dikunci agar tidak terproses dua kali).
     * $aksi: returned | scrapped | repaired
     */
    private function proses($id, string $aksi, string $pesan, StockService $stok)
    {
        try {
            DB::transaction(function () use ($id, $aksi, $stok) {

                $reject = RejectItem::lockForUpdate()->findOrFail($id);

                if ($reject->status !== 'pending') {
                    throw new \Exception('Reject ini sudah diproses (' . $reject->status . ')');
                }

                $gudangReject = $stok->rejectWarehouse();

                // keluar dari gudang reject (tercatat di Kartu Stok)
                $stok->move(
                    $reject->product_id,
                    $gudangReject->id,
                    $reject->qty,
                    StockMovementType::OUT,
                    'REJECT_' . strtoupper($aksi),
                    $reject->id,
                    'Reject: ' . $aksi
                );

                // repair: kembali ke stok gudang asal
                if ($aksi === 'repaired') {
                    $stok->move(
                        $reject->product_id,
                        $reject->warehouse_id,
                        $reject->qty,
                        StockMovementType::IN,
                        'REJECT_REPAIRED',
                        $reject->id,
                        'Hasil perbaikan reject'
                    );
                }

                $reject->update(['status' => $aksi]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $pesan);
    }

    // RETURN KE SUPPLIER
    public function return($id, StockService $stok)
    {
        return $this->proses($id, 'returned', 'Barang diretur ke supplier', $stok);
    }

    // SCRAP (BUANG)
    public function scrap($id, StockService $stok)
    {
        return $this->proses($id, 'scrapped', 'Barang dibuang', $stok);
    }

    // REPAIR (BALIK KE STOK)
    public function repair($id, StockService $stok)
    {
        return $this->proses($id, 'repaired', 'Barang diperbaiki & masuk stok', $stok);
    }
}
