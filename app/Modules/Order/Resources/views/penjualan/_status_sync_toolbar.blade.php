{{-- Panel admin: menaikkan status sync order on-hold (dibayar wallet / cod / LICENSI) menjadi Proses. Status biMBA Shop TIDAK berubah. --}}
@if(auth()->check() && auth()->user()->isAdmin())
@php
    // jumlah order yang menunggu admin (semua tabel Jakarta & Logistik)
    $halamanSs = request()->is('penjualan/logistik*') ? 'logistik' : 'jakarta';
    $tabelSs = $halamanSs === 'logistik'
        ? ['logistik_aktif', 'logistik_pasif']
        : ['jakarta_aktif', 'jakarta_pasif', 'jakarta_dlc', 'jakarta_ebt', 'jakarta_inv', 'jakarta_bss'];
    $nMenungguAdmin = 0;
    foreach ($tabelSs as $tbSs) {
        if (\Illuminate\Support\Facades\Schema::hasTable($tbSs) && \Illuminate\Support\Facades\Schema::hasColumn($tbSs, 'status_sync')) {
            $nMenungguAdmin += \Illuminate\Support\Facades\DB::table($tbSs)->where('status_sync', 'menunggu_admin')->count();
        }
    }
    $sedangLihatMenunggu = request('status_sync') === 'menunggu_admin';
@endphp
<div class="mb-3 flex flex-wrap items-center gap-3 bg-amber-50 border border-amber-200 rounded-2xl px-4 py-3 text-sm">
    <span class="font-semibold text-amber-800">Status Sync</span>
    <span class="text-amber-700">Order on-hold yang dibayar wallet / cod / LICENSI menunggu admin. Menyetujui hanya mengubah status sync; status biMBA Shop tetap.</span>

    @if($sedangLihatMenunggu)
        <a href="{{ request()->fullUrlWithQuery(['status_sync' => null, 'page' => null]) }}"
           class="bg-white border border-amber-300 text-amber-800 px-4 py-1.5 rounded-lg font-semibold hover:bg-amber-100">
            Tampilkan semua status
        </a>
    @else
        <a href="{{ request()->fullUrlWithQuery(['status_sync' => 'menunggu_admin', 'page' => null]) }}"
           class="bg-white border border-amber-300 text-amber-800 px-4 py-1.5 rounded-lg font-semibold hover:bg-amber-100">
            Lihat yang menunggu admin ({{ number_format($nMenungguAdmin, 0, ',', '.') }})
        </a>
    @endif

    <button type="button" id="btn-tinjau-bulan"
            class="bg-amber-500 hover:bg-amber-600 text-white px-4 py-1.5 rounded-lg font-semibold">Tinjau per bulan</button>

    <label class="inline-flex items-center gap-2 text-amber-900">
        <input type="checkbox" id="cb-sync-semua" class="w-4 h-4"> Pilih semua di halaman
    </label>
    <input type="text" id="sync-catatan" maxlength="200" placeholder="Catatan (opsional)"
           class="border border-amber-300 rounded-lg px-3 py-1.5 text-sm bg-white">
    <button type="button" id="btn-proses-terpilih" disabled
            class="bg-amber-500 hover:bg-amber-600 disabled:opacity-40 disabled:cursor-not-allowed text-white px-4 py-1.5 rounded-lg font-semibold">
        Proses terpilih (<span id="sync-jml">0</span>)
    </button>
</div>
<div id="modal-tinjau" data-halaman="{{ $halamanSs }}" class="hidden fixed inset-0 z-50 bg-black/50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-6xl max-h-[90vh] flex flex-col">
        <div class="flex flex-wrap items-center gap-3 px-5 py-4 border-b">
            <span class="font-bold text-gray-800">Tinjau status sync per bulan ({{ $halamanSs === 'logistik' ? 'Logistik' : 'Jakarta' }})</span>
            <input type="month" id="tj-bulan" class="border rounded-lg px-3 py-1.5" value="{{ date('Y-m') }}" title="Pilih bulan">
            <input type="date" id="tj-dari" class="border rounded-lg px-3 py-1.5" value="{{ date('Y-m-01') }}">
            <input type="date" id="tj-sampai" class="border rounded-lg px-3 py-1.5" value="{{ date('Y-m-t') }}">
            <select id="tj-tampil" class="border rounded-lg px-3 py-1.5">
                <option value="menunggu_admin">Menunggu admin</option>
                <option value="tidak_dihitung">Semua yang tidak terhitung</option>
                <option value="diubah_admin">Sudah diubah admin</option>
                <option value="semua">Semua order</option>
            </select>
            <select id="tj-sumber" class="border rounded-lg px-3 py-1.5" title="Filter sumber (rumah)">
                <option value="">Semua sumber</option>
                @foreach($halamanSs === 'logistik' ? ['LG Aktif', 'LG Pasif'] : ['JKT', 'JKTP', 'DLC', 'EBT', 'INV', 'BSS', 'SGN'] as $smb)
                    <option value="{{ $smb }}">{{ $smb }}</option>
                @endforeach
            </select>
            <select id="tj-shop" class="border rounded-lg px-3 py-1.5"><option value="">Semua status Shop</option></select>
            <span id="tj-batch-wrap" class="hidden"><select id="tj-batch" class="border rounded-lg px-3 py-1.5" title="Kelompok perubahan (admin dan waktu simpan)"><option value="">Semua perubahan</option></select></span>
            <button type="button" id="tj-muat" class="bg-gray-800 text-white px-4 py-1.5 rounded-lg font-semibold">Tampilkan</button>
            <button type="button" id="tj-export" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-1.5 rounded-lg font-semibold" title="Unduh daftar sesuai filter ini">Export Excel</button>
            <button type="button" id="tj-import" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-1.5 rounded-lg font-semibold" title="Upload Excel yang kolom Status Sync Baru-nya sudah diisi">Import Excel</button>
            <input type="file" id="tj-file" accept=".xlsx,.xls,.csv" class="hidden">
            <button type="button" id="tj-tutup" class="ml-auto text-gray-500 hover:text-gray-800 text-xl leading-none">&times;</button>
        </div>
        <div id="tj-ringkas" class="px-5 py-2 text-sm text-gray-700 border-b"></div>
        <div id="tj-bulk" class="hidden items-center gap-3 px-5 py-2 bg-amber-100 border-b border-amber-200 text-sm sticky top-0">
            <span class="font-semibold text-amber-900"><span id="tj-bulk-jml">0</span> order dipilih. Ubah Status Sync semuanya ke:</span>
            <select id="tj-set-semua" class="border border-amber-400 rounded-lg px-3 py-1.5 bg-white font-semibold">
                <option value="">Pilih status...</option>
                <option value="proses">Processing</option>
                <option value="selesai">Completed</option>
                <option value="batal">Cancelled</option>
            </select>
            <span class="text-amber-800">atau ubah per baris pada kolom Status Sync.</span>
            <button type="button" id="tj-batalkan" class="hidden bg-white border border-red-300 text-red-700 hover:bg-red-50 px-3 py-1.5 rounded-lg font-semibold">Kembalikan ke Menunggu admin</button>
        </div>
        <div class="overflow-auto flex-1">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-100 sticky top-0">
                    <tr>
                        <th class="px-3 py-2 text-left"><input type="checkbox" id="tj-semua" class="w-4 h-4"></th>
                        <th class="px-3 py-2 text-left">Order</th><th class="px-3 py-2 text-left">Tanggal</th>
                        <th class="px-3 py-2 text-left">Sumber</th>@if($halamanSs === 'logistik')<th class="px-3 py-2 text-left">Nama</th>@endif<th class="px-3 py-2 text-left">Status biMBA Shop</th>
                        <th class="px-3 py-2 text-left">Metode</th><th class="px-3 py-2 text-left">Status Kasdana</th>
                        <th class="px-3 py-2 text-left">Status Sync</th>
                    </tr>
                </thead>
                <tbody id="tj-isi"><tr><td colspan="{{ $halamanSs === 'logistik' ? 9 : 8 }}" class="px-3 py-6 text-center text-gray-400">Pilih bulan lalu klik Tampilkan.</td></tr></tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center gap-3 px-5 py-3 border-t">
            <input type="text" id="tj-catatan" maxlength="200" placeholder="Catatan (opsional)" class="border rounded-lg px-3 py-1.5 text-sm">
            <button type="button" id="tj-simpan" disabled class="bg-amber-500 hover:bg-amber-600 disabled:opacity-40 text-white px-4 py-1.5 rounded-lg font-semibold">
                Simpan perubahan (<span id="tj-jml">0</span>)
            </button>
            <span id="tj-info" class="text-sm text-gray-600"></span>
            <span class="ml-auto text-xs text-gray-500">Export Excel, isi kolom <b>Status Sync Baru</b> (Processing / Completed / Cancelled; kosong = tidak diubah; "Menunggu admin" = kembalikan), lalu Import Excel. Perubahan langsung berlaku dan masuk rekap. Salah simpan? Pilih "Sudah diubah admin" lalu kembalikan. Status biMBA Shop tidak berubah.</span>
        </div>
    </div>
</div>
@endif
