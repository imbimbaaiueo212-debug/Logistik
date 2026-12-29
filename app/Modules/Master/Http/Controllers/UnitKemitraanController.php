<?php

namespace App\Modules\Master\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Master\Models\UnitKemitraan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Modules\Master\Imports\UnitKemitraanImport;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;


class UnitKemitraanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
{
    $query = UnitKemitraan::query();

    // ==========================
    // Filter No Cabang
    // ==========================
    if ($request->filled('no_cab')) {
        $query->where('no_cab', 'like', '%' . trim($request->no_cab) . '%');
    }

    // ==========================
    // Filter Nama Mitra
    // ==========================
    if ($request->filled('nama_mitra')) {
        $query->where('nama_mitra', 'like', '%' . trim($request->nama_mitra) . '%');
    }

    // ==========================
    // Filter Status
    // ==========================
    if ($request->filled('status') && $request->status != 'all') {
        $query->where('status', $request->status);
    }

    // ==========================
    // Filter Status Pengelolaan
    // ==========================
    if ($request->filled('status_pengelolaan')
        && $request->status_pengelolaan != 'all') {

        $query->where('status_pengelolaan', $request->status_pengelolaan);
    }

    // ==========================
    // Filter Mitra Pengelolaan
    // ==========================
    if ($request->filled('mitra_pengelolaan')
        && $request->mitra_pengelolaan != 'all') {

        $query->where('mitra_pengelolaan', $request->mitra_pengelolaan);
    }

    // ==========================
    // Filter Provinsi
    // ==========================
    if ($request->filled('provinsi')) {
        $query->where('provinsi', 'like', '%' . trim($request->provinsi) . '%');
    }

    // ==========================
    // Filter Kabupaten / Kota
    // ==========================
    if ($request->filled('kab_kota')) {
        $query->where('kab_kota', 'like', '%' . trim($request->kab_kota) . '%');
    }

    // ==========================
    // Filter Awal Kontrak
    // ==========================
    if ($request->filled('awal_kontrak_start')) {
        $query->whereDate('awal_kontrak', '>=', $request->awal_kontrak_start);
    }

    if ($request->filled('awal_kontrak_end')) {
        $query->whereDate('awal_kontrak', '<=', $request->awal_kontrak_end);
    }

    // ==========================
    // Search
    // ==========================
    if ($request->filled('search')) {

        $search = trim($request->search);

        $query->where(function ($q) use ($search) {
            $q->where('no_cab', 'like', "%{$search}%")
              ->orWhere('nama_mitra', 'like', "%{$search}%")
              ->orWhere('bimba_aiueo_unit', 'like', "%{$search}%")
              ->orWhere('alamat_unit', 'like', "%{$search}%")
              ->orWhere('provinsi', 'like', "%{$search}%")
              ->orWhere('kab_kota', 'like', "%{$search}%");
        });
    }

    $unitKemitraans = $query
        ->orderBy('id_record', 'desc')
        ->paginate(20)
        ->appends($request->query());

    return view('master::unit_kemitraan.index', compact('unitKemitraans'));
}

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('master::unit_kemitraan.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
{
    $validated = $request->validate(array_merge(
        ['id_record' => 'required|string|max:50|unique:unit_kemitraan,id_record'],
        $this->aturanForm()
    ));

    $validated = $this->isiOtomatis($validated);

    UnitKemitraan::create($validated);

    return redirect()
        ->route('unit-kemitraan.index')
        ->with('success', 'Data Unit Kemitraan berhasil ditambahkan.');
}


    /** Aturan isian form Tambah/Edit Unit. */
    private function aturanForm(): array
    {
        $teks = 'nullable|string|max:255';

        return [
            'no_cab' => 'nullable|string|max:100',
            'bimba_aiueo_unit' => 'nullable|string|max:150',
            'status' => 'nullable|string|max:100',
            'ops' => 'nullable|string|max:50',
            'status_pengelolaan' => 'nullable|string|max:50',
            'mitra_pengelolaan' => 'nullable|string|max:100',
            'no_telp_unit' => 'nullable|string|max:50',
            'email_unit' => 'nullable|email|max:150',
            'alamat_unit' => 'nullable|string',
            'rt' => $teks, 'rw' => $teks, 'kel_desa' => $teks, 'kecamatan' => $teks,
            'kab_kota' => $teks, 'provinsi' => $teks, 'kode_pos' => $teks,
            'no_induk_mitra' => $teks, 'nama_mitra' => 'nullable|string|max:150',
            'email' => 'nullable|email|max:150', 'no_hp' => 'nullable|string|max:50',
            'vendor_stokis_1' => $teks, 'vendor_stokis_2' => $teks,
            'nilai_lisensi' => 'nullable|numeric', 'persen_mitra' => 'nullable|numeric', 'persen_ypai' => 'nullable|numeric',
            'awal' => 'nullable|date', 'akhir' => 'nullable|date', 'tutup' => 'nullable|date',
            'bank' => $teks, 'no_rekening' => 'nullable|string|max:100', 'atas_nama' => $teks,
            'marketing' => $teks, 'detail' => 'nullable|string', 'note' => 'nullable|string',
        ];
    }

    /** Status/Mitra Pengelolaan: pakai isian form bila diisi, kalau kosong dihitung dari Jenis Unit. */
    private function isiOtomatis(array $validated): array
    {
        if (empty($validated['status_pengelolaan'])) {
            $validated['status_pengelolaan'] = $this->getStatusPengelolaan($validated['status'] ?? null);
        }
        if (empty($validated['mitra_pengelolaan'])) {
            $validated['mitra_pengelolaan'] = $this->getMitraPengelolaan($validated['status'] ?? null);
        }

        return $validated;
    }

    /**
     * Display the specified resource.
     */
    public function show(UnitKemitraan $unitKemitraan)
    {
        // Cari akun biMBA Shop yang cocok: No Cab = billing_last_name (nol di depan diabaikan)
        $akunShop = null;
        $noCabN = ltrim(trim((string) $unitKemitraan->no_cab), '0');

        if ($noCabN !== '') {
            $akunShop = \App\Modules\Master\Models\UserExportBimbaShop::query()
                ->whereRaw("TRIM(billing_last_name) <> ''")
                ->whereRaw("TRIM(LEADING '0' FROM TRIM(billing_last_name)) = ?", [$noCabN])
                ->first();
        }

        return view('master::unit_kemitraan.show', compact('unitKemitraan', 'akunShop'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(UnitKemitraan $unitKemitraan)
    {
        return view('master::unit_kemitraan.edit', compact('unitKemitraan'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, UnitKemitraan $unitKemitraan)
{
    $validated = $request->validate($this->aturanForm());
    $validated = $this->isiOtomatis($validated);

    $unitKemitraan->update($validated);

    return redirect()
        ->route('unit-kemitraan.index')
        ->with('success', 'Data Unit Kemitraan berhasil diperbarui.');
}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(UnitKemitraan $unitKemitraan)
    {
        $unitKemitraan->delete();

        return redirect()->route('unit-kemitraan.index')
                         ->with('success', 'Data Unit Kemitraan berhasil dihapus.');
    }

    public function importForm()
{
    return view('master::unit_kemitraan.import');
}


   public function import(Request $request)
{
    Log::info('======= MASUK METHOD import() =======');

    ini_set('memory_limit', '512M');
    set_time_limit(600);

    try {
        $request->validate([
            'import_file' => 'required|file|max:30720',   // ← sesuaikan nama field
        ]);

        $file = $request->file('import_file');            // ← sesuaikan

        if (!$file || !$file->isValid()) {
            return response()->json(['message' => 'File tidak valid'], 422);
        }

        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());

        Log::info('File diterima', [
            'original_name' => $file->getClientOriginalName(),
            'size'          => $file->getSize(),
            'mime'          => $file->getMimeType(),
            'extension'     => $extension,
        ]);

        if (!in_array($extension, ['csv', 'txt', 'xlsx', 'xls'])) {
            return response()->json(['message' => 'Format file tidak didukung'], 422);
        }

        $import = new \App\Modules\Master\Imports\UnitKemitraanImport();

        // Karena file kamu CSV dengan delimiter ;, paksa CSV
        // Kalau nanti ada Excel (.xlsx) juga, bisa deteksi extension
        if (in_array($extension, ['csv', 'txt'])) {
            Excel::import($import, $path, null, \Maatwebsite\Excel\Excel::CSV);
        } else {
            Excel::import($import, $path); // untuk xlsx/xls
        }

        $summary = $import->getSummary();

        Log::info('Import selesai', $summary);

        return redirect()->back()->with('success', 
            "Import berhasil! Success: {$summary['success']}, Failed: {$summary['failed']}, Skipped: {$summary['skipped']}"
        );

        // atau kalau mau JSON:
        // return response()->json(['message' => 'Import berhasil', 'summary' => $summary]);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return back()->withErrors($e->errors())->withInput();

    } catch (\Throwable $e) {
        Log::error('Import GAGAL TOTAL', [
            'message' => $e->getMessage(),
            'line'    => $e->getLine(),
        ]);

        return back()->with('error', 'Import gagal: ' . $e->getMessage());
    }
}

private function getStatusPengelolaan(?string $status): ?string
{
    if (empty($status)) {
        return null;
    }

    $status = strtoupper(trim($status));

    // Daftar status yang dianggap AKTIF
    $statusAktif = [
        'MM', 'MM 1', 'AKTIF 1', 'MK', 'MK 1', 
        'MK RINDA', 'MKU', 'MKU 1', 'UNIT AKTIF', 
        'E-BIMBA AKTIF'
    ];

    if (in_array($status, $statusAktif)) {
        return 'Unit Aktif';
    }

    // === KONDISI KHUSUS BARU ===

    // Aktif Kab/Kota & Aktif Kecamatan → NULL / -
    if (str_contains($status, 'AKTIF KAB') || 
        str_contains($status, 'AKTIF KEC')) {
        return null;
    }

    // Pasif Kab/Kota & Pasif Kecamatan → NULL / -
    if (str_contains($status, 'PASIF KAB') || 
        str_contains($status, 'PASIF KEC')) {
        return null;
    }

    // Stockist (semua varian) → NULL / -
    if (str_contains($status, 'STOCKIST')) {
        return null;
    }

    // E-biMBA Pasif → Pasif
    if (str_contains($status, 'E-BIMBA PASIF')) {
        return 'Unit Pasif';
    }

    // Pasif umum
    if (str_contains($status, 'PASIF') || str_contains($status, 'Unit PASIF')) {
        return 'Unit Pasif';
    }

    return null;
}

private function getMitraPengelolaan(?string $status): ?string
{
    if (empty($status)) {
        return null;
    }

    $statusUpper = strtoupper(trim($status));

    // Jika mengandung "OPS1"
    if (str_contains($statusUpper, 'OPS1')) {
        return 'OPS1';
    }

    // Jika mengandung angka 1 (termasuk MM1, MK1, dll)
    if (preg_match('/1/', $statusUpper)) {
        return 'PUW1 | OPS1';
    }

    // Jika tidak ada angka 1
    return 'YPAI';
}

}