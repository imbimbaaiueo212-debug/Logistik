<?php

namespace App\Modules\Import\Http\Controllers;

use App\Http\Controllers\Controller;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use App\Modules\Import\Models\CasdanaTransaction;
use Illuminate\Support\Facades\Log;
use App\Modules\Import\Http\Controllers\Concerns\ManualOrderSyncHelpers;

class CasdanaImportController extends Controller
{
    use \App\Modules\Import\Http\Controllers\Concerns\SinkronBertahap;

    use ManualOrderSyncHelpers;


/**
 * Halaman List Casdana
 */
public function casdana(Request $request)
{
    $query = CasdanaTransaction::query();

    // Filter
    if ($request->filled('invoice_number')) {
        $query->where('invoice_number', 'like', '%' . $request->invoice_number . '%');
    }
    if ($request->filled('customer')) {
        $query->where('customer', 'like', '%' . $request->customer . '%');
    }
    if ($request->filled('merchant')) {
        $query->where('merchant', 'like', '%' . $request->merchant . '%');
    }
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }
    if ($request->filled('start_date')) {
        $query->whereDate('payment_date', '>=', $request->start_date);
    }
    if ($request->filled('end_date')) {
        $query->whereDate('payment_date', '<=', $request->end_date);
    }

    $perPage = $request->get('per_page', 25);
    $perPage = in_array($perPage, [25, 50, 100, 200, 500, 1000, 20000, 30000, 40000, 50000]) ? $perPage : 25;

    $casdanaTransactions = $query
                            ->latest()
                            ->paginate($perPage)
                            ->appends($request->query());

    return view('import::import.casdana', compact('casdanaTransactions'));
}

/**
 * Halaman Import Casdana
 */
/**
 * Halaman Import Casdana
 */
public function casdanaStore(Request $request)
{
    // Import file besar / banyak butuh waktu & memori lebih dari default server
    @set_time_limit(300);
    @ini_set('memory_limit', '768M');

    $request->validate([
        'import_file' => ['required'],
    ]);

    $files = array_values(array_filter(\Illuminate\Support\Arr::wrap($request->file('import_file'))));
    if (count($files) > 1000) {
        return back()->with('error', '❌ Maksimal 1.000 file sekali upload.');
    }

    // Urut nama file supaya hasil selalu sama (invoice yang sama di beberapa file: file terakhir menjadi data akhir)
    usort($files, fn ($a, $b) => strnatcasecmp($a->getClientOriginalName(), $b->getClientOriginalName()));

    $berhasil = [];
    $gagal    = [];

    foreach ($files as $file) {
        $originalName = $file->getClientOriginalName();
        $ext = strtolower($file->getClientOriginalExtension());

        if (! $file->isValid() || ! in_array($ext, ['xlsx', 'xls', 'csv'], true) || $file->getSize() > 10 * 1024 * 1024) {
            $gagal[] = $originalName . ' (harus xlsx / xls / csv, maksimal 10 MB)';
            continue;
        }

        try {
            // Backup file
            $file->storeAs('imports/casdana', time() . '_' . $originalName, 'public');

            Log::info("Mulai import Casdana: " . $originalName);
            $import = new \App\Modules\Import\Imports\CasdanaImport;
            Excel::import($import, $file);
            Log::info("Import Casdana berhasil: {$originalName} (baru: {$import->created}, update: {$import->updated})");

            $berhasil[] = "{$originalName} ({$import->created} baru, {$import->updated} diperbarui)";
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $msg = '';
            foreach ($e->failures() as $failure) {
                $msg .= "baris {$failure->row()}: " . implode(', ', $failure->errors()) . '; ';
            }
            Log::error("Casdana Import Validation Error ({$originalName}): " . $msg);
            $gagal[] = $originalName . ' (' . $msg . ')';
        } catch (\Throwable $e) {
            Log::error("Casdana Import Error ({$originalName}): " . $e->getMessage());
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

    if (empty($berhasil)) {
        return redirect()->route('import.casdana')
                         ->with('error', '❌ Gagal mengimport data: ' . implode(' | ', $gagal));
    }

    $infoShop = $this->jalankanSinkronCasdana();

    $redirect = redirect()->route('import.casdana')
                          ->with('success', '✅ Data Casdana berhasil diimport! ' . count($berhasil) . ' file: ' . implode(', ', $berhasil) . '.' . $infoShop);
    if (! empty($gagal)) {
        $redirect->with('error', '⚠️ ' . count($gagal) . ' file gagal: ' . implode(' | ', $gagal));
    }

    return $redirect;
}

/**
 * Sinkron setelah import (SEKALI setelah semua file): Casdana SUCCESS -> order biMBA Shop jadi processing,
 * lalu sinkron Manual.
 */
private function jalankanSinkronCasdana(): string
{
    @set_time_limit(300);
    @ini_set('memory_limit', '768M');

    $infoShop = '';
    try {
        $r = app(\App\Modules\Import\Services\CasdanaStatusSync::class)->sync();
        Log::info('Sync status Shop dari Casdana: ' . json_encode($r));
        $infoShop = " Status sync diperbarui: {$r['header_diperbarui']} baris (status biMBA Shop dan Kasdana tidak diubah).";
    } catch (\Throwable $e) {
        Log::error('Sync status Shop dari Casdana gagal: ' . $e->getMessage());
    }

    try {
        $result = $this->syncManualFromBimbashopCasdana();
        Log::info("Sync Manual dari Bimbashop/Casdana: " . json_encode($result));
    } catch (\Throwable $e) {
        Log::error("Sync Manual gagal: " . $e->getMessage());
    }

    return $infoShop;
}

/** Dipanggil halaman setelah semua file selesai diupload (mode per file). */
public function casdanaSinkron(Request $request)
{
    // Mode bertahap (langkah kecil, tanpa Request Timeout); tanpa parameter langkah = cara lama
    if ($request->filled('langkah')) {
        return $this->sinkronBertahap($request, 'casdana');
    }

    return response()->json(['ok' => true, 'info' => trim($this->jalankanSinkronCasdana())]);
}

    public function casdanaedit($id)
    {
        $transaction = CasdanaTransaction::findOrFail($id);
        return view('import::import.casdana-edit', compact('transaction'));
    }
}
