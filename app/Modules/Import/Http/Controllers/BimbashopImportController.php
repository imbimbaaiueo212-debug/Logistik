<?php

namespace App\Modules\Import\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Import\Imports\BimbashopImport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use App\Modules\Import\Models\BimbashopOrder;
use App\Modules\Import\Services\ShopMatcher;
use Illuminate\Support\Facades\Log;
use App\Modules\Import\Http\Controllers\Concerns\ManualOrderSyncHelpers;

class BimbashopImportController extends Controller
{
    use \App\Modules\Import\Http\Controllers\Concerns\SinkronBertahap;

    use ManualOrderSyncHelpers;


    /** Filter daftar order (dipakai tabel, export Excel dan export PDF supaya hasilnya selalu sama). */
    private function filterQuery(Request $request)
    {
        $query = BimbashopOrder::query();

    // === Filter yang sudah ada ===
    if ($request->filled('start_date')) {
        $query->whereDate('order_date', '>=', $request->start_date);
    }
    if ($request->filled('end_date')) {
        $query->whereDate('order_date', '<=', $request->end_date);
    }
    if ($request->filled('order_id')) {
        $query->where('order_id', 'like', '%' . $request->order_id . '%');
    }
    if ($request->filled('item_sku')) {
        $query->where('item_sku', 'like', '%' . $request->item_sku . '%');
    }
    if ($request->filled('item_name')) {
        $query->where('item_name', 'like', '%' . $request->item_name . '%');
    }
    if ($request->filled('billing_name')) {
        $query->where(function($q) use ($request) {
            $q->where('billing_first_name', 'like', '%' . $request->billing_name . '%')
              ->orWhere('billing_last_name', 'like', '%' . $request->billing_name . '%');
        });
    }
    if ($request->filled('payment_method')) {
        $query->where('payment_method', $request->payment_method);
    }
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

        return $query;
    }

    /** Export Excel / PDF sesuai filter yang sedang dipilih (termasuk rentang tanggal). */
    public function bimbashopExport(Request $request)
    {
        try {
            return $this->bimbashopExportProses($request);
        } catch (\Throwable $e) {
            report($e);

            return response('Export gagal: ' . $e->getMessage() . ' [' . basename($e->getFile()) . ':' . $e->getLine() . ']', 500)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }
    }

    private function bimbashopExportProses(Request $request)
    {
        @set_time_limit(300);
        @ini_set('memory_limit', '768M');

        $format = $request->get('format') === 'pdf' ? 'pdf' : 'xlsx';
        $query  = $this->filterQuery($request)->orderBy('order_date')->orderBy('order_id')->orderBy('id');

        $periode = ($request->filled('start_date') || $request->filled('end_date'))
            ? ($request->filled('start_date') ? date('d/m/Y', strtotime($request->start_date)) : 'awal')
              . ' s/d ' . ($request->filled('end_date') ? date('d/m/Y', strtotime($request->end_date)) : 'sekarang')
            : 'Semua tanggal';
        $namaFile = 'Order-biMBA-Shop-' . ($request->filled('start_date') ? $request->start_date : 'awal')
            . '_sd_' . ($request->filled('end_date') ? $request->end_date : 'sekarang');

        if ($format === 'xlsx') {
            return Excel::download(new \App\Modules\Import\Exports\BimbashopOrdersExport($query), $namaFile . '.xlsx');
        }

        $batas = 3000;   // PDF terlalu besar bila lebih dari ini; untuk data banyak pakai Excel
        $total = (clone $query)->count();
        if ($total > $batas) {
            return back()->with('error', 'Data ' . number_format($total, 0, ',', '.') . ' baris terlalu banyak untuk PDF (maksimal ' . number_format($batas, 0, ',', '.') . '). Persempit rentang tanggal atau pakai Export Excel.');
        }

        $baris = $query->get();
        $tanpaBatal = $baris->filter(fn ($o) => stripos((string) $o->status, 'cancel') === false);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('import::import.bimbashop-pdf', [
                'baris'   => $baris,
                'periode' => $periode,
                'total'   => $baris->count(),
                'qty'     => (int) $tanpaBatal->sum('item_qty'),
            ])
            ->setPaper('a4', 'landscape')
            ->setOptions(['isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true, 'dpi' => 72])
            ->stream($namaFile . '.pdf');
    }

   public function bimbashop(Request $request)
{
    $query = $this->filterQuery($request);

    // === Total qty & jumlah baris sesuai filter (seluruh halaman, bukan hanya yang tampil) ===
    // Order berstatus cancelled tidak dihitung.
    $tanpaBatal = (clone $query)->where(function ($q) {
        $q->whereNull('status')->orWhere('status', 'not like', '%cancel%');
    });
    $totalQty   = (int) (clone $tanpaBatal)->sum('item_qty');
    $totalBaris = (clone $tanpaBatal)->count();

    // === Per Page ===
    $perPage = $request->get('per_page', 5);           // default 5
    $perPage = in_array((int) $perPage, [5, 10, 25, 50, 100, 200, 500]) ? (int) $perPage : 5; // security

    $bimbashopOrders = $query
                        ->latest()
                        ->paginate($perPage)
                        ->appends($request->query());

    // Pilihan filter Payment Method diambil langsung dari data order (nilai unik kolom payment_method)
    $paymentMethods = BimbashopOrder::query()
        ->whereNotNull('payment_method')
        ->where('payment_method', '!=', '')
        ->distinct()
        ->orderBy('payment_method')
        ->pluck('payment_method');

    return view('import::import.bimbashop', compact('bimbashopOrders', 'paymentMethods', 'totalQty', 'totalBaris'));
}
    /**
     * Proses Import Data
     */
    public function bimbashopStore(Request $request)
    {
        // Import file besar / banyak butuh waktu & memori lebih dari default server
        @set_time_limit(300);
        @ini_set('memory_limit', '768M');

        // Mendukung 1 file maupun banyak file sekaligus (input name="import_file[]")
        $request->validate([
            'import_file'   => ['required', 'array', 'min:1', 'max:1000'],
            'import_file.*' => [
                'required',
                'file',
                'max:10240',
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
                        $fail('File ' . $value->getClientOriginalName() . ' harus bertipe xlsx, xls, atau csv.');
                    }
                },
            ],
        ]);

        $files = $request->file('import_file');
        if (!is_array($files)) {
            $files = [$files];
        }

        // Urutkan berdasarkan nama file supaya hasil selalu sama:
        // jika order yang sama ada di beberapa file, file yang diproses terakhir menjadi data akhir.
        usort($files, fn ($a, $b) => strnatcasecmp($a->getClientOriginalName(), $b->getClientOriginalName()));

        $berhasil = [];
        $gagal    = [];

        foreach ($files as $file) {
            $originalName = $file->getClientOriginalName();

            try {
                // Backup file
                $file->storeAs('imports/bimbashop', time() . '_' . $originalName, 'public');

                Log::info("Mulai import file: " . $originalName);
                $importer = new BimbashopImport;
                Excel::import($importer, $file);
                Log::info("Import berhasil: " . $originalName);

                if ($importer->berhasil === 0) {
                    throw new \Exception('Tidak ada data yang berhasil diimport. Periksa format file Excel Anda.');
                }

                $catatanKolom = '';
                if ($importer->kolomTidakAda) {
                    $catatanKolom .= ' - kolom TIDAK ADA di file: ' . implode(', ', $importer->kolomTidakAda);
                }
                if ($importer->kolomKosong) {
                    $catatanKolom .= ' - kolom KOSONG semua baris: ' . implode(', ', $importer->kolomKosong);
                }
                $berhasil[] = $originalName . ' (' . $importer->berhasil . ' baris' . $catatanKolom . ')';

            } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
                $msg = '';
                foreach ($e->failures() as $failure) {
                    $msg .= "baris {$failure->row()} kolom {$failure->attribute()}: {$failure->errors()[0]}; ";
                }
                Log::error("Import Validation Error ({$originalName}): " . $msg);
                $gagal[] = $originalName . ' (' . $msg . ')';

            } catch (\Throwable $e) {
                Log::error("Import Error ({$originalName}): " . $e->getMessage() . "\n" . $e->getTraceAsString());
                $gagal[] = $originalName . ' (' . $e->getMessage() . ')';
            }
        }

        // Mode per file (dipanggil dari halaman lewat AJAX): tanpa sinkron, sinkron dipanggil sekali di akhir
        if ($request->expectsJson()) {
            return response()->json([
                'ok'       => ! empty($berhasil) && empty($gagal),
                'berhasil' => $berhasil,
                'gagal'    => $gagal,
            ]);
        }

        // Semua file gagal -> tidak perlu sync
        if (empty($berhasil)) {
            return redirect()->route('import.bimbashop')
                             ->with('error', '❌ Gagal mengimport data: ' . implode(' | ', $gagal));
        }

        $hasil = $this->jalankanSinkron();
        $infoStatus = $hasil['infoStatus'];
        $info = $hasil['info'];

        $pesan = 'Data biMBA Shop berhasil diimport! ' . count($berhasil) . ' file: ' . implode(', ', $berhasil) . '.' . $infoStatus . $info;

        $redirect = redirect()->route('import.bimbashop')->with('success', $pesan);

        if (!empty($gagal)) {
            $redirect->with('error', '⚠️ ' . count($gagal) . ' file gagal: ' . implode(' | ', $gagal));
        }

        return $redirect;
    }

    /**
     * Sinkron setelah import: status Casdana -> processing, lalu pencocokan Manual dengan biMBA Shop.
     * Dijalankan SEKALI setelah semua file selesai.
     */
    private function jalankanSinkron(): array
    {
        @set_time_limit(300);
        @ini_set('memory_limit', '768M');

        // order yang Casdana-nya sudah SUCCESS -> processing
        // (import ulang file Shop mengembalikan status ke on-hold, jadi harus dijalankan lagi di sini)
        $infoStatus = '';
        try {
            $r = app(\App\Modules\Import\Services\CasdanaStatusSync::class)->sync();
            $infoStatus = " {$r['order_diubah']} order menjadi Processing (Casdana sukses).";
        } catch (\Throwable $e) {
            Log::error('Sync status Shop dari Casdana gagal: ' . $e->getMessage());
        }

        // === SYNC MANUAL (sekali) ===
        $info = '';
        try {
            $result = app(ShopMatcher::class)->syncManual();
            Log::info("Pencocokan Manual dengan biMBA Shop: " . json_encode($result));
            $info = " Pencocokan Manual: {$result['cocok']} cocok, {$result['menunggu']} masih menunggu biMBA Shop.";
        } catch (\Throwable $e) {
            Log::error("Pencocokan Manual gagal: " . $e->getMessage());
        }

        // === PASIF: isi ID Pesanan order Pasif (memo / manual) yang masih kosong ===
        try {
            $p = \App\Modules\OrderManual\Services\PasifShopCocok::jalankan();
            Log::info('Pencocokan order Pasif dengan biMBA Shop: ' . json_encode($p));
            $info .= " Order Pasif: {$p['cocok']} ID Pesanan terisi, {$p['belum']} masih menunggu Shop.";
        } catch (\Throwable $e) {
            Log::error('Pencocokan order Pasif gagal: ' . $e->getMessage());
        }

        return ['infoStatus' => $infoStatus, 'info' => $info];
    }

    /** Dipanggil halaman setelah semua file selesai diupload (mode per file). */
    public function bimbashopSinkron(Request $request)
    {
        // Mode bertahap (langkah kecil, tanpa Request Timeout); tanpa parameter langkah = cara lama
        if ($request->filled('langkah')) {
            return $this->sinkronBertahap($request, 'bimbashop');
        }

        $hasil = $this->jalankanSinkron();

        return response()->json([
            'ok'   => true,
            'info' => trim($hasil['infoStatus'] . $hasil['info']),
        ]);
    }

    public function bimbashopEdit($id)
{
    $order = BimbashopOrder::findOrFail($id);
    return view('import::import.bimbashop-edit', compact('order'));
}

public function bimbashopUpdate(Request $request, $id)
{
    $order = BimbashopOrder::findOrFail($id);

    $data = $request->validate([
        'order_id'       => 'required|string|max:100',
        'order_date'     => 'required|date',
        'item_sku'       => 'required|string|max:100',
        'item_name'      => 'required|string|max:255',
        'item_price'     => 'nullable|numeric|min:0',
        'item_qty'       => 'nullable|integer|min:0',
        'status'         => 'required|string|max:50',
        'payment_method' => 'nullable|string|max:255',
        'order_total'    => 'nullable|numeric',
        'billing_first_name' => 'nullable|string|max:255',
        'billing_last_name'  => 'nullable|string|max:255',
    ]);

    $order->update($data);

    return redirect()
        ->route('import.bimbashop')
        ->with('success', '✅ Data Order #' . $order->order_id . ' berhasil diperbarui!');
}

public function bimbashopDestroy($id)
{
    $order = BimbashopOrder::findOrFail($id);
    $order->delete();

    return redirect()
        ->route('import.bimbashop')
        ->with('success', '✅ Data Order #' . $order->order_id . ' berhasil dihapus!');
}
}